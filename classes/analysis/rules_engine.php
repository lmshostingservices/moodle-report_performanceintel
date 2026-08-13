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

use report_performanceintel\metrics\plugin_timer;

class rules_engine {
    public static function get_recommendations(): array {
        global $DB, $CFG;

        $recommendations = [];
        $onedayago = time() - 86400;

        $slowpages = $DB->count_records_select(
            'report_perf_samples',
            'pagegen > 3 AND timecreated > ?',
            [$onedayago]
        );

        if ($slowpages > 20) {
            $recommendations[] = [
                'id' => 'enableredis',
                'title' => get_string('rec_enableredis', 'report_performanceintel'),
                'impact' => 'high',
                'effort' => 'medium',
                'reason' => get_string('rec_enableredis_reason', 'report_performanceintel'),
                'link' => null
            ];
        }

        $courseanalyzer = new course_analyzer();
        $heavycourses = $courseanalyzer->get_heaviest_courses(5);
        $heavycount = 0;
        foreach ($heavycourses as $course) {
            if ($course['weight'] > 200) {
                $heavycount++;
            }
        }

        if ($heavycount >= 3) {
            $recommendations[] = [
                'id' => 'simplifycourses',
                'title' => get_string('rec_simplifycourses', 'report_performanceintel'),
                'impact' => 'high',
                'effort' => 'medium',
                'reason' => get_string('rec_simplifycourses_reason', 'report_performanceintel'),
                'link' => null
            ];
        }

        $quizanalyzer = new quiz_analyzer();
        $quizlatency = $quizanalyzer->get_average_latency();
        if ($quizlatency > 3) {
            $recommendations[] = [
                'id' => 'optimizequizzes',
                'title' => get_string('rec_optimizequizzes', 'report_performanceintel'),
                'impact' => 'high',
                'effort' => 'high',
                'reason' => get_string('rec_optimizequizzes_reason', 'report_performanceintel'),
                'link' => null
            ];
        }

        if (empty($CFG->cachejs) || !$CFG->cachejs) {
            $recommendations[] = [
                'id' => 'enablecaching',
                'title' => get_string('rec_enablecaching', 'report_performanceintel'),
                'impact' => 'medium',
                'effort' => 'low',
                'reason' => get_string('rec_enablecaching_reason', 'report_performanceintel'),
                'link' => new \moodle_url('/admin/settings.php', ['section' => 'optionalsubsystems'])
            ];
        }

        if (!empty($CFG->debugdisplay) && $CFG->debugdisplay) {
            $recommendations[] = [
                'id' => 'disabledebug',
                'title' => get_string('rec_disabledebug', 'report_performanceintel'),
                'impact' => 'high',
                'effort' => 'low',
                'reason' => get_string('rec_disabledebug_reason', 'report_performanceintel'),
                'link' => new \moodle_url('/admin/settings.php', ['section' => 'debugging'])
            ];
        }

        $pluginrecs = self::get_plugin_impact_recommendations();
        $recommendations = array_merge($recommendations, $pluginrecs);

        usort($recommendations, function ($a, $b) {
            $impactOrder = ['high' => 0, 'medium' => 1, 'low' => 2];
            $effortOrder = ['low' => 0, 'medium' => 1, 'high' => 2];

            $aScore = ($impactOrder[$a['impact']] ?? 1) * 10 + ($effortOrder[$a['effort']] ?? 1);
            $bScore = ($impactOrder[$b['impact']] ?? 1) * 10 + ($effortOrder[$b['effort']] ?? 1);

            return $aScore - $bScore;
        });

        return $recommendations;
    }

    private static function get_plugin_impact_recommendations(): array {
        global $DB;

        $recommendations = [];

        if (!get_config('report_performanceintel', 'pluginimpact_enabled')) {
            return $recommendations;
        }

        try {
            $slowplugins = plugin_timer::get_slowest_plugins(5, 7);

            foreach ($slowplugins as $plugin) {
                if ($plugin['p95duration_ms'] > 100 && $plugin['pagescovered'] > 50) {
                    $recommendations[] = [
                        'id' => 'slowplugin_' . $plugin['plugin'],
                        'title' => get_string('rec_slowplugin', 'report_performanceintel', $plugin['plugin']),
                        'impact' => 'high',
                        'effort' => 'medium',
                        'reason' => get_string('rec_slowplugin_reason', 'report_performanceintel', [
                            'plugin' => $plugin['plugin'],
                            'p95' => $plugin['p95duration_ms'],
                            'coverage' => $plugin['pagescovered']
                        ]),
                        'link' => null
                    ];
                } else if ($plugin['p95duration_ms'] > 50 && $plugin['pagescovered'] > 30) {
                    $recommendations[] = [
                        'id' => 'moderateplugin_' . $plugin['plugin'],
                        'title' => get_string('rec_moderateplugin', 'report_performanceintel', $plugin['plugin']),
                        'impact' => 'medium',
                        'effort' => 'medium',
                        'reason' => get_string('rec_moderateplugin_reason', 'report_performanceintel', [
                            'plugin' => $plugin['plugin'],
                            'p95' => $plugin['p95duration_ms'],
                            'coverage' => $plugin['pagescovered']
                        ]),
                        'link' => null
                    ];
                }
            }
        } catch (\Exception $e) {
        }

        return $recommendations;
    }

    public static function get_plugin_impact_data(): array {
        if (!get_config('report_performanceintel', 'pluginimpact_enabled')) {
            return [
                'enabled' => false,
                'plugins' => []
            ];
        }

        try {
            return [
                'enabled' => true,
                'plugins' => plugin_timer::get_plugin_impact_summary(7)
            ];
        } catch (\Exception $e) {
            return [
                'enabled' => true,
                'plugins' => [],
                'error' => $e->getMessage()
            ];
        }
    }
}
