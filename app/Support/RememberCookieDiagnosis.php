<?php

namespace App\Support;

use Illuminate\Auth\Recaller;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;

/**
 * Works out why a request's remember-me cookie did not sign the user in.
 *
 * Mirrors the checks in SessionGuard::userFromRecaller() (laravel/framework
 * v13), so a "Guest redirected to login" log can say which one failed.
 * Diagnostic only: it never authenticates anyone.
 */
class RememberCookieDiagnosis
{
    /** No remember-me cookie was sent. */
    public const ABSENT = 'absent';

    /** Sent, but EncryptCookies could not decrypt it (e.g. APP_KEY changed). */
    public const UNDECRYPTABLE = 'undecryptable';

    /** Decrypted, but not in "id|token|hash" form (including array-form cookies). */
    public const MALFORMED = 'malformed';

    /** No user has the ID in the cookie. */
    public const UNKNOWN_USER = 'unknown_user';

    /** The user's remember_token has changed since the cookie was issued (e.g. a logout on any device). */
    public const TOKEN_MISMATCH = 'token_mismatch';

    /** getAuthPassword() is not a string, which the guard refuses. */
    public const NO_PASSWORD = 'no_password';

    /** The cookie's password segment doesn't match the user's. */
    public const PASSWORD_MISMATCH = 'password_mismatch';

    /** Every check passes; the guard rejected it for another reason. */
    public const PASSES_CHECKS = 'passes_checks';

    public static function reason(Request $request, SessionGuard $guard): string
    {
        $name = $guard->getRecallerName();

        if (! $request->cookies->has($name)) {
            return self::ABSENT;
        }

        // InputBag::get() throws on array values, so read the raw value.
        $value = $request->cookies->all()[$name] ?? null;

        // An array-form cookie (name[key]=value) decrypts to an array, so it
        // reached us intact but can't be a recaller.
        if (is_array($value)) {
            return self::MALFORMED;
        }

        // EncryptCookies keeps the cookie's name but nulls its value when it
        // can't be decrypted or its key prefix doesn't match.
        if (! is_string($value) || $value === '') {
            return self::UNDECRYPTABLE;
        }

        $recaller = new Recaller($value);

        if (! $recaller->valid()) {
            return self::MALFORMED;
        }

        $user = $guard->getProvider()->retrieveById($recaller->id());

        if (! $user) {
            return self::UNKNOWN_USER;
        }

        $rememberToken = $user->getRememberToken();

        if (! is_string($rememberToken) || ! hash_equals($rememberToken, $recaller->token())) {
            return self::TOKEN_MISMATCH;
        }

        $password = $user->getAuthPassword();

        if (! is_string($password)) {
            return self::NO_PASSWORD;
        }

        $hash = $recaller->hash();

        if (! hash_equals($guard->hashPasswordForCookie($password), $hash) && ! hash_equals($password, $hash)) {
            return self::PASSWORD_MISMATCH;
        }

        return self::PASSES_CHECKS;
    }
}
