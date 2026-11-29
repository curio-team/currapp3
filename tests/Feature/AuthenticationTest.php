<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesCurriculum;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use CreatesCurriculum;
    use RefreshDatabase;

    public function test_health_endpoint_is_up(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_login_redirects_to_sdclient(): void
    {
        $this->get('/login')->assertRedirect('/sdclient/redirect');
    }

    public function test_sdclient_ready_redirects_home(): void
    {
        $this->get('/sdclient/ready')->assertRedirect(route('home'));
    }

    public function test_sdclient_error_page_escapes_the_error(): void
    {
        $this->withSession([
            'sdclient.error' => '<script>alert(1)</script>',
            'sdclient.error_description' => '<b>bad</b>',
        ])
            ->get('/sdclient/error')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>bad</b>', false)
            ->assertSee('&lt;b&gt;bad&lt;/b&gt;', false);
    }

    public static function protectedWebUrls(): array
    {
        return [
            ['/'],
            ['/opleidingen/1'],
            ['/opleidingen/1/vakken'],
            ['/opleidingen/1/cohorten'],
            ['/tokens/create'],
            ['/studiepuntenplan/uitvoer/1'],
        ];
    }

    #[DataProvider('protectedWebUrls')]
    public function test_guests_are_redirected_to_login(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_guests_cannot_post(): void
    {
        $this->post('/standaard', ['opleiding_id' => 1])->assertRedirect(route('login'));
    }

    public static function protectedApiUrls(): array
    {
        return [
            ['/api/v1/user'],
            ['/api/v1/cohorts'],
            ['/api/v1/cohorts/1/uitvoeren'],
            ['/api/v1/cohorts/1/active-uitvoer'],
            ['/api/v1/feedbackmomenten/active-sorted-by-module'],
        ];
    }

    #[DataProvider('protectedApiUrls')]
    public function test_api_requires_a_token(string $url): void
    {
        $this->getJson($url)->assertUnauthorized();
    }

    public function test_api_rejects_an_invalid_token(): void
    {
        $this->withToken('not-a-real-token')
            ->getJson('/api/v1/user')
            ->assertUnauthorized();
    }

    public function test_creating_a_token_gives_api_access(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get(route('token.create'))->assertOk();
        $plainTextToken = $response->viewData('token')->plainTextToken;

        $this->assertDatabaseCount('personal_access_tokens', 1);

        // Start a fresh, unauthenticated session and use only the token.
        $this->app['auth']->forgetGuards();

        $this->withToken($plainTextToken)
            ->getJson('/api/v1/user')
            ->assertOk()
            ->assertJsonPath('id', 'ab01');
    }
}
