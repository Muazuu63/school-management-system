<?php

namespace App\Services;

use Illuminate\Http\Request;

class MathChallengeService
{
    public const SESSION_KEY = 'login_math_challenge';

    /**
     * Generate a fresh math challenge stored strictly server-side in session.
     * Rules:
     * - '+' and '-': both operands are 2-digit numbers (10..50); subtraction ensures non-negative result.
     * - '*' and '/': 1st operand is 2-digit (10..50), 2nd operand is 1-digit (2..9); division is always exact.
     */
    public function generate(Request $request): string
    {
        $operators = ['+', '-', '*', '/'];
        $operator = $operators[random_int(0, count($operators) - 1)];

        [$a, $b, $symbol, $answer] = match ($operator) {
            '+' => $this->makeAddition(),
            '-' => $this->makeSubtraction(),
            '*' => $this->makeMultiplication(),
            '/' => $this->makeDivision(),
        };

        $question = "{$a} {$symbol} {$b} = ?";

        $request->session()->put(self::SESSION_KEY, [
            'a' => $a,
            'b' => $b,
            'operator' => $operator,
            'question' => $question,
            'answer' => (string) $answer,
        ]);

        return $question;
    }

    public function currentQuestion(Request $request): string
    {
        $challenge = $request->session()->get(self::SESSION_KEY);

        if (is_array($challenge) && isset($challenge['question'])) {
            return (string) $challenge['question'];
        }

        return $this->generate($request);
    }

    public function verify(Request $request, string $input): bool
    {
        $challenge = $request->session()->pull(self::SESSION_KEY);

        if (! is_array($challenge) || ! isset($challenge['answer'])) {
            return false;
        }

        $normalized = trim($input);
        if (! preg_match('/^-?\d+$/', $normalized)) {
            return false;
        }

        return hash_equals((string) $challenge['answer'], (string) ((int) $normalized));
    }

    private function makeAddition(): array
    {
        $a = random_int(10, 50);
        $b = random_int(10, 50);

        return [$a, $b, '+', $a + $b];
    }

    private function makeSubtraction(): array
    {
        $a = random_int(10, 50);
        $b = random_int(10, $a);

        return [$a, $b, '−', $a - $b];
    }

    private function makeMultiplication(): array
    {
        $a = random_int(10, 50);
        $b = random_int(2, 9);

        return [$a, $b, '×', $a * $b];
    }

    private function makeDivision(): array
    {
        $pairs = [];
        for ($a = 10; $a <= 50; $a++) {
            for ($b = 2; $b <= 9; $b++) {
                if ($a % $b === 0) {
                    $pairs[] = [$a, $b];
                }
            }
        }

        [$a, $b] = $pairs[random_int(0, count($pairs) - 1)];

        return [$a, $b, '÷', intdiv($a, $b)];
    }
}
