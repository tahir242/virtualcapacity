# Releasing

Versions follow [Semantic Versioning](https://semver.org/): `MAJOR.MINOR.PATCH`.
Tags are plain versions (`1.1.0`), as in GLPI's own plugins.

## Checklist

1. **Version** — set the new version in all three places:
   - `setup.php`: `define('PLUGIN_VIRTUALCAPACITY_VERSION', 'X.Y.Z');`
   - `virtualcapacity.xml`: add a `<version>` block at the top of `<versions>`:
     ```xml
     <version>
         <num>X.Y.Z</num>
         <compatibility>~11.0.0</compatibility>
         <download_url>https://github.com/tahir242/virtualcapacity/releases/download/X.Y.Z/glpi-virtualcapacity-X.Y.Z.tar.bz2</download_url>
     </version>
     ```
   - `CHANGELOG.md`: rename **[Unreleased]** to `## [X.Y.Z] — YYYY-MM-DD`, add a
     new empty **[Unreleased]** section, and update the comparison links at the bottom.
2. **GLPI compatibility** — if the release supports a new GLPI version, update
   `PLUGIN_VIRTUALCAPACITY_MAX_GLPI` in `setup.php`, the `<compatibility>` value,
   the CI `glpi-version`, and the README requirements table. Only declare
   versions that CI has passed on.
3. **Translations** — make sure `locales/virtualcapacity.pot` and every `.po` file
   contain all new strings.
4. **Checks** — `composer qa` passes and CI is green on `main`.
5. **Tag** from `main`:
   ```bash
   git tag -a X.Y.Z -m "Virtual Capacity X.Y.Z"
   git push origin X.Y.Z
   ```
6. The **Release** workflow checks that the tag matches `setup.php`, the XML and
   the changelog, builds `glpi-virtualcapacity-X.Y.Z.tar.bz2` with GLPI's
   official build action, checks that it contains a single top-level
   `virtualcapacity/` folder, and attaches it to a **draft** GitHub release.
7. Review the draft (download the archive, install it in a test GLPI), paste the
   changelog section into the notes, and **publish** it.
8. The GLPI Plugin Directory reads `virtualcapacity.xml` from `main`, so the new
   version appears there automatically once the release is published.

## Building a package locally

Requires Python 3 with `lxml`, `termcolor` and `gitpython`, plus `msgfmt` (gettext):

```bash
vendor/bin/plugin-release --assume-yes --dont-check --nogithub --nosign --release X.Y.Z
ls dist/
```

Files listed in `.ignore-release`, and the tool's defaults (`.github/`,
`tests/`, `tools/`, `phpunit.xml`, `phpstan.neon`, …), are left out of the package.
