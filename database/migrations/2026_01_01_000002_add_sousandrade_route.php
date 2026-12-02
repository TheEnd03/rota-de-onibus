<?php
use Database\Seeders\SousandradeRoute;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $company = DB::table('users')->where('email', 'empresa@rota.test')->value('id');
        if ($company) SousandradeRoute::add($company);
    }

    public function down(): void
    {
        // Published demo lines may already have reminders and incidents.
    }
};
