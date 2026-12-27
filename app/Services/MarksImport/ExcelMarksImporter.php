<?php

namespace App\Services\MarksImport;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Lit un fichier Excel de notes et le traduit en notes prêtes à être mises « en attente ».
 *
 * Classe pure (aucune dépendance Livewire) : le composant lui fournit l'état de la classe et
 * applique le résultat. Les clés `interro_1…interro_4`, `devoir_1`, `devoir_2` sont aussi celles
 * que renverra la lecture de photo : l'attribution aux créneaux pourra être partagée.
 *
 * Règles d'attribution :
 *  - devoirs : chaque colonne a SON créneau (Devoir 1 → devoir1, Devoir 2 / Composition → devoir2|compo) ;
 *  - interros, classes classiques : valeurs rangées dans l'ordre sur les premiers créneaux libres ;
 *  - interros, classes « nouveau système » : chaque colonne a SON créneau (CCF 2 reste interro2).
 */
final class ExcelMarksImporter
{
    private const INTERRO_TYPES = ['interro1', 'interro2', 'interro3', 'interro4'];

    private const MARK_KEYS = ['interro_1', 'interro_2', 'interro_3', 'interro_4', 'devoir_1', 'devoir_2'];

    private const HEADER_SCAN_ROWS = 20;

    /** @var array{matricule: array<string, int[]>, educmaster: array<string, int[]>, name: array<string, int[]>} */
    private array $index = ['matricule' => [], 'educmaster' => [], 'name' => []];

    /** @var Collection<int, \App\Models\Student> */
    private Collection $studentsById;

    /**
     * @param  Collection<int, \App\Models\Student>  $students  Apprenants de la classe
     * @param  string[]  $devoirTypes   ex. ['devoir1', 'devoir2'] ou ['devoir1', 'compo']
     * @param  array{devoir1: string, devoir2: string}  $devoirLabels  en-têtes attendus pour les devoirs
     */
    public function __construct(
        Collection $students,
        private readonly array $devoirTypes,
        private readonly array $devoirLabels,
        private readonly bool $newSystem = false,
    ) {
        $this->studentsById = $students->keyBy('id');

        $this->buildIndex();
    }

    /**
     * @param  array<int, string[]>  $existingTypes    types de notes déjà en base, par apprenant
     * @param  int[]  $skipStudentIds                  apprenants déjà « en attente » : jamais écrasés
     * @return array{marks: array<int, array{interro: array<string, float>, devoir: array<string, float>}>, errors: string[]}
     *
     * @throws InvalidArgumentException si les en-têtes sont inexploitables
     */
    public function import(string $path, array $existingTypes = [], array $skipStudentIds = []): array
    {
        $sheet = IOFactory::load($path)->getActiveSheet();

        [$headerMap, $lastHeaderRow] = $this->detectHeaders($sheet);

        $marks = [];
        $errors = [];
        $doneAtRow = [];

        for ($row = $lastHeaderRow + 1, $last = $sheet->getHighestDataRow(); $row <= $last; $row++) {

            $cells = $this->readRow($sheet, $row, $headerMap, $errors);

            if (! $this->looksLikeMarksRow($cells)) {
                continue;
            }

            [$ids, $label] = $this->findStudentIds($cells);

            if ($label === null) {
                $errors[] = "Ligne {$row} : aucune information d'identification, ligne ignorée.";
                continue;
            }

            if (empty($ids)) {
                $errors[] = "Ligne {$row} : aucun apprenant trouvé pour {$label}.";
                continue;
            }

            if (count($ids) > 1) {
                $errors[] = "Ligne {$row} : plusieurs apprenants correspondent à {$label}, utilisez le matricule pour lever l'ambiguïté.";
                continue;
            }

            $studentId = $ids[0];
            $name = $this->studentsById[$studentId]->getFullName();

            if (isset($doneAtRow[$studentId])) {
                $errors[] = "Ligne {$row} : doublon pour {$name} (déjà traité à la ligne {$doneAtRow[$studentId]}), ligne ignorée.";
                continue;
            }

            if (in_array($studentId, $skipStudentIds, true)) {
                $errors[] = "Ligne {$row} : des notes sont déjà en attente pour {$name}, ses notes existantes n'ont pas été modifiées. Retirez-les d'abord si vous voulez les remplacer depuis Excel.";
                continue;
            }

            $valid = $this->validMarks($cells, $row, $name, $errors);
            $assigned = $this->assignMarks($valid, $existingTypes[$studentId] ?? [], $row, $name, $errors);

            if (empty($assigned['interro']) && empty($assigned['devoir'])) {
                continue;
            }

            $marks[$studentId] = $assigned;
            $doneAtRow[$studentId] = $row;
        }

        return ['marks' => $marks, 'errors' => $errors];
    }

