<?php

namespace App\Support;

use Closure;
use RuntimeException;

/**
 * Zero-dependency S3 / Cloudflare R2 client using pure-PHP AWS Signature Version 4
 * and streaming cURL uploads (low RAM footprint for shared hosting / mutualisé).
 */
class R2S3Client
{
    /** @var Closure|null */
    private static ?Closure $fakeTransport = null;

    public function __construct(
        private readonly string $endpoint,
        private readonly string $bucket,
        private readonly string $accessKey,
        private readonly string $secretKey,
        private readonly string $region = 'auto',
        private readonly bool $usePathStyle = true,
        private readonly int $timeout = 45
    ) {
    }

    /**
     * Allow tests to intercept HTTP requests without touching real Cloudflare R2.
     */
    public static function fake(?Closure $transport): void
    {
        self::$fakeTransport = $transport;
    }

    /**
     * Validate that an endpoint URL is a safe public HTTPS URL (blocks SSRF against private/loopback hosts).
     */
    public static function validateEndpointUrl(string $url): void
    {
        $url = trim($url);
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            throw new RuntimeException(function_exists('__') ? __('messages.cdn.err_endpoint_https') : 'Endpoint must use HTTPS.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException(function_exists('__') ? __('messages.cdn.err_endpoint_host') : 'Endpoint credentials are not allowed.');
        }

        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new RuntimeException(function_exists('__') ? __('messages.cdn.err_endpoint_host') : 'Endpoint host is not allowed.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $public = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            if ($public === false) {
                throw new RuntimeException(function_exists('__') ? __('messages.cdn.err_endpoint_private_ip') : 'Endpoint private or reserved IP addresses are not allowed.');
            }
            return;
        }

