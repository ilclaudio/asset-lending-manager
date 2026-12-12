# Change Log

Any notable changes to this project will be documented in this file.

This file is based on [Keep a Changelog](http://keepachangelog.com/).
This project uses [Semantic Versioning](http://semver.org/).


TAGS: Added, Changed, Deprecated, Removed, Fixed, Security.

## DESIDERATA 2.0.0
1) Add a dashboard and user badge with: resources on loan, loans to be approved, and resources under maintenance (operator).
2) Dedicated landing page for the plugin.

## DESIDERATA 1.1.0
1) Mass printing of all QR codes in A4 pages.
2) Simple statistics page.

## DESIDERATA 1.0.0
1) WordPress Abilities v1 completed (read-only catalog/requests plus `create-loan-request`; see `DOC/AI_ABILITIES_REFERENCE.md`). MCP adapter integration remains future/optional, not required by the plugin.
2) Integration test suite for core AJAX and workflow state transitions: nonce/capability guard paths, rollback/failure paths (see `ISSUES_TODO.md`).
3) PHPUnit round-trip test for `almgr_get_allowed_html()` allowlist completeness (see `ISSUES_TODO.md`).


## [Unreleased]
### Added
- REST `GET /assets` and the `almgr/list-assets` Ability accept `warehouse` (home warehouse slug) and `warehouse_unassigned` (assets with no home warehouse). The frontend catalog gained a "Not assigned" warehouse option.
- New REST error codes shared with the Abilities: `almgr_warehouse_disabled`, `almgr_warehouse_not_found`, `almgr_invalid_warehouse_filter` (HTTP 400).
- Assets CSV import and export: optional 12th column `Warehouse` (home warehouse slug). The import still accepts the old 11-column header. A Kit with a warehouse assigns it to all its components, including existing assets; a conflict with another Kit rejects the Kit row without changes. The export always writes the saved value, also while warehouse management is off.
- Assets import report: new `warning` status and "Warnings" counter (warehouse ignored, component warehouse replaced by its Kit, existing asset moved by a Kit). The dry run reports the same conflicts and warnings as the real import.
### Changed
- CSV contract: the assets export header now has 12 columns (`...;Kit_Component_Titles;Warehouse`). Tools that read the old 11-column export must accept the extra column.
- Filtering by warehouse while warehouse management is off now returns `almgr_warehouse_disabled` instead of being silently ignored. The warehouse filter row of the frontend catalog is no longer shown to logged-in users while warehouse management is off.
- Cooperative return now always asks for the current physical location, with warehouse management on or off (previously the location was skipped when warehouse management was on). The home warehouse is shown as a reference and is never changed by a return.
- Labels: "Location" is now "Current physical location" and "Warehouse" is "Home warehouse" in forms, the asset editor and filters; the asset detail shows a combined "Warehouse / Location" line when warehouse management is on. Slugs, field keys and REST/Abilities keys are unchanged.
- Return, maintenance, retired and restore forms prefill the current physical location with the current value or, failing that, the home warehouse name.
- Kit warehouse propagation is all or nothing: if a component also belongs to another Kit with a different warehouse, no component is changed and the conflict is shown in the Kit's warehouse field. The warehouse of an asset included in a Kit is read-only in its editor.

## [0.4.0] - 2026-10-10
### Added
- Shared domain services used identically by the frontend, the REST API, and Abilities for every equivalent use case (catalog, asset detail, history, member assets, loan requests, pagination, access policy).
- Optional WordPress Abilities v1 (category `almgr`): catalog, asset detail and history, own assets, loan-request lists and detail, and `create-loan-request`. New **ALM > Settings > Abilities** tab with `abilities.public` and `abilities.actions_public` (both off by default).
- New REST endpoints: `GET /me/assets`, `GET /me/loan-requests`, `GET /assets/{id}/loan-requests`.
- New `almgr_warehouse` taxonomy: the asset's administrative home location, independent from `almgr_location`, with default term, member-only visibility, frontend and wp-admin filters, and Kit-to-component propagation on save.
- Cooperative "Return asset" action (history status `returned`, hook `almgr_asset_returned`) for operators and, with the new `workflow.member_return_enabled` setting (off by default), for the current-owner member. Operators are notified by email.
- `DOC/REST_API_REFERENCE.md` and `DOC/AI_ABILITIES_REFERENCE.md`.
### Changed
- REST and Abilities documentation aligned with the implemented behavior; `readme.txt`/`README.md` made generic and pointing to the two reference documents.
- Abilities input schemas now declare `additionalProperties: false`.
### Fixed
- Asset editor showed the warehouse taxonomy twice (core checkbox panel plus the plugin's single-select); only the single-select remains.
- The default warehouse term is no longer auto-assigned on save; assignment is always explicit.
- Removed a duplicated loan-request visibility check in the asset detail template and the unused `ALMGR_Loan_Manager::get_asset_history()`.
### Security
- The `almgr/get-asset` Ability no longer exposes operator-only fields (cost, purchase date, internal notes) to members.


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
