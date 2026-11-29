<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The leerdoelen migrations were removed in 99a0486, so databases created
 * before that commit may still have these tables. Fresh databases never do;
 * dropIfExists makes this safe either way. Dropped in foreign key order:
 * aspecten -> leerdoelables -> leerdoelen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('aspecten');
        Schema::dropIfExists('leerdoelables');
        Schema::dropIfExists('leerdoelen');
    }

    /**
     * Intentionally empty: these tables are not part of the current schema,
     * so rolling back should not bring them back.
     */
    public function down(): void
    {
        //
    }
};
