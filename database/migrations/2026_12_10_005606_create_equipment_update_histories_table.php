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
        $equipmentIdColumn = Schema::getColumn('equipment', 'id');
        $equipmentIdType = strtolower($equipmentIdColumn['type_name']);
        $isUnsigned = str_contains(strtolower($equipmentIdColumn['type']), 'unsigned');
        $foreignKeyType = match ($equipmentIdType) {
            'bigint' => $isUnsigned ? 'unsignedBigInteger' : 'bigInteger',
            'int', 'integer' => $isUnsigned ? 'unsignedInteger' : 'integer',
            default => throw new \RuntimeException('Unsupported equipment ID column type: '.$equipmentIdType),
        };

        Schema::create('equipment_update_histories', function (Blueprint $table) use ($foreignKeyType) {
            $table->id();
            $table->{$foreignKeyType}('equipment_id')->nullable();
            $table->foreign('equipment_id')->references('id')->on('equipment')->nullOnDelete();
            $table->json('previous_data');
            $table->timestamp('undone_at')->nullable();
            $table->timestamps();
            $table->index(['undone_at', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment_update_histories');
    }
};
