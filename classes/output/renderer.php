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

namespace report_performanceintel\output;

defined('MOODLE_INTERNAL') || die();

use plugin_renderer_base;
use html_writer;
use moodle_url;
use report_performanceintel\analysis\scorer;
use report_performanceintel\analysis\rules_engine;
use report_performanceintel\analysis\course_analyzer;
use report_performanceintel\analysis\quiz_analyzer;
use report_performanceintel\actions\action_manager;

class renderer extends plugin_renderer_base {
    public function render_dashboard() {
        global $DB;

        $output = '';

        $output .= html_writer::start_div('performanceintel-dashboard');

        $output .= $this->render_header();

        $onedayago = time() - 86400;
        $samplecount = $DB->count_records_select('report_perf_samples', 'timecreated > ?', [$onedayago]);

        if ($samplecount < 10) {
            $output .= $this->render_nodata_message($samplecount);
        } else {
            $output .= $this->render_score_overview();
            $output .= $this->render_dimension_scores();
            $output .= $this->render_recommendations();
            $output .= $this->render_metrics_summary();
            $output .= $this->render_heavy_courses();
            $output .= $this->render_quiz_latency();
        }

        $output .= $this->render_actions();

        $output .= html_writer::end_div();

        $output .= $this->render_styles();

        return $output;
    }

    private function render_header() {
        $out = html_writer::start_div('perf-header mb-4');
        $out .= html_writer::tag('h2', 
            '<i class="fa fa-tachometer-alt mr-2"></i>' . get_string('pluginname', 'report_performanceintel'),
            ['class' => 'perf-title']
        );
        $out .= html_writer::tag('p', 'Real-time performance monitoring and actionable optimization recommendations.', ['class' => 'text-muted']);
        $out .= html_writer::end_div();
        return $out;
    }

    private function render_nodata_message($count) {
        $out = html_writer::start_div('alert alert-info');
        $out .= html_writer::tag('h4', '<i class="fa fa-info-circle"></i> ' . get_string('nodata', 'report_performanceintel'));
        if ($count > 0) {
            $out .= html_writer::tag('p', get_string('samplecount', 'report_performanceintel', $count) . ' (minimum 10 needed for analysis)');
        }
        $out .= html_writer::end_div();
        return $out;
    }

    private function render_score_overview() {
        $score = scorer::get_overall_score();
        $trend = scorer::get_trend(7);

        $scoreclass = 'score-good';
        if ($score < 50) {
            $scoreclass = 'score-bad';
        } else if ($score < 75) {
            $scoreclass = 'score-warning';
        }

        $trendicon = '<i class="fa fa-minus text-muted"></i>';
        $trendtext = get_string('stable', 'report_performanceintel');
        if ($trend === 'improving') {
            $trendicon = '<i class="fa fa-arrow-up text-success"></i>';
            $trendtext = get_string('improving', 'report_performanceintel');
        } else if ($trend === 'degrading') {
            $trendicon = '<i class="fa fa-arrow-down text-danger"></i>';
            $trendtext = get_string('degrading', 'report_performanceintel');
        }

        $out = html_writer::start_div('perf-score-card mb-4');
        $out .= html_writer::start_div('row align-items-center');

        $out .= html_writer::start_div('col-md-4 text-center');
        $out .= html_writer::start_div('score-circle ' . $scoreclass);
        $out .= html_writer::tag('span', $score, ['class' => 'score-value']);
        $out .= html_writer::tag('span', '/100', ['class' => 'score-max']);
        $out .= html_writer::end_div();
        $out .= html_writer::tag('div', get_string('overallscore', 'report_performanceintel'), ['class' => 'score-label mt-2']);
        $out .= html_writer::end_div();

        $out .= html_writer::start_div('col-md-8');
        $out .= html_writer::tag('h4', get_string('trend7days', 'report_performanceintel'));
        $out .= html_writer::tag('div', $trendicon . ' ' . $trendtext, ['class' => 'trend-indicator']);

        if ($score < 50) {
            $out .= html_writer::div(
                '<i class="fa fa-exclamation-triangle"></i> Your site is experiencing significant performance issues. Review the recommendations below.',
                'alert alert-danger mt-3'
            );
        } else if ($score < 75) {
            $out .= html_writer::div(
                '<i class="fa fa-info-circle"></i> Your site performance could be improved. Check the recommendations.',
                'alert alert-warning mt-3'
            );
        } else {
            $out .= html_writer::div(
                '<i class="fa fa-check-circle"></i> Your site is performing well!',
                'alert alert-success mt-3'
            );
        }

        $out .= html_writer::end_div();
        $out .= html_writer::end_div();
        $out .= html_writer::end_div();

        return $out;
    }

