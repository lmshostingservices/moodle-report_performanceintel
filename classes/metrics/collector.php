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

class collector {
    public static function capture_page_metrics($event = null) {
        global $DB, $PAGE, $USER;

        try {
            $perf = get_performance_info();

            $record = new \stdClass();
            $record->pagetype = $PAGE->pagetype ?? 'unknown';
            $record->contexttype = '';
            $record->contextid = null;
            $record->role = self::get_primary_role();
            $record->pagegen = isset($perf['realtime']) ? floatval($perf['realtime']) : 0;
            $record->dbqueries = isset($perf['dbqueries']) ? intval($perf['dbqueries']) : 0;
            $record->slowquery = self::get_slowest_query();
            $record->memorymb = round(memory_get_peak_usage(true) / 1048576, 2);
            $record->cachehits = isset($perf['cachesused']) ? self::count_cache_hits($perf) : null;
            $record->cachemisses = isset($perf['cachesused']) ? self::count_cache_misses($perf) : null;
            $record->timecreated = time();

            if ($event) {
                $record->contexttype = $event->contextlevel ?? '';
                $record->contextid = $event->contextid ?? null;
            }

            $DB->insert_record('report_perf_samples', $record);
        } catch (\Exception $e) {
            // v1.1.19 FIX: replaced debugging() with error_log().
            // debugging() outputs HTML to the page when Moodle developer debug display is on.
            // error_log() writes silently to the server error log — never to the page.
            error_log('Performance Intelligence: Failed to capture metrics - ' . $e->getMessage());
        }
    }

    private static function get_slowest_query(): float {
        global $DB;

        if (!method_exists($DB, 'perf_get_queries')) {
            return 0;
        }

        try {
            $queries = $DB->perf_get_queries();
            // perf_get_queries() may return int (count) or array depending on Moodle version
            if (!is_array($queries) || empty($queries)) {
                return 0;
            }

            $max = 0;
            foreach ($queries as $q) {
                if (is_array($q) && isset($q[1]) && is_numeric($q[1]) && $q[1] > $max) {
                    $max = $q[1];
                }
            }

            return round($max, 4);
        } catch (\Exception $e) {
            return 0;
        }
    }

    private static function get_primary_role(): string {
        global $USER;

        if (!isloggedin()) {
            return 'guest';
        }

        if (is_siteadmin($USER)) {
            return 'admin';
        }

        $syscontext = \context_system::instance();
        if (has_capability('moodle/course:create', $syscontext)) {
            return 'manager';
        }

        if (has_capability('moodle/course:update', $syscontext)) {
            return 'teacher';
        }

        return 'student';
    }

    private static function count_cache_hits($perf): int {
        $hits = 0;
        if (isset($perf['cachesused']) && is_array($perf['cachesused'])) {
            foreach ($perf['cachesused'] as $cache) {
                if (is_array($cache) && isset($cache['hits'])) {
                    $hits += $cache['hits'];
                }
            }
        }
        return $hits;
    }

    private static function count_cache_misses($perf): int {
        $misses = 0;
        if (isset($perf['cachesused']) && is_array($perf['cachesused'])) {
            foreach ($perf['cachesused'] as $cache) {
                if (is_array($cache) && isset($cache['misses'])) {
                    $misses += $cache['misses'];
                }
            }
        }
        return $misses;
    }
}
