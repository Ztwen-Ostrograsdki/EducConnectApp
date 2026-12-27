<?php

namespace App\Livewire\Traits;

use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

// À placer dans app/Livewire/Traits/ExcelHeaderTrait.php
trait ExcelHeaderTrait
{
    /**
     * Cherche la ligne d'en-tête dans les 10 premières lignes.
     *
     * @return array{0: ?int, 1: array<string, string>} [numéro de ligne, champ => lettre de colonne]
     */
    protected function locateExcelHeader(array $rows, array $aliases, array $required): array
    {
        foreach (array_slice($rows, 0, 10, true) as $line => $row) {
            $titles = [];

            foreach ($row as $letter => $title) {
                $titles[$this->normalizeHeader((string) $title)] ??= $letter;
            }

            $columns = [];

            foreach ($aliases as $field => $names) {
                foreach ($names as $name) {
                    $key = $this->normalizeHeader($name);

                    if (isset($titles[$key])) {
                        $columns[$field] = $titles[$key];
                        break;
                    }
                }
            }

            if (! array_diff($required, array_keys($columns))) {
                return [$line, $columns];
            }
        }

        return [null, []];
    }

    /** Ignore la casse, les accents, la ponctuation et le pluriel. */
    protected function normalizeHeader(string $header): string
    {
        $header = str_ireplace(['(s)', '(e)'], ['s', ''], $header);
        $header = Str::lower(Str::ascii($header));
        $header = trim(preg_replace('/[^a-z0-9]+/', ' ', $header));

        return preg_replace('/(?<=[a-z]{2})[sx]\b/', '', $header);
    }

    /** Date Excel ou texte JJ/MM/AAAA => AAAA-MM-JJ ; null si illisible. */
    protected function readExcelDate(mixed $value): ?string
    {
        $value = trim((string) $value);

        if (is_numeric($value)) {
            // Une année seule (ex. 1990) n'est pas un numéro de série Excel
            return $value > 3000
                ? ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d')
                : null;
        }

        if (! preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $value, $m)
            || ! checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    }
}