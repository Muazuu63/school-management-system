<?php

namespace Tests\Feature;

use App\Services\MathChallengeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class MathChallengeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_generated_math_challenges_follow_digit_and_max_50_rules(): void
    {
        $service = app(MathChallengeService::class);
        $seenOperators = [];

        for ($i = 0; $i < 200; $i++) {
            $request = Request::create('/staff/login', 'GET');
            $request->setLaravelSession($this->app['session']->driver());
            $service->generate($request);

            $data = $request->session()->get(MathChallengeService::SESSION_KEY);
            $op = $data['operator'];
            $a = $data['a'];
            $b = $data['b'];
            $seenOperators[$op] = true;

            $this->assertGreaterThanOrEqual(10, $a);
            $this->assertLessThanOrEqual(50, $a);

            if ($op === '+' || $op === '-') {
                $this->assertGreaterThanOrEqual(10, $b);
                $this->assertLessThanOrEqual(50, $b);
                if ($op === '-') {
                    $this->assertGreaterThanOrEqual($b, $a);
                }
            } else {
                $this->assertGreaterThanOrEqual(2, $b);
                $this->assertLessThanOrEqual(9, $b);
                if ($op === '/') {
                    $this->assertSame(0, $a % $b);
                }
            }
        }

        $this->assertCount(4, $seenOperators);
    }

    public function test_login_pages_display_locked_math_challenge_without_refresh_route(): void
    {
        $this->get('/staff/login')->assertOk()->assertSee('Math Verification')->assertDontSee('New Question');
        $first = session(MathChallengeService::SESSION_KEY)['question'];

        // Reloading the login page keeps the same active challenge (no farming)
        $this->get('/staff/login')->assertOk()->assertSee($first);
        $this->get('/portal/login')->assertOk()->assertSee($first);

        // Manual refresh endpoint is removed
        $this->get('/login/math-challenge')->assertNotFound();
    }

    public function test_login_rejects_wrong_math_answer_and_clears_challenge(): void
    {
        $this->get('/staff/login')->assertOk();
        $challenge = session(MathChallengeService::SESSION_KEY);
        $wrong = ((int) $challenge['answer']) + 1;

        $this->post('/login', [
            'login' => 'admin',
            'password' => 'password',
            'portal' => 'staff',
            'math_answer' => $wrong,
        ])->assertSessionHasErrors('math_answer');

        $this->assertGuest();
        $this->assertNull(session(MathChallengeService::SESSION_KEY));
    }

    public function test_login_succeeds_with_correct_math_answer(): void
    {
        $this->get('/staff/login')->assertOk();
        $answer = session(MathChallengeService::SESSION_KEY)['answer'];

        $this->post('/login', [
            'login' => 'admin',
            'password' => 'password',
            'portal' => 'staff',
            'math_answer' => $answer,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }
}
