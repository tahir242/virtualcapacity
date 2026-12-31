# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.2.0] — 2026-12-31

### Fixed
- `tools/compile_mo.php` now compiles plural entries (`msgid_plural` / `msgstr[n]`) and keeps the PO header, so plural translations are no longer dropped from the locally compiled `.mo`.

### Added
- Simplified Chinese (`zh_CN`) translation.

## [1.1.2] — 2026-12-14

### Fixed
- Percentages in the VM "RAM share" and volume "Usage" bars were cut off when the bar was narrow (e.g. "6%" showed as "6"); they are now shown next to the bar.

## [1.1.1] — 2026-12-14

### Fixed
- The author is shown as plain text in GLPI's plugin list and Marketplace page; GLPI 11 escapes HTML there, so it read `Tahir Ali Channa [https://github.com/tahir242]`.

### Added
- Plugin icon (`logo.png`) shown in **Setup → Plugins**.
- The plugin version is shown on its own line under the author in **Setup → Plugins**.
- Up-to-date screenshot of the Resource Capacity tab.

## [1.1.0] — 2026-12-14

### Security
- The report page checks the computer's entity as well as the Computer read right (`Computer::can($id, READ)` instead of `canView()`); users could previously open reports for computers outside their entities.
- VM-to-computer UUID matching (VM storage) is restricted to the user's entities.
- The report page only accepts a positive integer `computers_id` (values such as `2abc` were silently read as `2`).
- Content Security Policy: the print button no longer uses an inline `onclick`; the plugin declares `csp_compliant`.

### Fixed
- Overcommitted RAM and vCPUs are reported as such (e.g. "200 %", "Over by 6 vCPUs") instead of being capped at 100 % with 0 available.
- Hosts with no memory or processor inventory show "N/A" instead of "100 % free".
- Unallocated storage shows "Unknown" when a VM's storage cannot be resolved, instead of counting that VM as using nothing.
- Memory and core counts fall back to the component model's default size / core count when the per-item value is empty.
- A drive whose model was deleted no longer counts as 0.
- A volume reporting more free space than its size no longer produces negative usage.
- A virtual machine row carrying the computer's own UUID is no longer listed as a VM of itself.
- The report page returns "Not found" for a computer that does not exist, instead of "Access denied".
- The logical volumes footer is labelled "Total" instead of "Total Allocated".
- Text was double-escaped in some names (e.g. `R&amp;D`).
- Deprecation warnings on every page: `Plugin::getWebDir()` (deprecated in GLPI 11) is no longer used.

### Changed
- The Resource Capacity tab is shown only on computers that host at least one virtual machine.
- The CPU card shows physical cores with the vCPU:core ratio.
- Requirements are declared through GLPI's `requirements` block (GLPI 11.0.x, PHP 8.2+).
- The tab class is renamed `CapacityTab` (was `Profile`, easily confused with GLPI's rights class).
- Install no longer creates an unused `files/_plugins/virtualcapacity` folder; uninstall removes the one 1.0.0 created.
- Release packages are built with GLPI's official tooling: `glpi-virtualcapacity-<version>.tar.bz2` with a top-level `virtualcapacity/` folder, as the Marketplace requires. Tags are now plain versions (`1.1.0`).
- Licence headers state GPL version 3 or later, matching the project licence (they said version 2).

### Added
- PHPUnit tests for the capacity calculations and template rendering.
- GLPI's official plugin CI (install, PHPUnit, uninstall cleanliness on GLPI 11 with MySQL/MariaDB), PHPStan level 6, PHP-CS-Fixer, licence header checks.
- Release workflow, Dependabot, issue and pull request templates, Code of Conduct, support and security policies.

## [1.0.0] — 2026-07-28

### Added
- **Resource Capacity tab** on Computer records displaying a comprehensive Bootstrap 5 dashboard.
- **Six metric summary cards**: Physical RAM, Allocated RAM (VMs), Available RAM, CPU Cores, Physical Storage, Storage Summary.
- **Three utilisation progress bars**: RAM, CPU Core, and Disk utilisation with colour-coded thresholds (green < 60%, amber 60–79%, red ≥ 80%).
- **Physical Hard Drives table**: drive model/designation, type badge (SSD/HDD/NVMe), capacity, serial number, and total footer.
- **Logical Volumes table**: volume name, filesystem label, total size, free size, per-volume progress bar, and totals footer.
- **Virtual Machine Breakdown table**: per-VM RAM, vCPU allocations, storage allocated, RAM share bar, and aggregate totals / available (unallocated) footer rows.
- **Print Report button** in the tab toolbar — opens `front/report.php` in a new tab; no manual URL needed.
- **`front/report.php`**: standalone printable capacity report page with Back to Computer and Print / Export PDF buttons.
- **Hard drive capacity dual-source merge**: uses `GREATEST(per_item_capacity, model_default)` to always pick the best available capacity value.
- **Twig templates** under `templates/` — all HTML rendered via GLPI 11's `TemplateRenderer`; auto-registered under the `@virtualcapacity/` namespace.
  - `capacity_tab.html.twig` — root wrapper with unified toolbar.
  - `partials/metric_cards.html.twig` — six summary cards.
  - `partials/progress_bars.html.twig` — RAM / CPU / Disk utilisation bars.
  - `partials/storage_tables.html.twig` — physical drives and logical volumes tables.
  - `partials/vm_breakdown.html.twig` — VM breakdown table.
- **Three-layer architecture**: `Capacity.php` (data) · `CapacityRenderer.php` (controller) · Twig templates (view).
- **`Profile.php`**: tab registration (`CommonGLPI` interface) separated from the data layer; `Capacity` is a plain data class with no GLPI tab coupling.
- **CSS design tokens** (`:root` custom properties) for consistent heading and badge colours across all card headers.
- **`.vc-badge-count`**: unified count-badge style that adapts to coloured vs. neutral card headers.
- **CSS-only styling**: zero inline `style=""` attributes except dynamic progress-bar widths; all rules scoped under `.vc-tab`.
- **PSR-4 autoloading**: `GlpiPlugin\Virtualcapacity\` namespace mapped from `src/`.
- **`Glpi\DBAL\QueryExpression`**: uses the GLPI 11 namespaced DBAL class instead of the deprecated root-namespace `\QueryExpression`.
- **`BadRequestHttpException`**: uses `\Glpi\Exception\Http\BadRequestHttpException` instead of the deprecated `Html::displayErrorAndDie()`.
- **Marketplace XML**: `virtualcapacity.xml` with full metadata, English + French descriptions.
- **French (`fr_FR`) locale** and `en_GB` locale files.
- **GitHub Actions CI** pipeline: PHP lint, coding standards (PHP-CS-Fixer), and PHPStan static analysis.
- **`hook.php`**: install/uninstall lifecycle (creates/removes `GLPI_PLUGIN_DOC_DIR/virtualcapacity`).

### Compatibility
- GLPI 11.0.x
- PHP 8.2+

[Unreleased]: https://github.com/tahir242/virtualcapacity/compare/1.2.0...HEAD
[1.2.0]: https://github.com/tahir242/virtualcapacity/compare/1.1.2...1.2.0
[1.1.2]: https://github.com/tahir242/virtualcapacity/compare/1.1.1...1.1.2
[1.1.1]: https://github.com/tahir242/virtualcapacity/compare/1.1.0...1.1.1
[1.1.0]: https://github.com/tahir242/virtualcapacity/compare/v1.0.0...1.1.0
[1.0.0]: https://github.com/tahir242/virtualcapacity/releases/tag/v1.0.0
