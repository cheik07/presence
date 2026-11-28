<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1f2937; }

    .header { background: #1e3a5f; color: #fff; padding: 14px 20px; margin-bottom: 16px; }
    .header h1 { font-size: 16px; font-weight: bold; margin-bottom: 4px; }
    .header p  { font-size: 10px; opacity: 0.85; }

    .meta { display: flex; justify-content: space-between; margin: 0 20px 12px; font-size: 9px; color: #6b7280; }

    table { width: 100%; border-collapse: collapse; margin: 0 0 16px; }

    thead tr th {
        background: #2563eb; color: #fff;
        padding: 7px 6px; text-align: center;
        font-size: 9px; font-weight: bold;
        border: 1px solid #1d4ed8;
    }
    thead tr th:first-child,
    thead tr th:nth-child(2),
    thead tr th:nth-child(3) { text-align: left; }

    tbody tr:nth-child(even) { background: #f9fafb; }
    tbody tr:nth-child(odd)  { background: #ffffff; }

    tbody td {
        padding: 6px 6px;
        border: 1px solid #e5e7eb;
        font-size: 9px;
        text-align: center;
    }
    tbody td:first-child,
    tbody td:nth-child(2),
    tbody td:nth-child(3) { text-align: left; }

    .present { background: #d1fae5; color: #065f46; font-weight: bold; }
    .absent  { background: #fef2f2; color: #991b1b; }
    .total-cell { background: #dbeafe; font-weight: bold; color: #1e40af; }

    tfoot tr td {
        background: #1e3a5f; color: #fff;
        padding: 7px 6px; font-weight: bold;
        border: 1px solid #1e3a5f;
        font-size: 9px; text-align: center;
    }

    .footer { text-align: center; font-size: 8px; color: #9ca3af; margin-top: 8px; }

    .stat-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 0 14px; }
    .stat-table td { border: none; padding: 0; text-align: left; }
    .stat { background: #f1f5f9; border-left: 3px solid #2563eb; padding: 6px 10px; border-radius: 3px; }
    .stat .num { font-size: 16px; font-weight: bold; color: #1e3a5f; }
    .stat .lbl { font-size: 8px; color: #6b7280; }
</style>
</head>
<body>

{{-- En-tête --}}
<div class="header">
    <h1>Liste des présences — {{ $event->title }}</h1>
    <p>
        Du {{ $event->start_date->translatedFormat('d F Y') }}
        @if($event->days_count > 1) — {{ $event->days_count }} jours @endif
        &nbsp;·&nbsp; Généré le {{ now()->translatedFormat('d F Y à H:i') }}
    </p>
</div>

{{-- Stats rapides (tableau compatible DomPDF) --}}
<table class="stat-table">
    <tr>
        <td>
            <div class="stat">
                <div class="num">{{ count($rows) }}</div>
                <div class="lbl">Inscrits</div>
            </div>
        </td>
        @foreach($days as $d)
        @php
            $dayIdx   = $formCols + ($d - 1);
            $presents = collect($rows)->filter(fn($r) => ($r[$dayIdx] ?? 0) == 1)->count();
            $pct      = count($rows) > 0 ? round($presents / count($rows) * 100) : 0;
        @endphp
        <td>
            <div class="stat">
                <div class="num">{{ $presents }}</div>
                <div class="lbl">Présents J{{ $d }} ({{ $pct }} %)</div>
            </div>
        </td>
        @endforeach
    </tr>
</table>

{{-- Tableau --}}
<table>
    <thead>
        <tr>
            @foreach($headers as $h)
                <th>{{ $h }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $row)
        <tr>
            @foreach($row as $ci => $val)
                @php
                    $isDayCol   = ($ci >= $formCols && $ci < $formCols + count($days));
                    $isTotalCol = ($ci === count($headers) - 1);
                @endphp
                @if($isDayCol)
                    <td class="{{ $val == 1 ? 'present' : 'absent' }}">{{ $val == 1 ? '✓' : '–' }}</td>
                @elseif($isTotalCol)
                    <td class="total-cell">{{ $val }}/{{ count($days) }}</td>
                @else
                    <td>{{ $val }}</td>
                @endif
            @endforeach
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="{{ $formCols }}">TOTAL</td>
            @foreach($days as $d)
                @php $dayIdx = $formCols + ($d - 1); $presents = collect($rows)->filter(fn($r) => ($r[$dayIdx] ?? 0) == 1)->count(); @endphp
                <td>{{ $presents }}</td>
            @endforeach
            <td>—</td>
        </tr>
    </tfoot>
</table>

<div class="footer">
    Présence App · {{ $event->title }} · {{ now()->format('d/m/Y H:i') }}
</div>

</body>
</html>