    private function render_dimension_scores() {
        $dimensions = scorer::get_dimension_scores();

        $labels = [
            'learner' => get_string('learnerexperience', 'report_performanceintel'),
            'teacher' => get_string('teacherexperience', 'report_performanceintel'),
            'quiz' => get_string('quizperformance', 'report_performanceintel'),
            'course' => get_string('coursedesign', 'report_performanceintel'),
            'infrastructure' => get_string('infrastructure', 'report_performanceintel')
        ];

        $out = html_writer::start_div('perf-dimensions mb-4');
        $out .= html_writer::tag('h4', 'Performance Dimensions');
        $out .= html_writer::start_div('row');

        foreach ($dimensions as $key => $score) {
            $label = $labels[$key] ?? $key;
            $displayScore = $score >= 0 ? $score : '—';
            $barwidth = $score >= 0 ? $score : 0;

            $barclass = 'bg-success';
            if ($score < 50) {
                $barclass = 'bg-danger';
            } else if ($score < 75) {
                $barclass = 'bg-warning';
            }

            $out .= html_writer::start_div('col-md-6 col-lg-4 mb-3');
            $out .= html_writer::start_div('dimension-card');
            $out .= html_writer::tag('div', $label, ['class' => 'dimension-label']);
            $out .= html_writer::tag('div', $displayScore, ['class' => 'dimension-score']);
            $out .= html_writer::start_div('progress', ['style' => 'height: 8px;']);
            $out .= html_writer::div('', 'progress-bar ' . $barclass, ['style' => 'width: ' . $barwidth . '%']);
            $out .= html_writer::end_div();
            $out .= html_writer::end_div();
            $out .= html_writer::end_div();
        }

        $out .= html_writer::end_div();
        $out .= html_writer::end_div();

        return $out;
    }

    private function render_recommendations() {
        $recommendations = rules_engine::get_recommendations();

        $out = html_writer::start_div('perf-recommendations mb-4');
        $out .= html_writer::tag('h4', '<i class="fa fa-lightbulb"></i> ' . get_string('recommendations', 'report_performanceintel'));

        if (empty($recommendations)) {
            $out .= html_writer::div(
                '<i class="fa fa-check-circle text-success"></i> ' . get_string('norecommendations', 'report_performanceintel'),
                'alert alert-light'
            );
        } else {
            foreach ($recommendations as $rec) {
                $impactclass = 'badge-' . ($rec['impact'] === 'high' ? 'danger' : ($rec['impact'] === 'medium' ? 'warning' : 'secondary'));
                $effortclass = 'badge-' . ($rec['effort'] === 'low' ? 'success' : ($rec['effort'] === 'medium' ? 'warning' : 'danger'));

                $out .= html_writer::start_div('recommendation-card');
                $out .= html_writer::tag('h5', $rec['title']);
                $out .= html_writer::start_div('rec-badges mb-2');
                $out .= html_writer::span(get_string('impact', 'report_performanceintel') . ': ' . ucfirst($rec['impact']), 'badge ' . $impactclass . ' mr-2');
                $out .= html_writer::span(get_string('effort', 'report_performanceintel') . ': ' . ucfirst($rec['effort']), 'badge ' . $effortclass);
                $out .= html_writer::end_div();
                $out .= html_writer::tag('p', $rec['reason'], ['class' => 'rec-reason text-muted']);

                if (!empty($rec['link'])) {
                    $out .= html_writer::link($rec['link'], 'Go to setting <i class="fa fa-external-link-alt"></i>', ['class' => 'btn btn-sm btn-outline-primary']);
                }

                $out .= html_writer::end_div();
            }
        }

        $out .= html_writer::end_div();

        return $out;
    }

