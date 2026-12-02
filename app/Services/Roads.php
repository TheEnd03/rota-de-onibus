<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class Roads
{
    public function calculate(array $stops): array
    {
        $coordinates = implode(';', array_map(fn ($stop) => $stop['lng'].','.$stop['lat'], $stops));
        $bundle = config('roads.ca_bundle');
        $client = Http::timeout(10);
        if ($bundle) $client->withOptions(['verify' => realpath($bundle) ?: base_path($bundle)]);
        $result = $client->get(
            'https://routing.openstreetmap.de/routed-car/route/v1/driving/'.$coordinates,
            ['overview' => 'full', 'geometries' => 'geojson', 'radiuses' => implode(';', array_fill(0, count($stops), '250'))],
        )->throw()->json();
        $route = $result['routes'][0] ?? [];
        $geometry = $route['geometry']['coordinates'] ?? [];
        $waypoints = $result['waypoints'] ?? [];
        if (($result['code'] ?? null) !== 'Ok' || count($geometry) < 2 ||
            count($waypoints) !== count($stops) || count($route['legs'] ?? []) !== count($stops) - 1) {
            throw new RuntimeException('Trajeto indisponível.');
        }
        foreach ($waypoints as $index => $waypoint) {
            [$stops[$index]['lng'], $stops[$index]['lat']] = $waypoint['location'];
        }
        return [
            'points' => array_map(fn ($point) => [$point[1], $point[0]], $geometry),
            'legs' => array_map(fn ($leg) => ['meters' => $leg['distance'], 'seconds' => $leg['duration']], $route['legs']),
            'stops' => $stops,
        ];
    }
}
