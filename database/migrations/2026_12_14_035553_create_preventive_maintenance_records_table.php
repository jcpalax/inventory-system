<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $equipmentIdColumn = Schema::getColumn('equipment', 'id');
        $equipmentIdType = strtolower($equipmentIdColumn['type_name']);
        $isUnsigned = str_contains(strtolower($equipmentIdColumn['type']), 'unsigned');
        $foreignKeyType = match ($equipmentIdType) {
            'bigint' => $isUnsigned ? 'unsignedBigInteger' : 'bigInteger',
            'int', 'integer' => $isUnsigned ? 'unsignedInteger' : 'integer',
            default => throw new \RuntimeException('Unsupported equipment ID column type: '.$equipmentIdType),
        };

        Schema::create('preventive_maintenance_records', function (Blueprint $table) use ($foreignKeyType) {
            $table->id();
            $table->{$foreignKeyType}('equipment_id');
            $table->foreign('equipment_id')->references('id')->on('equipment')->cascadeOnDelete();
            $table->string('equipment_type', 40);
            $table->string('mr_to')->nullable();
            $table->string('position')->nullable();
            $table->json('checklist');
            $table->text('diagnosis')->nullable();
            $table->text('action_recommendation')->nullable();
            $table->string('equipment_status', 80);
            $table->date('date_conducted');
            $table->boolean('is_under_warranty');
            $table->date('warranty_expiry')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preventive_maintenance_records');
    }
};
