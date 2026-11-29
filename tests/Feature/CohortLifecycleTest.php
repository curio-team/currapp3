<?php

namespace Tests\Feature;

use App\Livewire\Blokken;
use App\Livewire\Cohorten;
use App\Livewire\CohortShow;
use App\Models\Cohort;
use App\Models\Uitvoer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCurriculum;
use Tests\Concerns\Curriculum;
use Tests\TestCase;

class CohortLifecycleTest extends TestCase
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

    public function test_cohort_validation(): void
    {
        Livewire::test(Cohorten::class, ['opleiding' => $this->c->opleiding])
            ->call('create')
            ->assertHasErrors(['item.naam', 'item.datum_start', 'item.datum_eind']);
    }

    public function test_cohort_can_be_renamed(): void
    {
        Livewire::test(Cohorten::class, ['opleiding' => $this->c->opleiding])
            ->call('setItem', $this->c->cohort->id)
            ->set('item.naam', 'C25 (3jr-sep)')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertSame('C25 (3jr-sep)', $this->c->cohort->fresh()->naam);
    }

    public function test_copying_a_cohort_creates_shifted_uitvoeren_with_vakken_and_modules(): void
    {
        Livewire::test(Cohorten::class, ['opleiding' => $this->c->opleiding])
            ->call('preFillCopyModal', $this->c->cohort->id)
            ->set('item.naam', 'C26 (4jr-sep)')
            ->call('copy')
            ->assertHasNoErrors();

        $kopie = Cohort::where('naam', 'C26 (4jr-sep)')->firstOrFail();
        $this->assertSame('2026-08-01', $kopie->datum_start);
        $this->assertSame('2030-07-31', $kopie->datum_eind);

        $uitvoer = $kopie->uitvoeren->sole();
        $this->assertNotEquals($this->c->uitvoer->id, $uitvoer->id);
        $this->assertSame(self::FAKE_SCHOOLJAAR + 1, $uitvoer->schooljaar);
        $this->assertSame(self::FAKE_SEMESTER, $uitvoer->blok_in_schooljaar);
        $this->assertSame('2026-09-01', $uitvoer->datum_start->toDateString());

        $vak = $uitvoer->vakken->sole();
        $this->assertSame($this->c->vak->id, $vak->vak_id);
        $this->assertSame([$this->c->versie->id], $vak->modules->pluck('id')->all());
    }

    public function test_copying_a_cohort_reuses_an_existing_uitvoer(): void
    {
        $bestaand = Uitvoer::forceCreate([
            'blok_id' => $this->c->blok->id,
            'datum_start' => '2026-09-01',
            'datum_eind' => '2027-02-14',
            'schooljaar' => self::FAKE_SCHOOLJAAR + 1,
            'blok_in_schooljaar' => self::FAKE_SEMESTER,
            'points' => 30,
        ]);

        Livewire::test(Cohorten::class, ['opleiding' => $this->c->opleiding])
            ->call('preFillCopyModal', $this->c->cohort->id)
            ->set('item.naam', 'C26 (4jr-sep)')
            ->call('copy')
            ->assertHasNoErrors();

        $kopie = Cohort::where('naam', 'C26 (4jr-sep)')->firstOrFail();
        $this->assertSame([$bestaand->id], $kopie->uitvoeren->pluck('id')->all());
    }

    public function test_copying_with_newest_version_uses_the_latest_module_version(): void
    {
        $v2 = $this->c->module->versies()->create(['versie' => 2]);

        Livewire::test(Cohorten::class, ['opleiding' => $this->c->opleiding])
            ->call('preFillCopyModal', $this->c->cohort->id)
            ->set('item.naam', 'C26 (4jr-sep)')
            ->set('nieuwste_versie', 1)
            ->call('copy')
            ->assertHasNoErrors();

        $vak = Cohort::where('naam', 'C26 (4jr-sep)')->firstOrFail()->uitvoeren->sole()->vakken->sole();
        $this->assertSame([$v2->id], $vak->modules->pluck('id')->all());
    }

    public function test_cohort_can_be_deleted_with_its_uitvoeren(): void
    {
        Livewire::test(Cohorten::class, ['opleiding' => $this->c->opleiding])
            ->call('setItem', $this->c->cohort->id)
            ->call('destroy');

        $this->assertModelMissing($this->c->cohort);
        $this->assertModelMissing($this->c->uitvoer);
        $this->assertModelMissing($this->c->vakInUitvoer);
    }

    public function test_uitvoer_can_be_deleted_from_cohort(): void
    {
        Livewire::test(CohortShow::class, ['opleiding' => $this->c->opleiding, 'cohort' => $this->c->cohort])
            ->call('setItem', $this->c->uitvoer->id)
            ->call('destroy');

        $this->assertModelMissing($this->c->uitvoer);
        $this->assertModelExists($this->c->cohort);
    }

    public function test_blok_can_be_deleted_with_its_uitvoeren(): void
    {
        Livewire::test(Blokken::class, ['opleiding' => $this->c->opleiding])
            ->call('setItem', $this->c->blok->id)
            ->call('destroy');

        $this->assertModelMissing($this->c->blok);
        $this->assertModelMissing($this->c->uitvoer);
    }
}
