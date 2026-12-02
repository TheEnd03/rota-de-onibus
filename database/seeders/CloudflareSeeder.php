<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CloudflareSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('cloudflare.central_password');
        if (!is_string($password) || strlen($password) < 16 || strlen($password) > 72) {
            throw new RuntimeException('Defina ROTA_CENTRAL_PASSWORD com 16 a 72 bytes.');
        }

        DB::transaction(function () use ($password) {
            $guard = User::where('email', 'central@rota.test')->first();
            if (!$guard) {
                $this->call(DatabaseSeeder::class);
                $guard = User::where('email', 'central@rota.test')->firstOrFail();
            }
            if ($guard->role !== 'guard') throw new RuntimeException('A conta da central tem perfil inválido.');
            if (!password_verify($password, $guard->password)) {
                $guard->update(['password' => $password]);
            }
        });
    }
}
