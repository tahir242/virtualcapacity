# Security policy

## Supported versions

| Version | Supported |
| ------- | --------- |
| 1.1.x   | ✅ Security fixes |
| 1.0.x   | ❌ Please upgrade to 1.1.x |

## Reporting a vulnerability

**Do not report security vulnerabilities in public GitHub issues.**

Report privately, by either:

- GitHub's private vulnerability reporting: **Security → Report a vulnerability**
  on this repository (when enabled), or
- email to **tahir.alichana@gmail.com** with "virtualcapacity security" in the subject.

Please include the plugin, GLPI and PHP versions, a description, steps to
reproduce, and the impact you expect (for example: which GLPI profile can see
data it should not).

This is a volunteer-maintained project. The maintainer aims to acknowledge
reports within 7 days, then to confirm the issue, prepare a fix and publish a
patched release, and will credit you in the release notes unless you ask not
to be named.

## Security model

What the plugin does, so reports can be checked against it:

- **Read-only.** It reads GLPI core inventory tables (memory, processors, hard
  drives, volumes, virtual machines). It creates no tables and writes no data.
- **Access control.** The tab is shown only inside a Computer record the user
  can already open. The report page (`front/report.php`) is reached only by
  authenticated users (GLPI 11's firewall) and checks `Computer::can($id, READ)`,
  which enforces both the Computer read right and the user's entities.
  VM-to-computer UUID matching is restricted to the user's entities.
- **Queries** use GLPI's query builder (`$DB->request()`), never raw SQL with
  user input. The only request parameter, `computers_id`, must be a positive
  integer.
- **Output** is rendered by Twig with auto-escaping; no value is marked raw.
- **Content Security Policy.** No inline scripts or event handlers; the plugin
  declares `csp_compliant`.
