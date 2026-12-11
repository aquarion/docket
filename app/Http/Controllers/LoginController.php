<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class LoginController extends Controller
{
    /**
     * Session flag: the next Google redirect must show the consent screen.
     */
    private const FORCE_CONSENT_SESSION_KEY = 'google_force_consent';

    /**
     * Redirect to Google OAuth
     */
    public function redirectToGoogle(Request $request)
    {
        // Only force Google's consent screen when we need a refresh token we
        // don't have; otherwise returning users go straight through. Google
        // only issues a refresh token on the consent screen.
        $parameters = ['access_type' => 'offline'];
        if ($request->session()->get(self::FORCE_CONSENT_SESSION_KEY)) {
            $parameters['prompt'] = 'consent';
        }

        return Socialite::driver('google')
            ->scopes(config('services.google.oauth_scopes', []))
            ->with($parameters)
            ->redirect();
    }

    /**
     * Handle Google OAuth callback
     */
    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // Check if user already exists by Google ID
            $user = User::where('google_id', $googleUser->getId())->first();

            if ($user) {
                // Update existing user info
                $user->update([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'avatar' => $googleUser->getAvatar(),
                ]);
            } else {
                // Check if user exists by email (existing account)
                $user = User::where('email', $googleUser->getEmail())->first();

                if ($user) {
                    // Link existing user to Google account
                    $user->update([
                        'google_id' => $googleUser->getId(),
                        'avatar' => $googleUser->getAvatar(),
                    ]);
                } else {
                    // Create new user
                    $user = User::create([
                        'name' => $googleUser->getName(),
                        'email' => $googleUser->getEmail(),
                        'google_id' => $googleUser->getId(),
                        'avatar' => $googleUser->getAvatar(),
                        'email_verified_at' => now(), // Google emails are pre-verified
                    ]);
                }
            }

            // Store Google tokens for calendar access
            $this->updateUserTokens($user, $googleUser);

            // Google only returns a refresh token from its consent screen. If
            // we have none stored, send the user back once with consent forced.
            $consentWasForced = (bool) $request->session()->pull(self::FORCE_CONSENT_SESSION_KEY);
            if (! $user->google_refresh_token) {
                if (! $consentWasForced) {
                    $request->session()->put(self::FORCE_CONSENT_SESSION_KEY, true);

                    return redirect()->route('auth.google');
                }

                Log::warning('Google returned no refresh token even with consent forced', ['user_id' => $user->id]);
            }

            // Log the user in
            Auth::login($user, true);

            return redirect()->intended(route('home'));
        } catch (\Exception $e) {
            Log::error('Google OAuth callback failed', ['exception' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            return redirect()->route('login')->with('error', 'Unable to login with Google. Please try again.');
        }
    }

    /**
     * Show the login form
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Handle user logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /**
     * API endpoint to get authentication URL
     */
    public function getGoogleAuthUrl()
    {
        $authUrl = Socialite::driver('google')
            ->scopes(config('services.google.oauth_scopes', []))
            ->with([
                'access_type' => 'offline',
                'prompt' => 'consent',
            ])
            ->stateless()
            ->redirect()
            ->getTargetUrl();

        return response()->json([
            'auth_url' => $authUrl,
        ]);
    }

    /**
     * API endpoint to handle Google OAuth token
     */
    public function handleGoogleToken(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            // Find or create user (same logic as web callback)
            $user = User::where('google_id', $googleUser->getId())->first();

            if (! $user) {
                $user = User::where('email', $googleUser->getEmail())->first();

                if ($user) {
                    $user->update([
                        'google_id' => $googleUser->getId(),
                        'avatar' => $googleUser->getAvatar(),
                    ]);
                } else {
                    $user = User::create([
                        'name' => $googleUser->getName(),
                        'email' => $googleUser->getEmail(),
                        'google_id' => $googleUser->getId(),
                        'avatar' => $googleUser->getAvatar(),
                        'email_verified_at' => now(),
                    ]);
                }
            }

            // Generate API token (if using Sanctum)
            $token = $user->createToken('api-token')->plainTextToken ?? Str::random(80);

            return response()->json([
                'success' => true,
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => $user,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication failed',
            ], 401);
        }
    }

    /**
     * Update user's Google tokens
     */
    private function updateUserTokens(User $user, \Laravel\Socialite\Contracts\User $googleUser): void
    {
        // Get the token from Socialite
        $token = $googleUser->token;
        $refreshToken = $googleUser->refreshToken;
        $expiresIn = $googleUser->expiresIn;

        if ($token) {
            $user->update([
                'google_access_token' => $token,
                // Google omits the refresh token unless the consent screen was
                // shown; keep the stored one rather than wiping it.
                'google_refresh_token' => $refreshToken ?: $user->google_refresh_token,
                'google_token_expires_at' => $expiresIn ? now()->addSeconds($expiresIn) : null,
            ]);
        }
    }
}
