<?php

namespace App\Services;

use App\Contracts\RandomOutcomeGenerator;

class RandomOutcome implements RandomOutcomeGenerator
{
    private ?bool $forcedOutcome = null;

    public function shouldSucceed(float $successProbability = 0.9): bool
    {
        if ($this->forcedOutcome !== null) {
            return $this->forcedOutcome;
        }

        return mt_rand(1, 100) <= ($successProbability * 100);
    }

    public function forceOutcome(?bool $shouldSucceed): void
    {
        $this->forcedOutcome = $shouldSucceed;
    }
}
