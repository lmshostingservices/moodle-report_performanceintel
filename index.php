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

require('../../config.php');
require_login();

$action = optional_param('action', '', PARAM_ALPHANUMEXT);

$context = \context_system::instance();
require_capability('report/performanceintel:view', $context);

$PAGE->set_context($context);
$PAGE->set_url('/report/performanceintel/index.php');
$PAGE->set_title(get_string('pluginname', 'report_performanceintel'));
$PAGE->set_heading(get_string('pluginname', 'report_performanceintel'));
$PAGE->set_pagelayout('admin');

if ($action && confirm_sesskey()) {
    require_capability('report/performanceintel:manage', $context);
    
    // Handle export_diagnostics separately - triggers file download
    if ($action === 'export_diagnostics') {
        $exporter = new \report_performanceintel\actions\diagnostic_exporter();
        $report = $exporter->generate();
        
        $filename = 'performance_diagnostics_' . date('Y-m-d_His') . '.json';
        
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($report));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        
        echo $report;
        exit;
    }
    
    $actionmanager = new \report_performanceintel\actions\action_manager();
    
    try {
        $result = $actionmanager->execute($action);
        if ($result['success']) {
            \core\notification::success($result['message']);
        } else {
            \core\notification::error($result['message']);
        }
    } catch (\Exception $e) {
        \core\notification::error($e->getMessage());
    }
    
    redirect(new \moodle_url('/report/performanceintel/index.php'));
}

echo $OUTPUT->header();

$renderer = $PAGE->get_renderer('report_performanceintel');
echo $renderer->render_dashboard();

echo $OUTPUT->footer();
