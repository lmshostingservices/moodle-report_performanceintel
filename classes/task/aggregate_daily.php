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

namespace report_performanceintel\task;

defined('MOODLE_INTERNAL') || die();

use report_performanceintel\metrics\plugin_timer;

class aggregate_daily extends \core\task\scheduled_task {
    public function get_name() {
        return get_string('task_aggregate_daily', 'report_performanceintel');
    }

    public function execute() {
        global $DB;

        $today = strtotime('today midnight');
        $yesterday = $today - 86400;

        $metrics = ['pagegen', 'dbqueries', 'memorymb'];

        foreach ($metrics as $metric) {
            $existing = $DB->get_record('report_perf_daily', [
                'metric' => $metric,
                'datestamp' => $yesterday
            ]);

            if ($existing) {
                continue;
            }

            $stats = $DB->get_record_sql("
                SELECT 
                    AVG({$metric}) as avgvalue,
                    MIN({$metric}) as metricmin,
                    MAX({$metric}) as metricmax,
                    COUNT(*) as samplecount
                FROM {report_perf_samples}
                WHERE timecreated >= ? AND timecreated < ?
            ", [$yesterday, $today]);

            if (!$stats || !$stats->samplecount) {
                continue;
            }

            $values = $DB->get_fieldset_sql("
                SELECT {$metric}
                FROM {report_perf_samples}
                WHERE timecreated >= ? AND timecreated < ?
                ORDER BY {$metric}
            ", [$yesterday, $today]);

            $p95index = (int)floor(count($values) * 0.95);
            $p95value = $values[$p95index] ?? $stats->metricmax;

            $record = (object)[
                'metric' => $metric,
                'avgvalue' => round($stats->avgvalue, 4),
                'p95value' => round($p95value, 4),
                'metricmin' => round($stats->metricmin, 4),
                'metricmax' => round($stats->metricmax, 4),
                'samplecount' => $stats->samplecount,
                'datestamp' => $yesterday
            ];

            $DB->insert_record('report_perf_daily', $record);
        }

        if (get_config('report_performanceintel', 'pluginimpact_enabled')) {
            try {
                plugin_timer::aggregate_daily();
                mtrace('Performance Intelligence: Plugin impact aggregation completed');
            } catch (\Exception $e) {
                mtrace('Performance Intelligence: Plugin impact aggregation failed - ' . $e->getMessage());
            }
        }

        mtrace('Performance Intelligence: Daily aggregation completed');
    }
}
