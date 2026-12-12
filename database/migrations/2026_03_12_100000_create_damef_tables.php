<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programmes_damef', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('libelle');
            $table->string('couleur', 30)->nullable();
            $table->unsignedInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('rubriques_damef', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('libelle');
            $table->foreignId('parent_id')->nullable()->constrained('rubriques_damef')->nullOnDelete();
            $table->unsignedInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->string('type_ligne', 20)->default('saisie'); // saisie|groupe|calcul
            $table->string('formule', 255)->nullable();
            $table->string('style', 30)->default('normal'); // normal|total|marge|titre
            $table->boolean('saisie_autorisee')->default(true);
            $table->boolean('afficher_dans_etat')->default(true);
            $table->boolean('afficher_dans_dashboard')->default(false);
            $table->boolean('ajout_enfants_autorise')->default(false);
            $table->timestamps();
        });

        Schema::create('parametres_damef', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 80)->unique();
            $table->text('valeur')->nullable();
            $table->timestamps();
        });

        Schema::create('kpi_damef', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubrique_id')->constrained('rubriques_damef')->cascadeOnDelete();
            $table->string('libelle');
            $table->string('icone', 60)->nullable();
            $table->string('couleur', 30)->nullable();
            $table->unsignedInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('annexes_types_damef', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('libelle');
            $table->string('mode', 30)->default('lignes_libres'); // lignes_libres|lignes_catalogue
            $table->unsignedInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('annexes_colonnes_damef', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annexe_type_id')->constrained('annexes_types_damef')->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('libelle');
            $table->string('type_donnee', 20)->default('decimal'); // texte|decimal|calcul
            $table->string('formule', 255)->nullable();
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
            $table->unique(['annexe_type_id', 'code']);
        });

        Schema::create('annexes_catalogue_damef', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annexe_type_id')->constrained('annexes_types_damef')->cascadeOnDelete();
            $table->string('code', 50)->nullable();
            $table->string('libelle');
            $table->unsignedInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('situations_damef', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained('programmes_damef')->cascadeOnDelete();
            $table->date('date_situation');
            $table->unsignedSmallInteger('annee');
            $table->unsignedTinyInteger('mois');
            $table->string('statut', 20)->default('brouillon'); // brouillon|publie
            $table->foreignId('saisi_par')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('publie_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('publie_at')->nullable();
            $table->text('observation_generale')->nullable();
            $table->timestamps();
            $table->unique(['programme_id', 'date_situation']);
        });

        Schema::create('valeurs_damef', function (Blueprint $table) {
            $table->id();
            $table->foreignId('situation_id')->constrained('situations_damef')->cascadeOnDelete();
            $table->foreignId('rubrique_id')->constrained('rubriques_damef')->cascadeOnDelete();
            $table->decimal('montant', 18, 3)->default(0);
            $table->string('observation', 500)->nullable();
            $table->timestamps();
            $table->unique(['situation_id', 'rubrique_id']);
        });

        Schema::create('annexes_lignes_damef', function (Blueprint $table) {
            $table->id();
            $table->foreignId('situation_id')->constrained('situations_damef')->cascadeOnDelete();
            $table->foreignId('annexe_type_id')->constrained('annexes_types_damef')->cascadeOnDelete();
            $table->foreignId('catalogue_id')->nullable()->constrained('annexes_catalogue_damef')->nullOnDelete();
            $table->string('libelle_libre')->nullable();
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });

        Schema::create('annexes_valeurs_damef', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ligne_id')->constrained('annexes_lignes_damef')->cascadeOnDelete();
            $table->foreignId('colonne_id')->constrained('annexes_colonnes_damef')->cascadeOnDelete();
            $table->string('valeur_texte', 500)->nullable();
            $table->decimal('valeur_nombre', 18, 3)->nullable();
            $table->timestamps();
            $table->unique(['ligne_id', 'colonne_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annexes_valeurs_damef');
        Schema::dropIfExists('annexes_lignes_damef');
        Schema::dropIfExists('valeurs_damef');
        Schema::dropIfExists('situations_damef');
        Schema::dropIfExists('annexes_catalogue_damef');
        Schema::dropIfExists('annexes_colonnes_damef');
        Schema::dropIfExists('annexes_types_damef');
        Schema::dropIfExists('kpi_damef');
        Schema::dropIfExists('parametres_damef');
        Schema::dropIfExists('rubriques_damef');
        Schema::dropIfExists('programmes_damef');
    }
};
