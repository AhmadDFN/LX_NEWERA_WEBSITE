<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class ProvisionSuperadminCommand extends Command
{
    protected $signature = 'lx:provision-superadmin';

    protected $description = 'Create the reserved iRzell account without exposing the password on the command line';

    public function handle(): int
    {
        if (! $this->input->isInteractive() || User::query()->where('role', 'superadmin')->orWhereRaw('LOWER(username) = ?', ['irzell'])->exists()) {
            $this->error('Provisioning requires an interactive terminal and an unused reserved account.');

            return self::FAILURE;
        }
        $password = $this->secret('Password (minimum 12 characters)', false);
        $confirmation = $this->secret('Confirm password', false);
        if (Validator::make(['password' => $password, 'password_confirmation' => $confirmation], ['password' => ['required', 'confirmed', Password::min(12)]])->fails()) {
            $this->error('Password did not meet requirements or did not match.');

            return self::FAILURE;
        }
        (new User)->forceFill(['name' => 'iRzell', 'username' => 'iRzell', 'role' => UserRole::Superadmin, 'password' => $password])->save();
        $this->info('Reserved superadmin account created.');

        return self::SUCCESS;
    }
}
