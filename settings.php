<?php
defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configcheckbox('quizaccess_novm/strictmode',
        get_string('strictmode', 'quizaccess_novm'),
        get_string('strictmode_desc', 'quizaccess_novm'), 1));
}
