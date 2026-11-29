<?php

namespace Tests\Feature;

use App\Models\Feedbackmoment;
use App\Models\Module;
use App\Models\Uitvoer;
use App\Models\Vak;
use App\Models\VakInUitvoer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCurriculum;
use Tests\Concerns\Curriculum;
use Tests\TestCase;

/**
 * The studiepunten checks drive the red/green indicators on the uitvoer pages.
 */
class StudiepuntenTest extends TestCase
{
    use CreatesCurriculum;
    use RefreshDatabase;

    private Curriculum $c;

    protected function setUp(): void
    {
        parent::setUp();

        $this->c = $this->createCurriculum();
    }

    private function vak(): VakInUitvoer
    {
        return VakInUitvoer::findOrFail($this->c->vakInUitvoer->id);
    }

    public function test_uitvoer_naam_includes_blok_year_and_semester(): void
    {
        $uitvoer = new Uitvoer;
        $uitvoer->datum_start = '2025-09-01';
        $uitvoer->setRelation('blok', $this->c->blok);
        $this->assertSame('Blok A (25-sep)', $uitvoer->naam);

        $uitvoer->datum_start = '2026-02-10';
        $this->assertSame('Blok A (26-feb)', $uitvoer->naam);
    }

    public function test_module_versie_totals(): void
    {
        $versie = $this->c->versie->fresh();

        $this->assertSame('v1.X', $versie->naam);
        $this->assertSame(3, $versie->points);
        $this->assertSame(1, $versie->aantal_feedbackmomenten);
        $this->assertSame(3, $versie->max_punten);
        $this->assertSame(0, $versie->aantal_checks_niet_oke);
    }

    public function test_sum_points_only_counts_feedbackmomenten_within_module_weeks(): void
    {
        // Module runs weeks 1-8; this feedbackmoment in week 12 must not count.
        $laat = Feedbackmoment::forceCreate(['code' => 'FXYZ', 'naam' => 'Laat', 'points' => 5, 'cesuur' => 70]);
        $this->c->versie->feedbackmomenten()->attach($laat, ['week' => 12]);

        $this->assertSame(3, $this->vak()->sum_points);
    }

    public function test_vak_is_oke_when_points_match_and_checks_are_filled(): void
    {
        $this->c->vakInUitvoer->forceFill(['points' => 3])->save();

        $this->assertTrue($this->vak()->studiepunten_oke);
    }

    public function test_vak_is_not_oke_when_points_do_not_match(): void
    {
        // Vak has 30 points, feedbackmomenten only add up to 3.
        $this->assertFalse($this->vak()->studiepunten_oke);
    }

    public function test_vak_is_not_oke_without_beoordeling(): void
    {
        $this->c->vakInUitvoer->forceFill(['points' => 3, 'bpoints' => null])->save();

        $this->assertFalse($this->vak()->studiepunten_oke);
    }

    public function test_vak_is_not_oke_with_missing_checks(): void
    {
        $this->c->vakInUitvoer->forceFill(['points' => 3])->save();
        $this->c->feedbackmoment->forceFill(['checks' => null])->save();

        $this->assertFalse($this->vak()->studiepunten_oke);
    }

    public function test_vak_is_not_oke_when_one_feedbackmoment_is_over_ten_percent(): void
    {
        $this->c->vakInUitvoer->forceFill(['points' => 4])->save();
        $this->c->feedbackmoment->forceFill(['points' => 4])->save(); // uitvoer has 30 points, so max is 3

        $this->assertFalse($this->vak()->studiepunten_oke);
    }

    public function test_uitvoer_totaal_punten_skips_linked_vakken(): void
    {
        $keuzevak = Vak::forceCreate(['opleiding_id' => $this->c->opleiding->id, 'naam' => 'KZV', 'volgorde' => 2]);
        $gelinkt = VakInUitvoer::forceCreate([
            'vak_id' => $keuzevak->id,
            'uitvoer_id' => $this->c->uitvoer->id,
            'points' => 30,
            'gelinkt_aan_vak_id' => $this->c->vakInUitvoer->id,
        ]);

        $uitvoer = $this->c->uitvoer->fresh();
        $this->assertEquals(30, $uitvoer->totaal_punten);
        $this->assertSame(30, $gelinkt->fresh()->points, 'A linked vak takes its points from the vak it is linked to');
    }

    public function test_uitvoer_is_not_oke_when_total_does_not_match(): void
    {
        $this->c->uitvoer->forceFill(['points' => 60])->save();

        $this->assertFalse($this->c->uitvoer->fresh()->studiepunten_oke);
    }

    public function test_overlapping_modules_are_placed_in_separate_columns(): void
    {
        $vak = $this->vak();
        $this->assertSame(1, $vak->aantal_kolommen);

        // Second module in weeks 5-12 overlaps with the first (weeks 1-8).
        $module2 = Module::forceCreate(['leerlijn_id' => $this->c->leerlijn->id, 'naam' => 'WEB-II']);
        $versie2 = $module2->versies()->create(['versie' => 1]);
        $vak->modules()->attach($versie2, ['week_start' => 5, 'week_eind' => 12]);

        $vak = $this->vak();
        $this->assertSame(2, $vak->aantal_kolommen);
        $this->assertSame([$this->c->versie->id => 0, $versie2->id => 1], $vak->kolom_indeling);
    }

    public function test_consecutive_modules_share_a_column(): void
    {
        $module2 = Module::forceCreate(['leerlijn_id' => $this->c->leerlijn->id, 'naam' => 'WEB-II']);
        $versie2 = $module2->versies()->create(['versie' => 1]);
        $this->vak()->modules()->attach($versie2, ['week_start' => 9, 'week_eind' => 16]);

        $this->assertSame(1, $this->vak()->aantal_kolommen);
    }

    public function test_eigenaars_lists_unique_leerlijn_owners(): void
    {
        $module2 = Module::forceCreate(['leerlijn_id' => $this->c->leerlijn->id, 'naam' => 'WEB-II']);
        $versie2 = $module2->versies()->create(['versie' => 1]);
        $this->vak()->modules()->attach($versie2, ['week_start' => 9, 'week_eind' => 16]);

        $this->assertSame('ab01', $this->vak()->eigenaars);
    }
}
