# Theme colours

Text too pale for its background is hard to read for many people. The WCAG (1.4.3) and the RGAA (3.2) ask for a contrast of at least **4.5:1**. The plugin checks the colours chosen for the theme.

## The report

Site administration > Appearance > Themes > **Colours of the theme**.

- The theme of the site, or any other installed theme (list at the top of the page).
- Each colour of the settings of the theme, and those written in its SCSS (`$primary: #…`), with its use, its contrast and a sample.
- Under 4.5:1, the **suggestion**: the closest colour of the same hue that reaches 4.5:1, to copy, with a link to the page of the setting.

Example: the orange of Boost `#F98012` has a contrast of 2.58:1 on white; suggestion `#BB5C05` (4.52:1).

## While choosing the colour

On the settings page of a theme, under each colour, the contrast is shown while you type. Under 4.5:1, a button "Use #…" puts in the suggested colour. Nothing changes until the settings are saved.

## How the use is guessed

A theme does not say what each colour is for: the plugin guesses it from its name.

| Use | Examples | Checked against |
|---|---|---|
| Text | `navbartextcolor`, `$body-color` | the background of the same name if there is one, else white |
| Background | `navbarcolor`, `$footer-bg` | the better of a white or a dark text |
| Brand | `brandcolor`, `$primary` | white (links, and the white text of buttons) |

A theme with unusual names may need a check by hand. Épure is not checked: it computes its own colours to reach 4.5:1.
