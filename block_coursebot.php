<?php
defined('MOODLE_INTERNAL') || die();

class block_coursebot extends block_base {
    function init() {
        $this->title = get_string('pluginname', 'block_coursebot');
    }

    function get_content() {
        global $USER;
        global $OUTPUT;
        
        if ($this->content !== NULL) {
            return $this->content;
        }

        $a = new stdClass();
        $a->user = fullname($USER);
        $a->course = format_string($this->page->course->fullname);
        $a->id = $this->page->course->id;

        $this->content = new stdClass;

        $data = ['courseid' => $this->page->course->id];        
        $this->content->text = $OUTPUT->render_from_template('block_coursebot/chat', $data);
        $this->content->footer = '';
      
        $serviceurl = get_config('block_coursebot', 'serviceurl');
        $apikey = get_config('block_coursebot', 'apikey');
        
        if ($serviceurl && $apikey) {
            $status = get_string('serviceconfigured', 'block_coursebot');
        } else {
            $status = get_string('servicenotconfigured', 'block_coursebot');
        }            

        $this->content->footer = $status;
        return $this->content;
    }

    function applicable_formats() {
        return array('course-view' => true);
    }

    function has_config() {
        return true;
    }
}