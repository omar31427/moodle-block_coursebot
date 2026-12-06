<?php
namespace block_coursebot\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

class ask extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
            'question' => new external_value(PARAM_TEXT, 'The student\'s question'),
        ]);
    }

    public static function execute(int $courseid, string $question): array {
        $params = self::validate_parameters(self::execute_parameters(),
            [
                'courseid' => $courseid,
                'question' => $question,
            ]
        );

        $context = \context_course::instance($params['courseid']);
        self::validate_context($context);
        
        require_capability('block/coursebot:ask', $context);

        $question = trim($params['question']);
        if ($question === '' || \core_text::strlen($question) > 1000) {
            throw new \invalid_parameter_exception('the question is too long or non existent');
        }
        
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');   // this is where the \curl class lives

        $serviceurl = get_config('block_coursebot', 'serviceurl');
        $apikey = get_config('block_coursebot', 'apikey');

        if (!$serviceurl || !$apikey) {
            throw new \moodle_exception('servicenotconfigured','block_coursebot');
        }

        $curl = new \curl();
        $curl->setHeader(['Content-Type: application/json', 'X-Api-Key: '. $apikey]);
        $body = json_encode(['course_id' => $params['courseid'], 'question' => $question]);
        $url = rtrim($serviceurl, '/') . '/ask';
        $response = $curl->post($url, $body, ['CURLOPT_CONNECTTIMEOUT' => 5, 'CURLOPT_TIMEOUT' => 60]);

        if ($curl->get_errno() !== 0) {
            throw new \moodle_exception('serviceunavailable', 'block_coursebot');
        }

        $httpcode = $curl->get_info()['http_code'];
        if ($httpcode == 401) {
            debugging('RAG service rejected the API key (401). Check the block settings.', DEBUG_DEVELOPER);
            throw new \moodle_exception('serviceunavailable', 'block_coursebot');
        }

        if ($httpcode != 200) {
            throw new \moodle_exception('serviceunavailable', 'block_coursebot');
        }

        $data = json_decode($response, true);
        if( !is_array($data) || empty($data['answer'])) {
            throw new \moodle_exception('serviceunavailable', 'block_coursebot');

        }

        $sources = [];
        foreach ($data['sources'] ?? [] as $source) {
            $sources[] =[
                'number' => (int) $source['number'],
                'source' => (string) $source['source'],
                'page' => (int) $source['page']
            ];
        }
        return [
            'answer' => $data['answer'],
            'sources' => $sources,
        ];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'answer' => new external_value(PARAM_RAW, 'The answer text'),
            'sources' => new external_multiple_structure(
                new external_single_structure([
                    'number' => new external_value(PARAM_INT, 'Citation number'),
                    'source' => new external_value(PARAM_TEXT, 'File name'),
                    'page' => new external_value(PARAM_INT, 'Page number'),
                ])
            ),
        ]);
    }
}