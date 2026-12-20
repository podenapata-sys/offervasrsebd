<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@offerversebd.com');
        $password = env('ADMIN_PASSWORD') ?: (app()->isProduction() ? Str::password(16, symbols: false) : 'password');

        User::updateOrCreate(['email' => $email], [
            'name' => 'Admin',
            'password' => Hash::make($password),
        ]);

        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Admin login: {$email} / {$password}  ← write this down and change it in the admin.");
        }

        $this->call([
            ContentSeeder::class,
            CatalogSeeder::class,
            LineupSeeder::class,
        ]);
    }
}
