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

$poFile = $argv[1] ?? 'locales/fr_FR.po';
$moFile = $argv[2] ?? 'locales/fr_FR.mo';

$po = file_get_contents($poFile);
if ($po === false) {
    fwrite(STDERR, "ERROR: cannot read {$poFile}\n");
    exit(1);
}

// ── Parse all msgid / msgstr pairs ───────────────────────────────────
// Handles simple single-line and multi-line (continued) strings.
$translations = [];
$lines        = explode("\n", str_replace("\r\n", "\n", $po));
$i            = 0;
$total        = count($lines);

function readString(array $lines, int &$i, int $total): string
{
    $result = '';
    // Consume all adjacent quoted lines
    while ($i < $total && preg_match('/^"(.*)"$/', rtrim($lines[$i]), $m)) {
        $result .= stripcslashes($m[1]);
        $i++;
    }
    return $result;
}

while ($i < $total) {
    $line = rtrim($lines[$i]);

    // Skip comments, blank lines, and headers
    if ($line === '' || $line[0] === '#' || str_starts_with($line, 'msgctxt')) {
        $i++;
        continue;
    }

    if (str_starts_with($line, 'msgid ')) {
        // Parse msgid
        $rawId = substr($line, 6);
        // If the value starts on the same line (e.g. msgid "foo")
        $id = '';
        if (preg_match('/^"(.*)"$/', rtrim($rawId), $m)) {
            $id = stripcslashes($m[1]);
            $i++;
        }
        // Consume continuation lines
        while ($i < $total && preg_match('/^"(.*)"$/', rtrim($lines[$i]), $m)) {
            $id .= stripcslashes($m[1]);
            $i++;
        }

        // Skip blank: the header entry
        if ($id === '') {
            continue;
        }

        // Expect msgstr next (skip blanks)
        while ($i < $total && rtrim($lines[$i]) === '') {
            $i++;
        }

        if ($i < $total && str_starts_with(rtrim($lines[$i]), 'msgstr ')) {
            $rawStr = substr(rtrim($lines[$i]), 7);
            $str    = '';
            if (preg_match('/^"(.*)"$/', rtrim($rawStr), $m)) {
                $str = stripcslashes($m[1]);
                $i++;
            }
            // Continuation lines
            while ($i < $total && preg_match('/^"(.*)"$/', rtrim($lines[$i]), $m)) {
                $str .= stripcslashes($m[1]);
                $i++;
            }

            if ($str !== '') {
                $translations[$id] = $str;
            }
        }
        continue;
    }

    $i++;
}

$count = count($translations);
if ($count === 0) {
    fwrite(STDERR, "WARNING: no translations found in {$poFile}\n");
    exit(0);
}

ksort($translations);
$ids  = array_keys($translations);
$strs = array_values($translations);

// ── Build string tables ───────────────────────────────────────────────
$idTable  = '';
$strTable = '';
$idIndex  = [];
$strIndex = [];

foreach ($ids as $id) {
    $idIndex[]  = [strlen($id), strlen($idTable)];
    $idTable   .= $id . "\0";
}
foreach ($strs as $str) {
    $strIndex[]  = [strlen($str), strlen($strTable)];
    $strTable   .= $str . "\0";
}

// ── Calculate byte offsets ────────────────────────────────────────────
$headerSize = 7 * 4;              // 7 x uint32
$idIdxOff   = $headerSize;        // original string index
$strIdxOff  = $idIdxOff  + $count * 8;  // translated string index
$idDataOff  = $strIdxOff + $count * 8;  // original string data
$strDataOff = $idDataOff + strlen($idTable); // translated string data

// ── Assemble binary (little-endian GNU MO) ───────────────────────────
$mo  = pack('V', 0x950412de);   // magic
$mo .= pack('V', 0);            // revision
$mo .= pack('V', $count);
$mo .= pack('V', $idIdxOff);
$mo .= pack('V', $strIdxOff);
$mo .= pack('V', 0);            // hash table size (unused)
$mo .= pack('V', 0);            // hash table offset (unused)

foreach ($idIndex as [$len, $off]) {
    $mo .= pack('VV', $len, $idDataOff  + $off);
}
foreach ($strIndex as [$len, $off]) {
    $mo .= pack('VV', $len, $strDataOff + $off);
}

$mo .= $idTable . $strTable;

// ── Write output ──────────────────────────────────────────────────────
if (file_put_contents($moFile, $mo) === false) {
    fwrite(STDERR, "ERROR: cannot write {$moFile}\n");
    exit(1);
}

echo "OK: compiled {$count} strings → {$moFile}" . PHP_EOL;
