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

defined('MOODLE_INTERNAL') || die();

/**
 * Legacy before_footer callback for Moodle 4.0-4.2.
 * For Moodle 4.3+, the hook in db/hooks.php is used instead.
 * @deprecated Since Moodle 4.3 - use hooks instead.
 * @package    report_performanceintel
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
function report_performanceintel_before_footer() {
    // Only run on Moodle < 4.3 (hook system handles 4.3+)
    global $CFG;
    if (version_compare($CFG->version, '2023100900', '>=')) {
        // Moodle 4.3+ uses the hook system, skip legacy callback
        return;
    }
    
    report_performanceintel_capture_metrics();
}

/**
 * Shared metrics capture logic used by both legacy callback and new hook.
 */
function report_performanceintel_capture_metrics() {
    $enabled = get_config('report_performanceintel', 'enabled');
    if ($enabled === false) {
        $enabled = true;
    }

    if (!$enabled) {
        return;
    }

    if (!isloggedin() || isguestuser()) {
        return;
    }

    $samplingrate = get_config('report_performanceintel', 'samplingrate');
    if ($samplingrate === false) {
        $samplingrate = 10;
    }

    if (random_int(1, 100) > $samplingrate) {
        return;
    }

    \report_performanceintel\metrics\collector::capture_page_metrics();
}

function report_performanceintel_extend_navigation_system(\navigation_node $navigation) {
    global $PAGE;

    $context = \context_system::instance();
    if (!has_capability('report/performanceintel:view', $context)) {
        return;
    }

    $reportsnode = $navigation->get('reports');
    if ($reportsnode) {
        $reportsnode->add(
            get_string('pluginname', 'report_performanceintel'),
            new \moodle_url('/report/performanceintel/index.php'),
            \navigation_node::TYPE_SETTING,
            null,
            'performanceintel',
            new \pix_icon('i/report', '')
        );
    }
}
