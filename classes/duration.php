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

/**
 * SCORM durations: 1.2 "HHHH:MM:SS.SS" and 2004 ISO 8601 "P[nY][nM][nD][T[nH][nM][n.nS]]".
 *
 * @package    scormreport_timespent
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class duration {
    /**
     * Seconds in a SCORM duration, or null when the value is not one.
     *
     * @param string $value
     * @return int|null
     */
    public static function to_seconds(string $value): ?int {
        $value = trim($value);
        if (preg_match('/^(\d{1,4}):([0-5]\d):([0-5]\d(?:\.\d{1,2})?)$/', $value, $m)) {
            return (int) round($m[1] * 3600 + $m[2] * 60 + (float) $m[3]);
        }
        $pattern = '/^P(?:(\d+)Y)?(?:(\d+)M)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+(?:\.\d+)?)S)?)?$/i';
        if (preg_match($pattern, $value, $m) && !preg_match('/^PT?$/i', $value) && !preg_match('/T$/i', $value)) {
            $m = array_pad($m, 7, '');
            $seconds = (float) $m[1] * 365 * 86400 + (float) $m[2] * 30 * 86400 + (float) $m[3] * 86400
                + (float) $m[4] * 3600 + (float) $m[5] * 60 + (float) $m[6];
            return (int) round($seconds);
        }
        return null;
    }

    /**
     * Seconds as H:MM:SS, for spreadsheets.
     *
     * @param int $seconds
     * @return string
     */
    public static function hms(int $seconds): string {
        return sprintf('%d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }
}
