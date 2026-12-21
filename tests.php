<?php
declare(strict_types=1);
require __DIR__ . '/Calendar.php';

function check(bool $ok, string $name): void
{
    if (!$ok) {
        throw new RuntimeException("Failed: $name");
    }
    echo "PASS $name\n";
}

$calendar = new Calendar(':memory:');
$first = $calendar->reserve('A', '2028-02-28', '2028-03-02');
foreach ([
    ['2028-02-28', '2028-03-02', BookingConflict::class],
    ['2028-02-29', '2028-03-01', BookingConflict::class],
    ['2028-02-27', '2028-03-03', BookingConflict::class],
    ['2028-02-27', '2028-02-29', BookingConflict::class],
    ['2028-03-01', '2028-03-03', BookingConflict::class],
    ['2027-02-29', '2027-03-01', InvalidArgumentException::class],
    ['2028-03-03', '2028-03-03', InvalidArgumentException::class],
    ['2028-03-04', '2028-03-03', InvalidArgumentException::class],
] as [$start, $end, $expected]) {
    $caught = null;
    try {
        $calendar->reserve('A', $start, $end);
    } catch (Throwable $error) {
        $caught = $error::class;
    }
    check($caught === $expected, "$start to $end expects $expected");
}
check($calendar->reserve('A', '2028-03-02', '2028-03-03') > 0, 'same-day turnover');
check($calendar->reserve('B', '2028-02-28', '2028-03-02') > 0, 'separate room');
check($calendar->cancel($first), 'cancel once');
check(!$calendar->cancel($first), 'repeat cancellation');
check($calendar->reserve('A', '2028-02-28', '2028-03-02') > $first, 'rebook with new ID');
