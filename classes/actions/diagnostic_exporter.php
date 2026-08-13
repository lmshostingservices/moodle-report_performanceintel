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

use report_performanceintel\analysis\scorer;
use report_performanceintel\analysis\course_analyzer;
use report_performanceintel\analysis\quiz_analyzer;
use report_performanceintel\analysis\rules_engine;

class diagnostic_exporter {
    public function generate(): string {
        global $CFG, $DB;

        $onedayago = time() - 86400;

        $stats = $DB->get_record_sql("
            SELECT 
                COUNT(*) as samplecount,
                AVG(pagegen) as avgpagegen,
                AVG(dbqueries) as avgdbqueries,
                AVG(memorymb) as avgmemory,
                MAX(pagegen) as maxpagegen,
                MAX(dbqueries) as maxdbqueries
            FROM {report_perf_samples}
            WHERE timecreated > ?
        ", [$onedayago]);

        $quizanalyzer = new quiz_analyzer();
        $courseanalyzer = new course_analyzer();

        $data = [
            'generated_at' => date('c'),
            'moodle' => [
                'version' => $CFG->version,
                'release' => $CFG->release,
                'branch' => $CFG->branch ?? 'unknown'
            ],
            'php' => [
                'version' => phpversion(),
                'memory_limit' => ini_get('memory_limit'),
                'max_execution_time' => ini_get('max_execution_time'),
                'opcache_enabled' => function_exists('opcache_get_status') && opcache_get_status() !== false
            ],
            'performance_scores' => [
                'overall' => scorer::get_overall_score(),
                'dimensions' => scorer::get_dimension_scores(),
                'trend_7d' => scorer::get_trend(7)
            ],
            'metrics_24h' => [
                'sample_count' => $stats->samplecount ?? 0,
                'avg_page_generation_sec' => round($stats->avgpagegen ?? 0, 3),
                'avg_db_queries' => round($stats->avgdbqueries ?? 0, 1),
                'avg_memory_mb' => round($stats->avgmemory ?? 0, 1),
                'max_page_generation_sec' => round($stats->maxpagegen ?? 0, 3),
                'max_db_queries' => $stats->maxdbqueries ?? 0
            ],
            'quiz_performance' => [
                'avg_latency_sec' => $quizanalyzer->get_average_latency(),
                'slowest_quizzes' => $quizanalyzer->get_slowest_quizzes(5)
            ],
            'course_analysis' => [
                'heaviest_courses' => $courseanalyzer->get_heaviest_courses(5)
            ],
            'recommendations' => rules_engine::get_recommendations(),
            'configuration' => [
                'debug_display' => !empty($CFG->debugdisplay),
                'theme_designer_mode' => !empty($CFG->themedesignermode),
                'js_caching' => !empty($CFG->cachejs),
                'session_handler' => $CFG->session_handler_class ?? 'default'
            ]
        ];

        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
