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
            throw new RuntimeException('Endpoint must use HTTPS.');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new RuntimeException('Endpoint host is not allowed.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $public = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            if ($public === false) {
                throw new RuntimeException('Endpoint private or reserved IP addresses are not allowed.');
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
