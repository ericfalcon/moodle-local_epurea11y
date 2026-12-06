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
 * The contrast of two colours, as the WCAG measure it: what the guide « Accessibility of the course » needs to find the
 * texts of the courses, and of their documents, too pale on their background.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class colour {
    /** @var string Background of a text without one: the white of a page. */
    public const SURFACE_LIGHT = '#FFFFFF';

    /** @var string Text without a colour of its own: a dark ink. */
    public const INK = '#111418';

    /** @var float WCAG AA ratio for normal text. */
    public const AA_TEXT = 4.5;

    /**
     * Normalises a colour to the #RRGGBB form: #RGB, #RRGGBB, with or without the leading hash, in any case.
     *
     * @param string|null $colour The colour to normalise.
     * @return string|null The normalised colour, or null when the value is not a hex colour.
     */
    public static function normalise(?string $colour): ?string {
        if ($colour === null || !preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', trim($colour), $matches)) {
            return null;
        }
        $hex = $matches[1];
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return '#' . strtoupper($hex);
    }

    /**
     * Converts red, green and blue components to a #RRGGBB colour.
     *
     * @param float[] $rgb Three values, clamped to 0..255.
     * @return string
     */
    public static function to_hex(array $rgb): string {
        $hex = '#';
        foreach ($rgb as $value) {
            $hex .= sprintf('%02X', (int) round(max(0, min(255, $value))));
        }
        return $hex;
    }

    /**
     * The colours written in a value: #rgb, #rrggbb and rgb() or rgba().
     *
     * @param string $value Value of a declaration.
     * @return string[] Colours as #RRGGBB.
     */
    public static function colours(string $value): array {
        $colours = [];
        if (
            preg_match_all(
                '~#([0-9a-f]{6}|[0-9a-f]{3})\b|rgba?\(\s*(\d{1,3})[\s,]+(\d{1,3})[\s,]+(\d{1,3})~i',
                $value,
                $found,
                PREG_SET_ORDER
            )
        ) {
            foreach ($found as $match) {
                $colour = !empty($match[1]) ? self::normalise('#' . $match[1])
                    : self::to_hex([(int) $match[2], (int) $match[3], (int) $match[4]]);
                if ($colour) {
                    $colours[] = $colour;
                }
            }
        }
        return $colours;
    }

    /**
     * Converts a #RRGGBB colour to its red, green and blue components.
     *
     * @param string $hex Normalised colour.
     * @return int[] Three integers between 0 and 255.
     */
    public static function to_rgb(string $hex): array {
        $hex = ltrim($hex, '#');
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /**
     * Relative luminance as defined by WCAG.
     *
     * @param string $hex Normalised colour.
     * @return float
     */
    public static function luminance(string $hex): float {
        $weights = [0.2126, 0.7152, 0.0722];
        $luminance = 0.0;
        foreach (self::to_rgb($hex) as $i => $channel) {
            $channel /= 255;
            $channel = $channel <= 0.03928 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
            $luminance += $channel * $weights[$i];
        }
        return $luminance;
    }

    /**
     * WCAG contrast ratio between two colours.
     *
     * @param string $a First colour.
     * @param string $b Second colour.
     * @return float Between 1 and 21.
     */
    public static function contrast(string $a, string $b): float {
        $la = self::luminance($a);
        $lb = self::luminance($b);
        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }
}
