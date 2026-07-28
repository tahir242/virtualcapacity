# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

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

[Unreleased]: https://github.com/tahir242/virtualcapacity/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/tahir242/virtualcapacity/releases/tag/v1.0.0
