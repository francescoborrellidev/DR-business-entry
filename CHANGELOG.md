# Changelog

Only versions that appear in the plugin header and in the Git history are listed.

## [Unreleased]

### Fixed

- Saving the settings no longer erases the data of languages that are switched off; it also removes the PHP 8.1+ deprecation that blocked the redirect after saving (WordPress 5.5+).
- Domain Redirect: no more endless 301 loop when languages use subdomains of one another or share a host; the exact host now wins over the parent domain.
- Numbers starting with the mobile prefixes 391/392/393 no longer lose their first two digits when +39 is added. Link fields saved earlier keep the old value until regenerated.
- PHP helpers: the pre-filled WhatsApp message and email subject no longer contain "www.www." when the domain is stored as www.example.com.
- Admin panel: Elementor form names, field labels and notice texts are shown as text instead of being run as HTML.
- The dr_be_get_form_fields AJAX action now requires manage_options, like the other actions.
- Saved links (map, email, WhatsApp) keep their %XX encoding, so spaces and accents are no longer dropped. Links already saved broken must be entered or generated again.
