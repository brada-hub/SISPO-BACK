<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ofertas', 'detalle_requisitos')) {
            Schema::table('ofertas', function (Blueprint $table) {
                $table->text('detalle_requisitos')->nullable()->after('carrera');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ofertas', 'detalle_requisitos')) {
            Schema::table('ofertas', function (Blueprint $table) {
                $table->dropColumn('detalle_requisitos');
            });
        }
    }
};
