<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\DziekanatController;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Exercises real scheduling date algorithm (not a reimplementation). No SQL is used. */
final class ScheduleRecurrenceUnitTest extends TestCase
{
    public static function occurrences(): array
    {
        return [
            'monday week A' => ['2026-01-05','2026-01-25','Poniedziałek','TygodnieA',['2026-01-12']],
            'monday week B' => ['2026-01-05','2026-01-25','Poniedziałek','TygodnieB',['2026-01-05','2026-01-19']],
            'monday both weeks' => ['2026-01-05','2026-01-25','Poniedziałek','TygodnieAB',['2026-01-05','2026-01-12','2026-01-19']],
            'tuesday both' => ['2026-01-05','2026-01-11','Wtorek','TygodnieAB',['2026-01-06']],
            'wednesday both' => ['2026-01-05','2026-01-11','Środa','TygodnieAB',['2026-01-07']],
            'thursday both' => ['2026-01-05','2026-01-11','Czwartek','TygodnieAB',['2026-01-08']],
            'friday both' => ['2026-01-05','2026-01-11','Piątek','TygodnieAB',['2026-01-09']],
            'saturday both' => ['2026-01-05','2026-01-11','Sobota','TygodnieAB',['2026-01-10']],
            'sunday both' => ['2026-01-05','2026-01-11','Niedziela','TygodnieAB',['2026-01-11']],
            'single date matches' => ['2026-01-05','2026-01-05','Poniedziałek','TygodnieAB',['2026-01-05']],
            'single date no match' => ['2026-01-05','2026-01-05','Wtorek','TygodnieAB',[]],
            'no day in range' => ['2026-01-06','2026-01-08','Poniedziałek','TygodnieAB',[]],
            'over a year forbidden' => ['2026-01-01','2027-01-10','Czwartek','TygodnieAB',[]],
            'year transition' => ['2026-12-28','2027-01-03','Poniedziałek','TygodnieAB',['2026-12-28']],
            'week A included' => ['2026-01-12','2026-01-18','Poniedziałek','TygodnieA',['2026-01-12']],
            'week B excluded' => ['2026-01-12','2026-01-18','Poniedziałek','TygodnieB',[]],
        ];
    }

    #[DataProvider('occurrences')]
    public function test_schedule_occurrences_from_controller(
        string $from, string $to, string $day, string $parity, array $expected
    ): void {
        $controller = new DziekanatController();
        $method = new \ReflectionMethod($controller, 'datyZajec');
        $dates = $method->invoke($controller, [
            'dataOd' => $from,
            'dataDo' => $to,
            'DzienTygodnia' => $day,
            'Parzystosc' => $parity,
        ]);
        self::assertSame($expected, $dates);
    }
}
