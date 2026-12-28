<?php

namespace App\Support;

use RuntimeException;

/**
 * Pure-PHP, zero-dependency ISO/IEC 18004 QR Code SVG generator.
 * Supports Byte mode, Error Correction Level M (15%), Versions 1..10 (up to 213 bytes).
 * Never sends secrets to external APIs.
 */
class QrCodeSvg
{
    /**
     * Level M specifications per version [version => [totalCodewords, ecPerBlock, g1Blocks, g1Data, g2Blocks, g2Data]].
     * Exact values from ISO/IEC 18004 Table 9.
     *
     * @var array<int, array{0:int,1:int,2:int,3:int,4:int,5:int}>
     */
    private const VERSION_SPEC_M = [
        1 => [26, 10, 1, 16, 0, 0],
        2 => [44, 16, 1, 28, 0, 0],
        3 => [70, 26, 1, 44, 0, 0],
        4 => [100, 18, 2, 32, 0, 0],
        5 => [134, 24, 2, 43, 0, 0],
        6 => [172, 16, 4, 27, 0, 0],
        7 => [196, 18, 4, 31, 0, 0],
        8 => [242, 22, 2, 38, 2, 39],
        9 => [292, 22, 3, 36, 2, 37],
        10 => [346, 26, 4, 43, 1, 44],
    ];

    /**
     * Alignment pattern center coordinates per version (ISO/IEC 18004 Table E.1).
     *
     * @var array<int, array<int, int>>
     */
    private const ALIGNMENT = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /**
     * Render a crisp inline SVG string for the given payload.
     */
    public static function render(string $data, int $size = 200, int $quietZone = 4): string
    {
        $matrix = self::encode($data);
        $count = count($matrix);
        $total = $count + $quietZone * 2;
        $paths = [];

        for ($r = 0; $r < $count; $r++) {
            for ($c = 0; $c < $count; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $quietZone;
                    $y = $r + $quietZone;
                    $paths[] = "M{$x},{$y}h1v1h-1z";
                }
            }
        }

