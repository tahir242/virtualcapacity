<?php

/**
 * -------------------------------------------------------------------------
 * Virtual Capacity plugin for GLPI
 * -------------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of Virtual Capacity.
 *
 * Virtual Capacity is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Virtual Capacity is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Virtual Capacity. If not, see <https://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2022-2026 by Virtual Capacity plugin team.
 * @license   GPLv3+ https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/tahir242/virtualcapacity
 * -------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace GlpiPlugin\Virtualcapacity\Tests\Unit;

use GlpiPlugin\Virtualcapacity\CapacityRenderer;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Renders the real Twig templates with buildViewData() output, the way
 * CapacityRenderer::render() does inside GLPI. Catches template errors
 * (unknown variables, syntax) and checks escaping and the visible states.
 */
final class TemplateRenderTest extends TestCase
{
    /**
     * @param array<string, mixed> $raw
     */
    private function render(array $raw, bool $printMode = false, string $computerName = 'host01'): string
    {
        $loader = new FilesystemLoader();
        $loader->addPath(dirname(__DIR__, 2) . '/templates', 'virtualcapacity');
        $twig = new Environment($loader, ['strict_variables' => true, 'autoescape' => 'html']);

        return $twig->render(
            '@virtualcapacity/capacity_tab.html.twig',
            CapacityRenderer::buildViewData($raw, $printMode) + [
                'computer_id' => 2,
                'computer_name' => $computerName,
                'back_url' => '/front/computer.form.php?id=2',
                'report_url' => '/plugins/virtualcapacity/front/report.php?computers_id=2',
                'generated_at' => $printMode ? '2026-01-01 00:00' : '',
            ],
        );
    }

    public function testTabRendersWithReportLink(): void
    {
        $html = $this->render(Fixtures::host());

        self::assertStringContainsString('Resource Capacity', $html);
        self::assertStringContainsString('/plugins/virtualcapacity/front/report.php?computers_id=2', $html);
        self::assertStringContainsString('vCPU:core ratio 0.2:1', $html);
        self::assertStringNotContainsString('data-vc-action="print"', $html);
    }

    public function testReportPageHasPrintButtonWithoutInlineHandler(): void
    {
        $html = $this->render(Fixtures::host(), true);

        self::assertStringContainsString('data-vc-action="print"', $html);
        self::assertStringContainsString('Back to Computer', $html);
        self::assertStringNotContainsString('onclick', $html, 'Inline handlers break under CSP');
    }

    public function testOvercommitIsVisible(): void
    {
        $html = $this->render(Fixtures::host(['phys_cores' => 2, 'alloc_vcpu' => 8]));

        self::assertStringContainsString('400%', $html);
        self::assertStringContainsString('Over by: 6 vCPUs', $html);
    }

    public function testMissingHardwareDataShowsNotAvailable(): void
    {
        $html = $this->render(Fixtures::host(['phys_ram_mb' => 0, 'phys_cores' => 0]));

        self::assertStringContainsString('No memory recorded for this host.', $html);
        self::assertStringContainsString('No processor cores recorded for this host.', $html);
    }

    public function testEmptyStates(): void
    {
        $html = $this->render(Fixtures::host(['drives' => [], 'volumes' => [], 'vms' => []]));

        self::assertStringContainsString('No physical hard drives found for this host.', $html);
        self::assertStringContainsString('No logical volumes found for this host.', $html);
        self::assertStringContainsString('No virtual machines linked to this host.', $html);
    }

    public function testSmallBarLabelsSitOutsideTheBar(): void
    {
        $html = $this->render(Fixtures::host([
            'alloc_ram_mb' => 4096,
            'vms' => [['name' => 'small-vm', 'ram' => 4096, 'vcpu' => 1, 'storage' => 0]],
            'volumes' => [
                ['name' => 'C:', 'mountpoint' => 'C:', 'filesystem' => 'NTFS', 'totalsize_mb' => 100000, 'freesize_mb' => 95000],
            ],
        ]));

        // A 3 % bar is too narrow to hold its own label, so the label is beside it.
        self::assertStringContainsString('<span class="vc-bar-value">3%</span>', $html);
        self::assertStringContainsString('<span class="vc-bar-value">5%</span>', $html);
        self::assertDoesNotMatchRegularExpression(
            '/vc-progress-sm[^>]*>\s*<div class="progress-bar[^"]*"[^>]*>\s*\d/',
            $html,
            'Small table bars must not hold their own label',
        );
    }

    public function testInventoryValuesAreEscaped(): void
    {
        $payload = '<script>alert(1)</script>';
        $html = $this->render(
            Fixtures::host([
                'vms' => [['name' => $payload, 'ram' => 1024, 'vcpu' => 1, 'storage' => 0]],
                'drives' => [['designation' => $payload, 'type_name' => 'SSD', 'capacity_mb' => 1, 'serial' => $payload]],
            ]),
            true,
            $payload,
        );

        self::assertStringNotContainsString($payload, $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }
}
