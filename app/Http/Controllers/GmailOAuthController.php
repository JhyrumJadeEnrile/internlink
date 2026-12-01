<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\GmailOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class GmailOAuthController extends Controller
{
    public function __construct(private GmailOAuthService $gmail) {}

    public function redirect(Request $request): RedirectResponse
    {
        $supervisor = $this->supervisor($request);
        $state = Str::random(40);
        $request->session()->put('gmail_oauth_state', $state);

        return redirect()->away($this->gmail->authUrl($state));
    }

    public function callback(Request $request): Response
    {
        $supervisor = $this->supervisor($request);
        $expectedState = $request->session()->pull('gmail_oauth_state');
        $data = $request->validate([
            'state' => ['required', 'string', 'max:255'],
            'error' => ['nullable', 'string', 'max:100'],
            'code' => ['required_without:error', 'string', 'max:2048'],
        ]);

        if (! is_string($expectedState) || ! hash_equals($expectedState, $data['state'])) {
            abort(403, 'Invalid OAuth state.');
        }

        if (! empty($data['error'])) {
            return response(
                'Google sign-in was cancelled or failed: '.e($data['error']),
                400,
                ['Content-Type' => 'text/plain; charset=UTF-8']
            );
        }

        $connection = $this->gmail->connectWithCode($supervisor, $data['code']);

        return response(
            'Connected Gmail account: '.$connection->email,
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }

    private function supervisor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'supervisor', 403);

        return $user;
    }
}
