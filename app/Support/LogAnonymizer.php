<?php

namespace App\Support;

class LogAnonymizer
{
    /**
     * Anonymize sensitive launcher / Minecraft log content by replacing credentials,
     * UUIDs, emails, usernames, home paths, and IPv4 addresses with ***.
     */
    public static function sanitize(string $content): string
    {
        if ($content === '') {
            return '';
        }

        // 1. Authorization / Bearer / API key headers
        $content = (string) preg_replace('/(Authorization\s*:\s*(?:Bearer|Basic|Token)\s+)[^\s\r\n"]+/i', '$1***', $content);
        $content = (string) preg_replace('/((?:x-api-key|api[-_]?key)\s*[:=]\s*["\']?)[^\s\r\n"\',}]+/i', '$1***', $content);

        // 2. JWT & Auth-Guard tokens / API keys
        $content = (string) preg_replace('/\beyJ[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}\b/', '***', $content);
        $content = (string) preg_replace('/\bccag1\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\b/', '***', $content);
        $content = (string) preg_replace('/\b(?:cc_ag|ccag_srv|cc_pat)_[A-Za-z0-9_-]{8,}\b/i', '***', $content);
        $content = (string) preg_replace('/\$2[aby]\$\d{2}\$[A-Za-z0-9.\/]{20,}/', '***', $content);

        // 3. CLI flags & key=value credentials
        $content = (string) preg_replace('/(--(?:accessToken|refreshToken|clientToken|clientId|userProperties|xuid|uuid|username|sessionId|session|password|token)\s+)(?:"[^"]*"|\S+)/i', '$1***', $content);
        $content = (string) preg_replace('/\b(access_?token|refresh_?token|id_?token|client_?secret|auth_?token|session_?id|password|passwd|secret)\s*[:=]\s*(?:"[^"]*"|\'[^\']*\'|[^\s\r\n&,;}\]]+)/i', '$1=***', $content);

        // 4. JSON sensitive fields
        $content = (string) preg_replace('/("(?:accessToken|refreshToken|access_token|refresh_token|id_token|clientToken|token|password|secret|apiKey|api_key|uuid|xuid|username|playerName|email|sessionId|session)"\s*:\s*)"[^"]*"/i', '$1"***"', $content);

        // 5. Common Minecraft player login lines
        $content = (string) preg_replace('/(Setting user:\s*)[^\s\r\n,]+/i', '$1***', $content);
        $content = (string) preg_replace('/(Logged in as\s+)[^\s\r\n,(]+/i', '$1***', $content);
        $content = (string) preg_replace('/(\[user[:=]\s*)[^\]\r\n]+(\])/i', '$1***$2', $content);
        $content = (string) preg_replace('/(\b(?:player|username|user)\s*[:=]\s*["\']?)([A-Za-z0-9_]{3,16})/i', '$1***', $content);

        // 6. Standard UUIDs (8-4-4-4-12) and labeled 32-hex UUIDs
        $content = (string) preg_replace('/\b[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\b/i', '***', $content);
        $content = (string) preg_replace('/(\buuid\s*[:=]\s*["\']?)[0-9a-f]{32}\b/i', '$1***', $content);

        // 7. Email addresses
        $content = (string) preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '***', $content);

        // 8. Local user home directories (Windows / macOS / Linux)
        $content = (string) preg_replace('/([A-Za-z]:\\\\Users\\\\)[^\\\\\/\r\n"\']+/', '$1***', $content);
        $content = (string) preg_replace('/(\/(?:home|Users)\/)[^\/\s\r\n"\']+/', '$1***', $content);

        // 9. Public/LAN IPv4 & IPv6 addresses (excluding loopback/unspecified)
        $content = (string) preg_replace_callback(
            '/(?<![\d.])((?:25[0-5]|2[0-4]\d|1?\d?\d)\.){3}(?:25[0-5]|2[0-4]\d|1?\d?\d)(?![\d.])/',
            static function (array $m): string {
                $ip = $m[0];
                if ($ip === '127.0.0.1' || $ip === '0.0.0.0') {
                    return $ip;
                }

                return '***';
            },
            $content
        );
        $content = (string) preg_replace('/\b(?:[0-9a-f]{1,4}:){7}[0-9a-f]{1,4}\b/i', '***', $content);
        $content = (string) preg_replace('/\b(?:[0-9a-f]{1,4}:){1,7}:(?:[0-9a-f]{1,4}:){0,6}[0-9a-f]{1,4}\b/i', '***', $content);

        return $content;
    }

    /**
     * Generate a short human-readable unique support ID (e.g. CC-8F3K-92M1).
     */
    public static function generateReportId(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max = strlen($alphabet) - 1;
        $part = static function (int $len) use ($alphabet, $max): string {
            $out = '';
            for ($i = 0; $i < $len; $i++) {
                $out .= $alphabet[random_int(0, $max)];
            }

            return $out;
        };

        return 'CC-' . $part(4) . '-' . $part(4);
    }
}
