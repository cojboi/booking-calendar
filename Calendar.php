<?php
declare(strict_types=1);

final class BookingConflict extends RuntimeException {}

final class Calendar
{
    private PDO $db;

    public function __construct(string $path)
    {
        $this->db = new PDO("sqlite:" . $path);
        $this->db->exec("PRAGMA busy_timeout = 3000");
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS stays (
                id INTEGER PRIMARY KEY,
                room TEXT NOT NULL,
                arrival TEXT NOT NULL,
                departure TEXT NOT NULL CHECK (departure > arrival),
                cancelled_at TEXT
            );
            CREATE INDEX IF NOT EXISTS active_stays
                ON stays(room, arrival, departure) WHERE cancelled_at IS NULL
        ");
    }

    private static function validateDate(string $date): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException("Expected a valid YYYY-MM-DD date");
        }
    }

    public function reserve(string $room, string $arrival, string $departure): int
    {
        self::validateDate($arrival);
        self::validateDate($departure);
        $room = trim($room);
        if ($room === '' || $arrival >= $departure) {
            throw new InvalidArgumentException("A room and at least one night are required");
        }

        // Acquire SQLite's writer lock before checking the room.
        $this->db->exec("BEGIN IMMEDIATE");
        try {
            $check = $this->db->prepare("
                SELECT 1 FROM stays WHERE room = ? AND cancelled_at IS NULL
                AND arrival < ? AND departure > ? LIMIT 1
            ");
            $check->execute([$room, $departure, $arrival]);
            if ($check->fetchColumn()) {
                throw new BookingConflict("Room is already reserved");
            }

            $insert = $this->db->prepare("
                INSERT INTO stays(room, arrival, departure) VALUES (?, ?, ?)
            ");
            $insert->execute([$room, $arrival, $departure]);
            $id = (int) $this->db->lastInsertId();
            $this->db->exec("COMMIT");
            return $id;
        } catch (Throwable $error) {
            $this->db->exec("ROLLBACK");
            throw $error;
        }
    }

    public function cancel(int $id): bool
    {
        $update = $this->db->prepare("
            UPDATE stays SET cancelled_at = CURRENT_TIMESTAMP
            WHERE id = ? AND cancelled_at IS NULL
        ");
        $update->execute([$id]);
        return $update->rowCount() === 1;
    }
}
