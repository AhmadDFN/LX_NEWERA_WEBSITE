<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CredentialSecurity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        DB::transaction(function () use ($user, $input): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($locked->email === null || $locked->email !== $user->email || $locked->email_verified_at === null
                || ! Password::broker(config('fortify.passwords'))->tokenExists($locked, (string) ($input['token'] ?? ''))) {
                throw ValidationException::withMessages(['email' => trans('passwords.token')]);
            }
            $locked->forceFill(['password' => $input['password']]);
            CredentialSecurity::save($locked);
            ActivityLogger::recordFor(request(), $locked, 'security', 'password.reset', 'Password reset authorized by recovery token', 'user', $locked->id, [], ['authorization' => 'password_reset_token']);
        });
    }
}
