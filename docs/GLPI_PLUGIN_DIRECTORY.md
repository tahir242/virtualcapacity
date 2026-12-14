# Publishing in the GLPI Plugin Directory and Marketplace

How this plugin meets the publication requirements, and the steps only the
maintainer can do. Sources:
[GLPI plugin tutorial — Publishing your plugin](https://glpi-developer-documentation.readthedocs.io/en/master/plugins/tutorial.html#plugin-publication),
[plugin requirements](https://glpi-developer-documentation.readthedocs.io/en/master/plugins/requirements.html),
[guidelines](https://glpi-developer-documentation.readthedocs.io/en/master/plugins/guidelines.html),
[GLPI 11 upgrade guide](https://glpi-developer-documentation.readthedocs.io/en/master/upgradeguides/glpi-11.0.html),
[CSP](https://glpi-developer-documentation.readthedocs.io/en/master/plugins/csp.html),
and the official [example plugin](https://github.com/pluginsGLPI/example).

## Requirements checklist

| Requirement | Where it is met |
|---|---|
| Public Git repository with an open-source licence | GitHub, GPL-3.0-or-later (`LICENSE`) |
| `setup.php` with `plugin_init_*` and `plugin_version_*`; `hook.php` with install/uninstall | `setup.php`, `hook.php` |
| Plugin key: lowercase letters only, equal to the folder name | `virtualcapacity` |
| Version constant and `requirements` block (GLPI min/max, PHP min) | `setup.php` |
| `README.md` describing features and installation; `LICENSE` | Repository root |
| Classes in `src/` with PSR-4 namespace `GlpiPlugin\Virtualcapacity` | `src/` |
| Public files in `public/`, served at `/plugins/virtualcapacity/` | `public/` |
| No `include inc/includes.php`, no `Plugin::getWebDir()`, no `exit()` | `front/report.php`, `src/` |
| No raw SQL (mandatory from GLPI 11) | `$DB->request()` only |
| Twig for templating | `templates/` |
| Permissions enforced in every `front/` file | `front/report.php`: `Computer::can($id, READ)` |
| No write access to the plugin folder | The plugin writes no files |
| GLPI coding standards, no errors from linters | PHP-CS-Fixer (example plugin config), PHPStan, parallel-lint in CI |
| CSP compatible | No inline scripts or handlers; `csp_compliant` declared |
| Translations under `locales/` | `en_GB`, `fr_FR` |
| XML description file, reachable at a raw URL | `virtualcapacity.xml` |
| Each XML version has a `download_url` to a public archive | Built by the Release workflow |
| Archive contains one top-level folder named after the key | Checked by the Release workflow |
| Compatible with a maintained GLPI version | GLPI 11.0.x, tested by GLPI's official plugin CI |

## Steps for the maintainer

These need the maintainer's own accounts and cannot be automated here.

1. **Publish release 1.1.0** (see [RELEASING.md](RELEASING.md)) so that the
   `download_url` in `virtualcapacity.xml` works.
2. **Refresh the screenshot** `misc/screenshots/capacity_tab.png` from a GLPI
   running 1.1.0 (it still shows 1.0.0). Use a test instance or hide real
   hostnames and serial numbers.
3. **Submit to the Plugin Directory**: create an account on
   <https://plugins.glpi-project.org/>, open **Submit a plugin**, and give the
   **raw** URL of the XML file:

   `https://raw.githubusercontent.com/tahir242/virtualcapacity/main/virtualcapacity.xml`

   (A `github.com/.../blob/...` URL is rejected.) The GLPI team reviews the
   submission before it is published.
4. **Request Marketplace availability** once the plugin is in the directory:
   directory plugins are not added to the Marketplace automatically. Email
   `glpi@teclib.com` asking for the plugin to be added to the on-premise
   Marketplace (and optionally the Cloud Marketplace, which has stricter security
   requirements).
5. After publication, update the README installation section to describe the
   Marketplace install.

The GLPI team may unpublish a plugin that stops meeting the requirements,
causes a major bug, or has a critical security vulnerability, so keep CI green
and handle security reports promptly.
