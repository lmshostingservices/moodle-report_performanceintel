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

namespace report_performanceintel\metrics;

defined('MOODLE_INTERNAL') || die();

class plugin_timer {
    private static $enabled = null;
    private static $samplingrate = null;
    private static $minthreshold = 0.01;

    public static function measure(string $plugin, string $type, string $callback, callable $fn) {
        if (!self::should_sample()) {
            return $fn();
        }

        $start = microtime(true);
        $result = $fn();
        $elapsed = microtime(true) - $start;

        self::store($plugin, $type, $callback, $elapsed);

        return $result;
    }

    public static function start(): float {
        return microtime(true);
    }

    public static function stop(float $start, string $plugin, string $type, string $callback): void {
        if (!self::should_sample()) {
            return;
        }

        $elapsed = microtime(true) - $start;
        self::store($plugin, $type, $callback, $elapsed);
    }

    private static function should_sample(): bool {
        if (self::$enabled === null) {
            self::$enabled = get_config('report_performanceintel', 'pluginimpact_enabled');
        }

        if (!self::$enabled) {
            return false;
        }

        if (self::$samplingrate === null) {
            self::$samplingrate = (int) get_config('report_performanceintel', 'pluginimpact_samplingrate');
            if (self::$samplingrate <= 0) {
                self::$samplingrate = 10;
            }
        }

        return (mt_rand(1, 100) <= self::$samplingrate);
    }

    private static function store(string $plugin, string $type, string $callback, float $elapsed): void {
        global $DB, $PAGE;

        if ($elapsed < self::$minthreshold) {
            return;
        }

        try {
            $pagetype = '';
            if (isset($PAGE) && $PAGE->has_set_url()) {
                $pagetype = $PAGE->pagetype ?? '';
            }

            $DB->insert_record('report_perf_plugin_impact', (object) [
                'plugin' => $plugin,
                'plugintype' => $type,
                'callback' => $callback,
                'pagetype' => $pagetype,
                'duration' => $elapsed,
                'timecreated' => time()
            ]);
        } catch (\Exception $e) {
        }
    }

    public static function get_plugin_impact_summary(int $days = 7): array {
        global $DB;

        $since = time() - ($days * 86400);

        $sql = "SELECT plugin, plugintype,
                       AVG(duration) as avgduration,
                       MAX(duration) as maxduration,
                       COUNT(*) as callcount
                FROM {report_perf_plugin_impact}
                WHERE timecreated > ?
                GROUP BY plugin, plugintype
                ORDER BY avgduration DESC";

        $records = $DB->get_records_sql($sql, [$since]);

        $result = [];
        foreach ($records as $rec) {
            $durations = $DB->get_fieldset_select(
                'report_perf_plugin_impact',
                'duration',
                'plugin = ? AND timecreated > ?',
                [$rec->plugin, $since]
            );

            sort($durations);
            $count = count($durations);
            $p95index = (int) ceil($count * 0.95) - 1;
            $p95 = $durations[$p95index] ?? $rec->avgduration;

            $totalpages = $DB->count_records_select(
                'report_perf_samples',
                'timecreated > ?',
                [$since]
            );

            $pluginpages = $DB->count_records_select(
                'report_perf_plugin_impact',
                'plugin = ? AND timecreated > ?',
                [$rec->plugin, $since]
            );

            $coverage = $totalpages > 0 ? round(($pluginpages / $totalpages) * 100) : 0;

            $result[] = [
                'plugin' => $rec->plugin,
                'plugintype' => $rec->plugintype,
                'avgduration_ms' => round($rec->avgduration * 1000, 1),
                'p95duration_ms' => round($p95 * 1000, 1),
                'maxduration_ms' => round($rec->maxduration * 1000, 1),
                'callcount' => (int) $rec->callcount,
                'pagescovered' => $coverage
            ];
        }

        usort($result, function ($a, $b) {
            return $b['p95duration_ms'] <=> $a['p95duration_ms'];
        });

        return $result;
    }

    public static function get_slowest_plugins(int $limit = 10, int $days = 7): array {
        $all = self::get_plugin_impact_summary($days);
        return array_slice($all, 0, $limit);
    }

    public static function aggregate_daily(): void {
        global $DB;

        $yesterday = strtotime('yesterday');
        $daystart = strtotime('midnight', $yesterday);
        $dayend = $daystart + 86400;

        $sql = "SELECT plugin, plugintype,
                       AVG(duration) as avgduration,
                       MAX(duration) as maxduration,
                       COUNT(*) as callcount
                FROM {report_perf_plugin_impact}
                WHERE timecreated >= ? AND timecreated < ?
                GROUP BY plugin, plugintype";

        $records = $DB->get_records_sql($sql, [$daystart, $dayend]);

        foreach ($records as $rec) {
            $durations = $DB->get_fieldset_select(
                'report_perf_plugin_impact',
                'duration',
                'plugin = ? AND timecreated >= ? AND timecreated < ?',
                [$rec->plugin, $daystart, $dayend]
            );

            sort($durations);
            $count = count($durations);
            $p95index = (int) ceil($count * 0.95) - 1;
            $p95 = $durations[$p95index] ?? $rec->avgduration;

            $existing = $DB->get_record('report_perf_plugin_daily', [
                'plugin' => $rec->plugin,
                'datestamp' => $daystart
            ]);

            $data = (object) [
                'plugin' => $rec->plugin,
                'plugintype' => $rec->plugintype,
                'avgduration' => $rec->avgduration,
                'p95duration' => $p95,
                'maxduration' => $rec->maxduration,
                'callcount' => $rec->callcount,
                'pagescovered' => 0,
                'datestamp' => $daystart
            ];

            if ($existing) {
                $data->id = $existing->id;
                $DB->update_record('report_perf_plugin_daily', $data);
            } else {
                $DB->insert_record('report_perf_plugin_daily', $data);
            }
        }
    }
}
