<?php

namespace Tests\Feature;

use App\Livewire\Blokken;
use App\Livewire\CohortShow;
use App\Livewire\Feedbackmomenten;
use App\Livewire\Leerlijnen;
use App\Livewire\Modules;
use App\Livewire\Vakken;
use App\Models\Blok;
use App\Models\Leerlijn;
use App\Models\Module;
use App\Models\Uitvoer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCurriculum;
use Tests\Concerns\Curriculum;
use Tests\TestCase;

class LivewireCrudTest extends TestCase
{
    use CreatesCurriculum;
    use RefreshDatabase;

    private Curriculum $c;

    protected function setUp(): void
    {
        parent::setUp();

        $this->c = $this->createCurriculum();
        $this->actingAs($this->c->user);
    }

    // Vakken

    public function test_vak_can_be_created(): void
    {
        Livewire::test(Vakken::class, ['opleiding' => $this->c->opleiding])
            ->set('item.naam', 'DBS')
            ->set('item.omschrijving', 'Databases')
            ->set('item.volgorde', 2)
            ->call('create')
            ->assertHasNoErrors()
            ->assertDispatched('confirm');

        $this->assertDatabaseHas('vakken', ['opleiding_id' => $this->c->opleiding->id, 'naam' => 'DBS', 'volgorde' => 2]);
    }

    public function test_vak_validation(): void
    {
        Livewire::test(Vakken::class, ['opleiding' => $this->c->opleiding])
            ->set('item.volgorde', -1)
            ->call('create')
            ->assertHasErrors(['item.naam' => 'required', 'item.volgorde' => 'min']);

        $this->assertDatabaseCount('vakken', 1);
    }

    public function test_vak_can_be_updated(): void
    {
        Livewire::test(Vakken::class, ['opleiding' => $this->c->opleiding])
            ->call('setItem', $this->c->vak->id)
            ->set('item.omschrijving', 'Programmeren 2')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertSame('Programmeren 2', $this->c->vak->fresh()->omschrijving);
    }

    public function test_vak_can_be_deleted_including_its_uitvoeren(): void
    {
        Livewire::test(Vakken::class, ['opleiding' => $this->c->opleiding])
            ->call('setItem', $this->c->vak->id)
            ->call('destroy');

        $this->assertModelMissing($this->c->vak);
        $this->assertModelMissing($this->c->vakInUitvoer);
        $this->assertDatabaseCount('module_vak', 0);
    }

    // Blokken

    public function test_blok_can_be_created(): void
    {
        Livewire::test(Blokken::class, ['opleiding' => $this->c->opleiding])
            ->set('item.naam', 'Blok B')
            ->set('item.volgorde', 2)
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('blokken', ['opleiding_id' => $this->c->opleiding->id, 'naam' => 'Blok B']);
    }

    public function test_blok_validation(): void
    {
        Livewire::test(Blokken::class, ['opleiding' => $this->c->opleiding])
            ->set('item.volgorde', 'abc')
            ->call('create')
            ->assertHasErrors(['item.naam' => 'required', 'item.volgorde' => 'integer']);
    }

    public function test_blok_can_be_updated(): void
    {
        Livewire::test(Blokken::class, ['opleiding' => $this->c->opleiding])
            ->call('setItem', $this->c->blok->id)
            ->set('item.naam', 'Blok Z')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertSame('Blok Z', $this->c->blok->fresh()->naam);
    }

    public function test_blok_without_uitvoeren_can_be_deleted(): void
    {
        $blok = Blok::forceCreate(['opleiding_id' => $this->c->opleiding->id, 'naam' => 'Leeg', 'volgorde' => 9]);

        Livewire::test(Blokken::class, ['opleiding' => $this->c->opleiding])
            ->call('setItem', $blok->id)
            ->call('destroy');

        $this->assertModelMissing($blok);
    }

    // Leerlijnen

    public function test_leerlijn_crud(): void
    {
        $component = Livewire::test(Leerlijnen::class, ['opleiding' => $this->c->opleiding])
            ->set('item.naam', 'DEV')
            ->set('item.color', '#ff0000')
            ->call('create')
            ->assertHasNoErrors();

        $leerlijn = Leerlijn::where('naam', 'DEV')->firstOrFail();
        $this->assertSame($this->c->opleiding->id, $leerlijn->opleiding_id);

        $component->call('setItem', $leerlijn->id)
            ->set('item.color', '#00ff00')
            ->call('update')
            ->assertHasNoErrors();
        $this->assertSame('#00ff00', $leerlijn->fresh()->color);

        $component->call('setItem', $leerlijn->id)->call('destroy');
        $this->assertModelMissing($leerlijn);
    }

    public function test_leerlijn_requires_a_name_and_color(): void
    {
        Livewire::test(Leerlijnen::class, ['opleiding' => $this->c->opleiding])
            ->call('create')
            ->assertHasErrors(['item.naam' => 'required', 'item.color' => 'required']);
    }

    // Modules

