<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RememberCookieDiagnosis;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class RememberCookieDiagnosisTest extends TestCase
{
    use RefreshDatabase;

    private function guard(): SessionGuard
    {
        return Auth::guard();
    }

    /**
     * Diagnose a request whose cookies are already decrypted, as they are
     * after EncryptCookies has run.
     */
    private function diagnose(?string $cookieValue, bool $sendCookie = true): string
    {
        $cookies = $sendCookie ? [$this->guard()->getRecallerName() => $cookieValue] : [];

        return RememberCookieDiagnosis::reason(Request::create('/', 'GET', [], $cookies), $this->guard());
    }

    private function userWithRememberToken(): User
    {
        return User::factory()->create(['remember_token' => 'right-token']);
    }

    private function passwordSegment(User $user): string
    {
        return $this->guard()->hashPasswordForCookie($user->getAuthPassword());
    }

    public function test_absent_cookie(): void
    {
        $this->assertSame(RememberCookieDiagnosis::ABSENT, $this->diagnose(null, sendCookie: false));
    }

    public function test_undecryptable_cookie(): void
    {
        $this->assertSame(RememberCookieDiagnosis::UNDECRYPTABLE, $this->diagnose(null));
    }

    public function test_malformed_cookie(): void
    {
        $this->assertSame(RememberCookieDiagnosis::MALFORMED, $this->diagnose('no-separators'));
    }

    public function test_array_form_cookie_is_malformed_not_undecryptable(): void
    {
        $request = Request::create('/', 'GET', [], [$this->guard()->getRecallerName() => ['x' => 'y']]);

        $this->assertSame(RememberCookieDiagnosis::MALFORMED, RememberCookieDiagnosis::reason($request, $this->guard()));
    }

    public function test_unknown_user(): void
    {
        $this->assertSame(RememberCookieDiagnosis::UNKNOWN_USER, $this->diagnose('999|right-token|x'));
    }

    public function test_token_mismatch(): void
    {
        $user = $this->userWithRememberToken();

        $this->assertSame(
            RememberCookieDiagnosis::TOKEN_MISMATCH,
            $this->diagnose("{$user->id}|old-token|{$this->passwordSegment($user)}")
        );
    }

    public function test_token_mismatch_when_user_has_no_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $this->assertSame(
            RememberCookieDiagnosis::TOKEN_MISMATCH,
            $this->diagnose("{$user->id}|some-token|{$this->passwordSegment($user)}")
        );
    }

    public function test_password_mismatch(): void
    {
        $user = $this->userWithRememberToken();

        $this->assertSame(
            RememberCookieDiagnosis::PASSWORD_MISMATCH,
            $this->diagnose("{$user->id}|right-token|not-the-password-hash")
        );
    }

    public function test_cookie_that_passes_every_check(): void
    {
        $user = $this->userWithRememberToken();

        $this->assertSame(
            RememberCookieDiagnosis::PASSES_CHECKS,
            $this->diagnose("{$user->id}|right-token|{$this->passwordSegment($user)}")
        );
    }

    public function test_cookie_with_empty_password_segment_passes(): void
    {
        // Cookies issued before the HMAC'd password segment carried the raw
        // (empty) password; the guard accepts those too.
        $user = $this->userWithRememberToken();

        $this->assertSame(RememberCookieDiagnosis::PASSES_CHECKS, $this->diagnose("{$user->id}|right-token|"));
    }

    public function test_guest_redirect_log_includes_rejection_reason(): void
    {
        $user = $this->userWithRememberToken();
        Log::spy();

        $this->withCookie($this->guard()->getRecallerName(), "{$user->id}|old-token|{$this->passwordSegment($user)}")
            ->get('/')
            ->assertRedirect(route('login'));

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn ($message, $context) => $message === 'Guest redirected to login'
                && $context['remember_cookie'] === RememberCookieDiagnosis::TOKEN_MISMATCH
                && $context['has_remember_cookie'] === true);
    }

    public function test_guest_redirect_log_reports_undecryptable_cookie(): void
    {
        Log::spy();

        // Not encrypted with this app's key, so EncryptCookies can't decrypt it.
        $this->withUnencryptedCookie($this->guard()->getRecallerName(), 'garbage')
            ->get('/')
            ->assertRedirect(route('login'));

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn ($message, $context) => $message === 'Guest redirected to login'
                && $context['remember_cookie'] === RememberCookieDiagnosis::UNDECRYPTABLE
                && $context['has_remember_cookie'] === true);
    }
}
