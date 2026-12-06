@local @local_epurea11y @local_epurea11y_theme @javascript
Feature: From the guide of the theme Épure to the plugin, without losing anything
  In order to keep the work of the teachers
  As an administrator
  I need the confirmations made in the guide of the theme Épure to be found in the plugin

  Scenario: A confirmation made in the guide of the theme is in the guide of the plugin once the theme guide is off
    Given the following config values are set as admin:
      | theme               | epure |             |
      | courseaccessibility | 1     | theme_epure |
    And the following "courses" exist:
      | fullname | shortname | summary |
      | Hygiene  | HYG       |         |
    And the following "activities" exist:
      | activity | course | name       | idnumber | timelimit |
      | quiz     | HYG    | Final quiz | quiz1    | 1800      |
    And I am on the "Hygiene" course page logged in as admin
    And I navigate to "Accessibility of the course" in current page administration
    And I confirm the accessibility point "Learners who need more time can get it"
    And I press "Save the confirmations"
    And I should see "The confirmations are saved."
    # The guide of the theme off: the plugin takes over, with the confirmation.
    When the following config values are set as admin:
      | courseaccessibility | 0 | theme_epure |
    And I run the scheduled task "\local_epurea11y\task\sync_theme"
    And I am on the "Hygiene" course page
    And I navigate to "Accessibility of the course" in current page administration
    Then I should see "Confirmed by Admin User"
