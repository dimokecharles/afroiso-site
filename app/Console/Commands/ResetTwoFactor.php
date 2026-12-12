<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * For the rare case where the only administrator has lost both their phone and their recovery codes.
 * Run on the server: php artisan staff:reset-two-factor name@example.com
 */
class ResetTwoFactor extends Command
{
    protected $signature = 'staff:reset-two-factor {email : The email address of the staff login}';

    protected $description = 'Switch off two-step login for one staff login so that the person can set it up again';

    public function handle(): int
    {
        $person = User::where('email', $this->argument('email'))->first();

        if (! $person) {
            $this->error('No staff login has that email address.');

            return self::FAILURE;
        }

        $person->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();
        $this->info('Two-step login was reset for '.$person->email.'. They set it up again at their next login.');

        return self::SUCCESS;
    }
}
