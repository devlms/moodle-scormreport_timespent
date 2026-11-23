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
 * SCORM activities of a course, each linking to its time spent report.
 *
 * @package    scormreport_timespent
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_login($course);
$context = context_course::instance($course->id);
require_capability('mod/scorm:viewreport', $context);

$PAGE->set_url(new moodle_url('/mod/scorm/report/timespent/index.php', ['id' => $course->id]));
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('coursereport', 'scormreport_timespent'));
$PAGE->set_heading($course->fullname);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('coursereport', 'scormreport_timespent'));

$items = [];
foreach (get_fast_modinfo($course)->get_instances_of('scorm') as $cm) {
    if (!$cm->uservisible || !has_capability('mod/scorm:viewreport', $cm->context)) {
        continue;
    }
    $url = new moodle_url('/mod/scorm/report.php', ['id' => $cm->id, 'mode' => 'timespent']);
    $items[] = html_writer::link($url, $cm->get_formatted_name());
}
if ($items) {
    echo html_writer::tag('p', get_string('pickactivity', 'scormreport_timespent'));
    echo html_writer::alist($items);
} else {
    echo $OUTPUT->notification(get_string('noactivities', 'scormreport_timespent'), 'info');
}
echo $OUTPUT->footer();
