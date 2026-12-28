<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Zero-dependency RFC 6238 TOTP (HMAC-SHA1) implementation compatible with
 * Google Authenticator and Microsoft Authenticator.
 */
class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(int $byteLength = 20): string
    {
        return self::base32Encode(random_bytes(max(16, $byteLength)));
    }

    public static function formatSecret(string $secret): string
    {
        return trim(chunk_split(strtoupper(preg_replace('/\s+/', '', $secret) ?? ''), 4, ' '));
    }

    public static function getOtpAuthUri(string $issuer, string $accountName, string $secret, int $digits = 6, int $period = 30): string
    {
        $cleanIssuer = trim($issuer) !== '' ? trim($issuer) : 'CentralCorp Panel';
        $label = rawurlencode($cleanIssuer) . ':' . rawurlencode($accountName);
        $cleanSecret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret) ?? '');

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $label,
            rawurlencode($cleanSecret),
            rawurlencode($cleanIssuer),
            $digits,
            $period
        );
    }

    public static function getCode(string $secret, ?int $timeSlice = null, int $digits = 6, int $period = 30): string
    {
        $key = self::base32Decode($secret);
        $slice = $timeSlice ?? intdiv(time(), $period);
        $binarySlice = pack('N*', 0) . pack('N*', $slice);
        $hash = hash_hmac('sha1', $binarySlice, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        );
        $mod = 10 ** $digits;

        return str_pad((string) ($value % $mod), $digits, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a TOTP code and return the matching time slice (for replay protection),
     * or null if invalid.
     */
    public static function verifyCode(
        string $secret,
        string $code,
        int $window = 1,
        ?int $timestamp = null,
        ?int $lastUsedStep = null,
        int $digits = 6,
        int $period = 30
    ): ?int {
        $normalized = preg_replace('/\s+/', '', trim($code)) ?? '';
        if (!preg_match('/^\d{' . $digits . '}$/', $normalized)) {
            return null;
        }

        $currentSlice = intdiv($timestamp ?? time(), $period);
        for ($i = -$window; $i <= $window; $i++) {
            $slice = $currentSlice + $i;
            if ($slice < 0) {
                continue;
            }
            if ($lastUsedStep !== null && $slice <= $lastUsedStep) {
                continue;
            }
            $expected = self::getCode($secret, $slice, $digits, $period);
            if (hash_equals($expected, $normalized)) {
                return $slice;
            }
        }

        return null;
    }

    /**
     * Generate human-readable single-use recovery codes (e.g. A1B2-C3D4).
     *
     * @return array<int, string>
     */
    public static function generateRecoveryCodes(int $count = 8): array
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max = strlen($alphabet) - 1;
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $part1 = '';
            $part2 = '';
            for ($j = 0; $j < 4; $j++) {
                $part1 .= $alphabet[random_int(0, $max)];
                $part2 .= $alphabet[random_int(0, $max)];
            }
            $codes[] = $part1 . '-' . $part2;
        }

        return $codes;
    }

    public static function base32Encode(string $binary): string
    {
        if ($binary === '') {
            return '';
        }

        $bits = '';
        $len = strlen($binary);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($binary[$i])), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        $bitLen = strlen($bits);
        for ($i = 0; $i < $bitLen; $i += 5) {
            $chunk = str_pad(substr($bits, $i, 5), 5, '0', STR_PAD_RIGHT);
            $out .= self::BASE32_ALPHABET[bindec($chunk)];
        }

        return $out;
    }

    public static function base32Decode(string $encoded): string
    {
        $clean = strtoupper(preg_replace('/[\s=]+/', '', $encoded) ?? '');
        if ($clean === '') {
            throw new InvalidArgumentException('Empty Base32 secret.');
        }

        $map = array_flip(str_split(self::BASE32_ALPHABET));
        $bits = '';
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $ch = $clean[$i];
            if (!isset($map[$ch])) {
                throw new InvalidArgumentException("Invalid Base32 character: {$ch}");
            }
            $bits .= str_pad(decbin($map[$ch]), 5, '0', STR_PAD_LEFT);
        }

        $out = '';
        $byteCount = intdiv(strlen($bits), 8);
        for ($i = 0; $i < $byteCount; $i++) {
            $out .= chr(bindec(substr($bits, $i * 8, 8)));
        }

        return $out;
    }
}
