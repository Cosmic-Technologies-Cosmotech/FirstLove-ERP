<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->index('first_name');
            $table->index('middle_name');
            $table->index('last_name');
        });
    }
    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropIndex(['first_name']);
            $table->dropIndex(['middle_name']);
            $table->dropIndex(['last_name']);
        });
    }
};
