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
            $request = Request::create('/login', 'GET');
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

    public function test_unified_login_page_generates_new_math_on_reload_and_redirects_legacy_urls(): void
    {
        $this->get('/login')->assertOk()->assertSee('Math Verification')->assertDontSee('New Question');
        $seen = [session(MathChallengeService::SESSION_KEY)['question'] => true];

        for ($i = 0; $i < 10; $i++) {
            $this->get('/login')->assertOk();
            $seen[session(MathChallengeService::SESSION_KEY)['question']] = true;
        }
        $this->assertGreaterThan(1, count($seen));

        $this->get('/staff/login')->assertRedirect('/login');
        $this->get('/portal/login')->assertRedirect('/login');
        $this->get('/login/math-challenge')->assertNotFound();
    }

    public function test_login_rejects_wrong_math_answer_and_clears_challenge(): void
    {
        $this->get('/login')->assertOk();
        $challenge = session(MathChallengeService::SESSION_KEY);
        $wrong = ((int) $challenge['answer']) + 1;

        $this->post('/login', [
            'login' => 'admin',
            'password' => 'password',
            'math_answer' => $wrong,
        ])->assertSessionHasErrors('math_answer');

        $this->assertGuest();
        $this->assertNull(session(MathChallengeService::SESSION_KEY));
    }

    public function test_all_roles_login_by_id_and_parent_by_phone_number(): void
    {
        $cases = [
            ['superadmin', 'superadmin.dashboard'],
            ['admin', 'admin.dashboard'],
            ['T1001', 'teacher.dashboard'],
            ['ACC1001', 'accountant.dashboard'],
            ['LIB1001', 'librarian.dashboard'],
            ['2600001', 'student.dashboard'],
            ['01711000001', 'parent.dashboard'],
        ];

        foreach ($cases as [$identifier, $expectedRoute]) {
            $this->get('/login')->assertOk();
            $answer = session(MathChallengeService::SESSION_KEY)['answer'];

            $this->post('/login', [
                'login' => $identifier,
                'password' => 'password',
                'math_answer' => $answer,
            ])->assertRedirect(route($expectedRoute));

            $this->assertAuthenticated();
            $this->post('/logout')->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_non_parent_cannot_login_by_phone_number(): void
    {
        $this->get('/login')->assertOk();
        $answer = session(MathChallengeService::SESSION_KEY)['answer'];

        // Student has guardian phone stored, should NOT be able to login with phone
        $this->post('/login', [
            'login' => '01711000002',
            'password' => 'password',
            'math_answer' => $answer,
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }
}
