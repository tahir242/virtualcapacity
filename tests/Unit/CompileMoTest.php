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

use PHPUnit\Framework\TestCase;

final class CompileMoTest extends TestCase
{
    public function testPluralEntriesAreCompiled(): void
    {
        $po = <<<'PO'
msgid ""
msgstr ""
"Content-Type: text/plain; charset=UTF-8\n"
"Plural-Forms: nplurals=2; plural=(n > 1);\n"

msgid "Total"
msgstr "Total FR"

msgid "%d VM"
msgid_plural "%d VMs"
msgstr[0] "%d machine"
msgstr[1] "%d machines"

msgid "Untranslated"
msgstr ""

msgid "drive"
msgid_plural "drives"
msgstr[0] ""
msgstr[1] ""
PO;

        $base   = sys_get_temp_dir() . '/virtualcapacity-compile-mo-' . uniqid('', true);
        $poFile = $base . '.po';
        $moFile = $base . '.mo';
        self::assertNotFalse(file_put_contents($poFile, $po));

        try {
            $script  = dirname(__DIR__, 2) . '/tools/compile_mo.php';
            $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script)
                . ' ' . escapeshellarg($poFile) . ' ' . escapeshellarg($moFile) . ' 2>&1';
            exec($command, $output, $exitCode);
            self::assertSame(0, $exitCode, implode("\n", $output));

            $mo = file_get_contents($moFile);
            self::assertNotFalse($mo);
            $entries = self::readMo($mo);
        } finally {
            @unlink($poFile);
            @unlink($moFile);
        }

        self::assertCount(3, $entries);
        self::assertStringContainsString(
            'Plural-Forms: nplurals=2; plural=(n > 1);',
            $entries[''] ?? '',
        );
        self::assertSame('Total FR', $entries['Total'] ?? null);
        self::assertSame("%d machine\0%d machines", $entries["%d VM\0%d VMs"] ?? null);
        self::assertArrayNotHasKey('Untranslated', $entries);
        self::assertArrayNotHasKey("drive\0drives", $entries);
    }

    /**
     * @return array<string, string>
     */
    private static function readMo(string $mo): array
    {
        $header = unpack('V7', substr($mo, 0, 28));
        self::assertIsArray($header);
        self::assertSame(0x950412de, $header[1]);

        $entries = [];
        for ($n = 0; $n < $header[3]; $n++) {
            [$idLength, $idPos]   = array_values(unpack('V2', substr($mo, $header[4] + $n * 8, 8)));
            [$strLength, $strPos] = array_values(unpack('V2', substr($mo, $header[5] + $n * 8, 8)));
            $entries[substr($mo, $idPos, $idLength)] = substr($mo, $strPos, $strLength);
        }
        return $entries;
    }
}
