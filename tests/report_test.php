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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/scorm/locallib.php');
require_once($CFG->dirroot . '/mod/scorm/reportsettings_form.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\scormreport_timespent\report::class)]
/**
 * Tests for the report page.
 *
 * @package    scormreport_timespent
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \scormreport_timespent\report
 */
final class report_test extends \advanced_testcase {
    public function test_table_shows_time_status_and_learners_who_never_started(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $scorm = $this->getDataGenerator()->create_module('scorm', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('scorm', $scorm->id);
        $ana = $this->getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => 'Ana', 'lastname' => 'Lopez']);
        $this->getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => 'Ben', 'lastname' => 'Okafor']);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher', ['firstname' => 'Tess']);
        $sco = array_values(array_filter(scorm_get_scoes($scorm->id), fn($s) => !empty($s->launch)))[0];
        scorm_insert_track($ana->id, $scorm->id, $sco->id, 1, 'cmi.core.total_time', '01:05:00');
        scorm_insert_track($ana->id, $scorm->id, $sco->id, 1, 'cmi.core.lesson_status', 'completed');

        $PAGE->set_url(new \moodle_url('/mod/scorm/report.php', ['id' => $cm->id, 'mode' => 'timespent']));
        $PAGE->set_cm($cm);
        ob_start();
        (new report())->display($scorm, $cm, $course, '');
        $html = ob_get_clean();

        $this->assertStringContainsString('Ana Lopez', $html);
        $this->assertStringContainsString('Ben Okafor', $html);
        $this->assertStringNotContainsString('Tess', $html);
        $this->assertStringContainsString(format_time(3900), $html);
        $this->assertStringContainsString(get_string('completed', 'scorm'), $html);
        $this->assertStringContainsString(get_string('notattempted', 'scormreport_timespent'), $html);
    }

    public function test_download_rows_have_seconds_and_hms(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $scorm = $this->getDataGenerator()->create_module('scorm', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('scorm', $scorm->id);
        $ana = $this->getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => 'Ana', 'lastname' => 'Lopez']);
        $sco = array_values(array_filter(scorm_get_scoes($scorm->id), fn($s) => !empty($s->launch)))[0];
        scorm_insert_track($ana->id, $scorm->id, $sco->id, 1, 'cmi.core.total_time', '00:02:05');

        [$headers, $rows] = (new report())->download_data($scorm, $cm, 0);
        $this->assertSame(get_string('fullnameuser'), $headers[0]);
        $this->assertSame('Ana Lopez', $rows[0][0]);
        $this->assertContains(125, $rows[0]);
        $this->assertContains('0:02:05', $rows[0]);
    }
}
