<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Callbacks.
 *
 * @package    scormreport_timespent
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add "SCORM time spent" to the course reports.
 *
 * mod_scorm's own report menu only lists its four core reports, so this is how teachers find this one.
 *
 * @param navigation_node $navigation Course administration node.
 * @param stdClass $course
 * @param context_course $context
 */
function scormreport_timespent_extend_navigation_course($navigation, $course, $context) {
    if (!has_capability('mod/scorm:viewreport', $context)) {
        return;
    }
    if (!get_fast_modinfo($course)->get_instances_of('scorm')) {
        return;
    }
    $url = new moodle_url('/mod/scorm/report/timespent/index.php', ['id' => $course->id]);
    $parent = $navigation->get('coursereports') ?: $navigation;
    $parent->add(
        get_string('coursereport', 'scormreport_timespent'),
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'scormreport_timespent',
        new pix_icon('i/report', '')
    );
}
