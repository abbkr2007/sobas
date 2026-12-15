<?php

use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql') {
            return;
        }

        $this->allowNull($connection, 'users', 'mat_id');
        $this->allowNull($connection, config('permission.table_names.permissions', 'permissions'), 'title');
    }

    public function down(): void
    {
        // Staff accounts created after this migration may have a blank matric number.
    }

    private function allowNull(Connection $connection, string $table, string $column): void
    {
        $definition = $connection->selectOne(
            'SELECT COLUMN_TYPE AS column_type, IS_NULLABLE AS is_nullable,
                    CHARACTER_SET_NAME AS character_set, COLLATION_NAME AS collation_name,
                    EXTRA AS extra, COLUMN_COMMENT AS column_comment
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$connection->getTablePrefix() . $table, $column]
        );

        if ($definition === null || $definition->is_nullable === 'YES') {
            return;
        }

        if (!preg_match('/^varchar\([1-9][0-9]*\)$/iD', $definition->column_type)
            || !preg_match('/^[A-Za-z0-9_]+$/D', (string) $definition->character_set)
            || !preg_match('/^[A-Za-z0-9_]+$/D', (string) $definition->collation_name)
            || $definition->extra !== '') {
            throw new UnexpectedValueException("Unexpected column definition for {$table}.{$column}.");
        }

        $grammar = $connection->getQueryGrammar();
        $tableName = $grammar->wrapTable($table);
        $columnName = $grammar->wrap($column);
        $definitionSql = "{$definition->column_type} CHARACTER SET {$definition->character_set}"
            . " COLLATE {$definition->collation_name} NULL DEFAULT NULL";
        if ($definition->column_comment !== '') {
            $definitionSql .= ' COMMENT ' . $connection->getPdo()->quote($definition->column_comment);
        }

        $connection->statement("ALTER TABLE {$tableName} MODIFY COLUMN {$columnName} {$definitionSql}");
    }
};
