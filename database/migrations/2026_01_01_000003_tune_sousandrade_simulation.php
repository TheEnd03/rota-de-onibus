<?php
use Database\Seeders\SousandradeRoute;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $company = DB::table('users')->where('email', 'empresa@rota.test')->value('id');
        $line = DB::table('lines')->where('company_id', $company)
            ->where('name', SousandradeRoute::NAME)->first();
        if (!$line) return;
        $stops = json_decode($line->stops, true, flags: JSON_THROW_ON_ERROR);
        $geometry = json_decode($line->geometry, true, flags: JSON_THROW_ON_ERROR);
        $geometry['simulationSeconds'] = SousandradeRoute::SIMULATION_SECONDS;
        if (array_column($stops, 'name') === [
            'Embarque perto do IP Sousândrade · Lira',
            'Terminal de Integração São Cristóvão',
            'Cidade Olímpica · Avenida Um',
        ]) {
            foreach (SousandradeRoute::RISKS as $index => $risk) {
                if ($stops[$index]['risk'] === 'unknown') {
                    $stops[$index]['risk'] = $risk;
                    $geometry['stops'][$index]['risk'] = $risk;
                }
            }
        }
        DB::table('lines')->where('id', $line->id)->update([
            'stops' => json_encode($stops), 'geometry' => json_encode($geometry),
        ]);
    }

    public function down(): void
    {
        // Preserve risk values that may have been edited since publication.
    }
};
