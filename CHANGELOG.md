# Changelog

Only versions that appear in the plugin header and in the Git history are listed.

## [Unreleased]

### Fixed

- Saving the settings no longer erases the data of languages that are switched off; it also removes the PHP 8.1+ deprecation that blocked the redirect after saving (WordPress 5.5+).
- Domain Redirect: no more endless 301 loop when languages use subdomains of one another or share a host; the exact host now wins over the parent domain.
