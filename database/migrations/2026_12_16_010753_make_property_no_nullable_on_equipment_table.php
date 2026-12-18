<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->string('property_no')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('equipment')->whereNull('property_no')->exists()) {
            throw new RuntimeException('Cannot require PAR No. / ICS No. while equipment records have no value.');
        }

        Schema::table('equipment', function (Blueprint $table) {
            $table->string('property_no')->change();
        });
    }
};
