<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'block_coursebot_ask' => [
        'classname' => 'block_coursebot\external\ask',
        'description' => 'Ask the Course Assistant a question about a course.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'block/coursebot:ask',
    ],
];