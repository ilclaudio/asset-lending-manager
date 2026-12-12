# Assets CSV Import - Simple Complete Procedure (MVP)

This document explains the first simple but complete version of ALM assets import.
It is split into two parts:

1. What a user needs to do (prepare file + run import).
2. What the import procedure does internally.

## Part 1 - User Steps

### 1) Prepare the CSV file

- Use a `.csv` file with `;` (semicolon) as delimiter.
- Keep the header exactly as shown below (same order, same names):

`Title;Structure;Type;State;Level;External_Code;Description;Manufacturer;Model;Wp_Status;Kit_Component_Titles;Warehouse`

- The last column, `Warehouse`, is optional: a file with the first 11 columns only is still accepted.

- Use one row per asset.
- In this MVP, import behaves as `create_only`.
- Existing assets are never updated.
- Existing assets are skipped.

### 2) Fill required and optional columns

- Required columns are: `Title`, `Structure`, `Type`, `State`, `Level`, `Manufacturer`, `Model`.
- Optional columns are: `External_Code`, `Description`, `Wp_Status`, `Kit_Component_Titles`, `Warehouse`.

### 3) Use allowed values

- `Structure`: `component` or `kit`.
- `State`: `available`, `maintenance`, `retired`.
- `Wp_Status`: `publish` or `draft` (if empty, default is `publish`).
- `Type` and `Level`: must be existing taxonomy slugs in ALM.
- `Warehouse`: slug of an existing warehouse (for example `main-warehouse`, created at installation), or empty for no warehouse.

### 4) Kit components format

- `Kit_Component_Titles` is used only for `Structure=kit`.
- Multiple component titles must be separated with `|`.
- Example: `10mm Eyepiece|UHC Filter 1.25`

### 4b) Warehouse rules

- An empty `Warehouse` cell leaves the asset without a warehouse: no default is applied.
- A Kit with a warehouse assigns it to all its components, also to components that already existed before the import. Every existing asset whose warehouse changes is listed as a warning in the report.
- If a component row has a warehouse different from its Kit, the Kit wins and the row gets a warning.
- If a component also belongs to another Kit with a different warehouse, the Kit row is rejected and nothing is created or changed for that row.
- While warehouse management is off (`ALM > Settings`), the column is ignored and every row with a value gets a warning.

### 5) How to include semicolons in Description

- If a field contains `;`, wrap that field in double quotes.
- Example: `"Plossl 10mm eyepiece; multi-coated optics"`.

### 6) Run the import from WordPress admin

- Go to `ALM > Tools > Import > Assets`.
- Upload the CSV file.
- Choose run mode: `dry_run` to simulate, `execute` to write changes.
- Start the import.

### 7) Read results

- Review summary counters: processed, created, skipped, warnings, errors.
- A warning never rejects a row: the asset is created anyway.
- Check row-by-row log for details.
- Download and inspect the error CSV if errors are present.

## Part 2 - Internal Import Workflow

### 1) Authorization and request validation

- Only users with allowed capability can run assets import (admin/operator for this feature).
- Nonce is validated before processing.
- Input run mode is normalized (`dry_run` or `execute`).

### 2) Upload validation

- The uploaded file is validated before parsing.
- Checks include: upload integrity, `.csv` extension, MIME validation, max size `1MB`.

### 3) CSV parsing and header contract

- File is read with `SplFileObject::fgetcsv`.
- Delimiter is `;`.
- Header must match one of the two accepted forms: the 12-column header
`Title;Structure;Type;State;Level;External_Code;Description;Manufacturer;Model;Wp_Status;Kit_Component_Titles;Warehouse`
  or the same header without the last column (11 columns).

### 4) Row normalization and validation

- Empty rows are skipped.
- Each non-empty row must have the same number of columns as the header (11 or 12).
- Required columns are validated after sanitization.
- Taxonomy slugs are validated against existing terms (`Warehouse` only while warehouse management is on).
- State/status values are validated against allowed lists.

### 5) Create-only behavior for existing assets

- The key is `Title` (case-insensitive lookup inside `almgr_asset`, `draft|publish`).
- If a title already exists, the row is `skipped` and no update is performed.

### 6) Two-pass import for kits

- Pass 1 creates valid non-kit rows and queues kit rows.
- Pass 2 (kits only) splits `Kit_Component_Titles` by `|` and resolves each component by slug (`sanitize_title` from title).
- Blocking errors on kit rows are: component not found, ambiguous component slug, kit self-reference, warehouse conflict with another Kit.
- Warehouse propagation uses the same conflict rule as the asset editor (`ALMGR_Asset_Manager::get_kit_warehouse_conflicts()`). Each Kit row is atomic: if a component cannot take the warehouse, the Kit is removed and the previous warehouses are restored.

### 7) Write behavior by run mode

- `dry_run`: no database writes, only simulation report. Warehouses assigned by the Kits of the same file are kept in memory, so the simulation reports the same conflicts and warnings as `execute`.
- `execute`: writes valid rows only; invalid rows remain isolated and logged as errors.

### 8) Reporting and completion

- The procedure stores an import report (counts + logs + errors).
- User is redirected back to `Tools > Import > Assets`.
- The report is rendered in the UI, including downloadable CSV errors.