        if (self::$fakeTransport === null) {
            $ips = [];
            $v4 = @gethostbynamel($host);
            if (is_array($v4)) {
                $ips = array_merge($ips, $v4);
            }
            if (function_exists('dns_get_record')) {
                $v6 = @dns_get_record($host, DNS_AAAA);
                if (is_array($v6)) {
                    foreach ($v6 as $rec) {
                        if (!empty($rec['ipv6'])) {
                            $ips[] = $rec['ipv6'];
                        }
                    }
                }
            }
            if ($ips === []) {
                throw new RuntimeException(function_exists('__') ? __('messages.cdn.err_endpoint_host') : 'Endpoint host could not be resolved.');
            }
            foreach ($ips as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    throw new RuntimeException(function_exists('__') ? __('messages.cdn.err_endpoint_private_ip') : 'Endpoint private or reserved IP addresses are not allowed.');
                }
            }
        }
    }

    /**
     * Build AWS Signature Version 4 headers for an S3-compatible request.
     *
     * @param  array<string, string>  $extraHeaders
     * @return array<int, string>
     */
    public function signRequest(
        string $method,
        string $objectKey,
        string $payloadHash = 'UNSIGNED-PAYLOAD',
        array $extraHeaders = [],
        ?string $amzDate = null
    ): array {
        $amzDate = $amzDate ?? gmdate('Ymd\THis\Z');
        $dateStamp = substr($amzDate, 0, 8);
        $region = trim($this->region) !== '' ? trim($this->region) : 'auto';
        $service = 's3';

        [$host, $canonicalUri] = $this->resolveHostAndPath($objectKey);

        $headers = [
            'host' => $host,
            'x-amz-content-sha256' => $payloadHash,
            'x-amz-date' => $amzDate,
        ];
        foreach ($extraHeaders as $k => $v) {
            $headers[strtolower($k)] = trim($v);
        }
        ksort($headers);

        $canonicalHeaders = '';
        $signedHeaderNames = [];
        foreach ($headers as $k => $v) {
            $canonicalHeaders .= $k . ':' . preg_replace('/\s+/', ' ', $v) . "\n";
            $signedHeaderNames[] = $k;
        }
        $signedHeaders = implode(';', $signedHeaderNames);

        $canonicalRequest = implode("\n", [
            strtoupper($method),
            $canonicalUri,
            '',
            $canonicalHeaders,
            $signedHeaders,
            $payloadHash,
        ]);

        $scope = "{$dateStamp}/{$region}/{$service}/aws4_request";
        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $amzDate,
            $scope,
            hash('sha256', $canonicalRequest),
        ]);

        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $this->secretKey, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);

        $authorization = "AWS4-HMAC-SHA256 Credential={$this->accessKey}/{$scope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

        $out = [];
        foreach ($headers as $k => $v) {
            if ($k === 'host') {
                continue;
            }
            $out[] = "{$k}: {$v}";
        }
        $out[] = "Authorization: {$authorization}";

        return $out;
    }

    public function buildUrl(string $objectKey): string
    {
        [$host, $canonicalUri] = $this->resolveHostAndPath($objectKey);

        return 'https://' . $host . $canonicalUri;
    }

    public function putFile(string $objectKey, string $localPath, string $contentType = 'application/octet-stream', string $cacheControl = 'public, max-age=604800'): void
    {
        if (!is_file($localPath) || !is_readable($localPath)) {
            throw new RuntimeException("Local file is not readable: {$localPath}");
        }

        $size = (int) filesize($localPath);
        $extra = [
            'content-type' => $contentType,
            'cache-control' => $cacheControl,
            'content-length' => (string) $size,
        ];

        $headers = $this->signRequest('PUT', $objectKey, 'UNSIGNED-PAYLOAD', $extra);
        $url = $this->buildUrl($objectKey);

        [$status, $body] = $this->send('PUT', $url, $headers, $localPath, null, $size);
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException("R2 PUT failed (HTTP {$status}) for '{$objectKey}': " . mb_substr($body, 0, 300));
        }
    }

    /**
     * Stream multiple local files concurrently to R2 using curl_multi (HTTP keep-alive, low RAM).
     *
     * @param  array<int, array{key: string, object_key: string, local_path: string, content_type: string, cache_control: string}>  $uploads
     * @return array<string, array{ok: bool, error: string|null, status: int}>
     */
    public function putFilesParallel(array $uploads, int $concurrency = 6): array
    {
        $results = [];
        if ($uploads === []) {
            return $results;
        }

        // Preserve fake transport compatibility for PHPUnit tests
        if (self::$fakeTransport !== null || !function_exists('curl_multi_init') || count($uploads) === 1) {
            foreach ($uploads as $u) {
                try {
                    $this->putFile($u['object_key'], $u['local_path'], $u['content_type'], $u['cache_control']);
                    $results[$u['key']] = ['ok' => true, 'error' => null, 'status' => 200];
                } catch (\Throwable $e) {
                    $results[$u['key']] = ['ok' => false, 'error' => $e->getMessage(), 'status' => 0];
                }
            }

            return $results;
        }

        $concurrency = max(1, min(12, $concurrency));
        $mh = curl_multi_init();
        if ($mh === false) {
            foreach ($uploads as $u) {
                try {
                    $this->putFile($u['object_key'], $u['local_path'], $u['content_type'], $u['cache_control']);
                    $results[$u['key']] = ['ok' => true, 'error' => null, 'status' => 200];
                } catch (\Throwable $e) {
                    $results[$u['key']] = ['ok' => false, 'error' => $e->getMessage(), 'status' => 0];
                }
            }

            return $results;
        }

        $queue = array_values($uploads);
        $active = [];

        $addNext = function () use (&$queue, &$active, &$results, $mh): bool {
            while ($queue !== []) {
                $u = array_shift($queue);
                $localPath = $u['local_path'];
                if (!is_file($localPath) || !is_readable($localPath)) {
                    $results[$u['key']] = ['ok' => false, 'error' => "Local file is not readable: {$localPath}", 'status' => 0];
                    continue;
                }
                $fh = @fopen($localPath, 'rb');
                if ($fh === false) {
                    $results[$u['key']] = ['ok' => false, 'error' => "Unable to open file for streaming: {$localPath}", 'status' => 0];
                    continue;
                }
                $size = (int) filesize($localPath);
                $extra = [
                    'content-type' => $u['content_type'],
                    'cache-control' => $u['cache_control'],
                    'content-length' => (string) $size,
                ];
                $headers = $this->signRequest('PUT', $u['object_key'], 'UNSIGNED-PAYLOAD', $extra);
                // Disable libcurl's 1-second Expect: 100-continue stall on PUT uploads (unsigned header)
                $headers[] = 'Expect:';
                $url = $this->buildUrl($u['object_key']);

                $ch = curl_init($url);
                if ($ch === false) {
                    fclose($fh);
                    $results[$u['key']] = ['ok' => false, 'error' => 'Unable to initialize cURL handle.', 'status' => 0];
                    continue;
                }

                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CUSTOMREQUEST => 'PUT',
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_TIMEOUT => $this->timeout,
                    CURLOPT_CONNECTTIMEOUT => 15,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_UPLOAD => true,
                    CURLOPT_INFILE => $fh,
                    CURLOPT_INFILESIZE => $size,
                ]);

                curl_multi_add_handle($mh, $ch);
                $active[(int) $ch] = ['ch' => $ch, 'fh' => $fh, 'meta' => $u];

                return true;
            }

            return false;
        };

        try {
            for ($i = 0; $i < $concurrency; $i++) {
                if (!$addNext()) {
                    break;
                }
            }

            do {
                do {
                    $mrc = curl_multi_exec($mh, $stillRunning);
                } while ($mrc === CURLM_CALL_MULTI_PERFORM);

                while ($info = curl_multi_info_read($mh)) {
                    $ch = $info['handle'];
                    $id = (int) $ch;
                    $entry = $active[$id] ?? null;
                    if ($entry === null) {
                        curl_multi_remove_handle($mh, $ch);
                        curl_close($ch);
                        continue;
                    }
                    unset($active[$id]);

                    $u = $entry['meta'];
                    $body = (string) (curl_multi_getcontent($ch) ?: '');
                    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $errno = (int) $info['result'];

                    curl_multi_remove_handle($mh, $ch);
                    if ($errno !== CURLE_OK) {
                        $errMsg = curl_error($ch) ?: ('cURL error #' . $errno);
                        $results[$u['key']] = ['ok' => false, 'error' => "cURL error communicating with R2: {$errMsg}", 'status' => $status];
                    } elseif ($status < 200 || $status >= 300) {
                        $results[$u['key']] = ['ok' => false, 'error' => "R2 PUT failed (HTTP {$status}) for '{$u['object_key']}': " . mb_substr($body, 0, 300), 'status' => $status];
                    } else {
                        $results[$u['key']] = ['ok' => true, 'error' => null, 'status' => $status];
                    }

                    fclose($entry['fh']);
                    curl_close($ch);
                    $addNext();
                }

                if ($stillRunning > 0 || $active !== []) {
                    if (curl_multi_select($mh, 0.2) === -1) {
                        usleep(10000);
                    }
                }
            } while ($stillRunning > 0 || $active !== [] || $queue !== []);
        } finally {
            foreach ($active as $entry) {
                curl_multi_remove_handle($mh, $entry['ch']);
                if (is_resource($entry['fh'])) {
                    fclose($entry['fh']);
                }
                curl_close($entry['ch']);
            }
            curl_multi_close($mh);
        }

        return $results;
    }

    public function putString(string $objectKey, string $content, string $contentType = 'text/plain', string $cacheControl = 'no-cache'): void
    {
        $payloadHash = hash('sha256', $content);
        $extra = [
            'content-type' => $contentType,
            'cache-control' => $cacheControl,
            'content-length' => (string) strlen($content),
        ];
        $headers = $this->signRequest('PUT', $objectKey, $payloadHash, $extra);
        $url = $this->buildUrl($objectKey);

        [$status, $body] = $this->send('PUT', $url, $headers, null, $content, strlen($content));
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException("R2 PUT failed (HTTP {$status}) for '{$objectKey}': " . mb_substr($body, 0, 300));
        }
    }

    public function headObject(string $objectKey): bool
    {
        $headers = $this->signRequest('HEAD', $objectKey, hash('sha256', ''));
        $url = $this->buildUrl($objectKey);

        [$status] = $this->send('HEAD', $url, $headers);

        return $status >= 200 && $status < 300;
    }

    public function deleteObject(string $objectKey): void
    {
        $headers = $this->signRequest('DELETE', $objectKey, hash('sha256', ''));
        $url = $this->buildUrl($objectKey);

        [$status, $body] = $this->send('DELETE', $url, $headers);
        if ($status !== 404 && ($status < 200 || $status >= 300)) {
            throw new RuntimeException("R2 DELETE failed (HTTP {$status}) for '{$objectKey}': " . mb_substr($body, 0, 300));
        }
    }

    /**
     * Delete multiple R2 objects concurrently using curl_multi.
     *
     * @param  array<int, string>  $objectKeys
     * @return array<string, array{ok: bool, error: string|null, status: int}>
     */
    public function deleteObjectsParallel(array $objectKeys, int $concurrency = 6): array
    {
        $results = [];
        if ($objectKeys === []) {
            return $results;
        }
        if (self::$fakeTransport !== null || !function_exists('curl_multi_init') || count($objectKeys) === 1) {
            foreach ($objectKeys as $key) {
                try {
                    $this->deleteObject($key);
                    $results[$key] = ['ok' => true, 'error' => null, 'status' => 200];
                } catch (\Throwable $e) {
                    $results[$key] = ['ok' => false, 'error' => $e->getMessage(), 'status' => 0];
                }
            }
            return $results;
        }

        $concurrency = max(1, min(12, $concurrency));
        $mh = curl_multi_init();
        if ($mh === false) {
            foreach ($objectKeys as $key) {
                try {
                    $this->deleteObject($key);
                    $results[$key] = ['ok' => true, 'error' => null, 'status' => 200];
                } catch (\Throwable $e) {
                    $results[$key] = ['ok' => false, 'error' => $e->getMessage(), 'status' => 0];
                }
            }
            return $results;
        }

        $queue = array_values(array_unique($objectKeys));
        $active = [];
        $emptyHash = hash('sha256', '');

        $addNext = function () use (&$queue, &$active, &$results, $mh, $emptyHash): bool {
            while ($queue !== []) {
                $key = array_shift($queue);
                $headers = $this->signRequest('DELETE', $key, $emptyHash);
                $url = $this->buildUrl($key);
                $ch = curl_init($url);
                if ($ch === false) {
                    $results[$key] = ['ok' => false, 'error' => 'Unable to initialize cURL handle.', 'status' => 0];
                    continue;
                }
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CUSTOMREQUEST => 'DELETE',
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_TIMEOUT => $this->timeout,
                    CURLOPT_CONNECTTIMEOUT => 15,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_FOLLOWLOCATION => false,
                ]);
                curl_multi_add_handle($mh, $ch);
                $active[(int) $ch] = ['ch' => $ch, 'key' => $key];
                return true;
            }
            return false;
        };

        try {
            for ($i = 0; $i < $concurrency; $i++) {
                if (!$addNext()) break;
            }
            do {
                do {
                    $mrc = curl_multi_exec($mh, $stillRunning);
                } while ($mrc === CURLM_CALL_MULTI_PERFORM);
                while ($info = curl_multi_info_read($mh)) {
                    $ch = $info['handle'];
                    $id = (int) $ch;
                    $entry = $active[$id] ?? null;
                    if ($entry === null) {
                        curl_multi_remove_handle($mh, $ch);
                        curl_close($ch);
                        continue;
                    }
                    unset($active[$id]);
                    $key = $entry['key'];
                    $body = (string) (curl_multi_getcontent($ch) ?: '');
                    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $errno = (int) $info['result'];
                    curl_multi_remove_handle($mh, $ch);
                    if ($errno !== CURLE_OK) {
                        $results[$key] = ['ok' => false, 'error' => curl_error($ch) ?: ('cURL error #' . $errno), 'status' => $status];
                    } elseif ($status !== 404 && ($status < 200 || $status >= 300)) {
                        $results[$key] = ['ok' => false, 'error' => "R2 DELETE failed (HTTP {$status}) for '{$key}': " . mb_substr($body, 0, 300), 'status' => $status];
                    } else {
                        $results[$key] = ['ok' => true, 'error' => null, 'status' => $status];
                    }
                    curl_close($ch);
                    $addNext();
                }
                if ($stillRunning > 0 || $active !== []) {
                    if (curl_multi_select($mh, 0.2) === -1) usleep(10000);
                }
            } while ($stillRunning > 0 || $active !== [] || $queue !== []);
        } finally {
            foreach ($active as $entry) {
                curl_multi_remove_handle($mh, $entry['ch']);
                curl_close($entry['ch']);
            }
            curl_multi_close($mh);
        }

        return $results;
    }


    public function testConnection(string $prefix = ''): void
    {
        self::validateEndpointUrl($this->endpoint);
        $cleanPrefix = trim($prefix, '/');
        $probeKey = ($cleanPrefix !== '' ? $cleanPrefix . '/' : '') . '.centralcorp-probe-' . bin2hex(random_bytes(6)) . '.txt';
        $this->putString($probeKey, 'ok', 'text/plain', 'no-store');
        try {
            if (!$this->headObject($probeKey)) {
                throw new RuntimeException('R2 probe HEAD check failed after upload.');
            }
        } finally {
            $this->deleteObject($probeKey);
        }
    }

    /**
     * @return array{0: string, 1: string} [host, canonicalUri]
     */
    private function resolveHostAndPath(string $objectKey): array
    {
        $parsed = parse_url(rtrim(trim($this->endpoint), '/'));
        $baseHost = strtolower((string) ($parsed['host'] ?? ''));
        if ($baseHost === '') {
            throw new RuntimeException('Invalid R2 endpoint URL.');
        }
        $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
        $encodedKey = $this->encodeKey($objectKey);
        $encodedBucket = rawurlencode($this->bucket);

        if ($this->usePathStyle) {
            return [$baseHost . $port, '/' . $encodedBucket . '/' . $encodedKey];
        }

        return [$this->bucket . '.' . $baseHost . $port, '/' . $encodedKey];
    }

    private function encodeKey(string $key): string
    {
        $segments = explode('/', ltrim(str_replace('\\', '/', $key), '/'));

        return implode('/', array_map('rawurlencode', $segments));
    }

    /**
     * @param  array<int, string>  $headers
     * @return array{0: int, 1: string}
     */
    private function send(
        string $method,
        string $url,
        array $headers,
        ?string $filePath = null,
        ?string $rawBody = null,
        int $contentLength = 0
    ): array {
        if (self::$fakeTransport !== null) {
            return (self::$fakeTransport)($method, $url, $headers, $filePath, $rawBody, $contentLength);
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Unable to initialize cURL handle.');
        }

        $fh = null;
        try {
            if ($method === 'PUT') {
                $headers[] = 'Expect:';
            }

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
            ]);

            if ($method === 'HEAD') {
                curl_setopt($ch, CURLOPT_NOBODY, true);
            }

            if ($filePath !== null) {
                $fh = fopen($filePath, 'rb');
                if ($fh === false) {
                    throw new RuntimeException("Unable to open file for streaming: {$filePath}");
                }
                curl_setopt($ch, CURLOPT_UPLOAD, true);
                curl_setopt($ch, CURLOPT_INFILE, $fh);
                curl_setopt($ch, CURLOPT_INFILESIZE, $contentLength);
            } elseif ($rawBody !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody);
            }

            $body = curl_exec($ch);
            if ($body === false) {
                $err = curl_error($ch);
                throw new RuntimeException("cURL error communicating with R2: {$err}");
            }

            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

            return [$status, is_string($body) ? $body : ''];
        } finally {
            if (is_resource($fh)) {
                fclose($fh);
            }
            curl_close($ch);
        }
    }
}
