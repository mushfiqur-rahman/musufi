<?php

namespace App\Console\Commands;

use App\Actions\InviteStaff;
use App\Models\Role;
use App\Services\ShopSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/** The first owner has to come from the server, because nobody can sign up as staff. */
class CreateOwner extends Command
{
    protected $signature = 'shop:owner {email} {--name=Owner}';

    protected $description = 'Make someone the shop owner and print a one-time link to choose a password';

    public function handle(InviteStaff $invite, ShopSettings $settings): int
    {
        $email = mb_strtolower((string) $this->argument('email'));
        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error('That is not a valid email address.');

            return self::FAILURE;
        }
        $link = $invite->handle((string) $this->option('name'), $email, Role::OWNER);
        if (blank($settings->get('contact.email'))) {
            $settings->save(['contact' => ['email' => $email] + $settings->get('contact')]);
            $this->info("New order alerts go to {$email}. Change this in Admin > Settings.");
        }
        $this->info('Open this link within '.config('auth.passwords.users.expire').' minutes to choose a password:');
        $this->line($link);

        return self::SUCCESS;
    }
}
