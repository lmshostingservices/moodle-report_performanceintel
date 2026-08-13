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

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Performance Intelligence';
$string['performanceintel'] = 'Performance Intelligence';
$string['dashboard'] = 'Performance Dashboard';
$string['performanceintel:view'] = 'View performance intelligence reports';
$string['performanceintel:manage'] = 'Manage performance intelligence settings';

$string['overallscore'] = 'Overall Performance Score';
$string['learnerexperience'] = 'Learner Experience';
$string['teacherexperience'] = 'Teacher Experience';
$string['quizperformance'] = 'Quiz Performance';
$string['coursedesign'] = 'Course Design Load';
$string['infrastructure'] = 'Infrastructure Readiness';

$string['recommendations'] = 'Recommendations';
$string['norecommendations'] = 'No recommendations at this time. Your site is performing well!';
$string['impact'] = 'Impact';
$string['effort'] = 'Effort';
$string['reason'] = 'Why';

$string['impacthigh'] = 'High';
$string['impactmedium'] = 'Medium';
$string['impactlow'] = 'Low';
$string['effortlow'] = 'Low';
$string['effortmedium'] = 'Medium';
$string['efforthigh'] = 'High';

$string['purgecaches'] = 'Purge Caches';
$string['purgecaches_desc'] = 'Clear all Moodle caches to resolve performance issues.';
$string['purgecaches_success'] = 'All caches have been purged successfully.';

$string['applyperfdefaults'] = 'Apply Performance Defaults';
$string['applyperfdefaults_desc'] = 'Enable recommended production settings (JS/CSS caching, debug off).';
$string['applyperfdefaults_success'] = 'Performance defaults have been applied.';

$string['exportdiagnostics'] = 'Export Diagnostics';
$string['exportdiagnostics_desc'] = 'Download a JSON report for hosting providers.';

$string['heavycourses'] = 'Heaviest Courses';
$string['slowestpages'] = 'Slowest Pages';
$string['quizlatency'] = 'Quiz Latency';

$string['avgpagegen'] = 'Avg Page Generation';
$string['avgdbqueries'] = 'Avg DB Queries';
$string['avgmemory'] = 'Avg Memory Usage';
$string['p95pagegen'] = '95th Percentile Page Load';

$string['nodata'] = 'No performance data collected yet. Data will appear after users browse the site.';
$string['samplecount'] = '{$a} samples collected';

$string['trend7days'] = '7-Day Trend';
$string['trend30days'] = '30-Day Trend';
$string['improving'] = 'Improving';
$string['degrading'] = 'Degrading';
$string['stable'] = 'Stable';

$string['rec_enableredis'] = 'Enable Redis or Memcached';
$string['rec_enableredis_reason'] = 'Frequent slow page generation detected. Session and cache storage using Redis can significantly improve response times.';

$string['rec_simplifycourses'] = 'Simplify Heavy Courses';
$string['rec_simplifycourses_reason'] = 'Multiple courses exceed recommended activity density. Consider reducing activities, blocks, or conditional access rules.';

$string['rec_optimizequizzes'] = 'Optimize Quiz Design';
$string['rec_optimizequizzes_reason'] = 'Quiz latency is above acceptable thresholds. Consider pre-generating calculated question datasets or reducing question complexity.';

$string['rec_enablecaching'] = 'Enable JS/CSS Caching';
$string['rec_enablecaching_reason'] = 'JavaScript and CSS aggregation is disabled. Enable these for faster page loads.';

$string['rec_disabledebug'] = 'Disable Debug Mode';
$string['rec_disabledebug_reason'] = 'Debug mode is enabled in production, causing significant performance overhead.';

$string['task_aggregate_daily'] = 'Aggregate daily performance metrics';
$string['task_cleanup_old_data'] = 'Clean up old performance data';

$string['settings_general'] = 'General Settings';
$string['settings_enabled'] = 'Enable Performance Monitoring';
$string['settings_enabled_desc'] = 'When enabled, the plugin will collect performance metrics on page loads.';
$string['settings_samplingrate'] = 'Sampling Rate (%)';
$string['settings_samplingrate_desc'] = 'Percentage of page loads to sample (1-100). Lower values reduce overhead but collect less data.';
$string['settings_retentiondays'] = 'Data Retention (days)';
$string['settings_retentiondays_desc'] = 'Number of days to keep detailed sample data. Older data is automatically deleted.';

$string['settings_pluginimpact'] = 'Plugin Impact Analysis';
$string['settings_pluginimpact_desc'] = 'Measure real execution time per plugin to identify performance bottlenecks. This feature is disabled by default and should be enabled explicitly.';
$string['settings_pluginimpact_enabled'] = 'Enable Plugin Impact Tracking';
$string['settings_pluginimpact_enabled_desc'] = 'When enabled, measures execution time of individual plugins to identify performance issues. Adds minimal overhead (<1-2%).';
$string['settings_pluginimpact_samplingrate'] = 'Plugin Sampling Rate (%)';
$string['settings_pluginimpact_samplingrate_desc'] = 'Percentage of plugin executions to measure. Lower values reduce overhead.';
$string['settings_pluginimpact_threshold'] = 'Minimum Threshold (ms)';
$string['settings_pluginimpact_threshold_desc'] = 'Only record plugin executions that take longer than this threshold. Ignores trivial executions.';

$string['pluginimpact'] = 'Plugin Impact';
$string['pluginimpact_heading'] = 'Plugin Performance Impact';
$string['pluginimpact_desc'] = 'Real execution time measurements per plugin';
$string['pluginimpact_disabled'] = 'Plugin impact tracking is disabled. Enable it in settings to measure plugin performance.';
$string['pluginimpact_nodata'] = 'No plugin impact data collected yet. Data will appear after users browse the site.';

$string['plugin'] = 'Plugin';
$string['plugintype'] = 'Type';
$string['avgduration'] = 'Avg';
$string['p95duration'] = 'p95';
$string['maxduration'] = 'Max';
$string['callcount'] = 'Calls';
$string['pagescovered'] = 'Pages';

$string['rec_slowplugin'] = 'Review plugin: {$a}';
$string['rec_slowplugin_reason'] = 'Plugin "{$a->plugin}" adds {$a->p95}ms at peak (p95) and runs on {$a->coverage}% of page loads. Consider reviewing its configuration or contacting the developer.';
$string['rec_moderateplugin'] = 'Monitor plugin: {$a}';
$string['rec_moderateplugin_reason'] = 'Plugin "{$a->plugin}" adds {$a->p95}ms at peak and affects {$a->coverage}% of pages. May warrant attention if performance issues persist.';

$string['privacy:metadata:report_perf_samples'] = 'Performance samples are aggregated and do not contain personal data.';
$string['privacy:metadata:report_perf_plugin_impact'] = 'Plugin impact measurements are aggregated and do not contain personal data.';
