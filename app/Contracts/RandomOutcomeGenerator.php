<?php

namespace App\Contracts;

interface RandomOutcomeGenerator
{
    public function shouldSucceed(float $successProbability = 0.9): bool;

    public function forceOutcome(?bool $shouldSucceed): void;
}