    // ═════════════════════════════════════════════════════════════════
    //  Apprenants
    // ═════════════════════════════════════════════════════════════════

    private function buildIndex(): void
    {
        foreach ($this->studentsById as $id => $student) {
            $matricule = trim((string) ($student->matricule ?? $student->code ?? ''));
            $educMaster = trim((string) ($student->educMaster ?? ''));

            if ($matricule !== '') {
                $this->index['matricule'][Str::lower($matricule)][] = $id;
            }

            if ($educMaster !== '') {
                $this->index['educmaster'][Str::lower($educMaster)][] = $id;
            }

            $this->index['name'][$this->nameSignature($student->name . ' ' . $student->prenames)][] = $id;
        }
    }

    /** Mots du nom, sans accents ni casse ni ponctuation, triés : insensible à l'ordre Nom/Prénoms. */
    private function nameSignature(string $name): string
    {
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($name)), -1, PREG_SPLIT_NO_EMPTY);
        sort($words);

        return implode(' ', $words);
    }

    /**
     * Identification : matricule, puis EducMaster, puis nom et prénoms.
     *
     * @return array{0: int[], 1: ?string} [ids trouvés, libellé de la clé utilisée (null = aucune clé)]
     */
    private function findStudentIds(array $cells): array
    {
        if (($cells['matricule'] ?? '') !== '') {
            return [$this->lookup('matricule', Str::lower($cells['matricule'])), "le matricule \"{$cells['matricule']}\""];
        }

        if (($cells['educmaster'] ?? '') !== '') {
            return [$this->lookup('educmaster', Str::lower($cells['educmaster'])), "le numéro EducMaster \"{$cells['educmaster']}\""];
        }

        $fullName = $cells['nom_complet'] ?? trim(($cells['nom'] ?? '') . ' ' . ($cells['prenoms'] ?? ''));

        if ($fullName !== '') {
            return [$this->lookup('name', $this->nameSignature($fullName)), "\"{$fullName}\""];
        }

        return [[], null];
    }

    private function lookup(string $type, string $key): array
    {
        return array_values(array_unique($this->index[$type][$key] ?? []));
    }

    // ═════════════════════════════════════════════════════════════════
    //  Lecture du fichier
    // ═════════════════════════════════════════════════════════════════

    /**
     * Cherche la ligne d'en-têtes (parmi les premières lignes), puis complète avec les
     * sous-en-têtes éventuels (ex. CCF 1 / CCF 2 sous une cellule fusionnée).
     *
     * @return array{0: array<int, string>, 1: int} [colonne => champ, dernière ligne d'en-tête]
     */
    private function detectHeaders(Worksheet $sheet): array
    {
        $aliases = $this->headerAliases();
        $lastRow = $sheet->getHighestDataRow();
        $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        $mapRow = function (int $row) use ($sheet, $lastColumn, $aliases): array {
            $map = [];

            for ($col = 1; $col <= $lastColumn; $col++) {
                $header = $this->normalizeHeader($this->readCell($sheet, Coordinate::stringFromColumnIndex($col) . $row));

                if (isset($aliases[$header])) {
                    $map[$col] = $aliases[$header];
                }
            }

            return $map;
        };

        for ($row = 1; $row <= min(self::HEADER_SCAN_ROWS, $lastRow); $row++) {
            $map = $mapRow($row);

            if (! $this->canIdentifyStudents($map)) {
                continue;
            }

            $headerEnd = $row;

            for ($next = $row + 1; $next <= $row + 2; $next++) {
                $subMap = $mapRow($next);

                if (empty($subMap)) {
                    break;
                }

                $map += $subMap;
                $headerEnd = $next;
            }

            if (! preg_grep('/^(interro|devoir)_/', $map)) {
                throw new InvalidArgumentException(
                    $this->newSystem
                        ? 'Aucune colonne de notes reconnue (CCF 1, CCF 2, EVA. SEM, Reprise, Interro 1 à 4, Devoir 1 et 2).'
                        : "Aucune colonne de notes reconnue (Interro 1 à 4, {$this->devoirLabels['devoir1']}, {$this->devoirLabels['devoir2']})."
                );
            }

            return [$map, $headerEnd];
        }

        throw new InvalidArgumentException(
            'Le fichier doit contenir une colonne "Matricule", "EducMaster", "Nom et Prénoms", ou les colonnes "Nom" et "Prénoms".'
        );
    }

    /** En-tête normalisé (voir normalizeHeader) → champ interne. */
    private function headerAliases(): array
    {
        $aliases = [
            'matricule'   => 'matricule',
            'educmaster'  => 'educmaster',
            'nom'         => 'nom',
            'prenom'      => 'prenoms',
            'nomprenom'   => 'nom_complet',
            'nometprenom' => 'nom_complet',
        ];

        foreach ([1, 2, 3, 4] as $i) {
            $aliases["interro{$i}"] = "interro_{$i}";
            $aliases["interrogation{$i}"] = "interro_{$i}";
        }

        foreach ([1, 2] as $i) {
            $aliases["devoir{$i}"] = "devoir_{$i}";
            $aliases[$this->normalizeHeader($this->devoirLabels["devoir{$i}"])] = "devoir_{$i}";
        }

        if ($this->newSystem) {
            $aliases += ['ccf1' => 'interro_1', 'ccf2' => 'interro_2', 'evasem' => 'devoir_1', 'reprise' => 'devoir_2'];
        }

        return $aliases;
    }

    private function canIdentifyStudents(array $map): bool
    {
        $fields = array_values($map);

        return array_intersect(['matricule', 'educmaster', 'nom_complet'], $fields) !== []
            || (in_array('nom', $fields, true) && in_array('prenoms', $fields, true));
    }

    /** Ignore casse, accents, ponctuation, espaces, pluriels et texte entre parenthèses. */
    private function normalizeHeader(string $value): string
    {
        $value = preg_replace('/\([^)]*\)/u', ' ', $value);
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($value)), -1, PREG_SPLIT_NO_EMPTY);

        return implode('', array_map(fn ($word) => rtrim($word, 's'), $words));
    }

    /**
     * Valeurs non vides d'une ligne, par champ. Si deux colonnes alimentent le même champ,
     * la première non vide l'emporte.
     *
     * @return array<string, string>
     */
    private function readRow(Worksheet $sheet, int $row, array $headerMap, array &$errors): array
    {
        $cells = [];

        foreach ($headerMap as $col => $field) {
            $value = $this->readCell($sheet, Coordinate::stringFromColumnIndex($col) . $row);

            if ($value === '') {
                continue;
            }

            if (! isset($cells[$field])) {
                $cells[$field] = $value;
            } elseif ($cells[$field] !== $value && in_array($field, self::MARK_KEYS, true)) {
                $errors[] = "Ligne {$row} : deux colonnes donnent des valeurs différentes pour la même note, seule la première est retenue.";
            }
        }

        return $cells;
    }

    /** Valeur d'une cellule sous forme de texte (résultat calculé si c'est une formule). */
    private function readCell(Worksheet $sheet, string $coordinate): string
    {
        $cell = $sheet->getCell($coordinate);

        if (! $cell->isFormula()) {
            return trim((string) $cell->getValue());
        }

        try {
            return trim((string) $cell->getCalculatedValue());
        } catch (\Throwable) {
            return trim((string) $cell->getOldCalculatedValue());
        }
    }

    /**
     * Ligne contenant au moins une note. Nouveau système : on écarte en plus les lignes de
     * légende / visa / signature (texte long sans chiffre dans une colonne de notes).
     */
    private function looksLikeMarksRow(array $cells): bool
    {
        foreach (self::MARK_KEYS as $key) {
            $value = $cells[$key] ?? '';

            if ($value === '') {
                continue;
            }

            if (! $this->newSystem || (preg_match('/\d/', $value) && mb_strlen($value) <= 8)) {
                return true;
            }
        }

        return false;
    }

    // ═════════════════════════════════════════════════════════════════
    //  Notes
    // ═════════════════════════════════════════════════════════════════

    /**
     * Notes valides (0 à 20) de la ligne ; les autres cellules sont signalées et ignorées.
     *
     * @return array<string, float> clé = interro_1…devoir_2
     */
    private function validMarks(array $cells, int $row, string $name, array &$errors): array
    {
        $valid = [];

        foreach (self::MARK_KEYS as $key) {
            $raw = $cells[$key] ?? '';

            if ($raw === '') {
                continue;
            }

            $number = str_replace(',', '.', $raw);

            if (! is_numeric($number) || (float) $number < 0 || (float) $number > 20) {
                $errors[] = "Ligne {$row} ({$name}) : valeur \"{$raw}\" invalide pour " . str_replace('_', ' ', $key) . ', cellule ignorée.';
                continue;
            }

            $valid[$key] = round((float) $number, 2);
        }

        return $valid;
    }

    /** @return array{interro: array<string, float>, devoir: array<string, float>} */
    private function assignMarks(array $valid, array $existingTypes, int $row, string $name, array &$errors): array
    {
        $interro = $this->newSystem
            ? $this->assignBySlot($valid, 'interro', self::INTERRO_TYPES, $existingTypes, $row, $name, $errors)
            : $this->assignInOrder($valid, self::INTERRO_TYPES, $existingTypes, $row, $name, $errors);

        return [
            'interro' => $interro,
            'devoir'  => $this->assignBySlot($valid, 'devoir', $this->devoirTypes, $existingTypes, $row, $name, $errors),
        ];
    }

    /** Chaque colonne garde son créneau ; un créneau déjà en base est ignoré. */
    private function assignBySlot(array $valid, string $prefix, array $slotTypes, array $existingTypes, int $row, string $name, array &$errors): array
    {
        $assigned = [];

        foreach (array_values($slotTypes) as $index => $type) {
            $number = $index + 1;

            if (! isset($valid["{$prefix}_{$number}"])) {
                continue;
            }

            if (in_array($type, $existingTypes, true)) {
                $errors[] = "Ligne {$row} ({$name}) : {$prefix} {$number} est déjà enregistré(e), cellule ignorée.";
                continue;
            }

            $assigned[$type] = $valid["{$prefix}_{$number}"];
        }

        return $assigned;
    }

    /** Les interros saisies sont rangées dans l'ordre sur les premiers créneaux libres (jamais de trou). */
    private function assignInOrder(array $valid, array $slotTypes, array $existingTypes, int $row, string $name, array &$errors): array
    {
        $values = array_values(array_intersect_key($valid, array_flip(['interro_1', 'interro_2', 'interro_3', 'interro_4'])));
        $free = array_values(array_diff($slotTypes, $existingTypes));

        if (count($values) > count($free)) {
            $errors[] = "Ligne {$row} ({$name}) : trop de notes d'interrogation, seules les " . count($free) . ' première(s) ont été prises en compte.';
            $values = array_slice($values, 0, count($free));
        }

        return empty($values) ? [] : array_combine(array_slice($free, 0, count($values)), $values);
    }
}