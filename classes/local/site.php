<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace theme_ismos\local;

/**
 * The ISMOS site (ismos.xyz), which the campus links back to.
 *
 * @package   theme_ismos
 * @copyright 2026 ISMOS
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class site {
    /**
     * The home of the ISMOS site in the visitor's own language.
     *
     * @return string
     */
    public static function url(): string {
        return get_string_manager()->get_string('siteurl', 'theme_ismos', null, self::language());
    }

    /**
     * The language the visitor chose. A course can force its own language on its pages, and current_language() returns
     * that one there: someone browsing in Spanish would leave an English course for the English site.
     *
     * @return string
     */
    public static function language(): string {
        global $CFG, $SESSION, $USER;
        foreach ([$SESSION->lang ?? '', $USER->lang ?? '', $CFG->lang ?? ''] as $lang) {
            if ($lang !== '') {
                return $lang;
            }
        }
        return 'en';
    }
}