    private function render_metrics_summary() {
        global $DB;

        $onedayago = time() - 86400;
        $stats = $DB->get_record_sql("
            SELECT 
                COUNT(*) as samplecount,
                AVG(pagegen) as avgpagegen,
                AVG(dbqueries) as avgdbqueries,
                AVG(memorymb) as avgmemory
            FROM {report_perf_samples}
            WHERE timecreated > ?
        ", [$onedayago]);

        $out = html_writer::start_div('perf-metrics mb-4');
        $out .= html_writer::tag('h4', '<i class="fa fa-chart-bar"></i> Metrics Summary (24h)');
        $out .= html_writer::start_div('row');

        $metrics = [
            ['label' => get_string('avgpagegen', 'report_performanceintel'), 'value' => round($stats->avgpagegen ?? 0, 2) . 's', 'icon' => 'fa-clock'],
            ['label' => get_string('avgdbqueries', 'report_performanceintel'), 'value' => round($stats->avgdbqueries ?? 0), 'icon' => 'fa-database'],
            ['label' => get_string('avgmemory', 'report_performanceintel'), 'value' => round($stats->avgmemory ?? 0, 1) . ' MB', 'icon' => 'fa-memory'],
            ['label' => get_string('samplecount', 'report_performanceintel', $stats->samplecount ?? 0), 'value' => '', 'icon' => 'fa-chart-line']
        ];

        foreach ($metrics as $metric) {
            $out .= html_writer::start_div('col-md-3 col-6 mb-3');
            $out .= html_writer::start_div('metric-card text-center');
            $out .= html_writer::tag('i', '', ['class' => 'fa ' . $metric['icon'] . ' metric-icon']);
            if ($metric['value']) {
                $out .= html_writer::tag('div', $metric['value'], ['class' => 'metric-value']);
            }
            $out .= html_writer::tag('div', $metric['label'], ['class' => 'metric-label text-muted']);
            $out .= html_writer::end_div();
            $out .= html_writer::end_div();
        }

        $out .= html_writer::end_div();
        $out .= html_writer::end_div();

        return $out;
    }

    private function render_heavy_courses() {
        $analyzer = new course_analyzer();
        $courses = $analyzer->get_heaviest_courses(5);

        if (empty($courses)) {
            return '';
        }

        $out = html_writer::start_div('perf-courses mb-4');
        $out .= html_writer::tag('h4', '<i class="fa fa-book"></i> ' . get_string('heavycourses', 'report_performanceintel'));

        $out .= html_writer::start_tag('table', ['class' => 'table table-striped']);
        $out .= html_writer::start_tag('thead');
        $out .= html_writer::start_tag('tr');
        $out .= html_writer::tag('th', 'Course');
        $out .= html_writer::tag('th', 'Activities');
        $out .= html_writer::tag('th', 'Weight Score');
        $out .= html_writer::end_tag('tr');
        $out .= html_writer::end_tag('thead');
        $out .= html_writer::start_tag('tbody');

        foreach ($courses as $course) {
            $weightclass = '';
            if ($course['weight'] > 200) {
                $weightclass = 'text-danger font-weight-bold';
            } else if ($course['weight'] > 100) {
                $weightclass = 'text-warning';
            }

            $out .= html_writer::start_tag('tr');
            $out .= html_writer::tag('td', html_writer::link(
                new moodle_url('/course/view.php', ['id' => $course['id']]),
                $course['name']
            ));
            $out .= html_writer::tag('td', $course['activities']);
            $out .= html_writer::tag('td', $course['weight'], ['class' => $weightclass]);
            $out .= html_writer::end_tag('tr');
        }

        $out .= html_writer::end_tag('tbody');
        $out .= html_writer::end_tag('table');
        $out .= html_writer::end_div();

        return $out;
    }

    private function render_quiz_latency() {
        $analyzer = new quiz_analyzer();
        $quizzes = $analyzer->get_slowest_quizzes(5);

        if (empty($quizzes)) {
            return '';
        }

        $out = html_writer::start_div('perf-quizzes mb-4');
        $out .= html_writer::tag('h4', '<i class="fa fa-question-circle"></i> ' . get_string('quizlatency', 'report_performanceintel'));

        $out .= html_writer::start_tag('table', ['class' => 'table table-striped']);
        $out .= html_writer::start_tag('thead');
        $out .= html_writer::start_tag('tr');
        $out .= html_writer::tag('th', 'Quiz');
        $out .= html_writer::tag('th', 'Avg Latency');
        $out .= html_writer::tag('th', 'Attempts');
        $out .= html_writer::end_tag('tr');
        $out .= html_writer::end_tag('thead');
        $out .= html_writer::start_tag('tbody');

        foreach ($quizzes as $quiz) {
            $latencyclass = '';
            if ($quiz['avglatency'] > 5) {
                $latencyclass = 'text-danger font-weight-bold';
            } else if ($quiz['avglatency'] > 3) {
                $latencyclass = 'text-warning';
            }

            $out .= html_writer::start_tag('tr');
            $out .= html_writer::tag('td', html_writer::link(
                new moodle_url('/mod/quiz/view.php', ['id' => $quiz['id']]),
                $quiz['name']
            ));
            $out .= html_writer::tag('td', $quiz['avglatency'] . 's', ['class' => $latencyclass]);
            $out .= html_writer::tag('td', $quiz['attempts']);
            $out .= html_writer::end_tag('tr');
        }

        $out .= html_writer::end_tag('tbody');
        $out .= html_writer::end_tag('table');
        $out .= html_writer::end_div();

        return $out;
    }

    private function render_actions() {
        global $OUTPUT;

        $actions = action_manager::get_available_actions();
        $context = \context_system::instance();
        $canmanage = has_capability('report/performanceintel:manage', $context);

        if (!$canmanage) {
            return '';
        }

        $out = html_writer::start_div('perf-actions mb-4');
        $out .= html_writer::tag('h4', '<i class="fa fa-tools"></i> Admin Actions');
        $out .= html_writer::start_div('action-buttons');

        foreach ($actions as $key => $action) {
            $url = new moodle_url('/report/performanceintel/index.php', [
                'action' => $key,
                'sesskey' => sesskey()
            ]);

            $out .= html_writer::link(
                $url,
                '<i class="fa ' . $action['icon'] . '"></i> ' . $action['name'],
                ['class' => 'btn ' . $action['class'] . ' mr-2 mb-2', 'title' => $action['description']]
            );
        }

        $out .= html_writer::end_div();
        $out .= html_writer::end_div();

        return $out;
    }

    private function render_styles() {
        return '
        <style>
        .performanceintel-dashboard {
            max-width: 1200px;
            margin: 0 auto;
        }
        .perf-header {
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 1rem;
        }
        .perf-title {
            color: #6366f1;
            font-weight: 600;
        }
        .perf-score-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            padding: 2rem;
            color: white;
        }
        .score-circle {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
        }
        .score-circle.score-good { background: rgba(34, 197, 94, 0.3); }
        .score-circle.score-warning { background: rgba(234, 179, 8, 0.3); }
        .score-circle.score-bad { background: rgba(239, 68, 68, 0.3); }
        .score-value {
            font-size: 2.5rem;
            font-weight: 700;
        }
        .score-max {
            font-size: 1rem;
            opacity: 0.8;
        }
        .score-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .trend-indicator {
            font-size: 1.2rem;
        }
        .dimension-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
        }
        .dimension-label {
            font-size: 0.85rem;
            color: #6c757d;
        }
        .dimension-score {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .recommendation-card {
            background: #fff;
            border: 1px solid #e9ecef;
            border-left: 4px solid #ffc107;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .recommendation-card h5 {
            margin-bottom: 0.5rem;
            color: #343a40;
        }
        .rec-reason {
            font-size: 0.9rem;
        }
        .metric-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem 1rem;
        }
        .metric-icon {
            font-size: 1.5rem;
            color: #6366f1;
            margin-bottom: 0.5rem;
        }
        .metric-value {
            font-size: 1.5rem;
            font-weight: 600;
        }
        .metric-label {
            font-size: 0.85rem;
        }
        .action-buttons .btn {
            min-width: 180px;
        }
        </style>';
    }
}
