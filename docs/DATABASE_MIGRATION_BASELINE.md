# V3 database migration audit

## Scope and safety

This audit compared the migrations and application references in this repository
with `v2-legacy-baseline.sql` and `v2-all-schema.sql`. The SQL files were read
only; neither file was executed or imported. No V1, V2, or existing V3 database
was accessed or changed.

The application models are under `app/` (there is no `app/Models` directory).
The migration inventory contained 71 files before this change.

## V2 schema inventory

| Table | In V2 references | Used by V3 | V3 create migration | Action |
|---|---|---|---|---|
| `m_project` | Yes | Yes | None | Create core schema in baseline; V3 migrations add feature columns. |
| `m_perangkat` | Yes | Yes | None | Create core schema in baseline; V3 migrations add device fields. |
| `m_status` | Yes | Yes | None | Create in baseline. |
| `m_jenis_perangkat` | Yes | Yes | None | Create in baseline. |
| `m_project_manager` | Yes | Yes | None | Create in baseline. |
| `m_stock_perangkat` | Yes | No active table access found | None | Exclude; the controller uses `m_perangkat` for stock devices. |
| `project_top_maintenance` | Yes | Yes | None | Create core schema in baseline; V3 migrations add metadata and revision state. |
| `ai_processing_logs` | Yes | Yes | `2026_05_12_054225_add_ai_fields_to_daily_task_reports_and_activities.php` | Keep the V3 definition; it differs from the legacy AI schema. |
| `ap_floors` | Yes | Yes | `2026_09_02_000001_create_ap_floors_table.php` | Existing migration owns the table. |
| `ap_floor_perangkat` | Yes | Yes | `2026_09_02_000002_create_ap_floor_perangkat_table.php` | Existing migration owns the table. |
| `ap_traffic_logs` | Yes | Yes | `2026_09_02_000003_create_ap_traffic_logs_table.php` | Existing migration owns the table. |
| `bckp_m_perangkat` | Yes | No active access found | None | Exclude as a backup table. |
| `case_documents` | Yes | Yes | `2026_11_18_000001_create_case_documents_table.php` | Existing migration owns the table. |
| `daily_monitorings` | Yes | Yes | `2026_05_26_000001_create_daily_monitorings_table.php` | Existing migration owns the table. |
| `daily_reports` | Yes | No active access found | None | Exclude; V3 uses `daily_task_reports`. |
| `daily_task_reports` | Yes | Yes | None | Create its core schema in baseline; AI migrations add later columns. |
| `daily_task_report_imports` | Yes | Yes | `2026_11_02_000002_create_daily_task_report_imports_table.php` | Existing migration owns the table. |
| `employees` | Yes | No active access found | None | Exclude with the unused legacy `daily_reports` workflow. |
| `interference_ratios` | Yes | Yes | `2026_04_20_174958_create_interference_ratios_table.php` | Existing migration owns the table. |
| `jenis_perangkat` | Yes | No active access found | None | Exclude; V3 reads `m_jenis_perangkat`. |
| `jobs` | Yes | Yes | `2026_11_02_000001_create_jobs_table.php` | Existing migration owns the table. |
| `m_cases` | Yes | Yes | `2026_02_26_172444_create_m_cases_table.php` | Existing migration owns the table; later migrations add case fields. |
| `m_case_comments` | Yes | Yes | `2026_05_11_041908_create_case_comments_table.php` | Existing migration owns the table. |
| `m_customers` | Yes | Yes | `2026_03_08_221258_create_m_customers_table.php` | Existing migration owns the table. |
| `m_lokasi` | Yes | Yes | `2026_02_24_180803_create_m_lokasi_table.php` | Existing migration owns the table. |
| `m_sales` | Yes | Yes | `2026_03_08_221337_create_m_sales_table.php` | Existing migration owns the table. |
| `m_team_supports` | Yes | Yes | `2026_04_20_154908_create_m_team_supports_table.php` | Existing migration owns the table. |
| `pergantian` | Yes | No active access found | None | Exclude; V3 uses `t_pergantian_perangkat`. |
| `project_comments` | Yes | Yes | `2026_05_23_140000_create_project_comments_table.php` | Existing migration owns the table. |
| `project_report_comments` | Yes | Yes | `2026_05_22_000001_create_project_report_comments_table.php` | Existing migration owns the table. |
| `project_report_notifications` | Yes | Yes | `2026_11_18_000002_create_project_report_notifications_table.php` | Existing migration owns the table. |
| `project_report_status_logs` | Yes | Yes | `2026_05_22_000002_create_project_report_status_logs_table.php` | Existing migration owns the table. |
| `project_report_team_files` | Yes | Yes | `2026_11_19_000001_create_project_report_team_files_table.php` | Existing migration owns the table. |
| `project_team_support` | Yes | Yes | `2026_04_20_154908_create_m_team_supports_table.php` | Existing migration owns the table. |
| `project_top_implementasi` | Yes | Yes | None | Create in baseline; used by the project relation and implementation form. |
| `project_top_maintenance_comments` | Yes | Yes | `2026_05_23_000001_create_project_top_maintenance_comments_table.php` | Existing migration owns the table. |
| `project_top_maintenance_status_logs` | Yes | Yes | `2026_05_23_000002_create_project_top_maintenance_status_logs_table.php` | Existing migration owns the table. |
| `project_user` | Yes | Yes | `2026_02_27_072425_create_project_user_table.php` | Existing migration owns the table. |
| `relokasi` | Yes | No active access found | None | Exclude; current relocation data is stored on `m_cases`. |
| `report_activities` | Yes | No active access found | None | Exclude with the unused legacy `daily_reports` workflow. |
| `system_configurations` | Yes | No active access found | None | Exclude; no V3 references found. |
| `task_activities` | Yes | Yes | None | Create core schema in baseline; AI migrations add later columns. |
| `t_perangkat_log` | Yes | No active access found | None | Exclude; no V3 references found. |
| `t_pergantian_attachment` | Yes | No active access found | None | Exclude; no V3 references found. |
| `t_pergantian_perangkat` | Yes | Yes | None | Create in baseline with its device foreign keys. |
| `t_warehouse` | Yes | Yes | None | Create in baseline. |
| `t_warehouse_barang` | Yes | Yes | None | Create in baseline. |
| `user_team_support` | Yes | Yes | `2026_05_02_064424_create_user_team_support_table.php` | Existing migration owns the table. |

