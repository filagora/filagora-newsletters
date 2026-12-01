<?php

declare(strict_types=1);

namespace Filagora\Newsletters\Support;

/**
 * Text for a CSV file that someone will open in a spreadsheet. A cell that starts like a formula
 * gets a leading apostrophe, so it is shown as text. Write the file with an empty escape
 * character, so a quote in a value cannot end its cell early.
 */
final class CsvCell
{
    public static function safe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r\n]/', $value) === 1 ? "'".$value : $value;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @return array<array-key, mixed>
     */
    public static function row(array $row): array
    {
        return array_map(self::safe(...), $row);
    }
}
