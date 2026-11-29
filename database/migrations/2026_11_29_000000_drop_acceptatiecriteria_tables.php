<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Acceptatiecriteria were never built out (the module page only showed a TODO)
 * and the code has been removed. Pivot tables are dropped before the table
 * they reference.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('acceptatiecriterium_module');

        // Its migration was removed in 99a0486, but older databases may still have it.
        Schema::dropIfExists('acceptatiecriterium_leerlijn');

        Schema::dropIfExists('acceptatiecriteria');
    }

    /**
     * Recreates the (empty) tables as they existed before this migration.
     * Dropped data cannot be restored.
     */
    public function down(): void
    {
        Schema::create('acceptatiecriteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opleiding_id')->constrained('opleidingen');
            $table->date('datum_start');
            $table->date('datum_eind')->nullable();
            $table->string('tekst_kort');
            $table->text('tekst_lang')->nullable();
            $table->timestamps();
        });

        Schema::create('acceptatiecriterium_module', function (Blueprint $table) {
            $table->foreignId('acceptatiecriterium_id')->constrained('acceptatiecriteria');
            $table->foreignId('module_versie_id')->constrained('module_versies');
            $table->string('reviewer_id')->nullable();
            $table->boolean('voldoet')->default(false);
            $table->string('opmerking')->nullable();
        });
    }
};
