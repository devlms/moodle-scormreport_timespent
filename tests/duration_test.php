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

#[\PHPUnit\Framework\Attributes\CoversClass(\scormreport_timespent\duration::class)]
/**
 * Tests for SCORM time parsing.
 *
 * @package    scormreport_timespent
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \scormreport_timespent\duration
 */
final class duration_test extends \basic_testcase {
    /**
     * Values packages send.
     *
     * @return array
     */
    public static function value_provider(): array {
        return [
            'scorm 1.2' => ['01:02:03', 3723],
            'scorm 1.2 hundredths round' => ['0000:00:10.56', 11],
            'scorm 1.2 long hours' => ['1250:00:00', 4500000],
            'scorm 2004 full' => ['PT1H2M3S', 3723],
            'scorm 2004 decimals' => ['PT0H0M42.75S', 43],
            'scorm 2004 minutes only' => ['PT15M', 900],
            'scorm 2004 days' => ['P1DT2H', 93600],
            'scorm 2004 zero' => ['PT0S', 0],
            'scorm 2004 lowercase' => ['pt5m', 300],
            'empty' => ['', null],
            'bare P' => ['P', null],
            'garbage' => ['ten minutes', null],
            'scorm 1.2 bad minutes' => ['00:75:00', null],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('value_provider')]
    /**
     * Each value gives the expected seconds, or null when it is not a SCORM duration.
     *
     * @dataProvider value_provider
     * @param string $value
     * @param int|null $seconds
     */
    public function test_to_seconds(string $value, ?int $seconds): void {
        $this->assertSame($seconds, duration::to_seconds($value));
    }

    public function test_format_for_download(): void {
        $this->assertSame('1:02:03', duration::hms(3723));
        $this->assertSame('0:00:00', duration::hms(0));
        $this->assertSame('100:00:05', duration::hms(360005));
    }
}