        $d = implode('', $paths);
        $s = max(120, $size);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" shape-rendering="crispEdges" role="img" aria-label="QR Code">'
            . '<rect width="%1$d" height="%1$d" fill="#ffffff"/>'
            . '<path d="%3$s" fill="#000000"/>'
            . '</svg>',
            $total,
            $s,
            $d
        );
    }

    /**
     * Encode data into a square boolean module matrix (true = dark module).
     *
     * @return array<int, array<int, bool>>
     */
    public static function encode(string $data): array
    {
        $bytes = array_values(unpack('C*', $data) ?: []);
        $len = count($bytes);
        $version = self::chooseVersion($len);
        $spec = self::VERSION_SPEC_M[$version];
        [, $ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data] = $spec;
        $dataCapacity = $g1Blocks * $g1Data + $g2Blocks * $g2Data;

        // Build bit stream: Byte mode (0100) + char count + bytes + terminator + pad bytes
        $bits = '0100';
        $countBits = $version <= 9 ? 8 : 16;
        $bits .= str_pad(decbin($len), $countBits, '0', STR_PAD_LEFT);
        foreach ($bytes as $b) {
            $bits .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT);
        }

        $capacityBits = $dataCapacity * 8;
        $termLen = min(4, $capacityBits - strlen($bits));
        $bits .= str_repeat('0', max(0, $termLen));
        $rem = strlen($bits) % 8;
        if ($rem !== 0) {
            $bits .= str_repeat('0', 8 - $rem);
        }

        $codewords = [];
        for ($i = 0, $bLen = strlen($bits); $i < $bLen; $i += 8) {
            $codewords[] = bindec(substr($bits, $i, 8));
        }
        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($codewords) < $dataCapacity) {
            $codewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        // Split into blocks and compute Reed-Solomon ECC per block
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;
        for ($i = 0; $i < $g1Blocks; $i++) {
            $block = array_slice($codewords, $offset, $g1Data);
            $offset += $g1Data;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::rsEncode($block, $ecPerBlock);
        }
        for ($i = 0; $i < $g2Blocks; $i++) {
            $block = array_slice($codewords, $offset, $g2Data);
            $offset += $g2Data;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::rsEncode($block, $ecPerBlock);
        }

        // Interleave data & ECC codewords
        $stream = [];
        $maxDataLen = max($g1Data, $g2Data);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $stream[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($ecBlocks as $block) {
                $stream[] = $block[$i];
            }
        }

        $finalBits = '';
        foreach ($stream as $cw) {
            $finalBits .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        }

        // Build base matrix with function patterns
        $size = 17 + 4 * $version;
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        self::placeFinder($modules, $reserved, 0, 0);
        self::placeFinder($modules, $reserved, 0, $size - 7);
        self::placeFinder($modules, $reserved, $size - 7, 0);

        // Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $val = ($i % 2 === 0);
            $modules[6][$i] = $val;
            $reserved[6][$i] = true;
            $modules[$i][6] = $val;
            $reserved[$i][6] = true;
        }

        // Alignment patterns (skip only the 3 positions overlapping finder patterns)
        $coords = self::ALIGNMENT[$version];
        $lastCoordIdx = count($coords) - 1;
        foreach ($coords as $ri => $ar) {
            foreach ($coords as $ci => $ac) {
                $overlapsFinder = (
                    ($ri === 0 && $ci === 0)
                    || ($ri === 0 && $ci === $lastCoordIdx)
                    || ($ri === $lastCoordIdx && $ci === 0)
                );
                if ($overlapsFinder) {
                    continue;
                }
                self::placeAlignment($modules, $reserved, $ar, $ac);
            }
        }

        // Dark module
        $modules[$size - 8][8] = true;
        $reserved[$size - 8][8] = true;

        // Reserve format info areas
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }

        // Version info (versions >= 7)
        if ($version >= 7) {
            self::placeVersionInfo($modules, $reserved, $version, $size);
        }

        // Place data bits in zig-zag columns right to left
        $bitIdx = 0;
        $bitTotal = strlen($finalBits);
        $upward = true;
        for ($col = $size - 1; $col >= 1; $col -= 2) {
            if ($col === 6) {
                $col = 5;
            }
            for ($step = 0; $step < $size; $step++) {
                $row = $upward ? ($size - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $col - $dx;
                    if (!$reserved[$row][$c]) {
                        $modules[$row][$c] = $bitIdx < $bitTotal && $finalBits[$bitIdx] === '1';
                        $bitIdx++;
                    }
                }
            }
            $upward = !$upward;
        }

        // Evaluate all 8 mask patterns and choose lowest ISO penalty
        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        $bestMatrix = $modules;
        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMask($modules, $reserved, $mask, $size);
            self::placeFormatInfo($candidate, $mask, $size);
            $score = self::penaltyScore($candidate, $size);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        unset($bestMask);

        return $bestMatrix;
    }

    private static function chooseVersion(int $byteLength): int
    {
        for ($v = 1; $v <= 10; $v++) {
            [, , $g1Blocks, $g1Data, $g2Blocks, $g2Data] = self::VERSION_SPEC_M[$v];
            $totalDataBytes = $g1Blocks * $g1Data + $g2Blocks * $g2Data;
            $headerBits = 4 + ($v <= 9 ? 8 : 16);
            $usableBytes = intdiv($totalDataBytes * 8 - $headerBits, 8);
            if ($byteLength <= $usableBytes) {
                return $v;
            }
        }

        throw new RuntimeException('QR code payload exceeds maximum capacity (Version 10-M).');
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $reserved
     */
    private static function placeFinder(array &$modules, array &$reserved, int $top, int $left): void
    {
        $size = count($modules);
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $r = $top + $dr;
                $c = $left + $dc;
                if ($r < 0 || $r >= $size || $c < 0 || $c >= $size) {
                    continue;
                }
                $isDark = (
                    ($dr >= 0 && $dr <= 6 && ($dc === 0 || $dc === 6))
                    || ($dc >= 0 && $dc <= 6 && ($dr === 0 || $dr === 6))
                    || ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4)
                );
                $modules[$r][$c] = $isDark;
                $reserved[$r][$c] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $reserved
     */
    private static function placeAlignment(array &$modules, array &$reserved, int $cr, int $cc): void
    {
        for ($dr = -2; $dr <= 2; $dr++) {
            for ($dc = -2; $dc <= 2; $dc++) {
                $r = $cr + $dr;
                $c = $cc + $dc;
                $dist = max(abs($dr), abs($dc));
                $modules[$r][$c] = ($dist === 2 || $dist === 0);
                $reserved[$r][$c] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $reserved
     */
    private static function placeVersionInfo(array &$modules, array &$reserved, int $version, int $size): void
    {
        $bits = self::bchEncode($version, 12, 0x1F25);
        for ($i = 0; $i < 18; $i++) {
            $bit = (($bits >> $i) & 1) === 1;
            $r = intdiv($i, 3);
            $c = $size - 11 + ($i % 3);
            $modules[$r][$c] = $bit;
            $reserved[$r][$c] = true;
            $modules[$c][$r] = $bit;
            $reserved[$c][$r] = true;
        }
    }

    /**
     * Format info for ECC level M (indicator 00) + mask (0..7).
     *
     * @param  array<int, array<int, bool>>  $modules
     */
    private static function placeFormatInfo(array &$modules, int $mask, int $size): void
    {
        $data = (0b00 << 3) | $mask;
        $bits = self::bchEncode($data, 10, 0x537) ^ 0x5412;

        // Top-left copy (LSB at bit 0)
        for ($i = 0; $i < 6; $i++) {
            $modules[$i][8] = (($bits >> $i) & 1) === 1;
        }
        $modules[7][8] = (($bits >> 6) & 1) === 1;
        $modules[8][8] = (($bits >> 7) & 1) === 1;
        $modules[8][7] = (($bits >> 8) & 1) === 1;
        for ($i = 9; $i < 15; $i++) {
            $modules[8][14 - $i] = (($bits >> $i) & 1) === 1;
        }

        // Split top-right & bottom-left copy
        for ($i = 0; $i < 8; $i++) {
            $modules[8][$size - 1 - $i] = (($bits >> $i) & 1) === 1;
        }
        for ($i = 8; $i < 15; $i++) {
            $modules[$size - 15 + $i][8] = (($bits >> $i) & 1) === 1;
        }
    }

    private static function bchEncode(int $data, int $shift, int $generator): int
    {
        $value = $data << $shift;
        $genDeg = strlen(decbin($generator)) - 1;
        for ($i = strlen(decbin($value)) - 1; $i >= $genDeg; $i--) {
            if (($value >> $i) & 1) {
                $value ^= ($generator << ($i - $genDeg));
            }
        }

        return ($data << $shift) | $value;
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $reserved
     * @return array<int, array<int, bool>>
     */
    private static function applyMask(array $modules, array $reserved, int $mask, int $size): array
    {
        $out = $modules;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($reserved[$r][$c]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($r + $c) % 2 === 0,
                    1 => $r % 2 === 0,
                    2 => $c % 3 === 0,
                    3 => ($r + $c) % 3 === 0,
                    4 => (intdiv($r, 2) + intdiv($c, 3)) % 2 === 0,
                    5 => (($r * $c) % 2) + (($r * $c) % 3) === 0,
                    6 => ((($r * $c) % 2) + (($r * $c) % 3)) % 2 === 0,
                    default => ((($r + $c) % 2) + (($r * $c) % 3)) % 2 === 0,
                };
                if ($invert) {
                    $out[$r][$c] = !$out[$r][$c];
                }
            }
        }

        return $out;
    }

    /**
     * ISO/IEC 18004 mask penalty evaluation.
     *
     * @param  array<int, array<int, bool>>  $m
     */
    private static function penaltyScore(array $m, int $size): int
    {
        $score = 0;

        // Rule 1: runs of 5+ same-color modules
        for ($i = 0; $i < $size; $i++) {
            $runH = 1;
            $runV = 1;
            for ($j = 1; $j < $size; $j++) {
                if ($m[$i][$j] === $m[$i][$j - 1]) {
                    $runH++;
                } else {
                    if ($runH >= 5) {
                        $score += 3 + ($runH - 5);
                    }
                    $runH = 1;
                }
                if ($m[$j][$i] === $m[$j - 1][$i]) {
                    $runV++;
                } else {
                    if ($runV >= 5) {
                        $score += 3 + ($runV - 5);
                    }
                    $runV = 1;
                }
            }
            if ($runH >= 5) {
                $score += 3 + ($runH - 5);
            }
            if ($runV >= 5) {
                $score += 3 + ($runV - 5);
            }
        }

        // Rule 2: 2x2 blocks of same color
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $m[$r][$c];
                if ($m[$r][$c + 1] === $v && $m[$r + 1][$c] === $v && $m[$r + 1][$c + 1] === $v) {
                    $score += 3;
                }
            }
        }

        // Rule 4: dark module balance
        $dark = 0;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($m[$r][$c]) {
                    $dark++;
                }
            }
        }
        $pct = ($dark * 100) / ($size * $size);
        $score += (int) (abs($pct - 50) / 5) * 10;

        return $score;
    }

    /**
     * Reed-Solomon error correction over GF(2^8) with primitive polynomial 0x11D.
     *
     * @param  array<int, int>  $data
     * @return array<int, int>
     */
    private static function rsEncode(array $data, int $ecCount): array
    {
        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $gen = self::gfPolyMul($gen, [1, self::gfExp($i)]);
        }

        $msg = array_merge($data, array_fill(0, $ecCount, 0));
        $dataLen = count($data);
        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $msg[$i];
            if ($coef !== 0) {
                for ($j = 1; $j < count($gen); $j++) {
                    $msg[$i + $j] ^= self::gfMul($gen[$j], $coef);
                }
            }
        }

        return array_slice($msg, $dataLen);
    }

    private static function gfExp(int $e): int
    {
        static $exp = null;
        if ($exp === null) {
            $exp = [];
            $v = 1;
            for ($i = 0; $i < 255; $i++) {
                $exp[$i] = $v;
                $v <<= 1;
                if ($v & 0x100) {
                    $v ^= 0x11D;
                }
            }
        }

        return $exp[$e % 255];
    }

    private static function gfLog(int $v): int
    {
        static $log = null;
        if ($log === null) {
            $log = [];
            for ($i = 0; $i < 255; $i++) {
                $log[self::gfExp($i)] = $i;
            }
        }

        return $log[$v];
    }

    private static function gfMul(int $a, int $b): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }

        return self::gfExp(self::gfLog($a) + self::gfLog($b));
    }

    /**
     * @param  array<int, int>  $p
     * @param  array<int, int>  $q
     * @return array<int, int>
     */
    private static function gfPolyMul(array $p, array $q): array
    {
        $out = array_fill(0, count($p) + count($q) - 1, 0);
        foreach ($p as $i => $pi) {
            foreach ($q as $j => $qj) {
                $out[$i + $j] ^= self::gfMul($pi, $qj);
            }
        }

        return $out;
    }
}
