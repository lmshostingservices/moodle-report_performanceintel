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

namespace report_performanceintel\analysis;

defined('MOODLE_INTERNAL') || die();

class quiz_analyzer {
    public function get_average_latency(): float {
        global $DB;

        $onedayago = time() - 86400;

        $avg = $DB->get_record_sql("
            SELECT AVG(latency) as avglatency
            FROM {report_perf_quiz_events}
            WHERE eventtype = 'submit' 
            AND latency IS NOT NULL 
            AND latency > 0
            AND timecreated > ?
        ", [$onedayago]);

        if (!$avg || !$avg->avglatency) {
            return 0;
        }

        return round(floatval($avg->avglatency), 2);
    }

    public function get_slowest_quizzes($limit = 10): array {
        global $DB;

        $onedayago = time() - 86400;

        $quizzes = $DB->get_records_sql("
            SELECT 
                e.quizid,
                q.name,
                AVG(e.latency) as avglatency,
                COUNT(*) as attempts
            FROM {report_perf_quiz_events} e
            JOIN {quiz} q ON q.id = e.quizid
            WHERE e.eventtype = 'submit' 
            AND e.latency IS NOT NULL 
            AND e.latency > 0
            AND e.timecreated > ?
            GROUP BY e.quizid, q.name
            HAVING COUNT(*) >= 3
            ORDER BY avglatency DESC
            LIMIT " . intval($limit),
            [$onedayago]
        );

        $results = [];
        foreach ($quizzes as $quiz) {
            $results[] = [
                'id' => $quiz->quizid,
                'name' => $quiz->name,
                'avglatency' => round($quiz->avglatency, 2),
                'attempts' => $quiz->attempts
            ];
        }

        return $results;
    }

    public static function get_quiz_question_analysis($quizid): array {
        global $DB;

        $slots = $DB->get_records_sql("
            SELECT 
                qs.slot,
                q.qtype,
                q.name
            FROM {quiz_slots} qs
            JOIN {question_references} qr ON qr.component = 'mod_quiz' 
                AND qr.questionarea = 'slot' 
                AND qr.itemid = qs.id
            JOIN {question_bank_entries} qbe ON qbe.id = qr.questionbankentryid
            JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
            JOIN {question} q ON q.id = qv.questionid
            WHERE qs.quizid = ?
            ORDER BY qs.slot
        ", [$quizid]);

        $typecounts = [];
        foreach ($slots as $slot) {
            $type = $slot->qtype;
            if (!isset($typecounts[$type])) {
                $typecounts[$type] = 0;
            }
            $typecounts[$type]++;
        }

        $heavytypes = ['calculated', 'calculatedmulti', 'calculatedsimple', 'random'];
        $heavycount = 0;
        foreach ($heavytypes as $type) {
            $heavycount += $typecounts[$type] ?? 0;
        }

        return [
            'total' => count($slots),
            'types' => $typecounts,
            'heavy_count' => $heavycount
        ];
    }
}