`v_warehouse_perangkat` is not present in either supplied SQL reference, but
`WarehouseController` and `WarehousePerangkat` use it. A migration now creates
the view from the warehouse header/detail, current device, and location tables.
It returns only devices whose `status_server` is `In Warehouse`.

Other tables already created by V3 migrations (for example `users`, `companies`,
`project_reports`, `interference_ratios`, and permission tables) remain owned by
those migrations and are not duplicated by the baseline.

## Migration architecture and changes

The new early baseline creates only active legacy tables that lacked a creator:

- `2026_02_01_000001_create_required_legacy_tables.php`
- `2026_12_02_000001_create_warehouse_perangkat_view.php`

Core legacy definitions preserve primary-key signedness, lengths, nullability,
defaults, collations, indexes, and existing foreign-key dependencies where
known from the reference schemas. The baseline intentionally omits columns
owned by later V3 migrations; the complete schema is built by running the
entire migration sequence in timestamp order.

Historical migrations changed to handle known overlap/partial-state cases:

- `2026_02_20_124118_create_project_reports_table.php` now tolerates the
  already-created `project_reports` table and conditionally adds
  `m_project.project_report_total`.
- The `keterangan`, device metadata/photo/SIK, maintenance type, report-period,
  signer, and TOP upload metadata migrations now add columns only when missing.
- Their rollback methods intentionally preserve potentially pre-existing
  columns/tables. The baseline and derived-view migrations also do not drop
  objects on rollback because they can adopt pre-existing objects. Use
  forward-only repair for this compatibility path; do not use rollback as a
  production recovery strategy.

The `project_reports.project_id` and several other legacy relationship columns
do not have matching integer types for their parent keys. No new foreign keys
were added for these pairs. The baseline retains known compatible constraints
for `task_activities.report_id` and device replacement references.

## Intentional V2-to-V3 differences

- `m_project`, `m_perangkat`, and `project_top_maintenance` are created in a
  pre-feature shape; later V3 migrations add `project_report_total`,
  `tipe_maintenance`, report period/signers/Nextcloud fields, device metadata,
  TOP revision and upload fields, and company ownership fields. This avoids
  defining those columns twice while the final migrated schema retains them.
- V3 operates on `daily_task_reports` and `task_activities`; the separate
  `daily_reports`, `employees`, `report_activities`, and
  `system_configurations` legacy workflow is not used by current application
  code and is excluded.
- The V2 `ai_processing_logs` reference includes a foreign key to `daily_reports`
  and different log shape. V3's existing migration and AI service use a
  nullable, unlinked `report_id`; that V3 definition is retained.
- `m_stock_perangkat` and historical/archive tables are excluded based on the
  absence of active table access in V3 source. They can be added later if a
  concrete runtime dependency is identified.

## Verification

Testing used only the isolated local databases `assetmgt3_migration_test` and
`assetmgt3_migration_partial_test`; the latter began with an unrecorded
`project_reports` table to exercise the known partial-migration case.

- Migration files after changes: 73.
- Fresh migration run: 73 ran, 0 failed.
- Second `php artisan migrate`: `Nothing to migrate`.
- Migration status: all 73 recorded as `Ran`.
- Fresh schema: 55 base tables and 1 view; all required legacy/model tables
  were present.
- Required indexes and foreign keys were queried from `information_schema`.
- Root Eloquent models all resolved to a table or view.
- Partial-state migration run: all 73 migrations completed.
- Focused application regression tests: 37 passed, 113 assertions.
- PHP syntax checks and Laravel Pint passed.

The local MariaDB server used for testing is 10.4.27, while the target
environment is MariaDB 11.8. The migration run is verified on the available
local server; exact-version verification on an isolated MariaDB 11.8 instance
is still recommended before deployment.

## Production deployment plan (not executed)

1. Deploy this change only to the V3 release branch/artifact. Do not copy it to
   V1 or V2 paths.
2. Before any production migration, take and verify a restorable backup of the
   V3 application and `assetmgt3` database. Confirm the connection target using
   deployment controls; never select `sk_pro` or `sk_pro_v2_test`.
3. Inspect the V3 `migrations` table and the existing `project_reports` table
   read-only. Do not reset the database or import either schema SQL file.
4. Run `php artisan migrate --force` only against the approved V3 database.
   The baseline skips already-present legacy tables; feature migrations fill
   missing columns without rewriting existing values.
5. Verify `php artisan migrate:status`, expected columns/indexes/foreign keys,
   the warehouse view, and key V3 screens.
6. If a migration fails, stop and preserve the database state. Do not run
   `migrate:fresh`, `db:wipe`, or rollback on the compatibility path. Diagnose
   with a forward-only migration or restore the V3 backup only under the
   deployment owner's approval.
7. Leave all V1/V2 databases, services, and infrastructure untouched. This
   plan was not executed as part of this change.
