# Contributing to Virtual Capacity

Thanks for your interest! Bug reports, fixes, translations, documentation and
ideas are all welcome. By taking part you agree to follow the
[Code of Conduct](CODE_OF_CONDUCT.md).

New here? Look for issues labelled
[`good first issue`](https://github.com/tahir242/virtualcapacity/labels/good%20first%20issue)
or [`help wanted`](https://github.com/tahir242/virtualcapacity/labels/help%20wanted),
and comment on one before starting so work is not duplicated.

## Development setup

The plugin is developed **inside a GLPI 11 installation**, as GLPI's own CI
does: PHPStan reads GLPI's source from `../../src`.

```bash
cd /path/to/glpi/plugins
git clone https://github.com/tahir242/virtualcapacity.git
cd virtualcapacity
composer install
```

Then in GLPI: **Setup → Plugins → Virtual Capacity → Install → Enable**.

Requirements: PHP 8.2+, Composer 2, a GLPI 11.0.x instance (a release
archive is enough).

## Checks

Run everything CI runs with one command:

```bash
composer qa
```

| Command | What it checks |
|---|---|
| `composer lint` | PHP syntax (parallel-lint) |
| `composer cs` / `composer cs-fix` | Code style: PER-CS 2.0, same config as GLPI's example plugin |
| `composer headers` / `composer headers-fix` | GPLv3+ licence header in every source file (`tools/HEADER`) |
| `composer phpstan` | Static analysis, level 6, against GLPI's source |
| `composer test` | PHPUnit unit tests (no database needed) |

Pull requests are also checked by
[GLPI's official plugin CI](https://github.com/glpi-project/plugin-ci-workflows),
which installs, enables and uninstalls the plugin in a real GLPI with
MySQL/MariaDB, and requires a `CHANGELOG.md` entry.

## Architecture

```
setup.php                 Plugin metadata, requirements, hook registration
hook.php                  Install / uninstall (the plugin has no tables)
front/report.php          Printable report page (rights + entity checked)
src/Capacity.php          Data layer: read-only queries on GLPI core tables
src/CapacityRenderer.php  render(): fetch + display; buildViewData(): pure maths
src/CapacityTab.php       Adds the tab to computers that host VMs
templates/                Twig views (auto-escaped)
public/                   CSS and JS served at /plugins/virtualcapacity/
locales/                  gettext translations (.pot, .po)
tests/Unit/               PHPUnit tests for buildViewData() and the templates
```

Guidelines:

- Put calculations in `CapacityRenderer::buildViewData()` and cover them with a
  test in `tests/Unit/CapacityRendererTest.php`.
- Keep HTML in Twig templates; never mark values `|raw`.
- Use GLPI's query builder (`$DB->request()`), never raw SQL.
- No inline `<script>` or `onclick`: GLPI enforces a Content Security Policy.
- Every user-facing string goes through `__('…', 'virtualcapacity')`.

## Translations

Source strings live in `locales/virtualcapacity.pot`; each language has a
`locales/<lang>.po` file. To add a language, copy the `.pot` to
`locales/<ll_CC>.po`, translate it, and list `<lang>ll_CC</lang>` in
`virtualcapacity.xml`. `.mo` files are not committed: the release build
compiles them, and for local testing run
`php tools/compile_mo.php locales/<ll_CC>.po locales/<ll_CC>.mo`.

## Pull requests

1. Fork, then branch from `main` (`fix/…`, `feat/…`, `docs/…`).
2. Keep each pull request focused on one change.
3. Add or update tests, and an entry under **[Unreleased]** in `CHANGELOG.md`.
4. Run `composer qa`.
5. Open the pull request and fill in the template.

Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/)
(`fix:`, `feat:`, `docs:`, `test:`, `refactor:`, `chore:`).

## Releases

Releases follow [Semantic Versioning](https://semver.org/) and are tagged from
`main` with the plain version number (`1.2.0`, not `v1.2.0`):

1. Set the version in `setup.php`, add a `<version>` entry to
   `virtualcapacity.xml`, and move the **[Unreleased]** changelog entries
   under the new version.
2. Push the tag. The Release workflow checks that the three versions match,
   builds `glpi-virtualcapacity-<version>.tar.bz2` and creates a draft release.
3. Review the draft and publish it.

## Licence

Contributions are licensed under the [GNU GPL v3 or later](LICENSE), the
licence of the project.
