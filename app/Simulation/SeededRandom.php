<?php

namespace App\Simulation;

/**
 * Mulberry32 pseudo random generator.
 *
 * Implemented with explicit 32 bit arithmetic so a seed produces the same
 * sequence on every platform and PHP version, which is what makes a stored
 * seed enough to reproduce a run exactly.
 */
final class SeededRandom
{
    private int $state;

    public function __construct(int $seed)
    {
        $this->state = $seed & 0xFFFFFFFF;
    }

    /** Next float in [0, 1). */
    public function next(): float
    {
        $this->state = ($this->state + 0x6D2B79F5) & 0xFFFFFFFF;
        $t = $this->state;
        $t = self::imul($t ^ ($t >> 15), $t | 1);
        $t ^= ($t + self::imul($t ^ ($t >> 7), $t | 61)) & 0xFFFFFFFF;

        return (($t ^ ($t >> 14)) & 0xFFFFFFFF) / 4294967296;
    }

    private static function imul(int $a, int $b): int
    {
        $a &= 0xFFFFFFFF;
        $b &= 0xFFFFFFFF;

        return (($a & 0xFFFF) * $b + ((((($a >> 16) * $b)) & 0xFFFF) << 16)) & 0xFFFFFFFF;
    }
}
