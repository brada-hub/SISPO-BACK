<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ofertas', 'carrera')) {
            Schema::table('ofertas', function (Blueprint $table) {
                $table->string('carrera', 255)->nullable()->after('cargo_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ofertas', 'carrera')) {
            Schema::table('ofertas', function (Blueprint $table) {
                $table->dropColumn('carrera');
            });
        }
    }
};
