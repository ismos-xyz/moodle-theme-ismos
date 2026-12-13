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

namespace theme_ismos;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_ismos\local\site;

/**
 * Tests for the links from the campus to the ISMOS site.
 *
 * @package   theme_ismos
 * @copyright 2026 ISMOS
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(site::class)]
final class site_test extends \advanced_testcase {
    public function test_url_is_the_home_of_the_site(): void {
        $this->assertSame('https://ismos.xyz/en', site::url());
    }

    /**
     * The order: what the visitor picked in this visit, then their account, then the campus default.
     */
    public function test_language_is_the_one_the_visitor_chose(): void {
        global $CFG, $SESSION, $USER;
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $CFG->lang = 'en';
        $USER->lang = '';
        unset($SESSION->lang);
        $this->assertSame('en', site::language());
        $USER->lang = 'pt_br';
        $this->assertSame('pt_br', site::language());
        $SESSION->lang = 'es';
        $this->assertSame('es', site::language());
    }

    /**
     * A course that forces its language changes the page, not the site the visitor goes back to.
     */
    public function test_language_ignores_the_one_a_course_forces(): void {
        global $PAGE, $SESSION;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $course->lang = 'en';
        $SESSION->lang = 'es';
        $PAGE = new \moodle_page();
        $PAGE->set_course($course);
        $this->assertSame('en', current_language());
        $this->assertSame('es', site::language());
    }

    /**
     * Every language of the theme has the links' texts and its own address. The packs are not installed in tests, so
     * read the files.
     *
     * @param string $lang
     * @param string $url
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('language_provider')]
    public function test_every_language_has_its_link(string $lang, string $url): void {
        $string = [];
        include(__DIR__ . "/../lang/$lang/theme_ismos.php");
        $this->assertSame($url, $string['siteurl']);
        foreach (['backtosite', 'campus', 'campushome', 'gotosite'] as $key) {
            $this->assertNotEmpty($string[$key] ?? '', $key);
        }
    }

    /**
     * The languages of the theme and their home on the ISMOS site.
     *
     * @return array
     */
    public static function language_provider(): array {
        return [
            'English' => ['en', 'https://ismos.xyz/en'],
            'Spanish' => ['es', 'https://ismos.xyz/'],
            'Portuguese' => ['pt_br', 'https://ismos.xyz/pt'],
        ];
    }
}
