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

namespace scormreport_timespent;

use html_table;
use html_table_cell;
use html_writer;
use moodle_url;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/scorm/locallib.php');
require_once($CFG->dirroot . '/mod/scorm/report/reportlib.php');

/**
 * Time spent per learner and SCO.
 *
 * @package    scormreport_timespent
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report extends \mod_scorm\report {
    /** @var string[] Statuses with a mod_scorm string. */
    public const STATUSES = ['browsed', 'completed', 'failed', 'incomplete', 'notattempted', 'passed'];

    /**
     * Show the report, or send it as a file.
     *
     * @param \stdClass $scorm
     * @param \stdClass $cm
     * @param \stdClass $course
     * @param string $download Dataformat name, or '' for the page.
     */
    public function display($scorm, $cm, $course, $download) {
        global $PAGE, $OUTPUT;
        $context = \context_module::instance($cm->id);
        $currentgroup = groups_get_activity_group($cm, true);

        if ($download !== '') {
            if (!in_array($download, array_keys(\core_plugin_manager::instance()->get_enabled_plugins('dataformat')), true)) {
                throw new \moodle_exception('invalidparameter', 'debug');
            }
            [$headers, $rows] = $this->download_data($scorm, $cm, (int) $currentgroup);
            $filename = clean_filename(format_string($scorm->name, true, ['context' => $context]) . ' ' .
                get_string('pluginname', 'scormreport_timespent'));
            \core\dataformat::download_data($filename, $download, $headers, $rows);
            die();
        }

        echo $this->report_selector($context, $cm);
        if (groups_get_activity_groupmode($cm)) {
            groups_print_activity_menu($cm, new moodle_url($PAGE->url));
        }
        echo html_writer::tag('p', get_string('intro', 'scormreport_timespent'));

        $learners = $this->learners($context, (int) $currentgroup);
        if (!$learners) {
            echo $OUTPUT->notification(get_string('nolearners', 'scormreport_timespent'), 'info');
            return true;
        }
        $scoes = $this->scoes($scorm->id);
        $data = timedata::load($scorm->id, array_keys($learners));

        $table = new html_table();
        $table->attributes['class'] = 'table generaltable scormreport-timespent';
        $table->id = 'scormreport-timespent';
        $table->head = [get_string('fullnameuser')];
        foreach ($scoes as $sco) {
            $table->head[] = format_string($sco->title, true, ['context' => $context]);
        }
        if (count($scoes) > 1) {
            $table->head[] = get_string('total', 'scormreport_timespent');
        }
        $totals = [];
        foreach ($learners as $user) {
            $row = [html_writer::link(
                new moodle_url('/user/view.php', ['id' => $user->id, 'course' => $course->id]),
                fullname($user)
            )];
            foreach ($scoes as $sco) {
                $row[] = $this->cell($data[$user->id][$sco->id] ?? null);
            }
            $total = timedata::total($data[$user->id] ?? []);
            if ($total !== null) {
                $totals[] = $total;
            }
            if (count($scoes) > 1) {
                $row[] = html_writer::tag('strong', $total === null ? '-' : format_time($total));
            }
            $table->data[] = $row;
        }
        echo html_writer::table($table);
        if ($totals) {
            echo html_writer::tag('p', get_string('average', 'scormreport_timespent') . ': ' .
                format_time((int) round(array_sum($totals) / count($totals))));
        }
        echo $OUTPUT->download_dataformat_selector(
            get_string('downloadas', 'table'),
            $PAGE->url->out_omit_querystring(),
            'download',
            ['id' => $cm->id, 'mode' => 'timespent', 'group' => (int) $currentgroup]
        );
        return true;
    }

    /**
     * Headers and rows for a download: seconds and H:MM:SS so spreadsheets can add them up.
     *
     * @param \stdClass $scorm
     * @param \stdClass $cm
     * @param int $groupid
     * @return array [headers, rows]
     */
    public function download_data($scorm, $cm, int $groupid): array {
        $context = \context_module::instance($cm->id);
        $learners = $this->learners($context, $groupid);
        $scoes = $this->scoes($scorm->id);
        $data = timedata::load($scorm->id, array_keys($learners));

        $headers = [get_string('fullnameuser')];
        foreach ($scoes as $sco) {
            $title = format_string($sco->title, true, ['context' => $context]);
            $headers[] = get_string('seconds', 'scormreport_timespent', $title);
            $headers[] = get_string('status', 'scormreport_timespent', $title);
        }
        $headers[] = get_string('seconds', 'scormreport_timespent', get_string('total', 'scormreport_timespent'));
        $headers[] = get_string('total', 'scormreport_timespent');
        $rows = [];
        foreach ($learners as $user) {
            $row = [fullname($user)];
            foreach ($scoes as $sco) {
                $item = $data[$user->id][$sco->id] ?? null;
                $row[] = $item->seconds ?? '';
                $row[] = $this->status_text($item);
            }
            $total = timedata::total($data[$user->id] ?? []);
            $row[] = $total ?? '';
            $row[] = $total === null ? '' : duration::hms($total);
            $rows[] = $row;
        }
        return [$headers, $rows];
    }

    /**
     * Learners: users who can attempt the package, without staff who can see reports.
     *
     * @param \context_module $context
     * @param int $groupid
     * @return \stdClass[] by id, sorted by name
     */
    protected function learners(\context_module $context, int $groupid): array {
        $fields = 'u.id, ' . implode(', ', \core_user\fields::get_name_fields(true));
        $users = get_enrolled_users($context, 'mod/scorm:savetrack', $groupid, $fields, null, 0, 0, true);
        $staff = get_enrolled_users($context, 'mod/scorm:viewreport', 0, 'u.id');
        $users = array_diff_key($users, $staff);
        uasort($users, fn($a, $b) => strcmp(fullname($a), fullname($b)));
        return $users;
    }

    /**
     * SCOs that learners launch, in package order.
     *
     * @param int $scormid
     * @return \stdClass[]
     */
    protected function scoes(int $scormid): array {
        return array_filter(scorm_get_scoes($scormid) ?: [], fn($sco) => !empty($sco->launch));
    }

    /**
     * Cell with time and status.
     *
     * @param \stdClass|null $item
     * @return html_table_cell
     */
    protected function cell(?\stdClass $item): html_table_cell {
        $time = ($item === null || $item->seconds === null) ? '-' : format_time($item->seconds);
        $status = $this->status_text($item);
        $cell = new html_table_cell(html_writer::div($time) .
            ($status === '' ? '' : html_writer::div($status, 'small text-muted')));
        return $cell;
    }

    /**
     * Readable status.
     *
     * @param \stdClass|null $item
     * @return string
     */
    protected function status_text(?\stdClass $item): string {
        if ($item === null) {
            return get_string('notattempted', 'scormreport_timespent');
        }
        $status = str_replace(' ', '', $item->status);
        return in_array($status, self::STATUSES, true) ? get_string($status, 'scorm') : s($item->status);
    }

    /**
     * Report menu with every installed report, since core's menu only lists its own four.
     *
     * @param \context_module $context
     * @param \stdClass $cm
     * @return string
     */
    protected function report_selector(\context_module $context, \stdClass $cm): string {
        global $OUTPUT;
        $options = [];
        foreach (scorm_report_list($context) as $name) {
            $url = new moodle_url('/mod/scorm/report.php', ['id' => $cm->id, 'mode' => $name]);
            $options[$url->out(false)] = get_string('pluginname', 'scormreport_' . $name);
        }
        $current = (new moodle_url('/mod/scorm/report.php', ['id' => $cm->id, 'mode' => 'timespent']))->out(false);
        $select = new \url_select($options, $current, null, 'selectscormreports');
        $select->set_label(get_string('report', 'scorm'), ['class' => 'visually-hidden']);
        return html_writer::div($OUTPUT->render($select), 'mb-3');
    }
}
