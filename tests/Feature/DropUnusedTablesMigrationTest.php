<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesCurriculum;
use Tests\TestCase;

class DropUnusedTablesMigrationTest extends TestCase
{
    use CreatesCurriculum;
    use RefreshDatabase;

    private const UNUSED_TABLES = [
        'acceptatiecriteria',
        'acceptatiecriterium_module',
        'acceptatiecriterium_leerlijn',
        'leerdoelen',
        'leerdoelables',
        'aspecten',
    ];

    private function migration(string $name): object
    {
        return require database_path("migrations/{$name}.php");
    }

    public function test_fresh_schema_has_no_unused_tables(): void
    {
        foreach (self::UNUSED_TABLES as $table) {
            $this->assertFalse(Schema::hasTable($table), "Table [{$table}] should not exist");
        }
    }

    public function test_tables_left_over_in_older_databases_are_dropped(): void
    {
        $c = $this->createCurriculum();
        $this->createLegacyTablesWithData($c->opleiding->id, $c->leerlijn->id, $c->versie->id, $c->uitvoer->id);

        $this->migration('2026_11_29_000000_drop_acceptatiecriteria_tables')->up();
        $this->migration('2026_11_29_000001_drop_leftover_leerdoelen_tables')->up();

        foreach (self::UNUSED_TABLES as $table) {
            $this->assertFalse(Schema::hasTable($table), "Table [{$table}] should have been dropped");
        }

        // Everything else is untouched.
        $this->assertModelExists($c->opleiding);
        $this->assertModelExists($c->versie);
        $this->assertModelExists($c->uitvoer);
    }

    public function test_rolling_back_recreates_only_the_acceptatiecriteria_tables(): void
    {
        $this->migration('2026_11_29_000001_drop_leftover_leerdoelen_tables')->down();
        $this->migration('2026_11_29_000000_drop_acceptatiecriteria_tables')->down();

        $this->assertTrue(Schema::hasTable('acceptatiecriteria'));
        $this->assertTrue(Schema::hasTable('acceptatiecriterium_module'));
        $this->assertFalse(Schema::hasTable('leerdoelen'));

        $this->migration('2026_11_29_000000_drop_acceptatiecriteria_tables')->up();
        $this->assertFalse(Schema::hasTable('acceptatiecriteria'));
    }

    /**
     * Recreates the tables as an older production database would have them,
     * with rows linked by foreign keys, so a wrong drop order would fail.
     */
    private function createLegacyTablesWithData(int $opleidingId, int $leerlijnId, int $versieId, int $uitvoerId): void
    {
        Schema::create('acceptatiecriteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opleiding_id')->constrained('opleidingen');
            $table->date('datum_start');
            $table->string('tekst_kort');
        });
        Schema::create('acceptatiecriterium_module', function (Blueprint $table) {
            $table->foreignId('acceptatiecriterium_id')->constrained('acceptatiecriteria');
            $table->foreignId('module_versie_id')->constrained('module_versies');
        });
        Schema::create('acceptatiecriterium_leerlijn', function (Blueprint $table) {
            $table->foreignId('acceptatiecriterium_id')->constrained('acceptatiecriteria');
            $table->foreignId('leerlijn_id')->constrained('leerlijnen');
        });
        Schema::create('leerdoelen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leerlijn_id')->constrained('leerlijnen');
            $table->string('tekst_kort');
        });
        Schema::create('leerdoelables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leerdoel_id')->constrained('leerdoelen');
            $table->foreignId('leerdoelable_id');
            $table->string('leerdoelable_type');
        });
        Schema::create('aspecten', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leerdoelable_id')->constrained('leerdoelables');
            $table->text('voldoende');
        });

        $criteriumId = DB::table('acceptatiecriteria')->insertGetId(['opleiding_id' => $opleidingId, 'datum_start' => '2020-08-01', 'tekst_kort' => 'Test']);
        DB::table('acceptatiecriterium_module')->insert(['acceptatiecriterium_id' => $criteriumId, 'module_versie_id' => $versieId]);
        DB::table('acceptatiecriterium_leerlijn')->insert(['acceptatiecriterium_id' => $criteriumId, 'leerlijn_id' => $leerlijnId]);

        $leerdoelId = DB::table('leerdoelen')->insertGetId(['leerlijn_id' => $leerlijnId, 'tekst_kort' => 'Test']);
        $leerdoelableId = DB::table('leerdoelables')->insertGetId(['leerdoel_id' => $leerdoelId, 'leerdoelable_id' => $uitvoerId, 'leerdoelable_type' => \App\Models\Uitvoer::class]);
        DB::table('aspecten')->insert(['leerdoelable_id' => $leerdoelableId, 'voldoende' => 'Test']);
    }
}
