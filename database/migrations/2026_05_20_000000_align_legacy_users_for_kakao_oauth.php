<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Laravel 기본 users 스키마(email/password NOT NULL)로 이미 생성된 DB를
     * 카카오 OAuth용 nullable 스키마로 보강한다. 기존 행은 유지한다.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        $this->makeColumnNullableIfNeeded('users', 'email', 'VARCHAR(255) NULL');
        $this->makeColumnNullableIfNeeded('users', 'password', 'VARCHAR(255) NULL');
    }

    public function down(): void
    {
        // 운영 데이터에 NULL email/password가 있을 수 있어 되돌리지 않는다.
    }

    private function makeColumnNullableIfNeeded(string $table, string $column, string $definition): void
    {
        if (! Schema::hasColumn($table, $column)) {
            return;
        }

        $row = collect(DB::select(
            'SHOW COLUMNS FROM `'.$table.'` WHERE Field = ?',
            [$column]
        ))->first();

        if ($row === null || ($row->Null ?? '') === 'YES') {
            return;
        }

        DB::statement('ALTER TABLE `'.$table.'` MODIFY `'.$column.'` '.$definition);
    }
};
