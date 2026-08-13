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

namespace report_performanceintel\task;

defined('MOODLE_INTERNAL') || die();

class cleanup_old_data extends \core\task\scheduled_task {
    public function get_name() {
        return get_string('task_cleanup_old_data', 'report_performanceintel');
    }

    public function execute() {
        global $DB;

        $retentiondays = get_config('report_performanceintel', 'retentiondays');
        if ($retentiondays === false) {
            $retentiondays = 30;
        }

        $cutoff = time() - ($retentiondays * 86400);

        $deleted = $DB->delete_records_select('report_perf_samples', 'timecreated < ?', [$cutoff]);
        mtrace("Performance Intelligence: Deleted {$deleted} old sample records");

        $deleted = $DB->delete_records_select('report_perf_quiz_events', 'timecreated < ?', [$cutoff]);
        mtrace("Performance Intelligence: Deleted {$deleted} old quiz event records");

        $dailycutoff = time() - ($retentiondays * 86400);
        $deleted = $DB->delete_records_select('report_perf_daily', 'datestamp < ?', [$dailycutoff]);
        mtrace("Performance Intelligence: Deleted {$deleted} old daily aggregate records (retention: {$retentiondays} days)");
    }
}
