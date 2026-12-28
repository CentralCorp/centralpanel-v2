<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\AuthGuardServerToken;
use App\Models\PlayerApiToken;
use App\Services\AuthGuardService;
use App\Support\LauncherResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class AuthGuardApiController extends Controller
{
    public function __construct(
        private readonly AuthGuardService $authGuard
    ) {
    }

    public function jwks(Request $request): Response
    {
        return LauncherResponse::json($request, $this->authGuard->getJwks());
    }

    public function issueTicket(Request $request): JsonResponse
    {
        $result = $this->authGuard->issueTicket($request->all(), $request->ip());

        return response()->json($result['data'], $result['http_status'], [], LauncherResponse::JSON_FLAGS);
    }

    public function verifyTicket(Request $request): JsonResponse
    {
        $plainToken = $request->bearerToken();
        if (!$plainToken) {
            return response()->json([
                'valid' => false,
                'status' => 'error',
                'reason' => 'missing_token',
                'message' => 'Authorization Bearer token is required.',
            ], 401, [], LauncherResponse::JSON_FLAGS);
        }

        $serverToken = AuthGuardServerToken::findActiveByPlainText($plainToken);
        if (!$serverToken) {
            return response()->json([
                'valid' => false,
                'status' => 'error',
                'reason' => 'invalid_token',
                'message' => 'The provided server token is invalid or revoked.',
            ], 401, [], LauncherResponse::JSON_FLAGS);
        }

        $serverToken->forceFill(['last_used_at' => now()])->save();

        $result = $this->authGuard->verifyTicket($serverToken, $request->all());

        return response()->json($result['data'], $result['http_status'], [], LauncherResponse::JSON_FLAGS);
    }

    public function storeManifest(Request $request): JsonResponse
    {
        $plainToken = $request->bearerToken();
        if (!$plainToken) {
            return response()->json([
                'status' => 'error',
                'error' => 'missing_token',
                'message' => 'Authorization Bearer token is required.',
            ], 401, [], LauncherResponse::JSON_FLAGS);
        }

        $token = PlayerApiToken::findByPlainText($plainToken);
        if (!$token) {
            return response()->json([
                'status' => 'error',
                'error' => 'invalid_token',
                'message' => 'The provided API token is invalid.',
            ], 401, [], LauncherResponse::JSON_FLAGS);
        }

        if ($token->isExpired()) {
            return response()->json([
                'status' => 'error',
                'error' => 'expired_token',
                'message' => 'The provided API token has expired.',
            ], 401, [], LauncherResponse::JSON_FLAGS);
        }

        if (!$token->hasAbility(PlayerApiToken::ABILITY_AUTH_GUARD_MANIFESTS)) {
            return response()->json([
                'status' => 'error',
                'error' => 'insufficient_ability',
                'message' => "This API token lacks the required '" . PlayerApiToken::ABILITY_AUTH_GUARD_MANIFESTS . "' permission.",
            ], 403, [], LauncherResponse::JSON_FLAGS);
        }

        $token->forceFill(['last_used_at' => now()])->save();

        try {
            $result = $this->authGuard->syncManifestFromArray($request->all());
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'error' => 'invalid_manifest',
                'message' => $e->getMessage(),
            ], 422, [], LauncherResponse::JSON_FLAGS);
        }

        return response()->json([
            'status' => 'ok',
            'synced' => $result['synced'],
            'manifests' => array_map(static fn ($m): array => [
                'id' => (int) $m->id,
                'version' => $m->version,
                'platform' => $m->platform,
                'binary_hash' => $m->binary_hash,
                'commit_sha' => $m->commit_sha,
                'is_active' => (bool) $m->is_active,
            ], $result['items']),
        ], 201, [], LauncherResponse::JSON_FLAGS);
    }
}
