<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class E2eUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('e2e')) {
            throw new RuntimeException('E2eUserSeeder only runs with APP_ENV=e2e.');
        }

        $handle = Str::lower(Str::random(12));
        $user = User::factory()->create([
            'email' => "e2e-{$handle}@example.test",
            'username' => "e2e_{$handle}",
        ]);

        $this->command->line((string) json_encode(['email' => $user->email, 'password' => 'password']));
    }
}
