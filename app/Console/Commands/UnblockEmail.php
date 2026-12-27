<?php

namespace App\Console\Commands;

use App\Models\BlockedEmail;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:unblock-email {email : Address that should be able to register again}')]
#[Description('Forget the fingerprint of an email blocked after a suspended account was deleted')]
class UnblockEmail extends Command
{
    public function handle(): int
    {
        if (! BlockedEmail::unblock($this->argument('email'))) {
            $this->error('That email is not blocked.');

            return self::FAILURE;
        }

        $this->info('The email can register again.');

        return self::SUCCESS;
    }
}
