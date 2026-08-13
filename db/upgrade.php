<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_report_performanceintel_upgrade($oldversion) {
    if ($oldversion < 2026042000) {
        upgrade_plugin_savepoint(true, 2026042000, 'report', 'performanceintel');
    }
    return true;
}
