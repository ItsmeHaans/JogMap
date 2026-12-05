<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::table('run_events', function (Blueprint $table) {
        $table->json('route_points')->nullable()->after('route_desc');
    });
}

public function down(): void
{
    Schema::table('run_events', function (Blueprint $table) {
        $table->dropColumn('route_points');
    });
}
};
