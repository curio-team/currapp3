<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCurriculum;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use CreatesCurriculum;
    use RefreshDatabase;

    public function test_user_without_default_opleiding_can_choose_one(): void
    {
        $c = $this->createCurriculum();

        $this->actingAs($c->user)
            ->get(route('home'))
            ->assertOk()
            ->assertViewIs('users.standaard')
            ->assertSee($c->opleiding->naam)
            ->assertDontSee('Er zijn geen opleidingen gevonden');
    }

    public function test_user_without_team_is_added_to_the_first_team(): void
    {
        $c = $this->createCurriculum();
        $newUser = $this->createUser(['id' => 'cd02', 'email' => 'cd02@example.test']);

        $this->actingAs($newUser)
            ->get(route('home'))
            ->assertRedirect('/');

        $this->assertTrue($newUser->fresh()->teams->contains($c->team));
    }

    public function test_user_without_team_is_not_redirected_when_there_are_no_teams(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertViewIs('users.standaard')
            ->assertSee('Er zijn geen opleidingen gevonden');
    }

    public function test_seed_hint_is_only_shown_in_local_environment(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->get(route('home'))->assertDontSee('db:seed');

        $this->app['env'] = 'local';

        $this->actingAs($user)->get(route('home'))->assertSee('db:seed');
    }

    public function test_choosing_a_default_opleiding(): void
    {
        $c = $this->createCurriculum();

        $this->actingAs($c->user)
            ->post(route('standaard.store'), ['opleiding_id' => $c->opleiding->id])
            ->assertRedirect(route('home'));

        $this->assertEquals($c->opleiding->id, $c->user->fresh()->standaard_opleiding);
    }

    public function test_user_with_default_opleiding_is_redirected_to_it(): void
    {
        $c = $this->createCurriculum();
        $c->user->forceFill(['standaard_opleiding' => $c->opleiding->id])->save();

        $this->actingAs($c->user)
            ->get(route('home'))
            ->assertRedirect(route('opleidingen.show', $c->opleiding));
    }
}
