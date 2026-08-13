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

namespace report_performanceintel\actions;

defined('MOODLE_INTERNAL') || die();

class action_manager {
    public static function get_available_actions(): array {
        return [
            'purge_caches' => [
                'name' => get_string('purgecaches', 'report_performanceintel'),
                'description' => get_string('purgecaches_desc', 'report_performanceintel'),
                'class' => 'btn-secondary',
                'icon' => 'fa-trash'
            ],
            'apply_perf_defaults' => [
                'name' => get_string('applyperfdefaults', 'report_performanceintel'),
                'description' => get_string('applyperfdefaults_desc', 'report_performanceintel'),
                'class' => 'btn-warning',
                'icon' => 'fa-bolt'
            ],
            'export_diagnostics' => [
                'name' => get_string('exportdiagnostics', 'report_performanceintel'),
                'description' => get_string('exportdiagnostics_desc', 'report_performanceintel'),
                'class' => 'btn-info',
                'icon' => 'fa-download'
            ]
        ];
    }

    public function execute(string $action): array {
        $context = \context_system::instance();
        require_capability('report/performanceintel:manage', $context);

        switch ($action) {
            case 'purge_caches':
                return $this->purge_caches();
            case 'apply_perf_defaults':
                return $this->apply_perf_defaults();
            case 'export_diagnostics':
                return $this->export_diagnostics();
            default:
                throw new \coding_exception('Invalid action: ' . $action);
        }
    }

    private function purge_caches(): array {
        \cache_helper::purge_all();
        purge_all_caches();

        return [
            'success' => true,
            'message' => get_string('purgecaches_success', 'report_performanceintel')
        ];
    }

    private function apply_perf_defaults(): array {
        set_config('themedesignermode', 0);
        set_config('debugdisplay', 0);
        set_config('debug', DEBUG_NONE);

        purge_all_caches();

        return [
            'success' => true,
            'message' => get_string('applyperfdefaults_success', 'report_performanceintel')
        ];
    }

    private function export_diagnostics(): array {
        $exporter = new diagnostic_exporter();
        $report = $exporter->generate();

        return [
            'success' => true,
            'message' => 'Diagnostics exported',
            'data' => $report
        ];
    }
}
