<p align="center">
  <img src="misc/logo-256.png" alt="Virtual Capacity logo" width="96" height="96">
</p>

<h1 align="center">Virtual Capacity for GLPI</h1>

<p align="center">
  See at a glance how much of a hypervisor's RAM, CPU and storage its virtual machines use — and when they are overcommitted.
</p>

<p align="center">
  <a href="https://github.com/tahir242/virtualcapacity/actions/workflows/continuous-integration.yml"><img src="https://github.com/tahir242/virtualcapacity/actions/workflows/continuous-integration.yml/badge.svg" alt="Continuous integration"></a>
  <a href="https://github.com/tahir242/virtualcapacity/releases/latest"><img src="https://img.shields.io/github/v/release/tahir242/virtualcapacity?sort=semver" alt="Latest release"></a>
  <img src="https://img.shields.io/badge/GLPI-11.0.x-blue" alt="GLPI 11.0.x">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777bb4" alt="PHP 8.2+">
  <a href="LICENSE"><img src="https://img.shields.io/github/license/tahir242/virtualcapacity" alt="Licence: GPL-3.0-or-later"></a>
</p>

---

**Virtual Capacity** is a [GLPI](https://glpi-project.org/) 11 plugin for IT
teams who run hypervisors and already inventory them, with their virtual
machines, in GLPI. It adds a **Resource Capacity** tab to every computer
that hosts virtual machines, comparing the host's physical resources with what
its VMs are allocated — no extra agent, no extra database tables.

![The Resource Capacity tab on a hypervisor (sample data)](misc/screenshots/capacity_tab.png)

## Features

- **RAM** — physical memory, memory allocated to VMs, and what is left, or by
  how much the host is overcommitted.
- **CPU** — physical cores, vCPUs allocated and the vCPU:core ratio.
- **Storage** — physical drives (SSD / HDD / NVMe), logical volumes with usage
  bars, and storage allocated to VMs.
- **VM breakdown** — RAM, vCPUs, storage and RAM share of every VM on the host.
- **Printable report** — the same view on its own page, ready to print or save
  as PDF for capacity reviews.
- **Clear warnings** — green below 60 %, amber from 60 %, red from 80 % and
  whenever a resource is overcommitted.
- **Read-only and safe** — reads GLPI's existing inventory, writes nothing, and
  respects GLPI's Computer rights and entities.
- **Translated** — English, French and Simplified Chinese; more languages welcome.

## Requirements

| Component | Version |
|---|---|
| GLPI | 11.0.x |
| PHP | 8.2 or later (as required by GLPI 11) |
| Inventory | Hosts and their virtual machines inventoried in GLPI, e.g. by [GLPI Agent](https://glpi-agent.readthedocs.io/) |

## Installation

### From a release archive

1. Download `glpi-virtualcapacity-<version>.tar.bz2` from the
   [releases page](https://github.com/tahir242/virtualcapacity/releases).
2. Extract it into GLPI's `plugins/` folder. It creates `plugins/virtualcapacity/`:

   ```bash
   cd /path/to/glpi/plugins
   tar -xjf glpi-virtualcapacity-1.1.0.tar.bz2
   ```

3. In GLPI, open **Setup → Plugins**, then **Install** and **Enable**
   *Virtual Capacity*. Or from the command line:

   ```bash
   php bin/console plugin:install --username=<glpi-admin-login> virtualcapacity
   php bin/console plugin:activate virtualcapacity
   ```

The plugin has not been submitted to the GLPI Plugin Directory or the
Marketplace yet. Once it is listed there, it can be installed from
**Setup → Plugins → Marketplace**.

### From source (for development)

```bash
cd /path/to/glpi/plugins
git clone https://github.com/tahir242/virtualcapacity.git
cd virtualcapacity
composer install
```

See [CONTRIBUTING.md](CONTRIBUTING.md) for the development workflow.

### Upgrading

Replace the `plugins/virtualcapacity/` folder with the new release, then open
**Setup → Plugins** and click **Update** if GLPI asks for it. The plugin keeps
no data of its own, so nothing is lost.

### Uninstalling

**Setup → Plugins → Virtual Capacity → Disable → Uninstall**, then delete the
`plugins/virtualcapacity/` folder. No tables or settings are left behind.

## Usage

1. Open **Assets → Computers** and select a hypervisor, a computer whose
   **Virtualization** tab lists virtual machines.
2. Open the **Resource Capacity** tab.
3. Click **Print Report** for the printable page, then **Print / Export PDF**.

The report page can also be opened directly:
`https://<your-glpi>/plugins/virtualcapacity/front/report.php?computers_id=<id>`.

## How the figures are calculated

All figures come from GLPI's core inventory tables; nothing is stored by the plugin.

| Figure | Source | Rule |
|---|---|---|
| Physical RAM | Computer → Components → Memory | Sum of module sizes; the memory model's default size is used when a module has no size |
| Physical cores | Components → Processors | Sum of cores per processor; the model's default core count is used when empty |
| Physical storage | Components → Hard drives | Sum of drive capacities (the larger of the drive's and its model's capacity) |
| Volumes | Volumes tab | Size and free space of each mounted volume |
| VM RAM / vCPUs | Virtualization tab | Sum over the host's virtual machines |
| VM storage | The VM's own computer record | Matched by the VM's UUID, within the user's entities; "N/A" when no match |
| Available | Physical − allocated | Shown as "Overcommitted / Over by" when negative |

Usage percentages are not capped: a host whose VMs have 12 vCPUs on 6 cores
shows **200 %**. Unallocated storage is shown as **Unknown** when the storage
of any VM cannot be resolved, rather than overstating what is free.

## Permissions and security

- The tab appears inside a computer only for users who can already open that computer.
- The report page requires a GLPI login and checks the Computer read right and
  the user's entities for the requested computer.
- The plugin uses GLPI's query builder, Twig auto-escaping and no inline scripts
  (it is compatible with GLPI's Content Security Policy).

Report vulnerabilities privately, as described in [SECURITY.md](SECURITY.md).

## FAQ

**The Resource Capacity tab does not appear.**
It is shown only on computers that host at least one virtual machine. Check the
computer's **Virtualization** tab, and that the plugin is enabled in **Setup → Plugins**.

**RAM or cores show "N/A".**
GLPI has no memory or processor components recorded for that host. Run an
inventory with GLPI Agent, or add the components manually.

**A VM's storage shows "N/A".**
The VM's own computer record could not be found by UUID, or it is in an entity
you cannot see. Inventory the VM itself (GLPI Agent inside the guest), and make
sure its UUID matches the one the hypervisor reports.

**The numbers differ from my hypervisor's console.**
The plugin shows what GLPI's inventory contains, which is as fresh as the last
inventory run. Sizes use binary units (1 GB = 1024 MB).

## Contributing

Contributions are welcome — code, translations, documentation, bug reports and
ideas. Start with [CONTRIBUTING.md](CONTRIBUTING.md) and issues labelled
[`good first issue`](https://github.com/tahir242/virtualcapacity/labels/good%20first%20issue).
Everyone taking part follows the [Code of Conduct](CODE_OF_CONDUCT.md).
For questions and help, see [SUPPORT.md](SUPPORT.md).

## Changelog

See [CHANGELOG.md](CHANGELOG.md). Versions follow [Semantic Versioning](https://semver.org/).

## Licence

Virtual Capacity is free software, released under the
[GNU General Public License v3.0 or later](LICENSE).
