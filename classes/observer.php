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

namespace report_performanceintel;

defined('MOODLE_INTERNAL') || die();

class observer {
    public static function course_viewed(\core\event\course_viewed $event) {
        metrics\collector::capture_page_metrics($event);
    }

    public static function quiz_attempt_started($event) {
        metrics\quiz_collector::attempt_started($event);
    }

    public static function quiz_attempt_submitted($event) {
        metrics\quiz_collector::attempt_submitted($event);
    }
}
