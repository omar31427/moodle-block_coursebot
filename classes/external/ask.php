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
        
        return [
            'answer' => 'You axed' . $params['question'],
            'sources' => [],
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