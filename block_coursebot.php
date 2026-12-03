<?php
defined('MOODLE_INTERNAL') || die();

class block_coursebot extends block_base {
    function init() {
        $this->title = get_string('pluginname', 'block_coursebot');
    }

    function get_content() {
        global $USER;

        if ($this->content !== NULL) {
            return $this->content;
        }

        $a = new stdClass();
        $a->user = fullname($USER);
        $a->course = format_string($this->page->course->fullname);
        $a->id = $this->page->course->id;

        $this->content = new stdClass;
        $this->content->text = get_string('greeting', 'block_coursebot', $a);
        $this->content->footer = '';
      
        return $this->content;
    }

    function applicable_formats() {
        return array('course-view' => true);
    }
}