<?php

namespace App\Livewire\Tenants\ActionsTraits;

use App\Models\Classe;
use App\Models\Subject;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;


/**
 * @property-read LengthAwarePaginator $students
 * @property-read Subject $subject
 * @property-read Classe $classe
 */
trait MarksManagerActions{

	public const INTERRO_TYPES = ['interro1', 'interro2', 'interro3', 'interro4'];

	 public function loadExcelFile(): void
    {
        if($this->classe->is_new_system){

            self::loadExcelFileForNewSystemClasse();

        }
        else{

            self::loadExcelFileForClassicClasse();

        }

    }

	 /**
	 * Assigne dans l'ordre les valeurs lues à la liste des types de note encore disponibles.
	 * Ex: [12, 15] + ['interro2', 'interro3'] => ['interro2' => 12, 'interro3' => 15]
	 */
    private function assignToAvailableSlots(array $values, array $availableTypes): array
    {
        $assigned = [];

        foreach ($values as $index => $value) {
            if (!isset($availableTypes[$index])) break;

            $assigned[$availableTypes[$index]] = $value;
        }

        return $assigned;
    }


    // Systeme de chargement des notes de la classe pour les classes classiques: $classe->is_new_system = false
    public function loadExcelFileForClassicClasse(): void
    {
        if($this->subject->isConduite()){

            $this->mode = 'manual';

            $this->excelPreviewErrors = [];

            $this->reset('excelFile');

            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'ERREUR',
                'description' => "Le mode lecture de fichier n'est pas disponible pour les conduites",
            ]);

