<div class="print-wrapper">

    @php
        // dd($rows);
    @endphp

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
                <p>Aucune note à afficher pour les critères sélectionnés.</p>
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

    .doc-counter h4 {
        text-align: right;
        padding: 7px 10px;
        font-size: 1.5em;
        font-family: 'Trebuchet MS', 'Lucida Sans Unicode', 'Lucida Grande', 'Lucida Sans', Arial, sans-serif;
        border: thin solid gray;
        display: inline-flex;
        float: right;
        margin: 5px 0;
        border-radius: 10px;
    }

    .doc-title {
        font-size: 1rem;
        font-weight: 700;
        color: var(--navy);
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
        background: var(--navy);
    }

    .students-table thead th {
        padding: 9px 4px;
        color: var(--white);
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

    .students-table thead tr:hover {
        background: #09001bfd !important;
    }

    .students-table tbody tr.row-odd {
        background: var(--white);
    }

    .students-table tbody tr.row-even {
        background: var(--slate-mid);
    }

    .students-table tbody td {
        padding: 7px 6px;
        border: 1px solid var(--border);
        color: var(--text);
        line-height: 1.4;
        word-break: break-word;
        /* text-align: left; */
    }

    .td-center {
        text-align: center;
    }

    .cell-name {
        text-align: left;
        font-weight: 600;
    }

    .cell-numeric {
        font-family: var(--font-tr);
        font-weight: 400;
        color: var(--color-black);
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
    }
</style>

