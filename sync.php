<?php

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$course = get_course($courseid);

$PAGE->set_url(new moodle_url('/blocks/coursebot/sync.php', ['courseid' => $courseid]));
require_login($course);
$context = context_course::instance($course->id);
require_capability('block/coursebot:sync', $context);
require_sesskey();

$files = \block_coursebot\local\course_files::get_files($course);
$names = array_map(fn($f) => $f->get_filename(), $files);

$serviceurl = get_config('block_coursebot', 'serviceurl');
$apikey = get_config('block_coursebot', 'apikey');

if (!$serviceurl || !$apikey) {
    throw new \moodle_exception('servicenotconfigured','block_coursebot');
}

$url = rtrim($serviceurl, '/') . '/ingest';
$filesstatus = [];

foreach ($files as $file) {
    $filename = $file->get_filename();

    $curl = new \curl();
    $curl->setHeader(['X-Api-Key: ' . $apikey]);
    $response = $curl->post($url, [
        'course_id' => $course->id,
        'files'     => $file,
    ], ['CURLOPT_CONNECTTIMEOUT' => 5, 'CURLOPT_TIMEOUT' => 120]);

    if ($curl->get_errno() !== 0) {
        $filesstatus[$filename] = 'failed';
        continue;
    }

    $httpcode = $curl->get_info()['http_code'];
    if ($httpcode != 200) {
        debugging("Ingest of {$filename} failed with HTTP {$httpcode}: {$response}", DEBUG_DEVELOPER);
        $filesstatus[$filename] = 'failed';
        continue;
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        $filesstatus[$filename] = get_string('failed', 'block_coursebot');
        continue;
    }

    if ($data[0]['status'] === 'unchanged') {
        $filesstatus[$filename] = 'unchanged';
    } else {
        $filesstatus[$filename] = 'unchanged';
    }
}

$manifestok = false;
$curl = new \curl();
$curl->setHeader(['Content-Type: application/json', 'X-Api-Key: ' . $apikey]);
$body = json_encode(['course_id' => (int)$course->id, 'sources' => $names]);
$response = $curl->post(rtrim($serviceurl, '/') . '/sync-manifest', $body,
    ['CURLOPT_CONNECTTIMEOUT' => 5, 'CURLOPT_TIMEOUT' => 30]);

if ($curl->get_errno() !== 0) {
    debugging('Sync manifest failed: ' . $curl->error, DEBUG_DEVELOPER);
} else if ($curl->get_info()['http_code'] != 200) {
    debugging('Sync manifest failed with HTTP ' . $curl->get_info()['http_code'] . ": {$response}", DEBUG_DEVELOPER);
} else {
    $data = json_decode($response, true);
    if (is_array($data)) {
        $manifestok = true;
        foreach ($data['removed'] ?? [] as $removedname) {
            $filesstatus[$removedname] = 'removed';
        }
    }
}

// Build the result lines only now, so removed files are included.
$lines = [];
foreach ($filesstatus as $name => $status) {
    $lines[] = s($name) . ': ' . get_string($status, 'block_coursebot');
}

$counts = array_count_values($filesstatus);
$summary = (object)[
    'updated'   => $counts['updated'] ?? 0,
    'unchanged' => $counts['unchanged'] ?? 0,
    'removed'   => $counts['removed'] ?? 0,
    'failed'    => $counts['failed'] ?? 0,
];
$allok = $manifestok && $summary->failed === 0;

$PAGE->set_title(get_string('syncmaterial', 'block_coursebot'));
$PAGE->set_heading($course->fullname);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('syncmaterial', 'block_coursebot'));
echo $OUTPUT->notification(get_string('syncsummary', 'block_coursebot', $summary), $allok ? 'success' : 'error');
if (!$manifestok) {
    echo $OUTPUT->notification(get_string('removalfailed', 'block_coursebot'), 'warning');
}
echo html_writer::alist($lines);
echo $OUTPUT->continue_button(new moodle_url('/course/view.php', ['id' => $courseid]));
echo $OUTPUT->footer();