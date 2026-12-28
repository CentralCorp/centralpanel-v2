<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuthGuardManifest extends Model
{
    public const PLATFORMS = [
        'windows-x64',
        'linux-x64',
        'macos-universal',
        'any',
    ];

    protected $table = 'auth_guard_manifests';

    protected $fillable = [
        'version',
        'platform',
        'binary_hash',
        'commit_sha',
        'source_url',
        'attestation_json',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
