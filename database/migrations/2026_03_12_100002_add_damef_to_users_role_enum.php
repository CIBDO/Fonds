<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(
            'tresorier',
            'acct',
            'direction',
            'superviseur',
            'admin',
            'accd',
            'damef'
        ) NOT NULL DEFAULT 'tresorier'");
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'damef')->update(['role' => 'tresorier']);

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(
            'tresorier',
            'acct',
            'direction',
            'superviseur',
            'admin',
            'accd'
        ) NOT NULL DEFAULT 'tresorier'");
    }
};
