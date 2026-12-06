@local @local_epurea11y @javascript @accessibility
Feature: The guide « Accessibility of the course », whatever the theme
  In order to make my courses accessible
  As a teacher
  I need a guide that lists what to fix and to confirm in my course, and a check of what I write before I save it

  Background:
    Given the following "courses" exist:
      | fullname | shortname | summary |
      | Hygiene  | HYG       |         |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Tom       | Teacher  | teacher1@example.com |
      | learner1 | Lea       | Learner  | learner1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | HYG    | editingteacher |
      | learner1 | HYG    | student        |

  Scenario: The guide lists what to fix and to confirm, keeps the confirmations, and meets accessibility standards
    Given the following "activities" exist:
      | activity | course | name       | idnumber | content                                           |
      | page     | HYG    | Document 2 | doc2     | <p><img src="https://example.com/gloves.png"></p> |
    And the following "activities" exist:
      | activity | course | name       | idnumber | timelimit |
      | quiz     | HYG    | Final quiz | quiz1    | 1800      |
    When I am on the "Hygiene" course page logged in as teacher1
    And I turn editing mode on
    # What is left, with the score of the course, under the header; the points beside the activity.
    Then I should see "Accessibility: 2 points to fix, 2 to confirm (score "
    And I should see "2 points of accessibility" in the "Document 2" "activity"
    And I click on "2 points of accessibility" "link" in the "Document 2" "activity"
    And I should see "Images without a text alternative: 1."
    And I should see "The name does not say what the activity holds."
    And the "region-main" "region" should meet accessibility standards
    And I confirm the accessibility point "Learners who need more time can get it"
    And I press "Save changes"
    And I should see "The confirmations are saved."
    And I should see "Confirmed by Tom Teacher"
    And I should see "2 points to fix, 1 to confirm"
    And I follow "The reminder to print"
    And I should see "Making my courses accessible"
    And I should see "Back to the accessibility of « Hygiene »"
    And the "region-main" "region" should meet accessibility standards

  Scenario: The guide is in the menu of the course for its teachers, never for its learners
    When I am on the "Hygiene" course page logged in as teacher1
    And I navigate to "Accessibility of the course" in current page administration
    Then I should see "Accessibility of the course" in the "region-main" "region"
    And I log out
    And I am on the "Hygiene" course page logged in as learner1
    And "Accessibility of the course" "link" should not exist

  Scenario: Before saving, the content checker warns of a link alone that says nothing, never of what is right
    Given the following "activities" exist:
      | activity | course | name  | idnumber |
      | page     | HYG    | Rules | rules1   |
    When I am on the "Rules" "page activity editing" page logged in as teacher1
    # A short link clear in its sentence, a decorative image, a table of layout and headers on two rows: all right.
    And I set the field "Page content" to "<p>The programme is <a href=\"https://example.com\">here</a>.</p><p><img src=\"https://example.com/a.png\" alt=\"\"></p><table role=\"presentation\"><tr><td>Layout</td></tr></table><table><thead><tr><th colspan=\"2\">Week</th></tr><tr><th>Day</th><th>Topic</th></tr></thead><tbody><tr><td>Monday</td><td>Gloves</td></tr></tbody></table>"
    And I press "Save and display"
    Then "Before saving: accessibility" "dialogue" should not exist
    And I should see "Monday"
    And I am on the "Rules" "page activity editing" page
    And I set the field "Page content" to "<p><a href=\"https://example.com\">here</a></p>"
    And I wait until "Accessibility: links that say nothing: 1" "text" exists
    And I press "Save and display"
    And "Before saving: accessibility" "dialogue" should exist
    And I should see "whose text does not say where they go" in the "Before saving: accessibility" "dialogue"
    And I click on "Save anyway" "button" in the "Before saving: accessibility" "dialogue"
    And I should see "here" in the "region-main" "region"

  Scenario: Turned off, the guide and the content checker say nothing
    Given the following config values are set as admin:
      | enabled | 0 | local_epurea11y |
    And the following "activities" exist:
      | activity | course | name  | idnumber |
      | page     | HYG    | Rules | rules1   |
    When I am on the "Rules" "page activity editing" page logged in as teacher1
    And I set the field "Page content" to "<p><a href=\"https://example.com\">here</a></p>"
    And I press "Save and display"
    Then "Before saving: accessibility" "dialogue" should not exist
    And I am on the "Hygiene" course page
    And I turn editing mode on
    And I should not see "Accessibility: "

  Scenario: The scores of the courses, the coverage of the referential and the reminder, for the administration
    Given the following "activities" exist:
      | activity | course | name       | idnumber | content                                           |
      | page     | HYG    | Document 2 | doc2     | <p><img src="https://example.com/gloves.png"></p> |
    And I run the scheduled task "\local_epurea11y\task\compute_accessibility_scores"
    When I log in as "admin"
    And I visit "/local/epurea11y/scores.php"
    Then I should see "Hygiene" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards
    And I visit "/local/epurea11y/coverage.php"
    And I should see "Images" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards
