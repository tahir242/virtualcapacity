# Contributing to Virtual Capacity

Thank you for considering contributing to this GLPI plugin!

## How to Contribute

### Reporting Bugs

Please use the [GitHub Issues](https://github.com/tahir242/virtualcapacity/issues) tracker to report bugs. Include:

- GLPI version
- PHP version
- Plugin version
- Steps to reproduce
- Expected vs. actual behaviour
- Any relevant log output (check `glpi/files/_log/php-errors.log`)

### Suggesting Features

Open an issue tagged `enhancement` describing:

- The problem you are trying to solve
- Your proposed solution
- Any alternatives considered

### Submitting Pull Requests

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/my-feature`
3. Follow the coding standards (see below)
4. Run the quality checks locally
5. Commit with a descriptive message
6. Open a PR against `main`

## Development Setup

```bash
# Clone into your GLPI plugins directory
cd /path/to/glpi/plugins
git clone https://github.com/tahir242/virtualcapacity.git
cd virtualcapacity

# Install dev dependencies
composer install

# Run quality checks
composer run lint       # PHP syntax check
composer run cs         # Coding standards (dry run)
composer run phpstan    # Static analysis
composer run qa         # All checks together
```

## Coding Standards

This project follows the [GLPI Coding Standards](https://glpi-developer-documentation.readthedocs.io/en/master/codingstandards.html):

- **PSR-12** style enforced by `php-cs-fixer` (config in `.php-cs-fixer.php`)
- **Strict types** declared in every `src/` file (`declare(strict_types=1);`)
- **No inline `style=""`** attributes — all CSS belongs in `public/virtualcapacity.css`
- **All HTML output** belongs in `src/CapacityRenderer.php` or `front/*.php` — never in data classes
- **PHPDoc** on every public method
- **`htmlspecialchars()`** on every user-supplied string before output

## Directory Structure

```
virtualcapacity/
├── front/                # Direct-URL PHP pages (view layer)
│   └── report.php        # Standalone printable report
├── locales/              # gettext locale files
├── misc/                 # Logo and screenshots for marketplace
├── public/               # Web-accessible assets (served by GLPI router)
│   ├── pics/             # Icons
│   └── virtualcapacity.css
├── src/                  # PSR-4 autoloaded classes
│   ├── Capacity.php      # Tab registration + data layer
│   └── CapacityRenderer.php  # HTML presentation layer
├── tools/                # Developer utilities
├── hook.php              # Plugin lifecycle (install/uninstall)
└── setup.php             # Plugin metadata and hook registration
```

## Translations

- POT template: `locales/virtualcapacity.pot`
- Add a new locale: copy `locales/en_GB.po` → `locales/<locale>.po`, translate, then compile to `.mo`

```bash
# Regenerate the POT template
bash tools/extract_template.sh

# Compile a PO file to MO
msgfmt locales/fr_FR.po -o locales/fr_FR.mo
```

## License

By contributing, you agree your changes will be licensed under the [GPL v3+](LICENSE).
