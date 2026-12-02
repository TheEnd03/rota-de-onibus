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
        foreach ($stops as $index => $stop) {
            $risk = SousandradeRoute::WAIT_RISKS[$stop['name']] ?? null;
            if ($risk === null || isset($stop['wait_risk'])) continue;
            $stops[$index]['wait_risk'] = $risk;
            $geometry['stops'][$index]['wait_risk'] = $risk;
        }
        DB::table('lines')->where('id', $line->id)->update([
            'stops' => json_encode($stops), 'geometry' => json_encode($geometry),
        ]);
    }

    public function down(): void
    {
        // Preserve classifications that may already have been edited.
    }
};
