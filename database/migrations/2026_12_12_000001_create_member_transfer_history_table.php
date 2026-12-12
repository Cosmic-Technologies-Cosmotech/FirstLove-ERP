<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_transfer_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('transfer_type', 20);
            $table->unsignedBigInteger('from_bacenta_id')->nullable();
            $table->unsignedBigInteger('to_bacenta_id')->nullable();
            $table->unsignedBigInteger('from_ministry_id')->nullable();
            $table->unsignedBigInteger('to_ministry_id')->nullable();
            $table->string('actor_guard', 20);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('transferred_at');
            $table->timestamps();
            $table->index(['member_id', 'transferred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_transfer_history');
    }
};
