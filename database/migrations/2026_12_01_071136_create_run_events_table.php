<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('run_events', function (Blueprint $table) {
    $table->id();
    $table->foreignId('spot_id')->constrained()->cascadeOnDelete();
    $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
    $table->string('title');
    $table->dateTime('starts_at');
    $table->decimal('distance_km', 4, 1)->nullable();
    $table->string('pace')->nullable(); // contoh: "6:00/km"
    $table->unsignedSmallInteger('max_participants')->default(20);
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('run_events');
    }
};
