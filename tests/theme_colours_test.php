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

namespace local_epurea11y;

/**
 * Tests of the check of the colours of a theme and of the colours suggested to reach 4.5:1.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_epurea11y\theme_colours
 * @covers     \local_epurea11y\colour
 */
final class theme_colours_test extends \advanced_testcase {
    /**
     * Colours and the colour they must stand out from.
     *
     * @return array[]
     */
    public static function readable_provider(): array {
        return [
            'orange on white' => ['#F98012', '#FFFFFF'],
            'light grey on white' => ['#CCCCCC', '#FFFFFF'],
            'yellow on white' => ['#FFFF00', '#FFFFFF'],
            'dark blue on black' => ['#0F1F4D', '#000000'],
            'grey text on grey' => ['#777777', '#999999'],
            'already readable' => ['#0F47AD', '#FFFFFF'],
        ];
    }

    /**
     * The colour suggested reaches 4.5:1, keeps the hue, and is the colour itself when it is already readable.
     *
     * @dataProvider readable_provider
     * @param string $colour Colour.
     * @param string $against Background.
     */
    public function test_readable(string $colour, string $against): void {
        $suggestion = colour::readable($colour, $against);
        $this->assertGreaterThanOrEqual(4.5, colour::contrast($suggestion, $against));
        if (colour::contrast($colour, $against) >= 4.5) {
            $this->assertSame($colour, $suggestion);
            return;
        }
        // The closest: one step of lightness back toward the colour is no longer enough.
        [$h, $s, $l] = colour::to_hsl($suggestion);
        $back = colour::from_hsl($h, $s, $l + (colour::to_hsl($colour)[2] > $l ? 0.02 : -0.02));
        $this->assertLessThan(4.5, colour::contrast($back, $against));
        if (colour::to_hsl($colour)[1] > 0.2) {
            $this->assertEqualsWithDelta(colour::to_hsl($colour)[0], $h, 3);
        }
    }

    /**
     * The conversions to HSL and back keep the colour.
     */
    public function test_hsl(): void {
        foreach (['#F98012', '#0F47AD', '#000000', '#FFFFFF', '#7F7F7F', '#12AB34'] as $colour) {
            $this->assertSame($colour, colour::from_hsl(...colour::to_hsl($colour)));
        }
    }

    /**
     * What a colour is used for, from its name, and the background of a text.
     */
    public function test_kind_and_pair(): void {
        $this->assertSame(theme_colours::BRAND, theme_colours::kind('brandcolor'));
        $this->assertSame(theme_colours::BRAND, theme_colours::kind('primary'));
        $this->assertSame(theme_colours::TEXT, theme_colours::kind('navbartextcolor'));
        $this->assertSame(theme_colours::TEXT, theme_colours::kind('body-color'));
        $this->assertSame(theme_colours::BACKGROUND, theme_colours::kind('navbarcolor'));
        $this->assertSame(theme_colours::BACKGROUND, theme_colours::kind('body-bg'));
        $this->assertSame(theme_colours::BACKGROUND, theme_colours::kind('footerbgcolor'));
        $this->assertSame('navbarcolor', theme_colours::pair('navbartextcolor', ['brandcolor', 'navbarcolor']));
        $this->assertSame('footerbgcolor', theme_colours::pair('footertextcolor', ['footerbgcolor']));
        $this->assertSame('body-bg', theme_colours::pair('body-color', ['body-bg', 'primary']));
        $this->assertNull(theme_colours::pair('headingcolor', ['brandcolor']));
    }

    /**
     * The colours of the settings of Boost and of its SCSS checked, with a suggestion for those under 4.5:1.
     */
    public function test_check(): void {
        $this->resetAfterTest();
        set_config('brandcolor', '#f98012', 'theme_boost');
        set_config('scsspre', "\$body-bg: #ffffff;\n\$body-color: #999;\n\$primary: #0f47ad;", 'theme_boost');
        set_config('scss', '.x { color: red; }', 'theme_boost');
        $checked = [];
        foreach (theme_colours::check('boost') as $item) {
            $checked[$item['variable'] ?? $item['setting']] = $item;
        }
        $this->assertSame(['brandcolor', 'body-color', 'primary'], array_keys($checked));

        $this->assertSame(theme_colours::BRAND, $checked['brandcolor']['kind']);
        $this->assertFalse($checked['brandcolor']['ok']);
        $this->assertEqualsWithDelta(2.58, $checked['brandcolor']['ratio'], 0.01);
        $this->assertGreaterThanOrEqual(4.5, $checked['brandcolor']['suggestionratio']);

        // The text is read on its background, $body-bg, itself not listed.
        $this->assertSame('body-bg', $checked['body-color']['pair']);
        $this->assertFalse($checked['body-color']['ok']);
        $this->assertTrue($checked['primary']['ok']);
        $this->assertSame('#0F47AD', $checked['primary']['suggestion']);

        $export = theme_colours::export('boost');
        $this->assertSame(2, $export['failing']);
        $this->assertNotEmpty(array_filter($export['themes'], fn($theme) => $theme['name'] === 'boost' && $theme['selected']));

        $fields = theme_colours::fields('boost');
        $this->assertSame([['field' => 's_theme_boost_brandcolor', 'kind' => theme_colours::BRAND, 'pair' => null]], $fields);
    }

    /**
     * A background without a colour of text of its own: the better of the white and the dark text.
     */
    public function test_background(): void {
        $this->resetAfterTest();
        set_config('brandcolor', '', 'theme_boost');
        set_config('scsspre', "\$navbar-bg: #767676;\n\$footer-bg: #f8f9fa;", 'theme_boost');
        $checked = [];
        foreach (theme_colours::check('boost') as $item) {
            $checked[$item['variable']] = $item;
        }
        $this->assertTrue($checked['footer-bg']['ok']);
        $this->assertSame(theme_colours::DARK_TEXT, $checked['footer-bg']['against']);
        $this->assertSame(colour::SURFACE_LIGHT, $checked['navbar-bg']['against']);
        $this->assertTrue($checked['navbar-bg']['ok']);
    }
}
