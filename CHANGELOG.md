# Change Log

Any notable changes to this project will be documented in this file.

This file is based on [Keep a Changelog](http://keepachangelog.com/).
This project uses [Semantic Versioning](http://semver.org/).


TAGS: Added, Changed, Deprecated, Removed, Fixed, Security.

## DESIDERATA 2.0.0
1) Add a dashboard and user badge with: resources on loan, loans to be approved, and resources under maintenance (operator).
2) Dedicated landing page for the plugin.

## DESIDERATA 1.0.0
1) Mass printing of all QR codes in A4 pages.
2) Simple statistics page.
3) Abilities for MCP server.
4) Location content-type: default location.
5) Introduce return concept.


## [0.3.5] - 2026-12-27
### Added
- Integration and E2E tests for asset page markup, search autocomplete, emails and CSV export.
### Changed
- Search autocomplete: the whole result is now clickable, not only the title.
### Fixed
- Asset images not shown when a lazy-load plugin is active.
- Line breaks, headings, lists and other formatting lost in the asset description.
- Asset description cut after an image when a lazy-load plugin adds `<noscript>` tags (WordPress 7.2).
- Apostrophes, dashes and other characters in asset titles shown as HTML codes in search suggestions, emails and assets CSV export.
- Current page in pagination not announced to screen readers on classic themes.
- `plugin-config.php` is always loaded from the plugin directory.
- Some Italian messages repeated the same sentence twice.

## [0.3.4] - 2026-12-12
### Fixed
- Checked compatibility with WordPress 7.2: no code changes required.
- Reviewed input sanitization and output escaping: no issues found.

## [0.3.3] - 2026-10-19
### Fixed
- Search autocomplete dropdown layout for logged-in users.

## [0.3.2] - 2026-08-21
### Fixed
- readme.txt Installation section: classic and block themes now render as separate subsections; the email sender step is shared by both.

## [0.3.1] - 2026-08-21
### Fixed
- Checked compatibility with WordPress 7.1: no code changes required.

## [0.3.0] - 2026-07-01
### Added
- Asset history page (`[almgr_asset_history]`).
- Contact form to email the current owner of an asset.
- Unit, integration and read-only E2E tests (basic coverage).
### Fixed
- Kit transfers and kit state changes affect only eligible components; excluded components are skipped and reported to the operator.
- Components sent to maintenance stay in their kit; restore from maintenance is a state-only change.
- ACF writes are verified by reading them back; failures inside transactions trigger a rollback.
- Operator actions reject non-published assets.
- Asset list search parameter renamed from `s` to `almgr_search` (`s` is still accepted).
- REST active-loan-count query now uses `$wpdb->prepare()`.
### Changed
- Kit loan approval and direct assignment share a single pre-computed transfer plan.
- Location field updated only on the kit and its included components.
- Skipped components are shown as a warning after the action.
- Full-height layout for the asset detail page.

## [0.2.3] - 2026-05-23
### Fixed
- Checked compatibility with WordPress 7.0: no code changes required.
- Small admin CSS adjustment and documentation typos.

## [0.2.2] - 2026-05-02
### Fixed
- Operators can upload images and edit their title and alternative text.
### Security
- REST API moved to native WordPress routes; manual Basic Auth removed.
- `do_blocks()` output escaped with `wp_kses_post()` in fallback templates.

## [0.2.1] - 2026-04-14
### Added
- Tools page (ALM > Tools) with import, export and utilities.
- CSV import and export of users and assets, including kits and their components.
- Notification policy for new loan requests (`never`, `no_owner`, `always`).
- `ALMGR_REMOVE_ALL_DATA` constant to remove all plugin data on uninstall.
### Changed
- All identifiers and ACF field keys renamed from the `alm_` prefix to `almgr_`.
### Fixed
- Operators can approve or reject requests for assets without an owner.
### Security
- Hardening from code audit.

## [0.1.1] - 2026-04-01
### Added
- Read-only REST API (`/wp-json/almgr/v1/`) for assets and members, with an admin settings tab.
### Security
- Resource-status checks on all AJAX endpoints.

## [0.1.0] - 2026-03-15
First public release.
### Added
- Assets and kits with full loan workflow (request, approve, reject, direct assignment).
- `almgr_member` and `almgr_operator` roles with scoped capabilities.
- Email notifications and loan history, including kit components.
- Frontend asset browsing with filters, QR code generation and QR scanner.
- Asset states (`available`, `on-loan`, `maintenance`, `retired`) with kit propagation, required location and operator force-return.
- Shortcodes `[almgr_asset_list]` and `[almgr_asset_view]`, settings page, English and Italian translations.
### Fixed
- Message length limits read from settings on both frontend and backend.
- Per-component history entries for kit operations.
- Invalid QR codes no longer redirect to the home page.
- Consistent approver policy for unowned assets.

## [DEV-0.0.2] - 2026-03-11
Internal development version, not released publicly.
- Reworked loan flow, QR code display and search, settings, `maintenance` and `retired` states, accessibility and security fixes.

## [DEV-0.0.1] - 2026-02-22
First internal development version, ready for internal tests.
