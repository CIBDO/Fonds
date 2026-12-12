<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('peut_saisir_damef')->default(false)->after('peut_valider_pcs');
            $table->boolean('peut_publier_damef')->default(false)->after('peut_saisir_damef');
            $table->boolean('peut_parametrer_damef')->default(false)->after('peut_publier_damef');
            $table->boolean('peut_voir_damef')->default(false)->after('peut_parametrer_damef');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'peut_saisir_damef',
                'peut_publier_damef',
                'peut_parametrer_damef',
                'peut_voir_damef',
            ]);
        });
    }
};
