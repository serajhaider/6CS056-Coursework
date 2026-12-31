<?php

namespace Tests\Unit;

use App\Services\BookingState;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BookingStateTest extends TestCase
{
    public static function transitions(): array
    {
        return [
            'pending reserves until approval' => ['pending', 'approved', '06:59', true],
            'cannot cancel at start' => ['approved', 'cancelled', '07:00', false],
            'cannot complete one minute early' => ['approved', 'completed', '08:59', false],
            'completion at end' => ['approved', 'completed', '09:00', true],
            'terminal cancellation' => ['cancelled', 'approved', '06:00', false],
            'cannot decline approved booking' => ['approved', 'declined', '06:00', false],
            'no completion without approval' => ['pending', 'completed', '09:01', false],
        ];
    }

    #[DataProvider('transitions')]
    public function test_transition_boundaries(string $from, string $to, string $time, bool $allowed): void
    {
        $at = fn (string $clock) => new DateTimeImmutable('2027-01-01 '.$clock.' UTC');
        $this->assertSame($allowed, BookingState::allows($from, $to, $at('07:00'), $at('09:00'), $at($time)));
    }
}
