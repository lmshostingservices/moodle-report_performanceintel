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

class quiz_collector {
    public static function attempt_started($event) {
        global $DB;

        try {
            $quizid = $event->other['quizid'] ?? 0;
            $attemptid = $event->objectid ?? 0;

            // v1.1.19 GUARD: skip entirely if event data is invalid.
            // quizid = 0 means the event did not carry quiz context — nothing useful to record.
            if (!$quizid || !$attemptid) {
                return;
            }

            $questioncount = $DB->count_records_sql(
                "SELECT COUNT(*) FROM {quiz_slots} WHERE quizid = ?",
                [$quizid]
            );

            // v1.1.18 FIX: latency is a DECIMAL(12,6) duration column (max ~999999 seconds).
            // Previously stored microtime(true) here (~1.7 billion) which overflowed the column,
            // causing "Out of range value for column 'latency'" on every quiz start.
            // latency = 0 for start events (no elapsed time yet). The start timestamp is
            // already recorded in timecreated, which attempt_submitted uses for elapsed time.
            $record = (object)[
                'quizid' => $quizid,
                'attemptid' => $attemptid,
                'eventtype' => 'start',
                'questioncount' => $questioncount,
                'latency' => 0,
                'timecreated' => time()
            ];

            $DB->insert_record('report_perf_quiz_events', $record);
        } catch (\Exception $e) {
            // v1.1.19 FIX: replaced debugging() with error_log().
            // debugging() outputs HTML to the page when Moodle developer debug display is on,
            // which disrupts quiz redirects and shows raw error HTML to students.
            // error_log() writes silently to the server error log — never to the page.
            error_log('Performance Intelligence: Failed to capture quiz start - ' . $e->getMessage());
        }
    }

    public static function attempt_submitted($event) {
        global $DB;

        try {
            $quizid = $event->other['quizid'] ?? 0;
            $attemptid = $event->objectid ?? 0;

            // v1.1.19 GUARD: skip if event data is invalid.
            if (!$quizid || !$attemptid) {
                return;
            }

            // v1.1.18 FIX: fetch timecreated (not latency) from the start event.
            // Previously fetched latency (which stored microtime(true)) and subtracted it
            // from microtime(true) to get elapsed time. Now timecreated holds the start
            // Unix timestamp (integer seconds), so elapsed = time() - startevent->timecreated.
            $startevent = $DB->get_record_select(
                'report_perf_quiz_events',
                "attemptid = ? AND eventtype = 'start'",
                [$attemptid],
                'timecreated',
                IGNORE_MISSING
            );

            $latency = null;
            if ($startevent && $startevent->timecreated) {
                $latency = time() - $startevent->timecreated;
            }

            $record = (object)[
                'quizid' => $quizid,
                'attemptid' => $attemptid,
                'eventtype' => 'submit',
                'questioncount' => null,
                'latency' => $latency,
                'timecreated' => time()
            ];

            $DB->insert_record('report_perf_quiz_events', $record);
        } catch (\Exception $e) {
            error_log('Performance Intelligence: Failed to capture quiz submit - ' . $e->getMessage());
        }
    }
}
