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

#[\PHPUnit\Framework\Attributes\CoversClass(\scormreport_timespent\timedata::class)]
/**
 * Tests for time and status per learner and SCO.
 *
 * @package    scormreport_timespent
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \scormreport_timespent\timedata
 */
final class timedata_test extends \advanced_testcase {
    /**
     * A track row as the query returns it.
     *
     * @param int $userid
     * @param int $attempt
     * @param int $scoid
     * @param string $element
     * @param string $value
     * @return \stdClass
     */
    private static function track(int $userid, int $attempt, int $scoid, string $element, string $value): \stdClass {
        return (object) ['userid' => $userid, 'attempt' => $attempt, 'scoid' => $scoid, 'element' => $element, 'value' => $value];
    }

    public function test_time_adds_up_over_attempts_and_status_is_the_last_attempts(): void {
        $data = timedata::from_tracks([
            self::track(7, 1, 3, 'cmi.core.total_time', '00:10:00'),
            self::track(7, 1, 3, 'cmi.core.lesson_status', 'incomplete'),
            self::track(7, 2, 3, 'cmi.core.total_time', '00:05:30'),
            self::track(7, 2, 3, 'cmi.core.lesson_status', 'passed'),
        ]);
        $this->assertSame(930, $data[7][3]->seconds);
        $this->assertSame('passed', $data[7][3]->status);
        $this->assertSame(2, $data[7][3]->attempts);
    }

    public function test_scorm_2004_success_status_wins_over_completion(): void {
        $data = timedata::from_tracks([
            self::track(7, 1, 3, 'cmi.total_time', 'PT20M'),
            self::track(7, 1, 3, 'cmi.completion_status', 'completed'),
            self::track(7, 1, 3, 'cmi.success_status', 'failed'),
            self::track(8, 1, 3, 'cmi.completion_status', 'incomplete'),
            self::track(8, 1, 3, 'cmi.success_status', 'unknown'),
        ]);
        $this->assertSame('failed', $data[7][3]->status);
        $this->assertSame('incomplete', $data[8][3]->status);
    }

    public function test_time_never_reported_is_null_not_zero(): void {
        $data = timedata::from_tracks([
            self::track(7, 1, 3, 'cmi.core.lesson_status', 'completed'),
            self::track(7, 1, 4, 'cmi.core.total_time', 'nonsense'),
        ]);
        $this->assertNull($data[7][3]->seconds);
        $this->assertNull($data[7][4]->seconds);
    }

    public function test_loads_from_the_database(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $scorm = $this->getDataGenerator()->create_module('scorm', ['course' => $course->id]);
        $other = $this->getDataGenerator()->create_module('scorm', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $sco = array_values(array_filter(scorm_get_scoes($scorm->id), fn($s) => !empty($s->launch)))[0];
        $othersco = array_values(array_filter(scorm_get_scoes($other->id), fn($s) => !empty($s->launch)))[0];

        scorm_insert_track($user->id, $scorm->id, $sco->id, 1, 'cmi.core.total_time', '00:12:00');
        scorm_insert_track($user->id, $scorm->id, $sco->id, 1, 'cmi.core.lesson_status', 'completed');
        scorm_insert_track($user->id, $scorm->id, $sco->id, 1, 'cmi.core.score.raw', '80');
        scorm_insert_track($user->id, $other->id, $othersco->id, 1, 'cmi.core.total_time', '05:00:00');

        $data = timedata::load($scorm->id, [$user->id]);
        $this->assertSame(720, $data[$user->id][$sco->id]->seconds);
        $this->assertSame('completed', $data[$user->id][$sco->id]->status);
        $this->assertCount(1, $data[$user->id]);
        $this->assertSame([], timedata::load($scorm->id, []));
    }

    public function test_totals_per_learner(): void {
        $data = timedata::from_tracks([
            self::track(7, 1, 3, 'cmi.core.total_time', '00:10:00'),
            self::track(7, 1, 4, 'cmi.core.total_time', '00:20:00'),
            self::track(7, 1, 5, 'cmi.core.lesson_status', 'incomplete'),
        ]);
        $this->assertSame(1800, timedata::total($data[7]));
        $this->assertNull(timedata::total([]));
    }
}
