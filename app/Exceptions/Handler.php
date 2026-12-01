<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->renderable(function (SignedOutException $e, Request $request) {
            return redirect()->guest(route('login'))
                ->with('status', 'Your session has ended. Please sign in again.');
        });

        $this->renderable(function (ApiException $e, Request $request) {
            if (in_array($e->status, [403, 404], true)) {
                abort($e->status, $e->getMessage());
            }
            // A failed form submission: back to the form with the API's message.
            if (!$request->isMethod('GET')) {
                return back()->withInput()->withErrors(['api' => $e->getMessage()]);
            }
            return response()->view('errors.api', ['message' => $e->getMessage()], 502);
        });

        $this->renderable(function (ConnectionException $e, Request $request) {
            return response()->view('errors.api', [
                'message' => "Can't reach the JammoTV API at " . config('jammo.api_url') . '. Is it running?',
            ], 503);
        });
    }
}
