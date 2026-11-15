@block @block_growth
Feature: A plant that grows as the student completes activities
  In order to see my progress through a course
  As a student
  I need a plant that grows from a seed to a tree as I complete activities

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Ivy       | Fern     | student1@example.com |
      | teacher1 | Terry     | Oak      | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname | enablecompletion | summary |
      | Course 1 | C1        | 1                |         |
      | Course 2 | C2        | 0                |         |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | teacher1 | C1     | editingteacher |
      | student1 | C2     | student        |
      | teacher1 | C2     | editingteacher |
    And the following "activities" exist:
      | activity | name   | course | completion |
      | page     | Page A | C1     | 1          |
      | page     | Page B | C1     | 1          |
      | page     | Page C | C2     | 0          |
    And the following "blocks" exist:
      | blockname | contextlevel | reference | pagetypepattern | defaultregion |
      | growth    | Course       | C1        | course-view-*   | side-pre      |
      | growth    | Course       | C2        | course-view-*   | side-pre      |

  @javascript
  Scenario: Completing activities grows the plant straight away
    Given I am on the "Course 1" course page logged in as student1
    Then I should see "You've grown: 0 of 2 activities complete" in the "My growth" "block"
    And I should see "Stage: Seed" in the "My growth" "block"
    When I toggle the manual completion state of "Page A"
    Then I should see "You've grown: 1 of 2 activities complete" in the "My growth" "block"
    And I should see "Stage: Sapling" in the "My growth" "block"
    And I should not see "Stage: Seed" in the "My growth" "block"
    When I toggle the manual completion state of "Page B"
    Then I should see "Stage: Full tree in bloom" in the "My growth" "block"
    And I should see "you have completed this course" in the "My growth" "block"
    When I press "Dismiss"
    Then I should not see "you have completed this course" in the "My growth" "block"
    And I reload the page
    And I should see "You've grown: 2 of 2 activities complete" in the "My growth" "block"
    And I should not see "you have completed this course" in the "My growth" "block"
    And I should not see "View class overview" in the "My growth" "block"

  Scenario: Teachers see the class summary and overview, never their own plant
    Given I am on the "Course 1" course page logged in as teacher1
    Then I should see "Seed: 1" in the "My growth" "block"
    And I should not see "You've grown" in the "My growth" "block"
    When I click on "View class overview" "link" in the "My growth" "block"
    Then I should see "Class growth overview"
    And I should see "Ivy Fern"
    And I should see "0 of 2 activities complete"

  Scenario: A course without completion tracking explains itself to teachers and shows students nothing
    Given I am on the "Course 2" course page logged in as teacher1
    Then I should see "no activity completion tracking" in the "My growth" "block"
    And I log out
    And I am on the "Course 2" course page logged in as student1
    And "My growth" "block" should not exist

  @javascript
  Scenario: A teacher switches the course theme to the barnyard
    Given I am on the "Course 1" course page logged in as teacher1
    And I turn editing mode on
    And I configure the "My growth" block
    And I set the field "Theme" to "Barnyard"
    And I press "Save changes"
    And I log out
    When I am on the "Course 1" course page logged in as student1
    Then I should see "Stage: Egg" in the "My growth" "block"
    And I toggle the manual completion state of "Page A"
    And I should see "Stage: Chick" in the "My growth" "block"
