<?php

namespace Tests\Unit;

use App\Services\RandomOutcome;
use PHPUnit\Framework\TestCase;

class RandomOutcomeTest extends TestCase
{
    public function test_should_succeed_returns_true_or_false_without_force(): void
    {
        $outcome = new RandomOutcome;

        $results = [];
        for ($i = 0; $i < 100; $i++) {
            $results[] = $outcome->shouldSucceed();
        }

        $this->assertContains(true, $results);
        $this->assertContains(false, $results);
    }

    public function test_force_outcome_true_always_succeeds(): void
    {
        $outcome = new RandomOutcome;
        $outcome->forceOutcome(true);

        for ($i = 0; $i < 10; $i++) {
            $this->assertTrue($outcome->shouldSucceed());
        }
    }

    public function test_force_outcome_false_always_fails(): void
    {
        $outcome = new RandomOutcome;
        $outcome->forceOutcome(false);

        for ($i = 0; $i < 10; $i++) {
            $this->assertFalse($outcome->shouldSucceed());
        }
    }

    public function test_force_outcome_null_resets_to_random(): void
    {
        $outcome = new RandomOutcome;
        $outcome->forceOutcome(true);
        $outcome->forceOutcome(null);

        $results = [];
        for ($i = 0; $i < 100; $i++) {
            $results[] = $outcome->shouldSucceed();
        }

        $this->assertContains(true, $results);
        $this->assertContains(false, $results);
    }

    public function test_should_succeed_respects_probability(): void
    {
        $outcome = new RandomOutcome;

        $count = 0;
        $samples = 1000;
        for ($i = 0; $i < $samples; $i++) {
            if ($outcome->shouldSucceed(1.0)) {
                $count++;
            }
        }

        $this->assertSame($samples, $count);
    }
}
