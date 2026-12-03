<?php
defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configtext(
        'block_coursebot/serviceurl',
        get_string('serviceurl', 'block_coursebot'),
        get_string('serviceurl_desc', 'block_coursebot'),
        'http://host.docker.internal:8001',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'block_coursebot/apikey',
        get_string('apikey', 'block_coursebot'),
        get_string('apikey_desc', 'block_coursebot'),
        ''
    ));
}