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
        Schema::table('equipment', function (Blueprint $table) {
            $table->date('date_issued_to_bwc')->nullable();
            $table->text('recommendation')->nullable();
            $table->text('action_taken')->nullable();
            $table->string('operating_system', 150)->nullable();
            $table->string('ram', 50)->nullable();
            $table->string('processor', 150)->nullable();
            $table->string('system_type', 20)->nullable();
            $table->string('storage_capacity', 100)->nullable();
            $table->string('wireless_lan_mac_address', 17)->nullable();
            $table->boolean('antivirus_installed')->nullable();
            $table->string('ms_office_version', 100)->nullable();
            $table->boolean('ms_office_licensed')->nullable();
            $table->boolean('software_inventory_pm_done')->nullable();
            $table->date('software_inventory_pm_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropColumn([
                'date_issued_to_bwc',
                'recommendation',
                'action_taken',
                'operating_system',
                'ram',
                'processor',
                'system_type',
                'storage_capacity',
                'wireless_lan_mac_address',
                'antivirus_installed',
                'ms_office_version',
                'ms_office_licensed',
                'software_inventory_pm_done',
                'software_inventory_pm_date',
            ]);
        });
    }
};
