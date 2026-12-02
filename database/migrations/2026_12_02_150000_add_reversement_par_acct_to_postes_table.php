<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('postes', function (Blueprint $table) {
            if (!Schema::hasColumn('postes', 'reversement_par_acct')) {
                $table->boolean('reversement_par_acct')->default(false)->after('region');
            }
        });

        // RGF : l'ACCD règle directement les fonds, le règlement vaut reversement.
        DB::table('postes')->where('nom', 'RGF')->update(['reversement_par_acct' => true]);
    }

    public function down(): void
    {
        Schema::table('postes', function (Blueprint $table) {
            if (Schema::hasColumn('postes', 'reversement_par_acct')) {
                $table->dropColumn('reversement_par_acct');
            }
        });
    }
};
