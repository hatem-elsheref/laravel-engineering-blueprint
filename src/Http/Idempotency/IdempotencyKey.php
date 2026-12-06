<?php

declare(strict_types=1);

namespace Best\Blueprint\Http\Idempotency;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class IdempotencyKey
{
    /**
     * Cache key scoped to tenant, caller, route, and client idempotency header (not the body).
     *
     * The caller is the signed-in user. Guests are scoped by their session, or by IP address and user agent when
     * there is no session, so two different guests never share one stored response.
     */
    public static function storageKey(Request $request, string $clientKey): string
    {
        $tenant = function_exists('tenant') && tenant() ? (string) tenant('id') : 'central';
        $route = $request->route()?->getName() ?? $request->path();

        return 'leb-idempotency:'.hash('sha256', implode('|', [$tenant, self::caller($request), $route, $clientKey]));
    }

    /**
     * Fingerprint of body + query string (+ form fields and uploaded files); must match on replay or the server
     * returns 409.
     *
     * For multipart/form-data PHP leaves the raw body empty, so the parsed fields and the uploaded files (name,
     * size, content hash) are part of the fingerprint. Requests with a raw body (JSON, urlencoded) keep the previous fingerprint.
     */
    public static function requestFingerprint(Request $request): string
    {
        $body = hash('sha256', (string) $request->getContent());
        $query = $request->query();
        ksort($query);
        $queryHash = hash('sha256', http_build_query($query));
        $form = self::formDigest($request);

        return hash('sha256', $body.'|'.$queryHash.($form === '' ? '' : '|'.$form));
    }

    private static function caller(Request $request): string
    {
        $user = $request->user()?->getAuthIdentifier();

        if ($user !== null) {
            return (string) $user;
        }

        $session = $request->hasSession() ? (string) $request->session()->getId() : '';

        return 'guest:'.hash('sha256', $session !== '' ? $session : (string) $request->ip().'|'.(string) $request->userAgent());
    }

    private static function formDigest(Request $request): string
    {
        // A raw body (JSON, urlencoded) is already part of the fingerprint; only multipart leaves it empty.
        if ((string) $request->getContent() !== '') {
            return '';
        }

        $fields = $request->request->all();
        $files = self::fileDigests($request->allFiles());

        if ($fields === [] && $files === []) {
            return '';
        }

        self::sortKeys($fields);
        self::sortKeys($files);

        return hash('sha256', json_encode([$fields, $files], JSON_THROW_ON_ERROR | JSON_PARTIAL_OUTPUT_ON_ERROR));
    }

    /**
     * @param  array<array-key, mixed>  $files
     * @return array<array-key, mixed>
     */
    private static function fileDigests(array $files): array
    {
        $digests = [];

        foreach ($files as $key => $file) {
            if ($file instanceof UploadedFile) {
                $path = $file->getRealPath();

                $digests[$key] = [
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'sha256' => is_string($path) && $path !== '' ? (hash_file('sha256', $path) ?: null) : null,
                ];
            } elseif (is_array($file)) {
                $digests[$key] = self::fileDigests($file);
            }
        }

        return $digests;
    }

    /**
     * @param  array<array-key, mixed>  $values
     */
    private static function sortKeys(array &$values): void
    {
        ksort($values);

        foreach ($values as &$value) {
            if (is_array($value)) {
                self::sortKeys($value);
            }
        }
    }
}
