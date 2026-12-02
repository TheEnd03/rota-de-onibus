<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('trip_reminders', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained();
            $table->foreignId('line_id')->constrained();
            $table->string('direction', 8);
            $table->string('departure', 5);
            $table->unsignedTinyInteger('minutes_before');
            $table->primary(['user_id', 'direction']);
        });

        $owner = DB::table('users')->where('email', 'empresa@rota.test')->value('id');
        $line = DB::table('lines')->where('company_id', $owner)->where('name', '01 · Campus Aurora')->first();
        if (!$line) return;
        $stops = json_decode($line->stops, true);
        $geometry = json_decode($line->geometry, true);
        if (($stops[1]['name'] ?? null) !== 'Biblioteca Ipê' ||
            ($geometry['stops'][1]['name'] ?? null) !== 'Biblioteca Ipê') return;
        foreach (['name' => 'Terminal de Integração Aurora', 'terminal' => true] as $key => $value) {
            $stops[1][$key] = $value;
            $geometry['stops'][1][$key] = $value;
        }
        DB::table('lines')->where('id', $line->id)->update([
            'stops' => json_encode($stops), 'geometry' => json_encode($geometry),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_reminders');
    }
};
