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

/**
 * Tests for the "Courses" item in the primary navigation.
 *
 * @package   theme_ismos
 * @copyright 2026 ISMOS
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(hook_callbacks::class)]
final class navigation_test extends \advanced_testcase {
    /**
     * Build the primary navigation for a page of the given type, as an admin on the ISMOS theme.
     *
     * @param string $pagetype
     * @param string $url
     * @return \core\navigation\views\primary
     */
    private function primary(string $pagetype, string $url): \core\navigation\views\primary {
        global $PAGE;
        $this->resetAfterTest();
        set_config('enablemyhome', 1); // Moodle 5.3 has Home as an option, which is off in tests.
        $this->setAdminUser();
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url($url);
        $PAGE->set_pagetype($pagetype);
        $PAGE->force_theme('ismos');
        if ($pagetype === 'course-index') {
            // As course/index.php does.
            $PAGE->set_primary_active_tab('home');
        }
        $primary = new \core\navigation\views\primary($PAGE);
        $primary->initialise();
        return $primary;
    }

    public function test_courses_sits_right_after_home(): void {
        $keys = $this->primary('site-index', '/')->get_children_key_list();
        $this->assertSame(['home', hook_callbacks::COURSES_KEY], array_slice($keys, 0, 2));
        $this->assertContains('myhome', $keys);
        $this->assertContains('siteadminnode', $keys);
    }

    public function test_courses_is_the_current_item_on_the_catalogue(): void {
        $primary = $this->primary('course-index', '/course/index.php');
        $this->assertTrue($primary->find(hook_callbacks::COURSES_KEY, null)->isactive);
        $this->assertFalse($primary->find('home', null)->isactive);
    }

    public function test_home_stays_current_on_the_front_page(): void {
        $primary = $this->primary('site-index', '/');
        $this->assertFalse($primary->find(hook_callbacks::COURSES_KEY, null)->isactive);
    }

    /**
     * The menu ends with the way back to the ISMOS site.
     */
    public function test_menu_leads_back_to_the_ismos_site(): void {
        $primary = $this->primary('course-index', '/course/index.php');
        $keys = $primary->get_children_key_list();
        $this->assertSame(hook_callbacks::SITE_KEY, end($keys));
        $node = $primary->find(hook_callbacks::SITE_KEY, null);
        $this->assertSame('Go to ismos.xyz', (string) $node->text);
        $this->assertSame('https://ismos.xyz/en', $node->action()->out(false));
        $this->assertFalse($node->isactive);
    }

    /**
     * Home is called "Campus", for visitors and for logged-in people, and its title says what it is.
     */
    public function test_home_is_called_campus(): void {
        global $PAGE;
        $home = $this->primary('site-index', '/')->find('home', null);
        $this->assertSame('Campus', (string) $home->text);
        $this->assertSame('Campus home', (string) $home->get_title());
        $this->setUser(null);
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/');
        $PAGE->force_theme('ismos');
        $primary = new \core\navigation\views\primary($PAGE);
        $primary->initialise();
        $this->assertSame('Campus', (string) $primary->find('home', null)->text);
        $this->assertNotFalse($primary->find(hook_callbacks::SITE_KEY, null));
    }

    /**
     * Another theme keeps Moodle's own menu.
     */
    public function test_other_themes_keep_the_core_menu(): void {
        global $PAGE;
        $this->resetAfterTest();
        set_config('enablemyhome', 1);
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/');
        $PAGE->force_theme('boost');
        $primary = new \core\navigation\views\primary($PAGE);
        $primary->initialise();
        $this->assertNotContains(hook_callbacks::SITE_KEY, $primary->get_children_key_list());
        $this->assertSame(get_string('home'), (string) $primary->find('home', null)->text);
    }
}
