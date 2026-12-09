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
 * The sign-in buttons of the login and signup pages, in a fixed order, one per row.
 *
 * GitHub first, then Nostr, then Google, then any other provider. Nostr is not a core identity provider: on the
 * login page auth_nostr injects its own button, so its place in the list is an empty slot the login template fills;
 * on the signup page it is a link to the login page.
 *
 * @package   theme_ismos
 * @copyright 2026 ISMOS
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class identity_providers {
    /** @var string[] Provider name fragments, in the order the buttons are shown. */
    private const ORDER = ['github', 'nostr', 'google'];

    /**
     * Order identity providers (as prepared for output by core) and label them.
     *
     * @param array $providers Providers from \auth_plugin_base::prepare_identity_providers_for_output().
     * @param array|null $nostr The Nostr entry, if any: `['slot' => true]` for the place auth_nostr's button is moved
     *      to (login page), or `url` and `iconurl` for a link (signup page). `name` defaults to auth_nostr's.
     * @return array The entries in order, each with `label` (what the button says) and `slot` (the Nostr slot).
     */
    public static function ordered(array $providers, ?array $nostr = null): array {
        if ($nostr !== null) {
            $nostr['name'] ??= get_string('provider_name', 'auth_nostr');
            $providers[] = $nostr;
        }
        $rank = static function (array $provider): int {
            $name = \core_text::strtolower((string) ($provider['name'] ?? ''));
            foreach (self::ORDER as $index => $fragment) {
                if (str_contains($name, $fragment)) {
                    return $index;
                }
            }
            return count(self::ORDER);
        };
        // PHP's sort is stable, so providers of equal rank keep the site's order.
        usort($providers, static fn(array $a, array $b): int => $rank($a) <=> $rank($b));
        foreach ($providers as &$provider) {
            $provider['slot'] = !empty($provider['slot']);
            $provider['label'] = get_string('continuewith', 'theme_ismos', $provider['name']);
        }
        return $providers;
    }

    /**
     * The site's sign-in buttons, ordered, for pages that are not the login page (signup).
     *
     * @param \renderer_base $output
     * @return array
     */
    public static function for_page(\renderer_base $output): array {
        $providers = \auth_plugin_base::get_identity_providers(get_enabled_auth_plugins());
        // auth_nostr signs in (and creates the account) from the login page only, so here it links there.
        $nostr = is_enabled_auth('nostr') ? [
            'url' => (new \moodle_url('/login/index.php'))->out(false),
            'iconurl' => $output->image_url('nostr', 'auth_nostr')->out(false),
        ] : null;
        return self::ordered(\auth_plugin_base::prepare_identity_providers_for_output($providers, $output), $nostr);
    }
}
