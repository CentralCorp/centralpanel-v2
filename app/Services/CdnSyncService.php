<?php

namespace App\Services;

use App\Models\CdnSyncedFile;
use App\Models\Instance;
use App\Models\OptionsCdn;
use App\Models\OptionsIgnore;
use App\Models\OptionsMods;
use App\Support\InstancePackageBuilder;
use App\Support\LauncherCache;
use App\Support\R2S3Client;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CdnSyncService
{
    public function client(?OptionsCdn $cfg = null): R2S3Client
    {
        $cfg = $cfg ?? OptionsCdn::current();
        if (!$cfg->isConfigured()) {
            throw new RuntimeException('Cloudflare R2 CDN is not completely configured.');
        }

        R2S3Client::validateEndpointUrl((string) $cfg->endpoint);

        return new R2S3Client(
            (string) $cfg->endpoint,
            (string) $cfg->bucket,
            (string) $cfg->access_key,
            (string) $cfg->secret_key,
            (string) ($cfg->region ?: 'auto'),
            (bool) $cfg->use_path_style_endpoint
        );
    }

    public function scopeFor(Instance $instance): string
    {
        return 'instance-' . (preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) $instance->slug) ?: $instance->id);
    }

    public function remoteKey(string $scope, string $kind, string $relativePath, ?OptionsCdn $cfg = null): string
    {
        $cfg = $cfg ?? OptionsCdn::current();
        $prefix = $cfg->normalizedPrefix();
        $folder = $kind === 'package' ? 'packages' : 'files';
        $cleanRel = ltrim(str_replace('\\', '/', $relativePath), '/');

        return ($prefix !== '' ? $prefix . '/' : '') . $folder . '/' . $scope . '/' . $cleanRel;
    }

    public function publicUrlForKey(string $remoteKey, ?string $versionHash = null, ?OptionsCdn $cfg = null): string
    {
        $cfg = $cfg ?? OptionsCdn::current();
        $encoded = implode('/', array_map('rawurlencode', explode('/', ltrim($remoteKey, '/'))));
        $url = $cfg->normalizedPublicUrl() . '/' . $encoded;
        if ($versionHash !== null && $versionHash !== '') {
            $url .= '?v=' . rawurlencode(substr($versionHash, 0, 12));
        }

        return $url;
    }

    /**
     * Build local inventory (raw files + optional ZIP packages) for an instance.
     *
     * @return array<int, array{kind: string, relative_path: string, local_path: string, size: int, hash: string, remote_key: string}>
     */
    public function scanInstanceInventory(Instance $instance, ?OptionsCdn $cfg = null): array
    {
        $cfg = $cfg ?? OptionsCdn::current();
        $scope = $this->scopeFor($instance);
        $dir = $instance->resolvedStoragePath();
        $items = [];

        if (!is_dir($dir)) {
            return [];
        }

        $ignoredFolders = OptionsIgnore::query()
            ->where(static fn ($q) => $q->where('instance_id', $instance->id)->orWhereNull('instance_id'))
            ->pluck('folder_name')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $optionalMods = OptionsMods::query()
            ->where('optional', true)
            ->where(static fn ($q) => $q->where('instance_id', $instance->id)->orWhereNull('instance_id'))
            ->pluck('file')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $rawFiles = $this->scanRawFiles($dir, '', $ignoredFolders);
        $pkgDir = Storage::disk('local')->path('launcher-packages/' . $scope);

        // Always build/refresh ZIP packages so delta updates stay ready on R2
        $manifestFiles = array_map(static fn (array $f): array => [
            'path' => $f['relative_path'],
            'size' => $f['size'],
            'hash' => $f['hash'],
            'url' => '',
        ], $rawFiles);

        $packaged = InstancePackageBuilder::build(
            $dir,
            $manifestFiles,
            $pkgDir,
            static fn (string $zipName): string => $zipName,
            $optionalMods
        );

        foreach ($packaged['packages'] ?? [] as $pkg) {
            $zipName = basename((string) ($pkg['id'] ?? $pkg['url'] ?? ''));
            if ($zipName === '' || !str_ends_with($zipName, '.zip')) {
                $zipName = basename((string) ($pkg['url'] ?? ''));
            }
            $localZip = $pkgDir . DIRECTORY_SEPARATOR . $zipName;
            if (!is_file($localZip)) {
                continue;
            }
            $items[] = [
                'kind' => 'package',
                'relative_path' => $zipName,
                'local_path' => $localZip,
                'size' => (int) filesize($localZip),
                'hash' => (string) ($pkg['hash'] ?? hash_file('sha1', $localZip)),
                'remote_key' => $this->remoteKey($scope, 'package', $zipName, $cfg),
            ];
        }

        if ($cfg->sync_mode !== 'packages_only') {
            foreach ($rawFiles as $f) {
                $items[] = [
                    'kind' => 'file',
                    'relative_path' => $f['relative_path'],
                    'local_path' => $f['local_path'],
                    'size' => $f['size'],
                    'hash' => $f['hash'],
                    'remote_key' => $this->remoteKey($scope, 'file', $f['relative_path'], $cfg),
                ];
            }
        }

        return $items;
    }

    /**
     * Compute differential sync plan for an instance without uploading anything.
     *
     * @return array{
     *   scope: string,
     *   total_local: int,
     *   up_to_date: int,
     *   to_upload: array<int, array<string, mixed>>,
     *   to_delete: array<int, array{id: int, remote_key: string, relative_path: string, kind: string}>,
     *   upload_bytes: int
     * }
     */
    public function prepareInstance(Instance $instance, ?OptionsCdn $cfg = null): array
    {
        $cfg = $cfg ?? OptionsCdn::current();
        $scope = $this->scopeFor($instance);
        $inventory = $this->scanInstanceInventory($instance, $cfg);

        $syncedRows = CdnSyncedFile::query()->where('scope', $scope)->get();
        $syncedMap = [];
        foreach ($syncedRows as $row) {
            $syncedMap[$row->kind . '|' . $row->relative_path] = $row;
        }

        $localKeys = [];
        $toUpload = [];
        $upToDate = 0;
        $uploadBytes = 0;

        foreach ($inventory as $item) {
            $mapKey = $item['kind'] . '|' . $item['relative_path'];
            $localKeys[$mapKey] = true;
            $existing = $syncedMap[$mapKey] ?? null;

            if (
                $existing
                && $existing->hash === $item['hash']
                && (int) $existing->size === (int) $item['size']
                && $existing->remote_key === $item['remote_key']
            ) {
                $upToDate++;
                continue;
            }

            $toUpload[] = [
                'kind' => $item['kind'],
                'relative_path' => $item['relative_path'],
                'size' => $item['size'],
                'hash' => $item['hash'],
                'remote_key' => $item['remote_key'],
            ];
            $uploadBytes += (int) $item['size'];
        }

        $toDelete = [];
        foreach ($syncedRows as $row) {
            $mapKey = $row->kind . '|' . $row->relative_path;
            if (!isset($localKeys[$mapKey])) {
                $toDelete[] = [
                    'id' => $row->id,
                    'kind' => $row->kind,
                    'relative_path' => $row->relative_path,
                    'remote_key' => $row->remote_key,
                ];
            }
        }

        return [
            'scope' => $scope,
            'total_local' => count($inventory),
            'up_to_date' => $upToDate,
            'to_upload' => $toUpload,
            'to_delete' => $toDelete,
            'upload_bytes' => $uploadBytes,
        ];
    }

    /**
     * Upload a small batch of items (suited for shared hosting timeouts) to Cloudflare R2.
     *
     * @param  array<int, array{kind: string, relative_path: string}>  $batch
     * @return array{uploaded: int, bytes: int, errors: array<int, string>}
     */
    public function uploadBatch(Instance $instance, array $batch, ?OptionsCdn $cfg = null): array
    {
        $cfg = $cfg ?? OptionsCdn::current();
        $client = $this->client($cfg);
        $scope = $this->scopeFor($instance);

        $inventory = $this->scanInstanceInventory($instance, $cfg);
        $byKey = [];
        foreach ($inventory as $item) {
            $byKey[$item['kind'] . '|' . $item['relative_path']] = $item;
        }

        $uploaded = 0;
        $bytes = 0;
        $errors = [];

        foreach ($batch as $reqItem) {
            $kind = ($reqItem['kind'] ?? '') === 'package' ? 'package' : 'file';
            $rel = ltrim(str_replace('\\', '/', (string) ($reqItem['relative_path'] ?? '')), '/');
            $item = $byKey[$kind . '|' . $rel] ?? null;
            if (!$item) {
                continue;
            }

            try {
                $contentType = $kind === 'package' ? 'application/zip' : $this->detectMime($item['local_path']);
                $cacheControl = $kind === 'package'
                    ? 'public, max-age=31536000, immutable'
                    : 'public, max-age=604800';

                $client->putFile($item['remote_key'], $item['local_path'], $contentType, $cacheControl);

                CdnSyncedFile::query()->updateOrCreate(
                    [
                        'scope' => $scope,
                        'kind' => $kind,
                        'relative_path' => $rel,
                    ],
                    [
                        'size' => $item['size'],
                        'hash' => $item['hash'],
                        'remote_key' => $item['remote_key'],
                        'synced_at' => now(),
                    ]
                );

                $uploaded++;
                $bytes += (int) $item['size'];
            } catch (\Throwable $e) {
                $errors[] = $rel . ': ' . $e->getMessage();
            }
        }

        if ($uploaded > 0) {
            $cfg->forceFill(['last_synced_at' => now()])->save();
            LauncherCache::flushFiles();
        }

        return [
            'uploaded' => $uploaded,
            'bytes' => $bytes,
            'errors' => $errors,
        ];
    }

    /**
     * Delete orphaned remote objects from R2 for an instance.
     *
     * @return array{deleted: int, errors: array<int, string>}
     */
    public function pruneOrphans(Instance $instance, ?OptionsCdn $cfg = null): array
    {
        $cfg = $cfg ?? OptionsCdn::current();
        $client = $this->client($cfg);
        $plan = $this->prepareInstance($instance, $cfg);

        $deleted = 0;
        $errors = [];
        foreach ($plan['to_delete'] as $orphan) {
            try {
                $client->deleteObject($orphan['remote_key']);
                CdnSyncedFile::query()->where('id', $orphan['id'])->delete();
                $deleted++;
            } catch (\Throwable $e) {
                $errors[] = $orphan['relative_path'] . ': ' . $e->getMessage();
            }
        }

        if ($deleted > 0) {
            LauncherCache::flushFiles();
        }

        return ['deleted' => $deleted, 'errors' => $errors];
    }

    /**
     * Rewrite raw file manifest URLs to Cloudflare R2 when active and synced.
     *
     * @param  array<int, array<string, mixed>>  $files
     * @return array<int, array<string, mixed>>
     */
    public function rewriteFilesManifest(string $scope, array $files): array
    {
        if (!Schema::hasTable('options_cdn') || !Schema::hasTable('cdn_synced_files')) {
            return $files;
        }

        $cfg = OptionsCdn::current();
        if (!$cfg->isActive() || $cfg->sync_mode === 'packages_only') {
            return $files;
        }

        $synced = CdnSyncedFile::query()
            ->where('scope', $scope)
            ->where('kind', 'file')
            ->get()
            ->keyBy('relative_path');

        $out = [];
        foreach ($files as $file) {
            $rel = ltrim(str_replace('\\', '/', (string) ($file['path'] ?? '')), '/');
            $row = $synced->get($rel);
            if ($row && $row->hash === (string) ($file['hash'] ?? '')) {
                $file['url'] = $this->publicUrlForKey($row->remote_key, $row->hash, $cfg);
                $out[] = $file;
            } elseif ($cfg->fallback_to_origin) {
                $out[] = $file;
            }
        }

        return $out;
    }

    /**
     * Resolve package download URL (CDN when active & synced, else origin fallback if allowed).
     */
    public function resolvePackageUrl(string $scope, string $zipName, string $originUrl, ?OptionsCdn $cfg = null): ?string
    {
        if (!Schema::hasTable('options_cdn') || !Schema::hasTable('cdn_synced_files')) {
            return $originUrl;
        }

        $cfg = $cfg ?? OptionsCdn::current();
        if (!$cfg->isActive()) {
            return $originUrl;
        }

        $row = CdnSyncedFile::query()
            ->where('scope', $scope)
            ->where('kind', 'package')
            ->where('relative_path', $zipName)
            ->first();

        if ($row) {
            return $this->publicUrlForKey($row->remote_key, null, $cfg);
        }

        return $cfg->fallback_to_origin ? $originUrl : null;
    }

    /**
     * Return a lightweight per-instance sync summary for the admin dashboard.
     *
     * @return array{local: int, synced: int, pending: int, orphans: int, synced_bytes: int}
     */
    public function instanceSummary(Instance $instance, ?OptionsCdn $cfg = null): array
    {
        $cfg = $cfg ?? OptionsCdn::current();
        $scope = $this->scopeFor($instance);
        $plan = $this->prepareInstance($instance, $cfg);
        $syncedBytes = (int) CdnSyncedFile::query()->where('scope', $scope)->sum('size');

        return [
            'local' => $plan['total_local'],
            'synced' => $plan['up_to_date'],
            'pending' => count($plan['to_upload']),
            'orphans' => count($plan['to_delete']),
            'synced_bytes' => $syncedBytes,
        ];
    }

    /**
     * @param  array<int, string>  $ignoredFolders
     * @return array<int, array{relative_path: string, local_path: string, size: int, hash: string}>
     */
    private function scanRawFiles(string $dir, string $basePath, array $ignoredFolders): array
    {
        $files = [];
        $items = scandir($dir) ?: [];
        foreach ($items as $value) {
            if ($value === '.' || $value === '..') {
                continue;
            }
            $relative = ltrim($basePath . '/' . $value, '/');
            if ($this->isIgnored($relative, $ignoredFolders)) {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $value;
            if (is_dir($path)) {
                $files = array_merge($files, $this->scanRawFiles($path, $relative, $ignoredFolders));
                continue;
            }
            if (is_file($path)) {
                $files[] = [
                    'relative_path' => $relative,
                    'local_path' => $path,
                    'size' => (int) filesize($path),
                    'hash' => (string) hash_file('sha1', $path),
                ];
            }
        }

        return $files;
    }

    /**
     * @param  array<int, string>  $ignoredFolders
     */
    private function isIgnored(string $relative, array $ignoredFolders): bool
    {
        $rel = trim(str_replace('\\', '/', $relative), '/');
        $base = basename($rel);
        foreach ($ignoredFolders as $ig) {
            $clean = trim(str_replace('\\', '/', (string) $ig), '/');
            if ($clean === '') {
                continue;
            }
            if ($rel === $clean || str_starts_with($rel, $clean . '/') || $base === $clean) {
                return true;
            }
        }

        return false;
    }

    private function detectMime(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'jar', 'zip' => 'application/java-archive',
            'json' => 'application/json',
            'toml', 'cfg', 'properties', 'txt', 'mcmeta' => 'text/plain; charset=utf-8',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
    }
}
