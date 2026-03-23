<?php

namespace App\DTOs;

class ReservationDTO
{
    public function __construct(
        public readonly string $date,
        public readonly string $time,
        public readonly int $peopleCount,
        public readonly string $email
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            $data['date'],
            $data['time'],
            (int) $data['people_count'],
            $data['email']
        );
    }
}
