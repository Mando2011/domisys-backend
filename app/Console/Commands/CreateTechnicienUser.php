<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CreateTechnicienUser extends Command
{
    protected $signature = 'make:technicien {email} {password}';
    protected $description = 'Créer un utilisateur technicien';

    public function handle()
    {
        $email = $this->argument('email');
        $password = $this->argument('password');

        if (User::where('email', $email)->exists()) {
            $this->error("Un utilisateur avec cet email existe déjà.");
            return;
        }

        $user = User::create([
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'technicien',
            'profil_id' => 0,
        ]);

        $this->info("Technicien créé avec succès !");
        $this->info("Email : {$user->email}");
        $this->info("Role  : {$user->role}");
    }
}
