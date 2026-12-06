@local @local_epurea11y @javascript @accessibility
Feature: The colours chosen for the theme, checked against a contrast of 4.5:1, with a suggestion for each
  In order to keep the texts of the platform readable for all
  As an administrator
  I need to know which colours of the theme are under 4.5:1, and the closest colour that reaches it

  Background:
    Given the following config values are set as admin:
      | brandcolor | #f98012 | theme_boost |

  Scenario: The report lists the colours of the theme with their contrast and a suggestion
    Given I log in as "admin"
    When I visit "/local/epurea11y/theme_colours.php?theme=boost"
    Then I should see "Colours under a contrast of 4.5:1: 1."
    And I should see "#F98012" in the "brandcolor" "table_row"
    And I should see "2.58:1, under 4.5:1" in the "brandcolor" "table_row"
    And "Copy" "button" in the "brandcolor" "table_row" should exist
    And "Settings of the theme" "link" in the "brandcolor" "table_row" should exist
    And the "region-main" "region" should meet accessibility standards

  Scenario: The contrast of a colour is told as it is chosen in the settings of the theme, with a button to use the suggestion
    Given I log in as "admin"
    When I visit "/admin/settings.php?section=themesettingboost"
    Then I should see "Contrast 2.58:1, under 4.5:1."
    And I click on "Use" "button" in the "#admin-brandcolor" "css_element"
    And I should see "enough (4.5:1 at least)" in the "#admin-brandcolor" "css_element"
