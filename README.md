# Booking calendar

A guest leaves on 2 March. Can the next guest arrive that afternoon? Yes. This PHP example models a stay as **[arrival, departure)**, so the checkout date is available for a new booking.

## Run the 13 checks

Use PHP 8.1 or later with PDO SQLite enabled. No Composer packages are required.

```sh
git clone https://github.com/cojboi/booking-calendar.git
cd booking-calendar
php tests.php
```

## Try it

```php
require 'Calendar.php';

$calendar = new Calendar(':memory:');
$stay = $calendar->reserve('A', '2028-02-28', '2028-03-02');
$next = $calendar->reserve('A', '2028-03-02', '2028-03-03');
$calendar->cancel($stay);
```

Use a file path for persistence. Room IDs are case-sensitive. Dates are property-local calendar dates, without times. A conflicting stay raises `BookingConflict`. Invalid dates or zero-night stays raise `InvalidArgumentException`.

## Design decisions

Two stays overlap when the existing arrival precedes the requested departure **and** the existing departure follows the requested arrival. Checking only the start date misses a reservation that surrounds an existing stay.

SQLite's `BEGIN IMMEDIATE` reserves a writer before checking availability. This avoids two callers both approving the same dates through this class. The trade-off is that writers queue even across different rooms. A three-second lock timeout can produce a database error, distinct from a booking conflict.

Cancellation records a timestamp and releases the dates. A repeat cancellation returns false. The partial index excludes cancelled stays.

## Boundaries

[Tests](tests.php) cover containment, partial overlap, leap days, invalid ranges, room isolation, turnover and rebooking. They run sequentially. This is a standalone example using fictional rooms. A hosted service would also need access controls, retry handling and multi-connection load tests.

[Read the implementation](Calendar.php) · [Check test runs](https://github.com/cojboi/booking-calendar/actions)
