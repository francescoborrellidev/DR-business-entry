# DR Business Entry

A WordPress plugin that keeps a company's details (contacts, address, VAT number, social profiles, form messages) in one place, per language, and reuses them through Elementor Dynamic Tags, shortcodes, PHP helpers and email templates.

Languages: Italian, English, Spanish, French, German. The admin interface is in Italian.

![Settings panel: company data per language](docs/screenshots/settings.png)

## Quick start

1. Get the installable ZIP: `bin/build-zip.sh` creates `dist/dr-business-entry-<version>.zip` from the last commit (needs Git).
2. In WordPress open **Plugins > Add New > Upload Plugin**, upload the ZIP and activate it.
3. Open **DR Business Entry**, pick the languages, fill in the data and save.
4. Use it in a page:

```text
[dynamic_year]
[dr_be_privacy_text]
[dr_be_form_message type="success"]
```

In Elementor, the same fields appear as Dynamic Tags grouped by language. In PHP:

```php
echo esc_url( dr_be_get_phone_link( 'telefono' ) );
```

## What it does

- Company data, social profiles and form messages per language.
- `tel:`, `mailto:` and WhatsApp links generated from the raw values.
- Dynamic Tags for Elementor, one group per active language.
- HTML email templates (admin and customer copy) built from Elementor Pro forms.
- Optional language-to-domain 301 redirect for Polylang sites.

![Panel header and active languages](docs/screenshots/overview.png)
![Email template generator](docs/screenshots/email-template.png)

Screenshots use synthetic data.

## Tested with

WordPress 7.2, PHP 7.4 and 8.3, Elementor 4.4.4 (free), Polylang 3.9.3, on WordPress Playground: activation, saving, shortcodes, Dynamic Tags rendering, deactivation and deletion with `WP_DEBUG` on.

The plugin header declares WordPress 5.0 as the minimum; older versions than 7.2 were not tested. The Elementor **Form** widget is a Pro feature: the email generator was not tested with Elementor Pro.

## Development

No dependencies to install.

```sh
php tests/run.php     # unit tests (WordPress functions are stubbed)
bin/build-zip.sh      # installable ZIP
```

## Limitations

- Numbers without `+` are assumed to be Italian (`+39`).
- The pre-filled WhatsApp message is in Italian.
- The admin panel loads Google Fonts and Font Awesome from their CDNs; Elementor pages load Font Awesome from cdnjs.
- Deactivating or deleting the plugin keeps the saved data.
- Domain redirects are permanent (301): check the mapping before enabling it.
- The code has not had a dedicated security audit.

## Documentation

- [Technical documentation (Italian)](docs/README.it.md): options, fields, tags, shortcodes, helpers.
- [Changelog](CHANGELOG.md)

## License

[GPL-2.0-or-later](LICENSE). Author: [Francesco Borrelli](https://www.francescoborrelli.dev).
