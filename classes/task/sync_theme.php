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

namespace local_epurea11y\task;

/**
 * Every hour, while the theme Épure is installed with the plugin: the confirmations and the scores of the guide not used
 * made the same as those of the guide used ({@see \local_epurea11y\sync}).
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_theme extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_sync', 'local_epurea11y');
    }

    /**
     * Makes the tables the same.
     */
    public function execute() {
        \local_epurea11y\sync::statements();
        $from = \local_epurea11y\sync::run();
        mtrace($from === null ? 'Theme Épure not installed: nothing to do.' : 'Guide of the ' . $from . ' copied.');
    }
}
