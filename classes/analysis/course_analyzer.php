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

class course_analyzer {
    public static function get_heaviness_score($courseid): float {
        global $DB;

        $coursecontext = \context_course::instance($courseid, IGNORE_MISSING);
        if (!$coursecontext) {
            return 0;
        }

        $activities = $DB->count_records('course_modules', ['course' => $courseid, 'deletioninprogress' => 0]);

        $blocks = $DB->count_records('block_instances', ['parentcontextid' => $coursecontext->id]);

        $conditions = $DB->count_records_sql(
            "SELECT COUNT(*) FROM {course_modules} 
             WHERE availability IS NOT NULL 
             AND availability != '' 
             AND course = ?",
            [$courseid]
        );

        $completionenabled = $DB->count_records_sql(
            "SELECT COUNT(*) FROM {course_modules}
             WHERE completion > 0 AND course = ?",
            [$courseid]
        );

        $weight = ($activities * 1.2) + 
                  ($blocks * 0.8) + 
                  ($conditions * 2.0) + 
                  ($completionenabled * 0.5);

        return round($weight, 2);
    }

    public function get_heaviest_courses($limit = 10): array {
        global $DB;

        $courses = $DB->get_records_sql("
            SELECT c.id, c.fullname, c.shortname,
                   (SELECT COUNT(*) FROM {course_modules} cm WHERE cm.course = c.id AND cm.deletioninprogress = 0) as activities
            FROM {course} c
            WHERE c.id > 1
            ORDER BY activities DESC
            LIMIT " . intval($limit)
        );

        $results = [];
        foreach ($courses as $course) {
            $weight = self::get_heaviness_score($course->id);
            $results[] = [
                'id' => $course->id,
                'name' => $course->fullname,
                'shortname' => $course->shortname,
                'activities' => $course->activities,
                'weight' => $weight
            ];
        }

        usort($results, function ($a, $b) {
            return $b['weight'] <=> $a['weight'];
        });

        return $results;
    }

    public static function get_course_breakdown($courseid): array {
        global $DB;

        $coursecontext = \context_course::instance($courseid, IGNORE_MISSING);
        if (!$coursecontext) {
            return [];
        }

        $activities = $DB->count_records('course_modules', ['course' => $courseid, 'deletioninprogress' => 0]);
        $blocks = $DB->count_records('block_instances', ['parentcontextid' => $coursecontext->id]);
        $conditions = $DB->count_records_sql(
            "SELECT COUNT(*) FROM {course_modules} WHERE availability IS NOT NULL AND availability != '' AND course = ?",
            [$courseid]
        );
        $completions = $DB->count_records_sql(
            "SELECT COUNT(*) FROM {course_modules} WHERE completion > 0 AND course = ?",
            [$courseid]
        );

        $modulecounts = $DB->get_records_sql("
            SELECT m.name, COUNT(*) as count
            FROM {course_modules} cm
            JOIN {modules} m ON m.id = cm.module
            WHERE cm.course = ? AND cm.deletioninprogress = 0
            GROUP BY m.id, m.name
            ORDER BY count DESC
        ", [$courseid]);

        return [
            'activities' => $activities,
            'blocks' => $blocks,
            'conditions' => $conditions,
            'completions' => $completions,
            'modules' => $modulecounts
        ];
    }
}
