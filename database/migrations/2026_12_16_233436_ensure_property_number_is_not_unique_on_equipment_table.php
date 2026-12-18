<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection();

        if ($connection->getDriverName() === 'mysql') {
            $indexes = $connection->select(
                <<<'SQL'
                    SELECT DISTINCT INDEX_NAME AS index_name
                    FROM information_schema.statistics
                    WHERE table_schema = DATABASE()
                      AND table_name = 'equipment'
                      AND column_name = 'property_number'
                      AND NON_UNIQUE = 0
                SQL
            );

            foreach ($indexes as $index) {
                $indexName = str_replace('`', '``', $index->index_name);
                $connection->statement("ALTER TABLE `equipment` DROP INDEX `{$indexName}`");
            }

            return;
        }

        if ($connection->getDriverName() === 'sqlite') {
            $indexes = $connection->select("PRAGMA index_list('equipment')");

            foreach ($indexes as $index) {
                if ((int) $index->unique !== 1) {
                    continue;
                }

                $indexName = str_replace('"', '""', $index->name);
                $columns = $connection->select("PRAGMA index_info(\"{$indexName}\")");
                if (! collect($columns)->contains(fn (object $column): bool => $column->name === 'property_number')) {
                    continue;
                }

                $connection->statement("DROP INDEX IF EXISTS \"{$indexName}\"");
            }

            return;
        }

        if ($connection->getDriverName() === 'pgsql') {
            $indexes = $connection->select(
                <<<'SQL'
                    SELECT indexname
                    FROM pg_indexes
                    WHERE schemaname = current_schema()
                      AND tablename = 'equipment'
                      AND indexdef ILIKE '%UNIQUE%'
                      AND indexdef ILIKE '%property_number%'
                SQL
            );

            foreach ($indexes as $index) {
                $indexName = str_replace('"', '""', $index->indexname);
                $connection->statement("DROP INDEX IF EXISTS \"{$indexName}\"");
            }
        }
    }

    public function down(): void
    {
        // Duplicate property numbers are valid, so this change cannot be reversed safely.
    }
};
