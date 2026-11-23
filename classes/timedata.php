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
 * Time and status per learner and SCO, from SCORM tracking data.
 *
 * @package    scormreport_timespent
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class timedata {
    /** @var string[] Elements holding the time of an attempt. */
    public const TIME_ELEMENTS = ['cmi.core.total_time', 'cmi.total_time'];
    /** @var string[] Elements holding the status of an attempt. */
    public const STATUS_ELEMENTS = ['cmi.core.lesson_status', 'cmi.completion_status', 'cmi.success_status'];

    /**
     * Load time and status for some learners of one SCORM activity.
     *
     * @param int $scormid
     * @param int[] $userids
     * @return array [userid][scoid] => {seconds: ?int, status: string, attempts: int}
     */
    public static function load(int $scormid, array $userids): array {
        global $DB;
        if (!$userids) {
            return [];
        }
        $data = [];
        foreach (array_chunk($userids, 1000) as $chunk) {
            [$usql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'u');
            [$esql, $eparams] = $DB->get_in_or_equal(
                array_merge(self::TIME_ELEMENTS, self::STATUS_ELEMENTS),
                SQL_PARAMS_NAMED,
                'e'
            );
            $sql = "SELECT v.id, a.userid, a.attempt, v.scoid, e.element, v.value
                      FROM {scorm_attempt} a
                      JOIN {scorm_scoes_value} v ON v.attemptid = a.id
                      JOIN {scorm_element} e ON e.id = v.elementid
                     WHERE a.scormid = :scormid AND a.userid $usql AND e.element $esql";
            $rs = $DB->get_recordset_sql($sql, ['scormid' => $scormid] + $params + $eparams);
            $data += self::from_tracks($rs);
            $rs->close();
        }
        return $data;
    }

    /**
     * Fold track rows into time and status per learner and SCO.
     *
     * Time adds up the total time of every attempt; the status is the last attempt's.
     *
     * @param iterable $tracks Rows with userid, attempt, scoid, element, value.
     * @return array [userid][scoid] => {seconds: ?int, status: string, attempts: int}
     */
    public static function from_tracks(iterable $tracks): array {
        $byattempt = [];
        foreach ($tracks as $t) {
            $byattempt[$t->userid][$t->scoid][(int) $t->attempt][$t->element] = (string) $t->value;
        }
        $data = [];
        foreach ($byattempt as $userid => $scoes) {
            foreach ($scoes as $scoid => $attempts) {
                ksort($attempts);
                $seconds = null;
                foreach ($attempts as $elements) {
                    foreach (self::TIME_ELEMENTS as $element) {
                        if (isset($elements[$element]) && ($s = duration::to_seconds($elements[$element])) !== null) {
                            $seconds = ($seconds ?? 0) + $s;
                        }
                    }
                }
                $data[$userid][$scoid] = (object) [
                    'seconds' => $seconds,
                    'status' => self::status(end($attempts)),
                    'attempts' => count($attempts),
                ];
            }
        }
        return $data;
    }

    /**
     * Total seconds of a learner over all SCOs, null when nothing was reported.
     *
     * @param array $scoes [scoid] => {seconds}
     * @return int|null
     */
    public static function total(array $scoes): ?int {
        $total = null;
        foreach ($scoes as $sco) {
            if ($sco->seconds !== null) {
                $total = ($total ?? 0) + $sco->seconds;
            }
        }
        return $total;
    }

    /**
     * One status word for an attempt: SCORM 2004 passed or failed first, then completion, then SCORM 1.2 status.
     *
     * @param array $elements [element => value]
     * @return string
     */
    private static function status(array $elements): string {
        $success = $elements['cmi.success_status'] ?? '';
        if ($success === 'passed' || $success === 'failed') {
            return $success;
        }
        $status = $elements['cmi.completion_status'] ?? ($elements['cmi.core.lesson_status'] ?? '');
        return $status === 'unknown' ? '' : $status;
    }
}
