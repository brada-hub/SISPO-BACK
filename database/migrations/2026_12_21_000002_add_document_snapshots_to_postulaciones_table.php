<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('postulaciones', function (Blueprint $table) {
            if (!Schema::hasColumn('postulaciones', 'cv_pdf_path')) {
                $table->string('cv_pdf_path', 255)->nullable()->after('porque_cargo');
            }
            if (!Schema::hasColumn('postulaciones', 'carta_postulacion_path')) {
                $table->string('carta_postulacion_path', 255)->nullable()->after('cv_pdf_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('postulaciones', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('postulaciones', 'cv_pdf_path')) $cols[] = 'cv_pdf_path';
            if (Schema::hasColumn('postulaciones', 'carta_postulacion_path')) $cols[] = 'carta_postulacion_path';
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
