<?php
namespace Database\Seeders;

use Illuminate\Support\Facades\DB;

class SousandradeRoute
{
    public const NAME = 'IP Sousândrade → Cidade Olímpica';
    public const SIMULATION_SECONDS = 60;
    public const RISKS = ['low', 'attention', 'unknown'];
    public const WAIT_RISKS = [
        'Embarque perto do IP Sousândrade · Lira' => 'low',
        'Terminal de Integração São Cristóvão' => 'attention',
        'Cidade Olímpica · Avenida Um' => 'unknown',
    ];

    public static function add(int $company): void
    {
        $response = json_decode(file_get_contents(database_path('demo/route-sousandrade.json')),
            true, flags: JSON_THROW_ON_ERROR);
        $route = $response['routes'][0];
        $names = array_keys(self::WAIT_RISKS);
        $stops = [];
        foreach ($response['waypoints'] as $index => $waypoint) {
            [$lng, $lat] = $waypoint['location'];
            $stops[] = ['name' => $names[$index], 'risk' => self::RISKS[$index], 'lat' => $lat, 'lng' => $lng,
                'terminal' => $index === 1, 'wait_risk' => self::WAIT_RISKS[$names[$index]]];
        }
        if (DB::table('lines')->where('company_id', $company)->where('name', self::NAME)->exists()) return;
        DB::table('lines')->insert([
            'company_id' => $company, 'name' => self::NAME,
            'schedule' => 'Seg–sex · 07:00, 12:30, 18:00',
            'published' => true, 'stops' => json_encode($stops),
            'geometry' => json_encode([
                'points' => array_map(fn ($point) => [$point[1], $point[0]], $route['geometry']['coordinates']),
                'legs' => array_map(fn ($leg) => ['meters' => $leg['distance'], 'seconds' => $leg['duration']], $route['legs']),
                'stops' => $stops,
                'simulationSeconds' => self::SIMULATION_SECONDS,
            ]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
