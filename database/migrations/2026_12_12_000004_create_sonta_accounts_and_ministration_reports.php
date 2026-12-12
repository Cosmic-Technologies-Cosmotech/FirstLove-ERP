<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ministries', function (Blueprint $table) {
            $table->foreignId('leader_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('username')->nullable()->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
        });
        Schema::create('sonta_ministrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ministry_id')->constrained('ministries')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->date('service_date');
            $table->json('member_ids');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->unique(['ministry_id', 'service_id', 'service_date']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('sonta_ministrations');
        Schema::table('ministries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('leader_id');
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'password', 'remember_token']);
        });
    }
};
