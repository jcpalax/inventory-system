<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropUnique('equipment_property_no_unique');
        });
    }

    public function down(): void
    {
        $hasDuplicatePropertyNumbers = DB::table('equipment')
            ->select('property_no')
            ->whereNotNull('property_no')
            ->groupBy('property_no')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicatePropertyNumbers) {
            throw new RuntimeException('Cannot restore the unique PAR No. / ICS No. constraint while duplicate values exist.');
        }

        Schema::table('equipment', function (Blueprint $table) {
            $table->unique('property_no');
        });
    }
};
