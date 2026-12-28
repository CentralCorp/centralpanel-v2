<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class OptionsCdn extends Model
{
    protected $table = 'options_cdn';

    protected $fillable = [
        'enabled',
        'endpoint',
        'bucket',
        'region',
        'access_key',
        'secret_key',
        'public_url',
        'path_prefix',
        'sync_mode',
        'fallback_to_origin',
        'use_path_style_endpoint',
        'config_version',
        'last_tested_at',
        'last_synced_at',
    ];

    protected $hidden = [
        'access_key',
        'secret_key',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'access_key' => 'encrypted',
            'secret_key' => 'encrypted',
            'fallback_to_origin' => 'boolean',
            'use_path_style_endpoint' => 'boolean',
            'config_version' => 'integer',
            'last_tested_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        if (!Schema::hasTable('options_cdn')) {
            return new self([
                'enabled' => false,
                'region' => 'auto',
                'sync_mode' => 'packages_and_files',
                'fallback_to_origin' => true,
                'use_path_style_endpoint' => true,
                'config_version' => 1,
            ]);
        }

        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'enabled' => false,
                'region' => 'auto',
                'sync_mode' => 'packages_and_files',
                'fallback_to_origin' => true,
                'use_path_style_endpoint' => true,
                'config_version' => 1,
            ]
        );
    }

    public function isConfigured(): bool
    {
        return trim((string) $this->endpoint) !== ''
            && trim((string) $this->bucket) !== ''
            && trim((string) $this->public_url) !== ''
            && trim((string) $this->access_key) !== ''
            && trim((string) $this->secret_key) !== '';
    }

    public function isActive(): bool
    {
        return (bool) $this->enabled && $this->isConfigured();
    }

    public function normalizedPrefix(): string
    {
        return trim(str_replace('\\', '/', (string) $this->path_prefix), '/');
    }

    public function normalizedPublicUrl(): string
    {
        return rtrim(trim((string) $this->public_url), '/');
    }
}
