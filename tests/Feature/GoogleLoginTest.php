<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private function googleRedirectQuery($response): array
    {
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        return $query;
    }

    private function fakeGoogleUser(?string $refreshToken, string $id = 'google-123'): void
    {
        $googleUser = (new SocialiteUser)
            ->map([
                'id' => $id,
                'name' => 'Test User',
                'email' => 'test@example.com',
                'avatar' => 'https://example.com/avatar.png',
            ])
            ->setToken('new-access-token')
            ->setRefreshToken($refreshToken)
            ->setExpiresIn(3600);

        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($googleUser);
    }

    public function test_google_redirect_does_not_force_consent_by_default(): void
    {
        $response = $this->get('/auth/google');

        $response->assertRedirect();
        $query = $this->googleRedirectQuery($response);
        $this->assertSame('offline', $query['access_type'] ?? null);
        $this->assertArrayNotHasKey('prompt', $query);
    }

    public function test_google_redirect_forces_consent_when_flagged(): void
    {
        $response = $this->withSession(['google_force_consent' => true])->get('/auth/google');

        $response->assertRedirect();
        $this->assertSame('consent', $this->googleRedirectQuery($response)['prompt'] ?? null);
    }

    public function test_callback_without_any_refresh_token_sends_user_back_for_consent(): void
    {
        $this->fakeGoogleUser(refreshToken: null);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('auth.google'));
        $response->assertSessionHas('google_force_consent', true);
        $this->assertGuest();
    }

    public function test_callback_after_forced_consent_stores_refresh_token_and_logs_in(): void
    {
        $this->fakeGoogleUser(refreshToken: 'new-refresh-token');

        $response = $this->withSession(['google_force_consent' => true])->get('/auth/google/callback');

        $response->assertRedirect(route('home'));
        $response->assertSessionMissing('google_force_consent');
        $this->assertAuthenticated();
        $this->assertSame('new-refresh-token', User::first()->google_refresh_token);
    }

    public function test_callback_still_without_refresh_token_after_forced_consent_logs_in_with_warning(): void
    {
        $this->fakeGoogleUser(refreshToken: null);
        Log::spy();

        $response = $this->withSession(['google_force_consent' => true])->get('/auth/google/callback');

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();
        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn ($message) => $message === 'Google returned no refresh token even with consent forced');
    }

    public function test_callback_keeps_stored_refresh_token_when_google_omits_it(): void
    {
        $user = User::factory()->create([
            'google_id' => 'google-123',
            'google_refresh_token' => 'stored-refresh-token',
        ]);
        $this->fakeGoogleUser(refreshToken: null);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertSame('stored-refresh-token', $user->google_refresh_token);
        $this->assertSame('new-access-token', $user->google_access_token);
    }

    public function test_remember_me_cookie_issued_at_google_login_signs_user_back_in(): void
    {
        $this->fakeGoogleUser(refreshToken: 'new-refresh-token');

        $login = $this->get('/auth/google/callback');
        $recallerName = Auth::guard()->getRecallerName();
        $recaller = $login->getCookie($recallerName, decrypt: false);
        $this->assertNotNull($recaller, 'Google login should issue a remember-me cookie');

        // Simulate the session expiring: empty the session and forget the
        // logged-in guard, leaving only the remember-me cookie.
        session()->flush();
        Auth::forgetGuards();
        $this->assertGuest();

        // The cookie is still in its encrypted wire form; send it as-is.
        $this->withUnencryptedCookie($recallerName, $recaller->getValue())
            ->get('/')
            ->assertOk();

        $this->assertAuthenticatedAs(User::first());
    }

    public function test_login_from_remember_me_cookie_is_logged(): void
    {
        $user = User::factory()->create(['remember_token' => 'remember-token-value']);
        Log::spy();

        $response = $this
            ->withCookie(
                Auth::guard()->getRecallerName(),
                $user->id.'|remember-token-value|'.Auth::guard()->hashPasswordForCookie($user->getAuthPassword())
            )
            ->get('/');

        $response->assertOk();
        $this->assertAuthenticatedAs($user);
        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn ($message, $context) => $message === 'User re-authenticated from remember-me cookie'
                && $context['user_id'] === $user->id);
    }

    public function test_interactive_google_login_is_not_logged_as_remember_me(): void
    {
        $this->fakeGoogleUser(refreshToken: 'new-refresh-token');
        Log::spy();

        $this->get('/auth/google/callback');

        $this->assertAuthenticated();
        Log::shouldNotHaveReceived('info', ['User re-authenticated from remember-me cookie', \Mockery::any()]);
    }

    public function test_guest_redirect_to_login_is_logged_with_cookie_presence(): void
    {
        Log::spy();

        $response = $this
            ->withCookie(Auth::guard()->getRecallerName(), '1|not-a-valid-token|x')
            ->get('/');

        $response->assertRedirect(route('login'));
        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn ($message, $context) => $message === 'Guest redirected to login'
                && $context['has_remember_cookie'] === true
                && $context['remember_cookie'] === 'unknown_user'
                && $context['path'] === '/');
    }

    public function test_guest_redirect_without_cookies_is_logged(): void
    {
        Log::spy();

        $this->get('/')->assertRedirect(route('login'));

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn ($message, $context) => $message === 'Guest redirected to login'
                && $context['has_remember_cookie'] === false
                && $context['remember_cookie'] === 'absent'
                && $context['has_session_cookie'] === false);
    }
}
