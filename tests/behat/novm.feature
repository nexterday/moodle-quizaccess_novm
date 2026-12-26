@mod @mod_quiz @quizaccess @quizaccess_novm @javascript
Feature: Refuse quiz attempts from virtual machines
  In order to have attempts made on real computers
  As a teacher
  I need to switch on a check of the device before an attempt

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher  | Tina      | Teacher  |
      | student  | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
      | student | C1     | student        |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | quiz1     | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext    |
      | Test questions   | truefalse | TF1  | Is this a test? |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | TF1      | 1    |

  Scenario: The teacher switches the check on and the student passes it
    # The browsers of test systems draw with software, which only the strict mode refuses.
    Given the following config values are set as admin:
      | strictmode | 0 | quizaccess_novm |
    And I am on the "Quiz 1" "quiz activity editing" page logged in as "teacher"
    And I expand all fieldsets
    And I set the field "Block virtual machines" to "Yes"
    And I press "Save and return to course"
    When I am on the "Quiz 1" "quiz activity editing" page
    And I expand all fieldsets
    Then the field "Block virtual machines" matches value "Yes"
    And I am on the "Quiz 1" "quiz activity" page logged in as "student"
    And I should see "This quiz cannot be attempted from a virtual machine."
    And I press "Attempt quiz"
    And I should see "Device check" in the "Start attempt" "dialogue"
    And I click on "Start attempt" "button" in the "Start attempt" "dialogue"
    And I should see "Is this a test?"

  Scenario: The teacher previews the quiz although strict mode refuses the browser
    Given the following config values are set as admin:
      | strictmode | 1 | quizaccess_novm |
    And I am on the "Quiz 1" "quiz activity editing" page logged in as "teacher"
    And I expand all fieldsets
    And I set the field "Block virtual machines" to "Yes"
    And I press "Save and display"
    When I press "Preview quiz"
    Then I should see "Is this a test?"
