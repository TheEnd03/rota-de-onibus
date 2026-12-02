<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('users');
            $table->string('name');
            $table->string('schedule');
            $table->json('stops');
            $table->json('geometry');
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        Schema::create('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained();
            $table->foreignId('line_id')->constrained();
            $table->primary(['user_id', 'line_id']);
        });
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->uuid('protocol')->unique();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('line_id')->constrained();
            $table->string('line_name');
            $table->json('position');
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['incidents','favorites','lines','password_reset_tokens','users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
