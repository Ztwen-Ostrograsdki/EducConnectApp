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
                <p>Aucune affectation à afficher pour les critères sélectionnés.</p>
            </div>
        @else
            @php
                $columns = $tableColumns;
                $widths = \App\Services\MarksServices\MarksDiagnosticFormatter::normalizedWidths($columns);
            @endphp

            <table class="the-table">
                <colgroup>
                    <col style="width:4%">
                    @foreach ($columns as $col)
                        <col style="width: {{ $widths[$col['key']] ?? 'auto' }}">
                    @endforeach
                </colgroup>
                <thead>
                    <tr class="tr-head">
                        <th class="col-num">#</th>
                        @foreach ($columns as $col)
                            <th>{{ $col['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="{{ $loop->even ? 'row-even' : 'row-odd' }}">
                            <td class="td-center">{{ $row['index'] }}</td>
                            @foreach ($columns as $col)
                                <td
                                    class="{{ $col['key'] === 'teacher' ? 'cell-name' : 'td-center' }}
                                    {{ $col['key'] === 'students_without_list' ? 'cell-list' : '' }}">
                                    {!! $row['cells'][$col['key']] ?? '—' !!}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </main>
</div>

<style>
    :root {
        --navy: #1E3A5F;
        --navy-mid: #2C5282;
        --navy-light: #EBF4FF;
        --gold: #C9A84C;
        --slate: #475569;
        --slate-mid: #F1F5F9;
        --text: #000000;
        --text-muted: #4B5563;
        --border: #CBD5E1;
        --white: #FFFFFF;
        --green-bg: #DCFCE7;
        --green-text: #166534;
        --green-border: #86EFAC;
        --red-bg: #FEE2E2;
        --red-text: #991B1B;
        --red-border: #FCA5A5;
        --font-serif: 'Georgia', serif;
        --font-sans: 'Inter', sans-serif;
        --font-mono: 'DM Mono', 'Trebuchet MS', 'Lucida Sans Unicode', 'Lucida Grande', 'Lucida Sans', Arial, sans-serif;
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
        font-family: var(--font-tr);
        color: var(--text);
        background: var(--white);
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .school_year {
        text-align: center !important;
        font-size: 1.2rem;
        color: black;
        font-family: var(--font-tr);
        text-transform: uppercase;
        padding: 10px;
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

    .official-country {
        font-weight: 700;
        text-transform: uppercase;
        color: #EA580C;
        font-size: 0.85rem;
        letter-spacing: 0.05em;
    }

    .official-ministry {
        font-size: 0.78rem;
        color: var(--text);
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
        color: var(--navy);
        text-transform: uppercase;
        letter-spacing: 0.08em;
        font-family: var(--font-tr);
    }

    .doc-body {
        margin-top: 1.25rem;
    }

    .the-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.8rem;
        table-layout: fixed;
    }

    .the-table thead tr {
        background: #3973f181;
    }

    .the-table thead th {
        padding: 9px 4px;
        color: var(--color-black);
        font-weight: 600;
        font-size: 0.66rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        border: 1px solid var(--navy-mid);
        text-align: center;
        white-space: normal;
        word-break: break-word;
        line-height: 1.25;
    }

    .the-table thead tr:hover {
        background: #1615164d !important;
    }

    .the-table tbody tr.row-odd {
        background: var(--white);
    }

    .the-table tbody tr.row-even {
        background: var(--slate-mid);
    }

    .the-table tbody td {
        padding: 7px 6px;
        border: 1px solid var(--border);
        color: var(--text);
        line-height: 1.4;
        word-break: break-word;
    }

    .td-center {
        text-align: center;
    }

    .cell-name {
        text-align: left;
        font-weight: 600;
    }

    /* Colonne liste d'élèves : plus petite police, alignée à gauche, lisible même si longue */
    .cell-list {
        text-align: left;
        font-size: 0.7rem;
        line-height: 1.4;
        color: var(--text-muted);
    }

    .statut-badge {
        display: inline-block;
        padding: 2px 9px;
        border-radius: 12px;
        font-size: 0.66rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        white-space: nowrap;
    }

    .statut-badge--actif {
        background: var(--green-bg);
        color: var(--green-text);
        border: 1px solid var(--green-border);
    }

    .statut-badge--inactif {
        background: var(--red-bg);
        color: var(--red-text);
        border: 1px solid var(--red-border);
    }

    .empty-state {
        padding: 2rem;
        text-align: center;
        color: var(--text-muted);
        border: 1px dashed var(--border);
        border-radius: 6px;
        margin-top: 1rem;
    }

    @media print {
        @page {
            size: A4 landscape;
            margin: 14mm 12mm 16mm 12mm;
        }

        body {
            background: white;
        }

        .print-wrapper {
            max-width: 100%;
            padding: 0;
        }

        .the-table tbody tr {
            page-break-inside: avoid;
        }

        .the-table thead {
            display: table-header-group;
        }
    }
</style>

