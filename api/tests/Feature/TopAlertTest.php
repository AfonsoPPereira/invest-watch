<?php

namespace Tests\Feature;

use App\Alerts\TopAlert;
use App\Mail\TopInvestments;
use App\Models\Alert;
use App\Models\Forecast;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\MarketData;
use Tests\TestCase;

class TopAlertTest extends TestCase
{
    use MarketData, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->user = User::factory()->create();
        $this->rule();
    }

    private function rule(array $values = []): void
    {
        $this->user->alertRule()->updateOrCreate([], [
            'active' => true, 'kind' => null, 'max_risk' => 3, 'min_expected_percent' => 1, 'frequency' => 'changes',
            ...$values,
        ]);
    }

    /** What the next daily run would leave, with these symbols. */
    private function nextDay(string ...$symbols): void
    {
        $this->travel(1)->days();
        array_map(fn (string $symbol) => $this->forecast($symbol), $symbols);
    }

    public function test_sends_the_best_gains_within_the_accepted_risk(): void
    {
        $this->forecast('GOOD', ['expected_return' => 0.03, 'gain_month' => -0.01]);
        $this->forecast('FAIR', ['expected_return' => 0.02, 'gain_month' => 0.08]);
        $this->forecast('RISKY', ['expected_return' => 0.09, 'risk_level' => 5]);
        $this->forecast('POOR', ['expected_return' => 0.005]);

        $alert = TopAlert::send($this->user);

        $this->assertSame(['GOOD', 'FAIR'], array_column($alert->picks, 'symbol'));
        $this->assertSame(['FAIR', 'POOR'], array_column($alert->gainers, 'symbol'));
        Mail::assertSent(TopInvestments::class, function (TopInvestments $mail) {
            $mail->assertHasSubject('Top de ganhos previstos: Empresa GOOD (+3,0%)');
            $mail->assertSeeInHtml('-10,0% a +15,0%');
            $mail->assertSeeInHtml('Médio');
            $mail->assertDontSeeInHtml('RISKY');

            return $mail->hasTo($this->user->email);
        });
    }

    public function test_repeats_only_when_someone_new_enters_the_top(): void
    {
        $this->forecast('AAA');
        $this->assertNotNull(TopAlert::send($this->user));
        $this->nextDay('AAA');
        $this->assertNull(TopAlert::send($this->user));
        $this->nextDay('AAA', 'BBB');
        $this->assertNotNull(TopAlert::send($this->user));
        // Coming back after a day away is not news.
        $this->nextDay('AAA');
        $this->nextDay('BBB');
        $this->assertNull(TopAlert::send($this->user));
    }

    public function test_weekly_alerts_wait_for_a_week(): void
    {
        $this->rule(['frequency' => 'weekly']);
        $this->forecast('AAA');
        $this->assertNotNull(TopAlert::send($this->user));
        $this->nextDay('AAA', 'BBB');
        $this->assertNull(TopAlert::send($this->user));
        $this->travel(6)->days();
        $this->assertNotNull(TopAlert::send($this->user));
    }

    public function test_sends_nothing_when_off_or_when_nothing_qualifies(): void
    {
        $this->forecast('AAA');
        $this->rule(['active' => false]);
        $this->assertNull(TopAlert::send($this->user));
        $this->rule(['kind' => 'etf']);
        $this->assertNull(TopAlert::send($this->user));
        Forecast::query()->delete();
        $this->rule();
        $this->assertNull(TopAlert::send($this->user));
        Mail::assertNothingSent();
    }

    public function test_a_failed_delivery_is_not_recorded(): void
    {
        $this->forecast('AAA');
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('mail server down'));

        try {
            TopAlert::send($this->user);
            $this->fail('The error should reach the queue, which tries again.');
        } catch (RuntimeException) {
        }
        $this->assertSame(0, Alert::count());
    }
}
