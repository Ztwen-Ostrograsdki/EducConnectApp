<div class="print-wrapper">

    {{-- ═══ BANDEAU RÉPUBLIQUE (image) ═══ --}}
    @unless (($repeatHeader ?? false) && ($isPdf ?? false))
        <div class="doc-banner">
            <img src="{{ $isPdf ?? false
                ? tenancy()->tenant?->header_image_data_uri ?? tenancy()->tenant?->header_image_url
                : tenancy()->tenant?->header_image_url ?? tenancy()->tenant?->header_image_data_uri }}"
                alt="En-tête établissement">
        </div>
    @endunless
    <div class="official-banner">
        <h5 class="school_year">Année scolaire : {{ $schoolYear->slug }}</h5>
        <div class="official-banner-content">
            <span class="official-flag">
                <span class="flag-green"></span><span class="flag-yellow"></span><span class="flag-red"></span>
            </span>
        </div>
    </div>

    <header class="doc-header">
        @if ($pdf_title)
            <div class="doc-title-block">
                <h4 class="doc-title">{{ $pdf_title }}</h4>
            </div>
        @endif
    </header>

    <main class="doc-body">
        @if (empty($rows))
            <div class="empty-state">
                <p>Aucune statistique à afficher pour les critères sélectionnés.</p>
            </div>
        @else
            <table class="students-table">
                <thead>
                    <tr class="tr-head">
                        <th class="col-label" rowspan="2">Classe / Groupe</th>
                        <th rowspan="2">Total</th>
                        <th rowspan="2">G</th>
                        <th rowspan="2">F</th>
                        <th rowspan="2">Abds</th>
                        @foreach ($intervalLabels as $label)
                            <th colspan="2">{{ $label }}</th>
                        @endforeach
                        <th colspan="2">Réussite</th>
                        <th rowspan="2">+ forte moy.</th>
                        <th rowspan="2">+ faible moy.</th>
                        <th class="col-name" rowspan="2">Meilleur élève</th>
                    </tr>
                    <tr class="tr-subhead">
                        @foreach ($intervalLabels as $label)
                            <th class="sub-col">Eff.</th>
                            <th class="sub-col">%</th>
                        @endforeach
                        <th class="sub-col sub-col-success">Eff.</th>
                        <th class="sub-col sub-col-success">%</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="row-{{ $row['type'] }} {{ $loop->even ? 'row-even' : 'row-odd' }}">
                            <td class="col-label {{ $row['type'] !== 'classe' ? 'cell-bold' : '' }}">
                                {{ $row['label'] }}
                            </td>
                            <td class="td-center cell-numeric">{{ $row['total'] }}</td>
                            <td class="td-center cell-numeric">{{ $row['garcons'] }}</td>
                            <td class="td-center cell-numeric">{{ $row['filles'] }}</td>
                            <td class="td-center cell-numeric">{{ $row['abandons'] }}</td>
                            @foreach ($intervalLabels as $i => $label)
                                <td class="td-center cell-numeric">
                                    {{ \App\Services\ClassesServices\MoyenneIntervalStatsFormatter::intervalCount($row, $i) }}
                                </td>
                                <td class="td-center cell-numeric cell-pct">
                                    {{ \App\Services\ClassesServices\MoyenneIntervalStatsFormatter::intervalPercentage($row, $i) }}
                                </td>
                            @endforeach
                            <td class="td-center cell-numeric cell-success">
                                {{ \App\Services\ClassesServices\MoyenneIntervalStatsFormatter::successCount($row) }}
                            </td>
                            <td class="td-center cell-numeric cell-pct cell-success">
                                {{ \App\Services\ClassesServices\MoyenneIntervalStatsFormatter::successPercentage($row) }}
                            </td>
                            <td class="td-center cell-numeric">
                                {{ $row['bestMoy'] !== null ? number_format($row['bestMoy'], 2) : '—' }}</td>
                            <td class="td-center cell-numeric">
                                {{ $row['worstMoy'] !== null ? number_format($row['worstMoy'], 2) : '—' }}</td>
                            <td class="col-name">{{ $row['bestStudentName'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </main>
</div>

<style>
    :root {
        --navy: #2f3031b9;
        --navy-mid: #2C5282;
        --navy-light: #EBF4FF;
        --gold: #C9A84C;
        --slate: #475569;
        --slate-mid: #F1F5F9;
        --text: #000000;
        --text-muted: #4B5563;
        --border: #CBD5E1;
        --white: #FFFFFF;
        --purple-bg: #EEEDFE;
        --purple-text: #3C3489;
        --amber-bg: #FEF3C7;
        --amber-text: #92400E;
        --font-serif: 'Georgia', serif;
        --font-sans: 'Inter', sans-serif;
        --font-mono: 'DM Mono', monospace;
        --font-tr: 'Trebuchet MS', 'Lucida Sans Unicode', 'Lucida Grande', 'Lucida Sans', Arial, sans-serif;
    }

    *,
    *::before,
    *::after {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        font-family: var(--font-sans);
        color: var(--text);
        background: var(--white);
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .print-wrapper {
        width: 100%;
        max-width: 1300px;
        margin: 0 auto;
        padding: 2rem 2.5rem 1.5rem;
        background: var(--white);
    }

    .doc-banner {
        width: 100%;
        margin: 0 0 3mm 0;
        line-height: 0;
        font-size: 0;
        text-align: center;
    }

    .doc-banner img {
        display: block;
        width: 100% !important;
        max-width: 100%;
        height: auto;
        max-height: 42mm;
        object-fit: contain;
        object-position: center center;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .official-banner {
        width: 100%;
        margin: 0 auto 1rem;
        text-align: center;
    }

    .official-banner-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 3px;
    }

    .school_year {
        text-align: center !important;
        font-size: 1.2rem;
        color: black;
        padding: 10px;
        font-family: var(--font-tr);
        text-transform: uppercase;
    }

    .official-flag {
        display: flex;
        width: 100%;
        margin-top: 4px;
    }

    .flag-green,
    .flag-yellow,
    .flag-red {
        display: inline-block;
        flex: 1;
        height: 6px;
    }

    .flag-green {
        background: #22C55E;
    }

    .flag-yellow {
        background: #EAB308;
    }

    .flag-red {
        background: #DC2626;
    }

    .header-rule {
        display: flex;
        height: 6px;
        border-radius: 3px;
        overflow: hidden;
        margin-bottom: 1.25rem;
    }

    .rule-navy {
        flex: 4;
        background: var(--navy);
    }

    .rule-gold {
        flex: 1;
        background: var(--gold);
    }

    .rule-light {
        flex: 1;
        background: var(--navy-light);
        border: 1px solid var(--border);
    }

    .doc-title-block {
        padding-bottom: 1.25rem;
        border-bottom: 2px solid var(--navy);
        text-align: left;
    }

    .doc-title {
        font-size: 1rem;
        font-weight: 700;
        color: var(--color-black);
        text-transform: uppercase;
        letter-spacing: 0.08em;
        font-family: var(--font-tr);
    }

    .doc-body {
        margin-top: 1.25rem;
    }

    .students-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.75rem;
        table-layout: auto;
    }

    .students-table thead tr {
        background: var(--navy);
    }

    .students-table thead tr:hover {
        background: rgba(0, 0, 17, 0.918) !important;
    }

    .students-table thead th {
        padding: 7px 4px;
        color: var(--white);
        font-weight: 500;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.02em;
        border: 1px solid black;
        text-align: center;
        white-space: normal;
        font-family: var(--font-tr);
    }

    .col-label {
        text-align: left !important;
    }

    .col-name {
        text-align: left !important;
        font-family: var(--font-tr);
    }

    .students-table tbody tr.row-even {
        background: var(--slate-mid);
    }

    .students-table tbody tr.row-odd {
        background: var(--white);
    }

    .students-table tbody td {
        padding: 5px 4px;
        border: 1px solid black;
        color: var(--text);
        text-align: center;
    }

    /* Lignes sous-total / total mises en évidence */
    .row-subtotal td {
        background: var(--purple-bg) !important;
        color: var(--purple-text);
        font-weight: 500;
    }

    .row-total td {
        background: var(--amber-bg) !important;
        color: var(--amber-text);
        font-weight: 500;
    }

    .row-group td {
        background: var(--slate-mid);
        font-weight: 600;
    }

    .cell-bold {
        font-weight: 500;
    }

    .cell-numeric {
        font-family: var(--font-tr);
        font-size: 0.8rem;
    }

    .empty-state {
        padding: 2rem;
        text-align: center;
        color: var(--text-muted);
        border: 1px dashed var(--border);
        border-radius: 6px;
        margin-top: 1rem;
    }

    .students-table thead .tr-subhead th.sub-col {
        padding: 4px 3px;
        background: var(--navy-mid);
        color: var(--white);
        font-size: 0.68rem;
        font-weight: 500;
        text-transform: uppercase;
        border: 1px solid var(--navy);
    }

    .cell-pct {
        color: var(--text-muted);
        font-size: 0.7rem;
    }

    .sub-col-success {
        background: var(--green-bg, #DCFCE7) !important;
        color: var(--green-text, #166534) !important;
        border-color: var(--green-border, #86EFAC) !important;
    }

    .cell-success {
        background: rgba(220, 252, 231, 0.3);
        font-weight: 500;
    }

    @media print {
        @page {
            size: A4 landscape;
            margin: 12mm 10mm;
        }

        body {
            background: white;
        }

        .print-wrapper {
            max-width: 100%;
            padding: 0;
        }

        .students-table tbody tr {
            page-break-inside: avoid;
        }

        .students-table thead {
            display: table-header-group;
        }
    }
</style>

