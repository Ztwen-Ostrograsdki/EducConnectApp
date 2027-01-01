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
        <div class="doc-counter">
            <h4>Total: {{ __zero($allStudents) }} Apprenant(s)</h4>
        </div>
    </header>

    <main class="doc-body">
        @if (empty($rows))
            <div class="empty-state">
                <p>Aucun résultat pour les critères sélectionnés.</p>
            </div>
        @else
            @php
                $columns = $tableColumns;
                $widths = \App\Services\MarksServices\MarksPrintFormatter::normalizedWidths($columns);
            @endphp

            <table class="students-table">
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
                        @if ($row['groupStart'])
                            <tr class="group-header-row">
                                <td colspan="{{ count($columns) + 1 }}">{{ $row['groupLabel'] }}</td>
                            </tr>
                        @endif
                        <tr class="{{ $loop->even ? 'row-even' : 'row-odd' }}">
                            <td class="td-center">{{ $row['index'] }}</td>
                            @foreach ($columns as $col)
                                <td
                                    class="{{ $col['key'] === 'student' ? 'cell-name' : 'td-center' }}
                                    {{ $col['type'] === 'mark' ? 'cell-numeric' : '' }}">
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
        --purple-bg: #EEEDFE;
        --purple-text: #3C3489;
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
        font-family: var(--font-tr);
        color: black;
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

    .header-band {
        display: flex;
        align-items: flex-start;
        gap: 1.5rem;
        padding-bottom: 1.25rem;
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
        background: black !important;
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
        border-bottom: 2px solid black !important;
        text-align: left;
    }

    .doc-counter h4 {
        text-align: right;
        padding: 7px 10px;
        font-size: 1.5em;
        font-family: var(--font-tr);
        border: thin solid gray;
        display: inline-flex;
        float: right;
        margin: 5px 0;
        border-radius: 10px;
    }

    .doc-title {
        font-size: 1rem;
        font-weight: 700;
        color: black;
        text-transform: uppercase;
        letter-spacing: 0.08em;
    }

    .doc-body {
        margin-top: 1.25rem;
    }

    .students-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.8rem;
        table-layout: fixed;
    }

    .students-table thead tr {
        background: rgba(128, 128, 128, 0.274);
        color: black !important;
    }

    .students-table thead th {
        padding: 11px 4px;
        color: black;
        font-weight: 800;
        font-size: 0.86rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        border: 1px solid black;
        text-align: center;
        white-space: normal;
        word-break: break-word;
        line-height: 1.25;
    }

    .students-table thead tr:hover {
        background: rgba(54, 54, 54, 0.61) !important;
        color: black !important;
    }

    .students-table tbody tr.row-odd {
        background: var(--white);
    }

    .students-table tbody tr.row-even {
        background: var(--slate-mid);
    }

    .students-table tbody td {
        padding: 7px 6px;
        border: 1px solid black;
        color: black;
        line-height: 1.4;
        word-break: break-word;
        text-align: center;
    }

    .td-center {
        text-align: center;
    }

    .cell-name {
        text-align: left !important;
        font-weight: 600;
    }

    .cell-numeric {
        font-family: var(--font-tr);
        font-weight: 700;
        color: black !important;
    }

    /* Ligne de rupture de groupe */
    .group-header-row td {
        background: var(--purple-bg);
        color: black;
        font-weight: 800;
        text-align: left;
        padding: 8px 10px;
        border: 1px solid black;
        font-size: 0.99rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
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

        .students-table tbody tr {
            page-break-inside: avoid;
        }

        .students-table thead {
            display: table-header-group;
        }

        .group-header-row {
            page-break-after: avoid;
        }
    }
</style>

