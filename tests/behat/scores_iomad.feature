@local @local_epurea11y @local_epurea11y_iomad @javascript
Feature: The accessibility scores on IOMAD, by company
  In order to follow the accessibility of the courses of my company only
  As a manager of an IOMAD company
  I need to see the scores of the courses of my company, and the administrator those of the whole platform

  Background:
    Given the site runs IOMAD
    And these IOMAD companies exist:
      | name         | shortname |
      | Alpha Clinic | alpha     |
      | Beta Clinic  | beta      |
    And the following "courses" exist:
      | fullname     | shortname |
      | Alpha safety | ASAFE     |
      | Beta safety  | BSAFE     |
    And these IOMAD company courses exist:
      | course | company |
      | ASAFE  | alpha   |
      | BSAFE  | beta    |
    And the following "activities" exist:
      | activity | course | name        | content                                                |
      | page     | ASAFE  | Alpha rules | <p>Rules</p><img src="https://example.com/alpha.png"> |
      | page     | BSAFE  | Beta rules  | <p>Rules</p><img src="https://example.com/beta.png">  |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | boss1    | Alix      | Manager  | boss1@example.com    |
    And these IOMAD company users exist:
      | user  | company | manager |
      | boss1 | alpha   | 1       |
    And the following "roles" exist:
      | shortname    | name          |
      | scoresviewer | Scores viewer |
    And the following "permission overrides" exist:
      | capability                  | permission | role         | contextlevel | reference |
      | local/epurea11y:viewscores  | Allow      | scoresviewer | System       |           |
    And the following "role assigns" exist:
      | user  | role         | contextlevel | reference |
      | boss1 | scoresviewer | System       |           |
    And the accessibility scores of the courses are computed

  Scenario: The administrator sees the courses of every company, with their company
    Given I log in as "admin"
    When I visit "/local/epurea11y/scores.php"
    Then I should see "Alpha safety" in the "region-main" "region"
    And I should see "Beta safety" in the "region-main" "region"
    And I should see "Company" in the "#region-main table" "css_element"
    And I should see "Beta Clinic" in the "#region-main table" "css_element"

  Scenario: A company manager who sees all the companies, as their role gives it, sees the courses of their company
    Given the following "permission overrides" exist:
      | capability                                 | permission | role           | contextlevel | reference |
      | block/iomad_company_admin:company_view_all | Allow      | companymanager | System       |           |
    When I log in as "boss1"
    And I visit "/local/epurea11y/scores.php"
    Then I should see "Alpha safety" in the "region-main" "region"
    And I should not see "Beta safety" in the "region-main" "region"
    And I should not see "Company" in the "#region-main table" "css_element"

  Scenario: A company manager given all the companies on the whole site, by mistake, still sees their company only
    Given the following "permission overrides" exist:
      | capability                                 | permission | role         | contextlevel | reference |
      | block/iomad_company_admin:company_view_all | Allow      | scoresviewer | System       |           |
    When I log in as "boss1"
    And I visit "/local/epurea11y/scores.php"
    Then I should see "Alpha safety" in the "region-main" "region"
    And I should not see "Beta safety" in the "region-main" "region"
    And I should not see "Company" in the "#region-main table" "css_element"
