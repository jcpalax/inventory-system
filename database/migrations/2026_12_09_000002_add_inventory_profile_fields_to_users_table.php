<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'full_name')) {
                $table->string('full_name')->nullable();
            }
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username')->nullable();
            }
        });

        if (Schema::hasColumn('users', 'name')) {
            DB::table('users')->whereNull('full_name')->update([
                'full_name' => DB::raw('name'),
            ]);
        }

        foreach (DB::table('users')->whereNull('username')->get(['id']) as $user) {
            DB::table('users')->where('id', $user->id)->update(['username' => 'user'.$user->id]);
        }
    }

    public function down(): void
    {
        // Profile fields are retained for compatibility with existing installations.
    }
};
