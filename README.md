# Kadenz for WordPress

*Von Zusage bis Zugabe*

Show your [Kadenz](https://kadenz.live) dates, open slots or profile card on your WordPress site. Kadenz is a network for live music in Germany.

![Two example websites with the widget: posters on dark ground, and a list in the fonts and colours of the website. All dates are invented.](docs/preview.png)

**Auf Deutsch:** Mit diesem Plugin zeigst Du Deine Kadenz-Termine, offenen Slots oder Deine Profilkarte auf Deiner WordPress-Website. Lade `kadenz.zip` aus dem [neuesten Release](https://github.com/kadenz-live/kadenz-wordpress/releases/latest), installiere es unter **Plugins > Plugin hinzufügen > Plugin hochladen** und trag Deinen Profilnamen unter **Einstellungen > Kadenz** ein. Danach fügst Du den Block „Kadenz“ oder den Shortcode `[kadenz]` ein. Fragen: kontakt@kadenz.live

By default the website's server fetches the widget from Kadenz, filters it against an allow list and prints it into the page (cached for five minutes, last good copy for at most one hour; a page cache can keep it longer, see [readme.txt](readme.txt)). Pictures are copied to the uploads folder and delivered by the website. It needs the widget of Kadenz 1.41.0 or later. As an option the plugin prints the embed line of Kadenz instead:

```html
<script src="https://kadenz.live/api/v1/embed/account/{slug}.js?{query}" crossorigin="anonymous" async></script>
```

The website's server sends no data about visitors to Kadenz. What is transferred to Kadenz in each mode is described in [readme.txt](readme.txt) under "External services".

## Use

1. Download `kadenz.zip` from the [latest release](https://github.com/kadenz-live/kadenz-wordpress/releases/latest), upload it under **Plugins > Add Plugin > Upload Plugin** and activate it. It needs WordPress 6.5 and PHP 7.4 or later.
2. Enter your profile name (slug) under **Settings > Kadenz**.
3. Add the block **Kadenz**, or the shortcode:

```
[kadenz]
[kadenz slug="your-name" show="events" view="list" theme="site" count="6"]
```

| Attribute | Values | Default |
| --- | --- | --- |
| `slug` | profile name | site setting |
| `show` | `events`, `slots`, `profile` | `events` |
| `view` | `posters`, `list` | `posters` |
| `theme` | `dark`, `light`, `site` | `dark` |
| `accent` | `rrggbb` | `c9a86f` |
| `radius` | `0`, `6`, `18` | `6` |
| `count` | `1` to `10` | `4` |
| `doors` | `1`, `0` | `1` |
| `more` | `1`, `0` | `1` |
| `lang` | `de`, `en` | language of the site |

Bands show dates or their profile, venues and promoters also open slots, service providers their profile card. Kadenz chooses a fitting view if the profile has no such content.

## Development

```sh
composer install
composer lint
composer test
```

The tests use small stand-ins for the WordPress functions and need no WordPress installation. See [CONTRIBUTING.md](CONTRIBUTING.md).

The only build step is the package: `python3 bin/build.py` writes `dist/kadenz.zip` with the needed files and compiles the German translation for `de_DE`, `de_DE_formal`, `de_AT`, `de_CH` and `de_CH_informal`.

## Status

The current version is 0.1.1. The first release, 0.1.0, was tried on WordPress 7.2 (PHP 8.3) and 6.5.5 (PHP 8.1) with a simulated Kadenz and invented dates: block, shortcode, German and English, all three colour schemes, Kadenz unreachable, and the themes Twenty Twenty-One, Twenty Twenty-Four, Twenty Twenty-Five and Bandtheme. The plugin is not in the plugin directory of WordPress yet, so new versions have to be uploaded by hand.

Security problems: see [SECURITY.md](SECURITY.md).

## Licence

Copyright (C) 2026 Kadenz. GPL-2.0-or-later, see [LICENSE](LICENSE). The licence covers the code, not the name Kadenz. Contact: kontakt@kadenz.live
