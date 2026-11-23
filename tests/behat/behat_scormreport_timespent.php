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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

use Behat\Gherkin\Node\TableNode;

/**
 * Steps for scormreport_timespent.
 *
 * @package    scormreport_timespent
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_scormreport_timespent extends behat_base {
    /**
     * Store tracking values as if the package had sent them (first launchable SCO).
     *
     * @Given /^the following SCORM tracks exist in "(?P<scorm_string>(?:[^"]|\\")*)":$/
     * @param string $scormname
     * @param TableNode $table Columns: user (username), attempt, element, value.
     */
    public function the_following_scorm_tracks_exist(string $scormname, TableNode $table): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/scorm/locallib.php');
        $scormid = $DB->get_field('scorm', 'id', ['name' => $scormname], MUST_EXIST);
        $scoes = array_values(array_filter(scorm_get_scoes($scormid), fn($s) => !empty($s->launch)));
        foreach ($table->getHash() as $row) {
            $userid = $DB->get_field('user', 'id', ['username' => $row['user']], MUST_EXIST);
            scorm_insert_track($userid, $scormid, $scoes[0]->id, (int) $row['attempt'], $row['element'], $row['value']);
        }
    }
}
