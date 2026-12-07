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

        $this->content = new stdClass;

        $elementid = \html_writer::random_id('block_coursebot_');   // unique id like block_coursebot_a1b2c3
        $this->page->requires->js_call_amd('block_coursebot/chat', 'init', [$elementid]);

        $data = ['courseid' => $this->page->course->id,
                 'chatbotid' => $elementid];        
        $this->content->text = $OUTPUT->render_from_template('block_coursebot/chat', $data);
        $this->content->footer = '';
        
        $courseid = $this->page->course->id;
        $context = \context_course::instance($courseid);

        if (has_capability('block/coursebot:sync', $context)) {
            $url = new moodle_url('/blocks/coursebot/sync.php', ['courseid' => $courseid]);
            $this->content->text .= $OUTPUT->single_button($url, get_string('syncmaterial', 'block_coursebot'), 'post');

        }
        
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