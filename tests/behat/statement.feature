@local @local_epurea11y @javascript @accessibility
Feature: The accessibility statement, filled step by step and published with a mention on every page
  In order to tell how accessible the platform is, whatever its theme
  As an administrator
  I need to fill in the accessibility statement step by step, and to see it published with its mention

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | learner1 | Lea       | Learner  | learner1@example.com |

  Scenario: The statement is filled in step by step and published
    Given I log in as "admin"
    When I visit "/local/epurea11y/statement_edit.php"
    Then I should see "Step 1 of 5: Who publishes the statement"
    And I set the field "Entity" to "Clinique des Tilleuls"
    And I press "Save and continue"
    And I should see "Step 2 of 5: The audit"
    And I set the field "Compliance rate" to "78 %"
    And I press "Save and continue"
    And I should see "Rate of compliance entered at the previous step: 78 %."
    And the "region-main" "region" should meet accessibility standards
    And I set the field "Compliance status" to "partially compliant"
    And I press "Save and continue"
    And I press "Save and continue"
    And I press "Save changes"
    And I should see "The statement is saved and published."
    And I should see "Clinique des Tilleuls is committed"
    And "Print the statement" "button" should exist
    And the "region-main" "region" should meet accessibility standards

  Scenario: Until it is published, the statement says so and no mention is shown
    Given I log in as "learner1"
    When I visit "/local/epurea11y/statement.php"
    Then I should see "Accessibility statement" in the "region-main" "region"
    And "Accessibility: partially compliant" "link" should not exist
    And "Fill in the statement" "link" should not exist

  Scenario: A learner reaches the published statement from the mention of any page
    Given I log in as "admin"
    And I visit "/local/epurea11y/statement_edit.php?step=1"
    And I set the field "Entity" to "Clinique des Tilleuls"
    And I press "Save and continue"
    And I press "Save and continue"
    And I set the field "Compliance status" to "partially compliant"
    And I press "Save and continue"
    And I log out
    When I log in as "learner1"
    And I click on "Accessibility: partially compliant" "link"
    Then I should see "Accessibility statement" in the "region-main" "region"
    And I should see "Clinique des Tilleuls is committed"
    And the "region-main" "region" should meet accessibility standards
