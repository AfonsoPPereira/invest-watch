<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MarketData;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use MarketData, RefreshDatabase;

    private const RULE = [
        'active' => true, 'kind' => 'etf', 'max_risk' => 2, 'min_expected_percent' => 1.5, 'frequency' => 'weekly',
    ];

    public function test_other_sites_cannot_send_requests(): void
    {
        // Laravel skips this check in tests, unless told that this is not one.
        $this->app['env'] = 'production';

        $this->withHeader('Sec-Fetch-Site', 'cross-site')->postJson('/api/users', [])->assertStatus(419);
        $this->withHeader('Sec-Fetch-Site', 'same-origin')->postJson('/api/users', [])->assertUnprocessable();
    }

    public function test_ranking_sorts_and_filters_the_last_forecasts(): void
    {
        $this->travel(-1)->days();
        $this->forecast('OLD', ['expected_return' => 0.5]);
        $this->travelBack();
        $this->forecast('AAA', ['expected_return' => 0.01, 'balance' => 0.9]);
        $this->forecast('BBB', ['expected_return' => 0.04, 'balance' => 0.1, 'risk_level' => 5]);
        $this->forecast('CCC', ['expected_return' => 0.02, 'balance' => 0.5], 'etf');
        $symbols = fn (string $query) => $this->getJson("/api/ranking?$query")->assertOk()->json('items.*.symbol');

        $this->assertSame(['BBB', 'CCC', 'AAA'], $symbols('sort=expected_return'));
        $this->assertSame(['AAA', 'CCC', 'BBB'], $symbols('sort=balance'));
        $this->assertSame(['CCC', 'AAA'], $symbols('sort=expected_return&max_risk=4'));
        $this->assertSame(['CCC'], $symbols('sort=balance&kind=etf'));
        $this->getJson('/api/ranking?sort=id')->assertUnprocessable();
    }

    public function test_ranking_before_the_first_run_is_empty(): void
    {
        $this->getJson('/api/ranking?sort=balance')->assertOk()
            ->assertExactJson(['updated_at' => null, 'backtest' => null, 'items' => []]);
    }

    public function test_instrument_detail(): void
    {
        $instrument = $this->forecast('A-A.LS')->instrument;
        $instrument->prices()->insert([
            'instrument_id' => $instrument->id, 'date' => today()->subDay(), 'close' => 2, 'close_eur' => 1,
        ]);

        $this->getJson('/api/instruments/A-A.LS')->assertOk()
            ->assertJson(['prices' => [[today()->subDay()->toDateString(), 1]], 'news' => []]);
        $this->getJson('/api/instruments/NOPE')->assertNotFound();
    }

    public function test_sign_up_log_out_and_log_in(): void
    {
        $account = ['email' => 'Ana@Example.com', 'password' => 'correct horse battery'];

        $this->postJson('/api/users', ['email' => 'ana@example.com', 'password' => 'short'])->assertUnprocessable();
        $this->postJson('/api/users', $account)->assertCreated();
        $this->getJson('/api/session')->assertJson(['email' => 'ana@example.com']);
        $this->deleteJson('/api/session')->assertNoContent();
        $this->getJson('/api/session')->assertJson(['email' => null]);
        $this->postJson('/api/users', $account)->assertUnprocessable();
        $this->postJson('/api/session', [...$account, 'password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/api/session', $account)->assertOk()->assertJson(['email' => 'ana@example.com']);
    }

    public function test_log_in_attempts_are_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/session', ['email' => 'a@example.com', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/api/session', ['email' => 'a@example.com', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_each_user_has_their_own_alert_rule(): void
    {
        $this->getJson('/api/alert-rule')->assertUnauthorized();
        $this->putJson('/api/alert-rule', self::RULE)->assertUnauthorized();

        [$ana, $rui] = User::factory()->count(2)->create();
        $this->actingAs($ana)->putJson('/api/alert-rule', self::RULE)->assertOk()->assertJson(['rule' => self::RULE]);
        $this->putJson('/api/alert-rule', [...self::RULE, 'active' => false])->assertJsonPath('rule.active', false);
        $this->putJson('/api/alert-rule', [...self::RULE, 'max_risk' => 6])->assertUnprocessable();
        $this->actingAs($rui)->getJson('/api/alert-rule')->assertExactJson(['rule' => null, 'alerts' => []]);
    }
}
