<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * report_performanceintel file.
 *
 * @package    report_performanceintel
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('report_performanceintel', get_string('pluginname', 'report_performanceintel'));

    $settings->add(new admin_setting_heading(
        'report_performanceintel/generalheading',
        get_string('settings_general', 'report_performanceintel'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'report_performanceintel/enabled',
        get_string('settings_enabled', 'report_performanceintel'),
        get_string('settings_enabled_desc', 'report_performanceintel'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'report_performanceintel/samplingrate',
        get_string('settings_samplingrate', 'report_performanceintel'),
        get_string('settings_samplingrate_desc', 'report_performanceintel'),
        10,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'report_performanceintel/retentiondays',
        get_string('settings_retentiondays', 'report_performanceintel'),
        get_string('settings_retentiondays_desc', 'report_performanceintel'),
        30,
        PARAM_INT
    ));

    $settings->add(new admin_setting_heading(
        'report_performanceintel/pluginimpactheading',
        get_string('settings_pluginimpact', 'report_performanceintel'),
        get_string('settings_pluginimpact_desc', 'report_performanceintel')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'report_performanceintel/pluginimpact_enabled',
        get_string('settings_pluginimpact_enabled', 'report_performanceintel'),
        get_string('settings_pluginimpact_enabled_desc', 'report_performanceintel'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'report_performanceintel/pluginimpact_samplingrate',
        get_string('settings_pluginimpact_samplingrate', 'report_performanceintel'),
        get_string('settings_pluginimpact_samplingrate_desc', 'report_performanceintel'),
        10,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'report_performanceintel/pluginimpact_threshold',
        get_string('settings_pluginimpact_threshold', 'report_performanceintel'),
        get_string('settings_pluginimpact_threshold_desc', 'report_performanceintel'),
        10,
        PARAM_INT
    ));

    $ADMIN->add('reports', new admin_externalpage(
        'report_performanceintel_dashboard',
        get_string('dashboard', 'report_performanceintel'),
        new moodle_url('/report/performanceintel/index.php'),
        'report/performanceintel:view'
    ));
}
