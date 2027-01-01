# Changelog

This project follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and [Semantic Versioning](https://semver.org/).

## [0.1.2] - 2027-01-01

- No update address of its own any more: the plugin goes into the plugin directory of WordPress, and updates come from there.

## [0.1.1] - 2027-01-01

### Added

- Kadenz as a choice in the core block "Social Icons", so that the link to your profile sits next to your other icons (WordPress 6.9 or later).

### Changed

- The German texts do without a gender colon.
- The button of the embed line, the suggested privacy text and the readme name the address of the website among the transferred data.
- Picture copies of a widget no page has shown are deleted after two days instead of 30.
- The readme names the longest time a page can wait.

### Fixed

- Square brackets in titles and names are shown as text.
- After a connection error or a busy answer of the picture storage, all pictures pause for a minute.
- Deactivating the plugin for a whole network removes the picture copies of every site.
- The plugin header names its own update address, so WordPress does not take updates for it from its directory.

## [0.1.0] - 2026-12-29

### Added

- Block `kadenz/widget` and shortcode `[kadenz]`.
- Site defaults under Settings > Kadenz.
- Server side rendering (default) with a short cache; the embed line as an option.
- Own copies of the pictures, or pictures on click; in the default settings visitors load nothing from Kadenz without a click.
- Notes for editors when the content cannot be loaded or Kadenz does not offer the widget.
- Build script for the package.
- "Load on click" for the embed line (on by default) and the filter `kadenz_embed_html`.
- Suggested privacy policy text.
- English source strings, German translation (`de_DE`).
