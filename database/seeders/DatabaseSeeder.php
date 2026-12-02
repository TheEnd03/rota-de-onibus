<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $local = app()->environment('local', 'testing');
        $password = fn () => $local ? 'RotaDemo2026!' : bin2hex(random_bytes(24));
        $company = User::firstOrCreate(['email' => 'empresa@rota.test'],
            ['name' => 'Viação Horizonte', 'role' => 'company', 'password' => $password()]);
        User::firstOrCreate(['email' => 'estudante@rota.test'],
            ['name' => 'Estudante Demo', 'role' => 'student', 'password' => $password()]);
        User::firstOrCreate(['email' => 'central@rota.test'],
            ['name' => 'Central Demo', 'role' => 'guard', 'password' => $password()]);

        $lines = [
            ['a', '01 · Campus Aurora', 'Seg–sex · 07:00, 12:30, 18:00', ['Estação Aurora', 'Terminal de Integração Aurora', 'Campus Aurora'], ['low', 'attention', 'unknown']],
            ['b', '02 · Campus Ipê', 'Seg–sex · 06:45, 13:00, 19:00', ['Estação Brisa', 'Praça do Estudante', 'Campus Ipê'], ['attention', 'low', 'unknown']],
        ];
        foreach ($lines as [$file, $name, $schedule, $names, $risks]) {
            $response = json_decode(file_get_contents(database_path('demo/route-'.$file.'.json')), true, flags: JSON_THROW_ON_ERROR);
            $route = $response['routes'][0];
            $stops = [];
            foreach ($response['waypoints'] as $index => $waypoint) {
                [$lng, $lat] = $waypoint['location'];
                $stops[] = ['name' => $names[$index], 'risk' => $risks[$index], 'lat' => $lat, 'lng' => $lng,
                    'terminal' => $file === 'a' && $index === 1];
            }
            DB::table('lines')->updateOrInsert(
                ['company_id' => $company->id, 'name' => $name],
                ['schedule' => $schedule, 'stops' => json_encode($stops), 'published' => true,
                    'geometry' => json_encode([
                        'points' => array_map(fn ($point) => [$point[1], $point[0]], $route['geometry']['coordinates']),
                        'legs' => array_map(fn ($leg) => ['meters' => $leg['distance'], 'seconds' => $leg['duration']], $route['legs']),
                        'stops' => $stops,
                    ]), 'created_at' => now(), 'updated_at' => now()],
            );
        }
        SousandradeRoute::add($company->id);
    }
}
