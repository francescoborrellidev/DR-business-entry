# Changelog

Only versions that appear in the plugin header and in the Git history are listed.

## [5.7.1] - 2026-12-27

### Fixed

- Saving the settings no longer erases the data of languages that are switched off; it also removes the PHP 8.1+ deprecation that blocked the redirect after saving (WordPress 5.5+).
- Domain Redirect: no more endless 301 loop when languages use subdomains of one another or share a host; the exact host now wins over the parent domain.
- Numbers starting with the mobile prefixes 391/392/393 no longer lose their first two digits when +39 is added. Link fields saved earlier keep the old value until regenerated.
- PHP helpers: the pre-filled WhatsApp message and email subject no longer contain "www.www." when the domain is stored as www.example.com.
- Admin panel: Elementor form names, field labels and notice texts are shown as text instead of being run as HTML.
- The dr_be_get_form_fields AJAX action now requires manage_options, like the other actions.
- Readable headings on the email template page and in the Domain Redirect table.
- Saved links (map, email, WhatsApp) keep their %XX encoding, so spaces and accents are no longer dropped. Links already saved broken must be entered or generated again.

### Added

- GPL-2.0-or-later license, unit tests, GitHub Actions workflow and ZIP build script.
- English README; the Italian documentation moved to `docs/README.it.md`.

### Changed

- "Tested up to" raised to WordPress 7.2 and Elementor 4.4.
- Removed an Elementor tag base class that was never loaded.

## [5.7.0] - 2026-07-16

From the commit "refactor plugin".

- DR Business Entry naming for files, classes, constants, shortcodes and text domain.
- Redesigned admin panel.
- Polylang Domain Redirect admin page added to the repository.
- Previous `build/` assets and REST controller removed.

## [4.0.0] - 2026-03-04

First version in the repository (version number taken from the plugin header).

The `@since 3.1.0` and `@since 4.1.0` annotations in the source mention earlier or intermediate milestones for which the history has no release or date.
