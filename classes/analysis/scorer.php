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

class scorer {
    public static function get_overall_score(): int {
        global $DB;

        $onedayago = time() - 86400;
        $count = $DB->count_records_select('report_perf_samples', 'timecreated > ?', [$onedayago]);

        if ($count < 10) {
            return -1;
        }

        $avg = $DB->get_record_sql("
            SELECT
                AVG(pagegen) as avgpg,
                AVG(dbqueries) as avgdq,
                AVG(memorymb) as avgmem
            FROM {report_perf_samples}
            WHERE timecreated > ?
        ", [$onedayago]);

        if (!$avg || !$avg->avgpg) {
            return 100;
        }

        $score = 100;

        $pagegenscore = min(40, floatval($avg->avgpg) * 15);
        $score -= $pagegenscore;

        $dbqueryscore = min(30, floatval($avg->avgdq) / 10);
        $score -= $dbqueryscore;

        $memoryscore = min(30, floatval($avg->avgmem) / 5);
        $score -= $memoryscore;

        return max(0, (int)$score);
    }

    public static function get_dimension_scores(): array {
        global $DB;

        $onedayago = time() - 86400;

        $learner = self::calculate_role_score('student', $onedayago);
        $teacher = self::calculate_role_score('teacher', $onedayago);
        $quiz = self::calculate_quiz_score($onedayago);
        $course = self::calculate_course_score();
        $infra = self::calculate_infrastructure_score();

        return [
            'learner' => $learner,
            'teacher' => $teacher,
            'quiz' => $quiz,
            'course' => $course,
            'infrastructure' => $infra
        ];
    }

    private static function calculate_role_score($role, $since): int {
        global $DB;

        $avg = $DB->get_record_sql("
            SELECT AVG(pagegen) as avgpg
            FROM {report_perf_samples}
            WHERE role = ? AND timecreated > ?
        ", [$role, $since]);

        if (!$avg || !$avg->avgpg) {
            return -1;
        }

        $score = 100 - min(100, floatval($avg->avgpg) * 25);
        return max(0, (int)$score);
    }

    private static function calculate_quiz_score($since): int {
        global $DB;

        $avg = $DB->get_record_sql("
            SELECT AVG(latency) as avglatency
            FROM {report_perf_quiz_events}
            WHERE eventtype = 'submit' AND latency IS NOT NULL AND timecreated > ?
        ", [$since]);

        if (!$avg || !$avg->avglatency) {
            return -1;
        }

        $latency = floatval($avg->avglatency);
        if ($latency < 1) return 100;
        if ($latency < 3) return 80;
        if ($latency < 5) return 60;
        if ($latency < 10) return 40;
        return 20;
    }

    private static function calculate_course_score(): int {
        $analyzer = new course_analyzer();
        $heaviest = $analyzer->get_heaviest_courses(10);

        if (empty($heaviest)) {
            return -1;
        }

        $avgweight = array_sum(array_column($heaviest, 'weight')) / count($heaviest);

        if ($avgweight < 50) return 100;
        if ($avgweight < 100) return 80;
        if ($avgweight < 200) return 60;
        if ($avgweight < 400) return 40;
        return 20;
    }

    private static function calculate_infrastructure_score(): int {
        global $CFG;

        $score = 100;

        if (!empty($CFG->debugdisplay) && $CFG->debugdisplay) {
            $score -= 20;
        }

        if (!empty($CFG->themedesignermode) && $CFG->themedesignermode) {
            $score -= 15;
        }

        if (empty($CFG->cachejs) || !$CFG->cachejs) {
            $score -= 15;
        }

        $phpversion = phpversion();
        if (version_compare($phpversion, '8.0', '<')) {
            $score -= 10;
        }

        return max(0, $score);
    }

    public static function get_trend($days = 7): string {
        global $DB;

        $now = time();
        $periodstart = $now - ($days * 86400);
        $midpoint = $now - ($days * 86400 / 2);

        $firsthalf = $DB->get_record_sql("
            SELECT AVG(pagegen) as avgpg
            FROM {report_perf_samples}
            WHERE timecreated BETWEEN ? AND ?
        ", [$periodstart, $midpoint]);

        $secondhalf = $DB->get_record_sql("
            SELECT AVG(pagegen) as avgpg
            FROM {report_perf_samples}
            WHERE timecreated BETWEEN ? AND ?
        ", [$midpoint, $now]);

        if (!$firsthalf || !$secondhalf || !$firsthalf->avgpg || !$secondhalf->avgpg) {
            return 'stable';
        }

        $diff = $secondhalf->avgpg - $firsthalf->avgpg;
        $percentchange = ($diff / $firsthalf->avgpg) * 100;

        if ($percentchange < -5) {
            return 'improving';
        } else if ($percentchange > 5) {
            return 'degrading';
        }

        return 'stable';
    }
}
