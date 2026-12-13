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

use PHPUnit\Framework\Attributes\CoversMethod;

/**
 * Tests for the ISMOS renderer: favicon, mark URLs, icon map and the navbar and footer templates.
 *
 * @package   theme_ismos
 * @copyright 2026 ISMOS
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversMethod(\theme_ismos\output\core_renderer::class, 'favicon')]
#[CoversMethod(\theme_ismos\output\core_renderer::class, 'get_ismos_mark_url')]
#[CoversMethod(\theme_ismos\output\core_renderer::class, 'standard_head_html')]
#[CoversMethod(\theme_ismos\output\icon_system_fontawesome::class, 'get_icon_name_map')]
#[CoversMethod(\theme_ismos\output\core_renderer::class, 'ismos_darkmode_toggle')]
final class core_renderer_test extends \advanced_testcase {
    /**
     * Switch to the theme and return its core renderer.
     *
     * @return \theme_ismos\output\core_renderer
     */
    private function ismos_renderer(): \theme_ismos\output\core_renderer {
        global $PAGE, $SITE;
        $this->resetAfterTest();
        $PAGE->set_course($SITE);
        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());
        $PAGE->force_theme('ismos');
        return $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
    }

    /**
     * The dashboard welcome line loses core's emoji and exclamation mark.
     */
    public function test_welcome_message_has_no_emoji_or_exclamation(): void {
        $renderer = $this->ismos_renderer();
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Sofia']);
        $this->setUser($user);

        $first = new \lang_string('welcometosite', 'core', (object) ['firstname' => 'Sofia']);
        $this->assertSame('Welcome, Sofia.', $renderer->ismos_welcome_message($first));
        $back = new \lang_string('welcomeback', 'core', (object) ['firstname' => 'Sofia']);
        $this->assertSame('Welcome back, Sofia.', $renderer->ismos_welcome_message($back));

        // The Spanish pack is not installed in tests, so read the file.
        $string = [];
        include(__DIR__ . '/../lang/es/theme_ismos.php');
        $this->assertSame('Hola de nuevo, {$a}.', $string['welcomeback']);
        $this->assertSame('Te damos la bienvenida, {$a}.', $string['welcome']);
    }

    /**
     * The welcome line is escaped when rendered through core/full_header, on both first visit and return.
     */
    public function test_welcome_message_is_escaped_in_full_header(): void {
        $renderer = $this->ismos_renderer();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        // Core takes the name from $USER, as the renderer does.
        $GLOBALS['USER']->firstname = '<b>x</b>';

        foreach (['welcometosite' => 'Welcome, ', 'welcomeback' => 'Welcome back, '] as $key => $prefix) {
            $context = (object) [
                'welcomemessage' => new \lang_string($key, 'core', (object) ['firstname' => '<b>x</b>']),
                'hasnavbar' => false,
            ];
            $html = $renderer->render_from_template('core/full_header', $context);
            $this->assertStringContainsString($prefix . '&lt;b&gt;x&lt;/b&gt;.', $html);
            $this->assertStringNotContainsString('<b>x</b>', $html);
        }
    }

    /**
     * The favicon is the theme's own SVG.
     */
    public function test_favicon_comes_from_theme(): void {
        $out = $this->ismos_renderer();
        $url = $out->favicon()->out(false);
        $this->assertStringContainsString('/theme/ismos/', $url);
        $this->assertStringEndsWith('favicon.svg', $url);
    }

    /**
     * Paper and ink variants are different files.
     */
    public function test_mark_url_variants(): void {
        $out = $this->ismos_renderer();
        $paper = $out->get_ismos_mark_url()->out(false);
        $ink = $out->get_ismos_mark_url('ink')->out(false);
        $this->assertNotEquals($paper, $ink);
        $this->assertStringEndsWith('ismos-mark-paper.svg', $paper);
        $this->assertStringEndsWith('ismos-mark-ink.svg', $ink);
        $this->assertStringEndsWith('ismos-mark-paper.svg', $out->get_ismos_mark_url('bogus')->out(false));
    }

    /**
     * The head carries the apple touch icon.
     */
    public function test_head_has_touch_icon(): void {
        $out = $this->ismos_renderer();
        $html = $out->standard_head_html();
        $this->assertStringContainsString('rel="apple-touch-icon"', $html);
        $this->assertStringContainsString('/theme/ismos/pix/apple-touch-icon.png', $html);
    }

    /**
     * The bundled image files exist.
     */
    public function test_pix_files_exist(): void {
        global $CFG;
        foreach (
            ['ismos-mark-paper.svg', 'ismos-mark-ink.svg', 'favicon.svg', 'favicon.ico', 'apple-touch-icon.png',
                'email-logo.png'] as $file
        ) {
            $this->assertFileExists("$CFG->dirroot/theme/ismos/pix/$file");
        }
    }

    /**
     * No icon of the theme maps to a banned Font Awesome glyph.
     */
    public function test_banned_icons_are_remapped(): void {
        $out = $this->ismos_renderer();
        $system = \core\output\icon_system::instance(\theme_ismos\output\icon_system_fontawesome::class);
        $map = $system->get_icon_name_map();
        $this->assertNotEmpty($map);
        $banned = ['graduation-cap', 'trophy', 'medal', 'crown', 'star', 'rocket', 'award'];
        foreach ($map as $key => $value) {
            foreach ($banned as $name) {
                $this->assertDoesNotMatchRegularExpression(
                    '/(?<![\w-])fa-' . $name . '(?![\w-])/',
                    $value,
                    "$key maps to banned icon $name"
                );
            }
        }
        $this->assertStringContainsString('fa-book', $map['core:i/course']);
        $this->assertStringNotContainsString('fa-star', $map['mod_forum:t/star']);
        $this->assertStringContainsString('fa-bookmark', $map['mod_forum:t/star']);
        $this->assertStringContainsString('fa-circle-dot', $map['core:i/badge']);
        $this->assertStringContainsString('fa-regular fa-bookmark', $map['core:i/star-o']);
        $this->assertEquals('\theme_ismos\output\icon_system_fontawesome', $out->get_page()->theme->get_icon_system());
    }

    /**
     * Guests and logged in people get the right toggle state; the logged out navbar has a language menu slot.
     */
    public function test_darkmode_toggle_context(): void {
        $out = $this->ismos_renderer();
        $html = $out->ismos_darkmode_toggle();
        $this->assertStringContainsString('aria-checked="false"', $html);
        $this->assertStringContainsString('data-persist="0"', $html);
        $this->assertStringContainsString('role="switch"', $html);
        $this->assertStringContainsString('aria-label="Dark mode"', $html);
        $this->assertStringContainsString('title="Dark mode"', $html);
        $this->assertMatchesRegularExpression('/<svg class="ismos-darkmode-icon ismos-darkmode-icon-moon" aria-hidden="true"/', $html);
        $this->assertMatchesRegularExpression('/<svg class="ismos-darkmode-icon ismos-darkmode-icon-sun" aria-hidden="true"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<\/svg>\s*Dark mode\s*<\/button>/', $html);

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        set_user_preference('darkmode-on', 1, $user);
        $html = $out->ismos_darkmode_toggle();
        $this->assertStringContainsString('aria-checked="true"', $html);
        $this->assertStringContainsString('data-persist="1"', $html);
    }

    /**
     * The footer keeps the required Moodle output and has no copyright or social links.
     */
    public function test_footer_template(): void {
        $out = $this->ismos_renderer();
        $html = $out->render_from_template('theme_boost/footer', ['output' => $out]);
        $this->assertStringContainsString('ISMOS.XYZ', $html);
        $this->assertStringContainsString('ismos-mark-paper.svg', $html);
        $this->assertStringContainsString('id="page-footer"', $html);
        $this->assertStringNotContainsString('©', $html);
    }

    /**
     * The navbar has the wordmark with an accessible name, the hidden mark and the toggle.
     */
    public function test_navbar_template(): void {
        global $CFG;
        $out = $this->ismos_renderer();
        $html = $out->render_from_template('theme_boost/navbar', [
            'output' => $out,
            'config' => (object) ['homeurl' => $CFG->wwwroot],
            'sitename' => 'ISMOS',
            'langmenu' => ['title' => 'English', 'items' => []],
        ]);
        $this->assertStringContainsString('ismos-wordmark-text">ISMOS<', $html);
        $this->assertStringContainsString('alt="" aria-hidden="true"', $html);
        // The wordmark leads to the ISMOS site and "Campus" to the campus home, both in this tab.
        $this->assertMatchesRegularExpression(
            '~<a href="https://ismos\.xyz/en" class="ismos-wordmark-site[^>]*title="Go to ismos\.xyz"~',
            $html
        );
        $this->assertMatchesRegularExpression(
            '~<a href="' . preg_quote($CFG->wwwroot, '~') . '" class="ismos-wordmark-campus[^>]*>Campus</a>~',
            $html
        );
        $this->assertStringNotContainsString('target="_blank"', $html);
        $this->assertStringContainsString('ismos-mark-paper.svg', $html);
        $this->assertStringContainsString('ismos-mark-ink.svg', $html);
        // No stray template text (a broken Mustache comment leaks its example context into the bar).
        $this->assertStringNotContainsString('}}', $html);
        $this->assertStringNotContainsString('] }', $html);
        $this->assertDoesNotMatchRegularExpression('/\]\s*\}/', $html);
        $this->assertStringContainsString('data-action="theme_ismos/toggle-darkmode"', $html);
    }

    /**
     * The login form has no first-time instructions; one "New here?" line links to the signup page.
     */
    public function test_loginform_signup_line(): void {
        $out = $this->ismos_renderer();
        $context = [
            'cansignup' => true,
            'showloginform' => true,
            'signupurl' => 'https://example.com/login/signup.php',
            'hasinstructions' => true,
            'instructions' => 'FIRSTTIME-INSTRUCTIONS',
            'hasidentityproviders' => false,
            'loginurl' => 'https://example.com/login/index.php',
        ];
        $html = $out->render_from_template('core/loginform', $context);
        $this->assertStringContainsString('New here?', $html);
        // The line sits directly under the heading, before any field.
        $this->assertLessThan(strpos($html, 'New here?'), strpos($html, '</h1>'));
        $this->assertLessThan(strpos($html, 'id="loginbtn"'), strpos($html, 'New here?'));
        $this->assertStringContainsString('href="https://example.com/login/signup.php">Create a free account</a>', $html);
        $this->assertStringNotContainsString('FIRSTTIME-INSTRUCTIONS', $html);
        $this->assertStringNotContainsString('login-instructions', $html);

        $context['cansignup'] = false;
        $html = $out->render_from_template('core/loginform', $context);
        $this->assertStringNotContainsString('New here?', $html);
    }

    /**
     * The signup page's head, drawn by the login layout above the form: heading, "Already have an account? Log
     * in", the sign-in buttons (GitHub, Nostr, Google), and the "or with your email" divider.
     */
    public function test_signup_layout_head(): void {
        global $CFG, $PAGE;
        $out = $this->ismos_renderer();
        $html = $out->render_from_template('theme_ismos/login', [
            'output' => $out,
            'issignup' => true,
            'loginurl' => $CFG->wwwroot . '/login/index.php',
            'hasidentityproviders' => true,
            'identityproviders' => \theme_ismos\local\identity_providers::ordered([
                ['name' => 'Google', 'url' => 'https://example.com/google'],
                ['name' => 'GitHub', 'url' => 'https://example.com/github'],
            ], ['name' => 'Nostr', 'url' => $CFG->wwwroot . '/login/index.php', 'iconurl' => 'https://example.com/nostr.svg']),
        ]);
        $this->assertStringContainsString('Create your account', $html);
        $this->assertStringContainsString('Already have an account?', $html);
        $this->assertStringContainsString($CFG->wwwroot . '/login/index.php">Log in</a>', $html);
        // One button per row: GitHub, then Nostr (a link to the login page here), then Google.
        $this->assertLessThan(strpos($html, 'Continue with Nostr'), strpos($html, 'Continue with GitHub'));
        $this->assertLessThan(strpos($html, 'Continue with Google'), strpos($html, 'Continue with Nostr'));
        $this->assertStringNotContainsString('ismos-nostr-slot', $html);
        $this->assertStringNotContainsString('visually-hidden">Continue with', $html);
        // The light/dark switch is on these pages too.
        $this->assertStringContainsString('data-action="theme_ismos/toggle-darkmode"', $html);
        $this->assertStringContainsString("localStorage.getItem('ismos-mode')", $html);
        $this->assertStringContainsString('or with your email', $html);
        $this->assertLessThan(strpos($html, 'or with your email'), strpos($html, 'Already have an account?'));

        // The signup form template itself is only the form now.
        $form = $out->render_from_template('core/signup_form_layout', ['formhtml' => '<form></form>']);
        $this->assertStringNotContainsString('<h1', $form);
        $this->assertStringContainsString('<form></form>', $form);
    }

    /**
     * Sign-in buttons have a fixed order: GitHub, Nostr, Google, then the rest. All say "Continue with …".
     */
    public function test_identity_providers_have_a_fixed_order(): void {
        $this->ismos_renderer();
        $ordered = \theme_ismos\local\identity_providers::ordered([
            ['name' => 'Moodle.net', 'url' => '#m'],
            ['name' => 'Google', 'url' => '#g'],
            ['name' => 'Github Libreria', 'url' => '#gh'],
        ], ['name' => 'Nostr', 'slot' => true]);
        $this->assertSame(['Github Libreria', 'Nostr', 'Google', 'Moodle.net'], array_column($ordered, 'name'));
        $this->assertSame([false, true, false, false], array_column($ordered, 'slot'));
        $this->assertSame('Continue with Github Libreria', $ordered[0]['label']);
        $this->assertSame('Continue with Google', $ordered[2]['label']);
        // Without Nostr there is no slot.
        $this->assertSame(['GitHub', 'Google'], array_column(\theme_ismos\local\identity_providers::ordered([
            ['name' => 'Google', 'url' => '#g'],
            ['name' => 'GitHub', 'url' => '#gh'],
        ]), 'name'));
        $this->assertSame([], \theme_ismos\local\identity_providers::ordered([]));
    }

    /**
     * On the login page the Nostr slot (where auth_nostr's button is moved to) is between GitHub and Google, and
     * carries the "Continue with Nostr" label the button gets when it is moved.
     */
    public function test_loginform_nostr_slot_is_between_github_and_google(): void {
        $out = $this->ismos_renderer();
        $html = $out->render_from_template('core/loginform', [
            'identityproviders' => \theme_ismos\local\identity_providers::ordered([
                ['name' => 'Google', 'url' => '#g'],
                ['name' => 'GitHub', 'url' => '#gh'],
            ], ['name' => 'Nostr', 'slot' => true]),
        ]);
        $this->assertLessThan(strpos($html, 'ismos-nostr-slot'), strpos($html, 'Continue with GitHub'));
        $this->assertLessThan(strpos($html, 'Continue with Google'), strpos($html, 'ismos-nostr-slot'));
        $this->assertStringContainsString('data-region="ismos-nostr-slot" data-label="Continue with Nostr"', $html);
    }

    /**
     * The footer mark has a URL, also where the output is not the theme renderer (maintenance).
     */
    public function test_footer_mark_has_a_url_on_the_maintenance_layout(): void {
        global $CFG, $PAGE;
        $out = $this->ismos_renderer();
        $html = $out->render_from_template('theme_boost/footer', [
            'output' => new \core_renderer($PAGE, RENDERER_TARGET_GENERAL),
            'footermark' => $CFG->wwwroot . '/theme/ismos/pix/ismos-mark-paper.svg',
        ]);
        $this->assertStringContainsString('src="' . $CFG->wwwroot . '/theme/ismos/pix/ismos-mark-paper.svg"', $html);
        $this->assertDoesNotMatchRegularExpression('/<img[^>]*\ssrc=""/', $html);
    }

    /**
     * The neutral maintenance page names no brand and loads nothing from the site, but keeps core's content token.
     */
    public function test_neutral_maintenance_page_names_no_brand(): void {
        $out = $this->ismos_renderer();
        $html = $out->render_from_template('theme_ismos/maintenance_neutral', [
            'output' => $out,
            'title' => get_string('maintenanceneutraltitle', 'theme_ismos'),
            'label' => get_string('maintenancelabel', 'theme_ismos'),
            'heading' => get_string('maintenanceheading', 'theme_ismos'),
            'message' => get_string('maintenanceneutralmessage', 'theme_ismos'),
        ]);
        $this->assertStringContainsString('<title>Site under maintenance</title>', $html);
        $this->assertStringContainsString('We are making improvements to the site.', $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html);
        $this->assertStringNotContainsStringIgnoringCase('ismos', $html);
        $this->assertDoesNotMatchRegularExpression('/<(img|svg|script|link)\b/i', $html);
    }

    /**
     * The maintenance page has the label, the heading, the message and the questions line.
     */
    public function test_maintenance_message_page(): void {
        global $CFG;
        $out = $this->ismos_renderer();
        $context = [
            'output' => $out,
            'markink' => $CFG->wwwroot . '/theme/ismos/pix/ismos-mark-ink.svg',
            'markpaper' => $CFG->wwwroot . '/theme/ismos/pix/ismos-mark-paper.svg',
            'footermark' => $CFG->wwwroot . '/theme/ismos/pix/ismos-mark-paper.svg',
            'homeurl' => $CFG->wwwroot . '/',
            'wordmark' => 'ISMOS',
            'ismaintenance' => true,
            'label' => get_string('maintenancelabel', 'theme_ismos'),
            'heading' => get_string('maintenanceheading', 'theme_ismos'),
        ];
        $html = $out->render_from_template('theme_ismos/maintenance', $context + [
            'message' => '<p>Back at noon.</p>',
            'questions' => 'Questions? Write to <a href="mailto:a@b.c">a@b.c</a>',
        ]);
        $this->assertStringContainsString('ismos-maintenance__label">Maintenance<', $html);
        $this->assertStringContainsString('class="ismos-maintenance__heading">We', $html);
        $this->assertStringContainsString('Back at noon.', $html);
        $this->assertStringContainsString('ismos-maintenance__questions', $html);
        $this->assertDoesNotMatchRegularExpression('/<img[^>]*\ssrc=""/', $html);

        // Without a message or a support address, neither block is printed.
        $html = $out->render_from_template('theme_ismos/maintenance', $context);
        $this->assertStringNotContainsString('ismos-maintenance__message', $html);
        $this->assertStringNotContainsString('ismos-maintenance__questions', $html);
    }

    /**
     * The Spanish "create an account" wording is the same on the hero and in the login line; the maintenance strings exist.
     */
    public function test_spanish_strings(): void {
        $string = [];
        include(__DIR__ . '/../lang/es/theme_ismos.php');
        $this->assertSame('Crea una cuenta', $string['herosignup']);
        $this->assertSame($string['createaccountlink'], $string['herosignup']);
        foreach (['maintenancelabel', 'maintenanceheading', 'maintenancequestions'] as $key) {
            $this->assertArrayHasKey($key, $string);
        }
        $this->assertStringContainsString('{$a}', $string['maintenancequestions']);
    }

    /**
     * The maintenance layout shows the mark through direct static URLs and the message area.
     */
    public function test_maintenance_template(): void {
        global $CFG;
        $out = $this->ismos_renderer();
        $html = $out->render_from_template('theme_ismos/maintenance', [
            'output' => $out,
            'markink' => $CFG->wwwroot . '/theme/ismos/pix/ismos-mark-ink.svg',
            'markpaper' => $CFG->wwwroot . '/theme/ismos/pix/ismos-mark-paper.svg',
            'homeurl' => $CFG->wwwroot . '/',
            'wordmark' => 'ISMOS',
        ]);
        $this->assertStringContainsString('ismos-maintenance__bar', $html);
        $this->assertStringContainsString($CFG->wwwroot . '/theme/ismos/pix/ismos-mark-ink.svg', $html);
        $this->assertStringContainsString('ismos-wordmark-text">ISMOS<', $html);
        $this->assertStringNotContainsString('image.php', $html);
    }

    /**
     * The overview course card keeps the regions and data attributes the block's JS needs and has no pattern.
     */
    public function test_course_card_and_progress_templates(): void {
        $out = $this->ismos_renderer();
        $html = $out->render_from_template('core_course/coursecard', [
            'id' => 7,
            'uniqid' => 'u1',
            'viewurl' => 'https://example.com/course/view.php?id=7',
            'courseimage' => 'https://example.com/pluginfile.php/1/course/overviewfiles/a.jpg',
            'fullname' => 'Bitcoin 101',
            'visible' => true,
            'isfavourite' => false,
        ]);
        $this->assertStringContainsString('data-region="course-content"', $html);
        $this->assertStringContainsString('data-course-id="7"', $html);
        $this->assertStringContainsString('data-region="is-favourite"', $html);
        // The same card as the catalogue: a 16:9 frame with the mark behind the picture, then the body. No short bar.
        $this->assertStringContainsString('class="card course-card ismos-ccard"', $html);
        $this->assertStringContainsString('class="ismos-ccard__image" aria-hidden="true"', $html);
        $this->assertStringContainsString('class="ismos-ccard__mark"', $html);
        $this->assertStringContainsString('class="ismos-ccard__photo" style=\'background-image: url("https://example.com/pluginfile.php/1/course/overviewfiles/a.jpg");\'', $html);
        $this->assertStringNotContainsString('ismos-course-card__bar', $html);
        $this->assertStringNotContainsString('card-img-top', $html);
        // A visible course has no "hidden from students" label; a hidden one gets the hairline chip, not the teal badge.
        $this->assertStringNotContainsString('ismos-ccard__hidden', $html);
        $hidden = $out->render_from_template('core_course/coursecard', [
            'id' => 8, 'uniqid' => 'u2', 'viewurl' => '#', 'courseimage' => 'x', 'fullname' => 'Hidden one', 'visible' => false,
        ]);
        $this->assertStringContainsString('class="ismos-chip ismos-ccard__hidden"', $hidden);
        $this->assertStringNotContainsString('bg-info', $hidden);
        $this->assertStringNotContainsString('}}', $html);

        $html = $out->render_from_template('block_myoverview/progress-bar', ['progress' => 40]);
        $this->assertStringContainsString('class="progress ismos-progress" aria-hidden="true"', $html);
        $this->assertStringContainsString('style="width: 40%"', $html);
    }

    /**
     * The bell and messages toggles use inline line icons and keep their regions and names.
     */
    public function test_bar_icons_are_inline_svg(): void {
        $this->setAdminUser();
        $out = $this->ismos_renderer();
        $html = $out->render_from_template('core_message/message_popover', ['uniqid' => 'x1', 'unreadcount' => 2]);
        $this->assertStringContainsString('<svg class="ismos-bar-icon" aria-hidden="true"', $html);
        $this->assertStringContainsString('data-region="count-container"', $html);
        $this->assertStringContainsString('aria-label=', $html);
        $this->assertStringNotContainsString('fa-message', $html);
        $this->assertStringNotContainsString('}}', $html);

        $html = $out->render_from_template('message_popup/notification_popover', ['userid' => 2, 'unreadcount' => 1]);
        $this->assertStringContainsString('<svg class="ismos-bar-icon" aria-hidden="true"', $html);
        $this->assertStringContainsString('data-region="count-container"', $html);
        $this->assertStringNotContainsString('fa-bell', $html);
        $this->assertStringNotContainsString('}}', $html);
    }

    /**
     * The directory of the fake language pack; skips the test if a real one is already there.
     *
     * @return string
     */
    private function fake_language_dir(): string {
        global $CFG;
        $dir = $CFG->dataroot . '/lang/es';
        if (file_exists($dir)) {
            $this->markTestSkipped('A language pack already exists in the data directory; not overwriting it.');
        }
        return $dir;
    }

    /**
     * Install a fake second language pack in the data directory and reset the string manager.
     *
     * @param string $dir from fake_language_dir()
     */
    private function install_fake_language(string $dir): void {
        check_dir_exists($dir);
        file_put_contents(
            $dir . '/langconfig.php',
            "<?php\n\$string['thislanguage'] = 'Español';\n\$string['thislanguageint'] = 'Spanish';\n"
        );
        purge_all_caches();
        get_string_manager(true);
    }

    /**
     * The language menu is built for logged-in visitors too, and is empty with a single language.
     */
    public function test_lang_menu_for_logged_in_users(): void {
        global $CFG;
        $this->resetAfterTest(true);
        $out = $this->ismos_renderer();
        $this->setUser($this->getDataGenerator()->create_user());
        $CFG->langmenu = 1;

        // Controlled single language: the language list is restricted to English.
        $CFG->langlist = 'en';
        purge_all_caches();
        get_string_manager(true);
        $this->assertSame('', $out->ismos_lang_menu());

        $dir = $this->fake_language_dir();
        try {
            $this->install_fake_language($dir);
            $CFG->langlist = '';
            purge_all_caches();
            get_string_manager(true);
            $html = $out->ismos_lang_menu();
            $this->assertStringContainsString('class="langmenu"', $html);
            $this->assertStringContainsString('Español', $html);
            $this->assertStringContainsString('<span class="langbutton">EN</span>', $html);
            $this->assertStringContainsString('aria-label="Language: EN, English', $html);
            $this->assertStringNotContainsString('}}', $html);

            $navbar = $out->render_from_template('theme_boost/navbar', [
                'output' => $out,
                'config' => (object) ['homeurl' => $CFG->wwwroot],
                'sitename' => 'ISMOS',
            ]);
            $this->assertStringContainsString('class="langmenu"', $navbar);
            $this->assertStringNotContainsString('}}', $navbar);
            $this->assertDoesNotMatchRegularExpression('/\]\s*\}/', $navbar);
        } finally {
            remove_dir($dir);
            purge_all_caches();
            get_string_manager(true);
        }
    }

    /**
     * Turning the language menu off on the site wins over installed packs.
     */
    public function test_lang_menu_off_returns_nothing(): void {
        global $CFG;
        $this->resetAfterTest(true);
        $out = $this->ismos_renderer();
        $dir = $this->fake_language_dir();
        try {
            $this->install_fake_language($dir);
            $CFG->langlist = '';
            $CFG->langmenu = 0;
            purge_all_caches();
            get_string_manager(true);
            $this->assertSame('', $out->ismos_lang_menu());
        } finally {
            remove_dir($dir);
            purge_all_caches();
            get_string_manager(true);
        }
    }
}
