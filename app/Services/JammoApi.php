<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Exceptions\SignedOutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

/**
 * Talks to the streamer API as the signed-in staff member or creator.
 *
 * Staff and creators are portal users, separate from viewers' accounts, and sign in with
 * POST /portal/auth/login. The token lives in the server-side session, never in the browser,
 * and lasts a working day; when the API stops accepting it (expired, signed out, password
 * changed or user deactivated) the user is sent back to the sign-in page.
 */
class JammoApi
{
    private const TOKEN = 'jammo.portal_token';
    public const USER = 'jammo.user';

    // ---- auth ---------------------------------------------------------------------------------

    /** Signs in and returns the portal user. Throws ApiException. */
    public function signIn(string $email, string $password): array
    {
        $response = $this->http()->post('/portal/auth/login', ['email' => $email, 'password' => $password]);
        if ($response->failed()) {
            throw $this->error($response, $response->status() === 401 ? 'Wrong email or password.' : null);
        }
        Session::regenerate();
        Session::put(self::TOKEN, $response->json('access_token'));
        Session::put(self::USER, $response->json('user'));
        return $response->json('user');
    }

    /** Ends this user's portal sign-ins on the API, then the local session. */
    public function signOut(): void
    {
        $token = Session::get(self::TOKEN);
        if ($token) {
            try {
                $this->http()->withToken($token)->post('/portal/auth/logout');
            } catch (ConnectionException) {
                // Signing out locally still works if the API is down.
            }
        }
        Session::forget([self::TOKEN, self::USER]);
        Session::invalidate();
    }

    /** Changes the signed-in user's password. The API signs out other sessions and returns a new token. */
    public function changePassword(string $current, string $new): void
    {
        $result = $this->put('/portal/me/password', ['current_password' => $current, 'new_password' => $new]);
        Session::put(self::TOKEN, $result['access_token']);
    }

    public static function user(): ?array
    {
        return Session::get(self::USER);
    }

    /** JammoTV team (admin, staff or finance), as opposed to a creator. */
    public static function isStaff(): bool
    {
        return in_array('view_catalog', self::user()['permissions'] ?? [], true);
    }

    // ---- requests -----------------------------------------------------------------------------

    public function get(string $path, array $query = []): array
    {
        return $this->send(fn (PendingRequest $r) => $r->get($path, array_filter($query, fn ($v) => $v !== null && $v !== '')));
    }

    public function post(string $path, array $body = []): array
    {
        return $this->send(fn (PendingRequest $r) => $r->post($path, $body));
    }

    public function patch(string $path, array $body): array
    {
        return $this->send(fn (PendingRequest $r) => $r->patch($path, $body));
    }

    public function put(string $path, array $body): array
    {
        return $this->send(fn (PendingRequest $r) => $r->put($path, $body));
    }

    public function delete(string $path): array
    {
        return $this->send(fn (PendingRequest $r) => $r->delete($path));
    }

    public function upload(string $path, UploadedFile $file): array
    {
        return $this->send(fn (PendingRequest $r) => $r
            ->attach('file', fopen($file->getRealPath(), 'r'), $file->getClientOriginalName(),
                ['Content-Type' => $file->getMimeType()])
            ->post($path));
    }

    /** URL for an API image path such as /images/x.jpg. */
    public static function imageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        return str_starts_with($path, 'http') ? $path : config('jammo.api_url') . '/' . ltrim($path, '/');
    }

    // ---- internals ----------------------------------------------------------------------------

    private function send(callable $call): array
    {
        $token = Session::get(self::TOKEN);
        if (!$token) {
            throw new SignedOutException();
        }
        $response = $call($this->http()->withToken($token));
        if ($response->status() === 401) {
            Session::forget([self::TOKEN, self::USER]);
            throw new SignedOutException();
        }
        if ($response->failed()) {
            throw $this->error($response);
        }
        return $response->json() ?? [];
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('jammo.api_url'))
            ->acceptJson()
            ->timeout(config('jammo.timeout'))
            ->throwIf(false);
    }

    private function error(Response $response, ?string $fallback = null): ApiException
    {
        $detail = $response->json('detail');
        if (is_array($detail)) { // validation errors: [{loc, msg, type}]
            $detail = collect($detail)->pluck('msg')->map(fn ($m) => preg_replace('/^Value error, /', '', $m))->implode(' ');
        }
        $message = $fallback ?? ($detail ?: 'The JammoTV API returned an error (' . $response->status() . ').');
        return new ApiException($response->status(), $message, $response->json('code'));
    }
}
