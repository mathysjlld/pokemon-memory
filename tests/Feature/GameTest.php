<?php

namespace Tests\Feature;

use App\Models\Game;
use Database\Seeders\PokemonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PokemonSeeder::class);
    }

    private function startGame(string $difficulty = 'facile', string $mode = 'solo'): array
    {
        return $this->postJson('/parties', ['difficulty' => $difficulty, 'mode' => $mode, 'pseudo' => 'Sacha'])
            ->assertOk()->json();
    }

    public function test_page_accueil_avec_150_pokemon_et_entetes_securite(): void
    {
        $res = $this->get('/')->assertOk()->assertSee('Memory des 150');
        $this->assertStringContainsString("'wasm-unsafe-eval'", $res->headers->get('Content-Security-Policy'));
        $this->assertSame('DENY', $res->headers->get('X-Frame-Options'));
        $this->assertCount(150, $res->viewData('boot')['pokemon']);
    }

    public function test_partie_complete_enregistre_points_et_pokedex(): void
    {
        $start = $this->startGame();
        $this->assertSame(6, $start['pairs']);

        Carbon::setTestNow(now()->addSeconds(20)); // le chrono serveur avance de 20 s
        $res = $this->postJson("/parties/{$start['game_id']}/fin", ['moves' => 8, 'caught' => [1, 4, 7, 25, 133, 150]])
            ->assertOk()->json();

        $this->assertSame(20, $res['seconds']);
        $this->assertSame(Game::computePoints(6, 8, 20), $res['points']);
        $this->assertSame(6, $res['dex_count']);
        $this->assertSame(1, $res['rank']);
        $this->assertSame('Sacha', $res['leaderboard'][0]['pseudo']);
    }

    public function test_impossible_de_terminer_deux_fois(): void
    {
        $start = $this->startGame();
        Carbon::setTestNow(now()->addSeconds(30));
        $payload = ['moves' => 6, 'caught' => [1, 2, 3, 4, 5, 6]];
        $this->postJson("/parties/{$start['game_id']}/fin", $payload)->assertOk();
        $this->postJson("/parties/{$start['game_id']}/fin", $payload)->assertStatus(409);
    }

    public function test_partie_trop_rapide_refusee(): void
    {
        $start = $this->startGame();
        Carbon::setTestNow(now()->addSeconds(2));
        $this->postJson("/parties/{$start['game_id']}/fin", ['moves' => 6, 'caught' => [1, 2, 3, 4, 5, 6]])
            ->assertStatus(422);
    }

    public function test_triche_sur_coups_et_pokemon_refusee(): void
    {
        $start = $this->startGame();
        Carbon::setTestNow(now()->addSeconds(30));
        $url = "/parties/{$start['game_id']}/fin";
        $this->postJson($url, ['moves' => 3, 'caught' => [1, 2, 3, 4, 5, 6]])->assertJsonValidationErrors('moves');
        $this->postJson($url, ['moves' => 6, 'caught' => [1, 1, 2, 3, 4, 5]])->assertJsonValidationErrors('caught.0');
        $this->postJson($url, ['moves' => 6, 'caught' => [1, 2, 3, 4, 5, 151]])->assertJsonValidationErrors('caught.5');
        $this->postJson($url, ['moves' => 6, 'caught' => range(1, 40)])->assertJsonValidationErrors('caught');
    }

    public function test_partie_d_un_autre_dresseur_interdite(): void
    {
        $start = $this->startGame();
        $this->flushSession(); // nouveau visiteur
        Carbon::setTestNow(now()->addSeconds(30));
        $this->postJson("/parties/{$start['game_id']}/fin", ['moves' => 6, 'caught' => [1, 2, 3, 4, 5, 6]])
            ->assertStatus(403);
    }

    private function finishedTrainerId(): int
    {
        $start = $this->startGame();
        Carbon::setTestNow(now()->addSeconds(30));
        $this->postJson("/parties/{$start['game_id']}/fin", ['moves' => 6, 'caught' => [1, 2, 3, 4, 5, 6]])->assertOk();

        return Game::findOrFail($start['game_id'])->trainer_id;
    }

    public function test_pokedex_conserve_apres_fin_de_session_grace_au_cookie(): void
    {
        $id = $this->finishedTrainerId();
        $this->flushSession(); // session expirée / navigateur fermé
        $res = $this->withCookie('trainer', (string) $id)->get('/')->assertOk(); // cookie chiffré valide
        $this->assertCount(6, $res->viewData('boot')['owned']);
    }

    public function test_cookie_dresseur_falsifie_ignore(): void
    {
        $id = $this->finishedTrainerId();
        $this->flushSession();
        // cookie en clair (non signé) : un attaquant qui tape l'id d'un autre dresseur
        $res = $this->withUnencryptedCookie('trainer', (string) $id)->get('/')->assertOk();
        $this->assertCount(0, $res->viewData('boot')['owned']);
    }

    public function test_pseudo_avec_html_refuse(): void
    {
        $this->postJson('/parties', ['difficulty' => 'facile', 'mode' => 'solo', 'pseudo' => '<script>x</script>'])
            ->assertJsonValidationErrors('pseudo');
    }

    public function test_csrf_obligatoire_hors_tests(): void
    {
        // En test, Laravel désactive la vérification CSRF : on vérifie qu'elle est active dans l'appli.
        $this->assertTrue(in_array(
            \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, // CSRF (nom Laravel 13)
            app(\Illuminate\Contracts\Http\Kernel::class)->getMiddlewareGroups()['web'],
        ));
    }

    public function test_mode_duo_sans_classement(): void
    {
        $start = $this->startGame('normal', 'duo');
        Carbon::setTestNow(now()->addSeconds(60));
        $res = $this->postJson("/parties/{$start['game_id']}/fin", ['moves' => 14, 'caught' => range(1, 10)])
            ->assertOk()->json();
        $this->assertNull($res['points']);
        $this->assertSame(10, $res['dex_count']);
    }
}
