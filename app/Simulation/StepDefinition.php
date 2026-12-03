<?php

namespace App\Simulation;

use InvalidArgumentException;

final readonly class StepDefinition
{
    public function __construct(
        public string $name,
        public int $capacity,
        public float $minMinutes,
        public float $maxMinutes,
    ) {
        if ($capacity < 1) {
            throw new InvalidArgumentException('A step needs at least one server.');
        }
        if ($minMinutes < 0 || $maxMinutes < $minMinutes) {
            throw new InvalidArgumentException('Service time range must satisfy 0 <= min <= max.');
        }
    }

    public function meanMinutes(): float
    {
        return ($this->minMinutes + $this->maxMinutes) / 2;
    }

    /** @param array{name:string,capacity:int|string,min_minutes:int|float|string,max_minutes:int|float|string} $row */
    public static function fromArray(array $row): self
    {
        return new self((string) $row['name'], (int) $row['capacity'], (float) $row['min_minutes'], (float) $row['max_minutes']);
    }

    /** @return array{name:string,capacity:int,min_minutes:float,max_minutes:float} */
    public function toArray(): array
    {
        return ['name' => $this->name, 'capacity' => $this->capacity, 'min_minutes' => $this->minMinutes, 'max_minutes' => $this->maxMinutes];
    }
}
