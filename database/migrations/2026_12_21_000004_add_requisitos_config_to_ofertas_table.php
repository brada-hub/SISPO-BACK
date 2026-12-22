<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ofertas', 'requisitos_config')) {
            Schema::table('ofertas', function (Blueprint $table) {
                $table->json('requisitos_config')->nullable()->after('detalle_requisitos');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ofertas', 'requisitos_config')) {
            Schema::table('ofertas', function (Blueprint $table) {
                $table->dropColumn('requisitos_config');
            });
        }
    }
};
