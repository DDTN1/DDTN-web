<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'ddtn:admin {email : E-posten til en registrert bruker}';

    protected $description = 'Gjør en registrert bruker til aktiv administrator';

    public function handle(): int
    {
        $user = User::where('email', mb_strtolower($this->argument('email')))->first();
        if (! $user) {
            $this->error('Fant ingen bruker med den e-posten. Registrer kontoen på nettsiden først.');

            return self::FAILURE;
        }
        $user->forceFill(['role' => 'admin', 'status' => 'active', 'approved_at' => $user->approved_at ?? now()])->save();
        $this->info($user->name.' er nå administrator.');

        return self::SUCCESS;
    }
}