            return;
        }


        $this->excelPreviewErrors = [];

        try {
            $this->validate([
                'excelFile' => 'required|file|mimes:xlsx,xls|max:5120',
            ], [], [
                'excelFile' => 'fichier Excel',
            ]);

            if (!$this->period) {
                throw new \InvalidArgumentException('Veuillez sélectionner une période avant de charger un fichier.');
            }

            $spreadsheet = IOFactory::load($this->excelFile->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();

            $highestRow = $sheet->getHighestDataRow();
            $highestColumnIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

            $devoirLabels = $this->devoirColumnLabels();

            $knownHeaders = [
                'matricule'          => 'matricule',
                'nom'                => 'nom',
                'noms'               => 'nom',
                'prenoms'            => 'prenoms',
                'prenom'             => 'prenoms',
                'interro 1'          => 'interro_1',
                'interro1'           => 'interro_1',
                'interrogation 1'    => 'interro_1',
                'interro 2'          => 'interro_2',
                'interro2'           => 'interro_2',
                'interrogation 2'    => 'interro_2',
                'interro 3'          => 'interro_3',
                'interro3'           => 'interro_3',
                'interrogation 3'    => 'interro_3',
                'interro 4'          => 'interro_4',
                'interro4'           => 'interro_4',
                'interrogation 4'    => 'interro_4',
                $this->normalizeText($devoirLabels['devoir1']) => 'devoir_1',
                $this->normalizeText($devoirLabels['devoir2']) => 'devoir_2',
            ];

            // ─── Lecture des en-têtes (ligne 1) ───
            $headerMap = [];

            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                $coordinate = Coordinate::stringFromColumnIndex($col) . '1';
                $headerValue = $this->normalizeText((string) $sheet->getCell($coordinate)->getValue());

                if ($headerValue !== '' && isset($knownHeaders[$headerValue])) {
                    $headerMap[$col] = $knownHeaders[$headerValue];
                }
            }

            $hasMatricule = in_array('matricule', $headerMap, true);
            $hasNomPrenoms = in_array('nom', $headerMap, true) && in_array('prenoms', $headerMap, true);

            if (!$hasMatricule && !$hasNomPrenoms) {
                throw new \InvalidArgumentException(
                    "Le fichier doit contenir une colonne \"Matricule\", ou à défaut les colonnes \"Nom\" et \"Prénoms\", pour identifier les apprenants."
                );
            }

            [$matriculeIndex, $nameIndex] = $this->buildStudentIdentificationIndexes();

            // Nettoyage des saisies manuelles non encore insérées avant de charger le fichier
            foreach (array_keys($this->inputs) as $studentId) {
                if (!isset($this->pendingMarks[$studentId])) {
                    unset($this->inputs[$studentId]);
                }
            }

            $errors = [];
            $loadedCount = 0;
            $processedRowByStudent = [];

            for ($row = 2; $row <= $highestRow; $row++) {

                $rowData = [];

                foreach ($headerMap as $col => $key) {
                    $coordinate = Coordinate::stringFromColumnIndex($col) . $row;
                    $rowData[$key] = $sheet->getCell($coordinate)->getValue();
                }

                if (empty($rowData) || collect($rowData)->every(fn($v) => trim((string) $v) === '')) {
                    continue;
                }

                // ─── Identification de l'apprenant ───
                $studentId = null;
                $matriculeCell = trim((string) ($rowData['matricule'] ?? ''));

                if ($matriculeCell !== '') {
                    $key = Str::lower($matriculeCell);

                    if (!isset($matriculeIndex[$key])) {
                        $errors[] = "Ligne {$row} : aucun apprenant trouvé avec le matricule \"{$matriculeCell}\".";
                        continue;
                    }

                    if (count($matriculeIndex[$key]) > 1) {
                        $errors[] = "Ligne {$row} : plusieurs apprenants partagent le matricule \"{$matriculeCell}\", ligne ignorée.";
                        continue;
                    }

                    $studentId = $matriculeIndex[$key][0];
                } else {
                    $nom = trim((string) ($rowData['nom'] ?? ''));
                    $prenoms = trim((string) ($rowData['prenoms'] ?? ''));

                    if ($nom === '' || $prenoms === '') {
                        $errors[] = "Ligne {$row} : nom, prénoms ou matricule manquant, ligne ignorée.";
                        continue;
                    }

                    $key = $this->normalizeText($nom . ' ' . $prenoms);
                    $altKey = $this->normalizeText($prenoms . ' ' . $nom);

                    $candidateIds = array_values(array_unique(array_merge(
                        $nameIndex[$key] ?? [],
                        $nameIndex[$altKey] ?? []
                    )));

                    if (empty($candidateIds)) {
                        $errors[] = "Ligne {$row} : aucun apprenant trouvé pour \"{$nom} {$prenoms}\".";
                        continue;
                    }

                    if (count($candidateIds) > 1) {
                        $errors[] = "Ligne {$row} : plusieurs apprenants correspondent à \"{$nom} {$prenoms}\", utilisez le matricule pour lever l'ambiguïté.";
                        continue;
                    }

                    $studentId = $candidateIds[0];
                }

                $student = $this->students->firstWhere('id', $studentId);

                if (!$student) {
                    $errors[] = "Ligne {$row} : apprenant introuvable dans cette classe.";
                    continue;
                }

                if (isset($processedRowByStudent[$studentId])) {
                    $errors[] = "Ligne {$row} : doublon pour {$student->getFullName()} (déjà traité à la ligne {$processedRowByStudent[$studentId]}), ligne ignorée.";
                    continue;
                }

                if (isset($this->pendingMarks[$studentId])) {
                    $errors[] = "Ligne {$row} : des notes sont déjà en attente pour {$student->getFullName()}, ses notes existantes n'ont pas été modifiées. Retirez-les d'abord si vous voulez les remplacer depuis Excel.";
                    continue;
                }

                // ─── Lecture et validation des notes ───
                $existingTypes = $this->getExistingTypesForStudent($studentId);

                $availableInterroTypes = array_values(array_diff(self::INTERRO_TYPES, $existingTypes));
                $availableDevoirTypes  = array_values(array_diff($this->devoirTypesForTenant(), $existingTypes));

                $interroValues = [];

                foreach (['interro_1', 'interro_2', 'interro_3', 'interro_4'] as $colKey) {

                    $raw = $rowData[$colKey] ?? null;

                    if ($raw === null || trim((string) $raw) === '') continue;

                    $normalized = str_replace(',', '.', trim((string) $raw));

                    if (!is_numeric($normalized) || (float) $normalized < 0 || (float) $normalized > 20) {
                        $errors[] = "Ligne {$row} ({$student->getFullName()}) : valeur d'interrogation \"{$raw}\" invalide, cellule ignorée.";
                        continue;
                    }

                    $interroValues[] = round((float) $normalized, 2);
                }

                if (count($interroValues) > count($availableInterroTypes)) {
                    $errors[] = "Ligne {$row} ({$student->getFullName()}) : trop de notes d'interrogation, seules les " . count($availableInterroTypes) . " première(s) ont été prises en compte.";
                    $interroValues = array_slice($interroValues, 0, count($availableInterroTypes));
                }

                $devoirValues = [];

                foreach (['devoir_1', 'devoir_2'] as $colKey) {

                    $raw = $rowData[$colKey] ?? null;

                    if ($raw === null || trim((string) $raw) === '') continue;

                    $normalized = str_replace(',', '.', trim((string) $raw));

                    if (!is_numeric($normalized) || (float) $normalized < 0 || (float) $normalized > 20) {
                        $errors[] = "Ligne {$row} ({$student->getFullName()}) : valeur de devoir \"{$raw}\" invalide, cellule ignorée.";
                        continue;
                    }

                    $devoirValues[] = round((float) $normalized, 2);
                }

                if (count($devoirValues) > count($availableDevoirTypes)) {
                    $errors[] = "Ligne {$row} ({$student->getFullName()}) : trop de notes de devoir, seules les " . count($availableDevoirTypes) . " première(s) ont été prises en compte.";
                    $devoirValues = array_slice($devoirValues, 0, count($availableDevoirTypes));
                }

                if (empty($interroValues) && empty($devoirValues)) {
                    continue;
                }

                // ─── Assignation aux créneaux disponibles (même logique que la saisie manuelle) ───
                $interroMarks = $this->assignToAvailableSlots($interroValues, $availableInterroTypes);
                $devoirMarks  = $this->assignToAvailableSlots($devoirValues, $availableDevoirTypes);

                // Insertion directe en pending : pas besoin que l'enseignant clique "Insérer"
                $this->pendingMarks[$studentId] = [
                    'interro' => $interroMarks,
                    'devoir'  => $devoirMarks,
                ];

                $this->inputs[$studentId] = [
                    'interro' => $this->formatMarksForInput($interroMarks, self::INTERRO_TYPES),
                    'devoir'  => $this->formatMarksForInput($devoirMarks, $this->devoirTypesForTenant()),
                ];

                $processedRowByStudent[$studentId] = $row;
                $loadedCount++;
            }

            $this->savePendingMarksToSession();

            $this->excelPreviewErrors = $errors;
            $this->reset('excelFile');
            $this->mode = 'manual';

            if ($loadedCount > 0) {
                $this->notification()->send([
                    'icon'        => 'success',
                    'title'       => 'Notes importées et ajoutées',
                    'description' => "{$loadedCount} apprenant(s) ajouté(s) automatiquement à la liste en attente" . (count($errors) ? ', ' . count($errors) . ' ligne(s)/cellule(s) ignorée(s) (voir détails ci-dessous).' : '.'),
                ]);
            } else {
                $this->notification()->send([
                    'icon'        => 'error',
                    'title'       => 'Aucune note importée',
                    'description' => 'Vérifiez le format du fichier et les messages ci-dessous.',
                ]);
            }
        } catch (\InvalidArgumentException $e) {
            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'Erreur de chargement',
                'description' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'Erreur inattendue',
                'description' => "Le fichier n'a pas pu être lu. Vérifiez qu'il s'agit bien d'un fichier Excel valide (.xlsx ou .xls).",
            ]);
        }
    }

	// Systeme de chargement des notes de la classe pour les classes nouveau métier: $classe->is_new_system = true
    public function loadExcelFileForNewSystemClasse(): void
    {
        if ($this->subject->isConduite()) {
            $this->mode = 'manual';
            $this->excelPreviewErrors = [];
            $this->reset('excelFile');
            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'ERREUR',
                'description' => "Le mode lecture de fichier n'est pas disponible pour les conduites",
            ]);

            return;
        }

        $this->excelPreviewErrors = [];

        try {
            $this->validate([
                'excelFile' => 'required|file|mimes:xlsx,xls|max:5120',
            ], [], [
                'excelFile' => 'fichier Excel',
            ]);

            if (!$this->period) {
                throw new \InvalidArgumentException('Veuillez sélectionner une période avant de charger un fichier.');
            }

            $sheet = IOFactory::load($this->excelFile->getRealPath())->getActiveSheet();
            $highestRow = $sheet->getHighestDataRow();

            [$headerMap, $lastHeaderRow] = $this->detectExcelHeaders($sheet);

            [$matriculeIndex, $nameIndex] = $this->buildStudentIdentificationIndexes();

            // Index EducMaster : adapter "educmaster" au nom réel de la colonne en base
            $educMasterIndex = [];

            foreach ($this->students as $item) {
                $value = Str::lower(trim((string) data_get($item, 'educmaster')));

                if ($value !== '') {
                    $educMasterIndex[$value][] = $item->id;
                }
            }

            // Nettoyage des saisies manuelles non encore insérées avant de charger le fichier
            foreach (array_keys($this->inputs) as $studentId) {
                if (!isset($this->pendingMarks[$studentId])) {
                    unset($this->inputs[$studentId]);
                }
            }

            $errors = [];
            $loadedCount = 0;
            $processedRowByStudent = [];

            for ($row = $lastHeaderRow + 1; $row <= $highestRow; $row++) {

                // ─── Lecture de la ligne : première cellule non vide pour chaque champ ───
                $rowData = [];

                foreach ($headerMap as $col => $key) {
                    $value = $this->readExcelCell($sheet, Coordinate::stringFromColumnIndex($col) . $row);

                    if ($value === '') {
                        continue;
                    }

                    if (!isset($rowData[$key])) {
                        $rowData[$key] = $value;
                    } elseif (preg_match('/^(interro|devoir)_/', $key) && $rowData[$key] !== $value) {
                        $errors[] = "Ligne {$row} : deux colonnes donnent des valeurs différentes pour la même note, seule la première est retenue.";
                    }
                }

                // Lignes sans note (vides, légende, visa, signature...) : ignorées.
                // Une "tentative de note" est une valeur courte contenant un chiffre.
                $hasNote = collect($rowData)->contains(
                    fn ($v, $k) => preg_match('/^(interro|devoir)_/', $k) && preg_match('/\d/', $v) && mb_strlen($v) <= 8
                );

                if (!$hasNote) {
                    continue;
                }

                // ─── Identification : Matricule, puis EducMaster, puis Nom/Prénoms ───
                $matricule  = $rowData['matricule'] ?? '';
                $educMaster = $rowData['educmaster'] ?? '';
                $fullName   = $rowData['nom_complet']
                    ?? trim(($rowData['nom'] ?? '') . ' ' . ($rowData['prenoms'] ?? ''));

                if ($matricule !== '') {
                    $label = "le matricule \"{$matricule}\"";
                    $candidateIds = $matriculeIndex[Str::lower($matricule)] ?? [];
                } elseif ($educMaster !== '') {
                    $label = "le numéro EducMaster \"{$educMaster}\"";
                    $candidateIds = $educMasterIndex[Str::lower($educMaster)] ?? [];
                } elseif ($fullName !== '') {
                    $label = "\"{$fullName}\"";
                    $candidateIds = $this->findStudentIdsByName($fullName, $nameIndex);
                } else {
                    $errors[] = "Ligne {$row} : aucune information d'identification, ligne ignorée.";
                    continue;
                }

                if (empty($candidateIds)) {
                    $errors[] = "Ligne {$row} : aucun apprenant trouvé pour {$label}.";
                    continue;
                }

                if (count($candidateIds) > 1) {
                    $errors[] = "Ligne {$row} : plusieurs apprenants correspondent à {$label}, ligne ignorée.";
                    continue;
                }

                $studentId = $candidateIds[0];
                $student = $this->students->firstWhere('id', $studentId);

                if (!$student) {
                    $errors[] = "Ligne {$row} : apprenant introuvable dans cette classe.";
                    continue;
                }

                if (isset($processedRowByStudent[$studentId])) {
                    $errors[] = "Ligne {$row} : doublon pour {$student->getFullName()} (déjà traité à la ligne {$processedRowByStudent[$studentId]}), ligne ignorée.";
                    continue;
                }

                if (isset($this->pendingMarks[$studentId])) {
                    $errors[] = "Ligne {$row} : des notes sont déjà en attente pour {$student->getFullName()}, ses notes existantes n'ont pas été modifiées. Retirez-les d'abord si vous voulez les remplacer depuis Excel.";
                    continue;
                }

                // ─── Notes : chaque colonne va dans SON créneau (CCF 2 reste Interro 2, Reprise reste Devoir 2) ───
                $existingTypes = $this->getExistingTypesForStudent($studentId);
                $devoirTenantTypes = $this->devoirTypesForTenant();

                [$interroValues, $interroTypes] = $this->extractMarksBySlot(
                    $rowData, 'interro', self::INTERRO_TYPES, $existingTypes, $row, $student->getFullName(), $errors
                );

                [$devoirValues, $devoirTypes] = $this->extractMarksBySlot(
                    $rowData, 'devoir', $devoirTenantTypes, $existingTypes, $row, $student->getFullName(), $errors
                );

                if (empty($interroValues) && empty($devoirValues)) {
                    continue;
                }

                $interroMarks = $this->assignToAvailableSlots($interroValues, $interroTypes);
                $devoirMarks  = $this->assignToAvailableSlots($devoirValues, $devoirTypes);

                $this->pendingMarks[$studentId] = [
                    'interro' => $interroMarks,
                    'devoir'  => $devoirMarks,
                ];

                $this->inputs[$studentId] = [
                    'interro' => $this->formatMarksForInput($interroMarks, self::INTERRO_TYPES),
                    'devoir'  => $this->formatMarksForInput($devoirMarks, $devoirTenantTypes),
                ];

                $processedRowByStudent[$studentId] = $row;
                $loadedCount++;
            }

            $this->savePendingMarksToSession();

            $this->excelPreviewErrors = $errors;
            $this->reset('excelFile');
            $this->mode = 'manual';

            if ($loadedCount > 0) {
                $this->notification()->send([
                    'icon'        => 'success',
                    'title'       => 'Notes importées et ajoutées',
                    'description' => "{$loadedCount} apprenant(s) ajouté(s) automatiquement à la liste en attente" . (count($errors) ? ', ' . count($errors) . ' ligne(s)/cellule(s) ignorée(s) (voir détails ci-dessous).' : '.'),
                ]);
            } else {
                $this->notification()->send([
                    'icon'        => 'error',
                    'title'       => 'Aucune note importée',
                    'description' => 'Vérifiez le format du fichier et les messages ci-dessous.',
                ]);
            }
        } catch (\InvalidArgumentException $e) {
            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'Erreur de chargement',
                'description' => $e->getMessage(),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e; // laisse Livewire afficher l'erreur de validation du fichier
        } catch (\Throwable $e) {
            report($e);

            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'Erreur inattendue',
                'description' => "Le fichier n'a pas pu être lu. Vérifiez qu'il s'agit bien d'un fichier Excel valide (.xlsx ou .xls).",
            ]);
        }
    }

    /**
     * Cherche la ligne d'en-têtes (n'importe où dans les 20 premières lignes),
     * puis complète avec les sous-en-têtes (ex. CCF 1 / CCF 2 sous une cellule fusionnée).
     *
     * @return array{0: array<int, string>, 1: int} [colonne => champ, dernière ligne d'en-tête]
     */
    private function detectExcelHeaders($sheet): array
    {
        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        $aliases = [
            'matricule'  => 'matricule',
            'educmaster' => 'educmaster',
            'nom'        => 'nom',
            'prenom'     => 'prenoms',
            'nomprenom'  => 'nom_complet',
            'nometprenom' => 'nom_complet',
            'ccf1'       => 'interro_1',
            'ccf2'       => 'interro_2',
            'evasem'     => 'devoir_1',
            'reprise'    => 'devoir_2',
        ];

        foreach (range(1, 4) as $i) {
            $aliases["interro{$i}"] = "interro_{$i}";
            $aliases["interrogation{$i}"] = "interro_{$i}";
        }

        $devoirLabels = $this->devoirColumnLabels();

        foreach ([1, 2] as $i) {
            $aliases["devoir{$i}"] = "devoir_{$i}";
            $aliases[$this->normalizeHeader($devoirLabels["devoir{$i}"])] = "devoir_{$i}";
        }

        $mapRow = function (int $row) use ($sheet, $highestColumn, $aliases): array {
            $map = [];

            for ($col = 1; $col <= $highestColumn; $col++) {
                $header = $this->normalizeHeader($this->readExcelCell($sheet, Coordinate::stringFromColumnIndex($col) . $row));

                if (isset($aliases[$header])) {
                    $map[$col] = $aliases[$header];
                }
            }

            return $map;
        };

        for ($row = 1; $row <= min(20, $highestRow); $row++) {
            $map = $mapRow($row);
            $fields = array_values($map);

            $identifiable = array_intersect(['matricule', 'educmaster', 'nom_complet'], $fields)
                || (in_array('nom', $fields, true) && in_array('prenoms', $fields, true));

            if (!$identifiable) {
                continue;
            }

            $lastHeaderRow = $row;

            for ($next = $row + 1; $next <= $row + 2; $next++) {
                $subMap = $mapRow($next);

                if (empty($subMap)) {
                    break;
                }

                $map += $subMap;
                $lastHeaderRow = $next;
            }

            if (!preg_grep('/^(interro|devoir)_/', $map)) {
                throw new \InvalidArgumentException('Aucune colonne de notes reconnue (CCF 1, CCF 2, EVA. SEM, Reprise, Interro 1 à 4, Devoir 1 et 2).');
            }

            return [$map, $lastHeaderRow];
        }

        throw new \InvalidArgumentException(
            'Le fichier doit contenir une colonne "Matricule", "EducMaster", "Nom et Prénoms", ou les colonnes "Nom" et "Prénoms".'
        );
    }

    /** Ignore casse, accents, ponctuation, espaces, pluriels et texte entre parenthèses. */
    private function normalizeHeader(string $value): string
    {
        $value = preg_replace('/\([^)]*\)/u', ' ', $value);
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($value)), -1, PREG_SPLIT_NO_EMPTY);

        return implode('', array_map(fn ($word) => rtrim($word, 's'), $words));
    }

    /** Valeur d'une cellule sous forme de texte (résultat calculé si c'est une formule). */
    private function readExcelCell($sheet, string $coordinate): string
    {
        $cell = $sheet->getCell($coordinate);

        if (!$cell->isFormula()) {
            return trim((string) $cell->getValue());
        }

        try {
            return trim((string) $cell->getCalculatedValue());
        } catch (\Throwable $e) {
            return trim((string) $cell->getOldCalculatedValue());
        }
    }

    private function findStudentIdsByName(string $fullName, array $nameIndex): array
    {
        $ids = $nameIndex[$this->normalizeText($fullName)] ?? [];

        if (empty($ids)) {
            // Repli : mêmes mots dans un ordre différent (Prénoms Nom)
            $signature = function (string $name): string {
                $words = preg_split('/\s+/', $this->normalizeText($name), -1, PREG_SPLIT_NO_EMPTY);
                sort($words);

                return implode(' ', $words);
            };

            $target = $signature($fullName);
            $ids = $this->students
                ->filter(fn ($student) => $signature($student->getFullName()) === $target)
                ->pluck('id')
                ->all();
        }

        return array_values(array_unique($ids));
    }

    /**
     * Valide les notes d'une famille (interro|devoir) en conservant le numéro du créneau.
     *
     * @return array{0: float[], 1: array} [valeurs, types correspondants, dans le même ordre]
     */
    private function extractMarksBySlot(
        array $rowData,
        string $prefix,
        array $slotTypes,
        array $existingTypes,
        int $row,
        string $studentName,
        array &$errors
    ): array {
        $values = [];
        $types = [];

        foreach (array_values($slotTypes) as $index => $type) {
            $number = $index + 1;
            $raw = $rowData["{$prefix}_{$number}"] ?? '';

            if ($raw === '') {
                continue;
            }

            $normalized = str_replace(',', '.', $raw);

            if (!is_numeric($normalized) || (float) $normalized < 0 || (float) $normalized > 20) {
                $errors[] = "Ligne {$row} ({$studentName}) : valeur \"{$raw}\" invalide pour {$prefix} {$number}, cellule ignorée.";
                continue;
            }

            if (in_array($type, $existingTypes)) {
                $errors[] = "Ligne {$row} ({$studentName}) : {$prefix} {$number} est déjà enregistré(e), cellule ignorée.";
                continue;
            }

            $values[] = round((float) $normalized, 2);
            $types[] = $type;
        }

        return [$values, $types];
    }

}