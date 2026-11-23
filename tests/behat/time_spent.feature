@mod @mod_scorm @scormreport @scormreport_timespent
Feature: See how long each learner spent in a SCORM package
  In order to know who really worked through the material
  As a teacher
  I need the time each learner spent, with their status

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | One      |
      | ana      | Ana       | Lopez    |
      | ben      | Ben       | Okafor   |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | ana      | C1     | student        |
      | ben      | C1     | student        |
    And the following "activities" exist:
      | activity | course | name     | packagefilepath                               |
      | scorm    | C1     | Safety 1 | mod/scorm/tests/packages/singlescobasic.zip   |
    And the following SCORM tracks exist in "Safety 1":
      | user | attempt | element               | value      |
      | ana  | 1       | cmi.core.total_time   | 00:40:00   |
      | ana  | 1       | cmi.core.lesson_status | incomplete |
      | ana  | 2       | cmi.core.total_time   | 00:25:00   |
      | ana  | 2       | cmi.core.lesson_status | passed     |

  Scenario: Teacher opens the report from the course reports
    Given I am on the "Course 1" "course" page logged in as "teacher1"
    And I navigate to "Reports" in current page administration
    And I follow "SCORM time spent"
    When I click on "Safety 1" "link" in the "region-main" "region"
    Then I should see "1 hour 5 mins" in the "Ana Lopez" "table_row"
    And I should see "Passed" in the "Ana Lopez" "table_row"
    And I should see "Not started" in the "Ben Okafor" "table_row"
    And I should not see "Teacher One" in the "scormreport-timespent" "table"
    And I should see "Average of learners who reported time: 1 hour 5 mins"

  Scenario: Learners do not get the course link
    Given I am on the "Course 1" "course" page logged in as "ana"
    Then I should not see "SCORM time spent"

  @javascript @accessibility
  Scenario: The report page is accessible and lists every report
    Given I am on the "Course 1" "course" page logged in as "teacher1"
    And I navigate to "Reports" in current page administration
    And I follow "SCORM time spent"
    When I click on "Safety 1" "link" in the "region-main" "region"
    Then I should see "1 hour 5 mins" in the "Ana Lopez" "table_row"
    And the "Report" select box should contain "Basic report"
    And the "Report" select box should contain "Time spent"
    And the page should meet accessibility standards
