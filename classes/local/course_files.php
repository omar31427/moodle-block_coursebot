<?php
namespace block_coursebot\local;

defined('MOODLE_INTERNAL') || die();

class course_files {

    /** File types the RAG service accepts. */
    const ALLOWED_EXTENSIONS = ['pdf', 'txt'];

    /**
     * Visible PDF/TXT files from the course's File activities.
     *
     * @param \stdClass $course
     * @return \stored_file[]
     */
    public static function get_files(\stdClass $course): array {
        $result = [];
        $fs = get_file_storage();
        $modinfo = get_fast_modinfo($course);

        foreach ($modinfo->get_instances_of('resource') as $cm) {
            if (!$cm->visible || $cm->deletioninprogress) {
                continue;
            }

            $files = $fs->get_area_files($cm->context->id, 'mod_resource', 'content', 0, 'sortorder', false);
            foreach ($files as $file) {
                $extension = strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));
                if (in_array($extension, self::ALLOWED_EXTENSIONS)) {
                    $result[] = $file;
                }
            }
        }
        return $result;
    }
}