    public function test_module_is_created_with_a_first_version(): void
    {
        Livewire::test(Modules::class, ['opleiding' => $this->c->opleiding])
            ->set('item.naam', 'WEB-II')
            ->set('item.leerlijn_id', $this->c->leerlijn->id)
            ->set('item.versie', 1)
            ->call('create')
            ->assertHasNoErrors();

        $module = Module::where('naam', 'WEB-II')->firstOrFail();
        $this->assertSame([1], $module->versies->pluck('versie')->all());
    }

    public function test_module_requires_a_version_on_create(): void
    {
        Livewire::test(Modules::class, ['opleiding' => $this->c->opleiding])
            ->set('item.naam', 'WEB-II')
            ->call('create')
            ->assertHasErrors(['item.versie' => 'required']);
    }

    public function test_module_can_be_updated(): void
    {
        Livewire::test(Modules::class, ['opleiding' => $this->c->opleiding])
            ->call('setItem', $this->c->module->id)
            ->set('item.omschrijving', 'Nieuw')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertSame('Nieuw', $this->c->module->fresh()->omschrijving);
    }

    // Cohort detail: koppelen van uitvoeren

    public function test_linking_an_existing_uitvoer_reuses_it(): void
    {
        $cohort = $this->c->opleiding->cohorten()->forceCreate([
            'naam' => 'C26', 'datum_start' => '2026-08-01', 'datum_eind' => '2030-07-31',
        ]);

        Livewire::test(CohortShow::class, ['opleiding' => $this->c->opleiding, 'cohort' => $cohort])
            ->set('item.blok_id', $this->c->blok->id)
            ->set('item.schooljaar', self::FAKE_SCHOOLJAAR)
            ->set('item.blok_in_schooljaar', self::FAKE_SEMESTER)
            ->set('item.points', 30)
            ->call('link')
            ->assertHasNoErrors();

        $this->assertSame(1, Uitvoer::count());
        $this->assertTrue($cohort->fresh()->uitvoeren->contains($this->c->uitvoer));
    }

    public function test_linking_a_new_uitvoer_calculates_its_dates(): void
    {
        Livewire::test(CohortShow::class, ['opleiding' => $this->c->opleiding, 'cohort' => $this->c->cohort])
            ->set('item.blok_id', $this->c->blok->id)
            ->set('item.schooljaar', 2026)
            ->set('item.blok_in_schooljaar', 2)
            ->set('item.points', 30)
            ->call('link')
            ->assertHasNoErrors();

        // 2 blokken per jaar => 5.5 months per blok, starting 1 September.
        $nieuw = Uitvoer::where('schooljaar', 2026)->firstOrFail();
        $this->assertSame('2027-02-15', $nieuw->datum_start->toDateString());
        $this->assertSame('2027-07-31', $nieuw->datum_eind->toDateString());
        $this->assertTrue($this->c->cohort->fresh()->uitvoeren->contains($nieuw));
    }

    public function test_unlinking_an_uitvoer_keeps_it(): void
    {
        Livewire::test(CohortShow::class, ['opleiding' => $this->c->opleiding, 'cohort' => $this->c->cohort])
            ->call('setItem', $this->c->uitvoer->id)
            ->call('unlink');

        $this->assertCount(0, $this->c->cohort->uitvoeren()->get());
        $this->assertModelExists($this->c->uitvoer);
    }

    // Feedbackmomenten

    public function test_feedbackmoment_can_be_edited(): void
    {
        Livewire::test(Feedbackmomenten::class, ['versie' => $this->c->versie, 'opleiding' => $this->c->opleiding])
            ->call('setFbmItem', $this->c->feedbackmoment->id, 4)
            ->set('item.naam', 'Tweede website')
            ->set('item.cesuur', 80)
            ->set('week', 6)
            ->call('edit')
            ->assertHasNoErrors();

        $this->assertSame('Tweede website', $this->c->feedbackmoment->fresh()->naam);
        $this->assertDatabaseHas('feedbackmoment_module_versie', [
            'feedbackmoment_id' => $this->c->feedbackmoment->id,
            'module_versie_id' => $this->c->versie->id,
            'week' => 6,
        ]);
    }

    public function test_feedbackmoment_cesuur_must_be_between_70_and_100(): void
    {
        Livewire::test(Feedbackmomenten::class, ['versie' => $this->c->versie, 'opleiding' => $this->c->opleiding])
            ->call('setFbmItem', $this->c->feedbackmoment->id, 4)
            ->set('item.cesuur', 50)
            ->call('edit')
            ->assertHasErrors(['item.cesuur' => 'min']);
    }

    public function test_feedbackmoment_can_be_removed_from_a_version(): void
    {
        Livewire::test(Feedbackmomenten::class, ['versie' => $this->c->versie, 'opleiding' => $this->c->opleiding])
            ->call('setFbmItem', $this->c->feedbackmoment->id, 4)
            ->call('destroy');

        $this->assertCount(0, $this->c->versie->feedbackmomenten()->get());
        $this->assertModelExists($this->c->feedbackmoment);
    }
}
