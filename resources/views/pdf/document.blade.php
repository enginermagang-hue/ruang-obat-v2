@php
    $format = function ($value, string $type): string {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($type) {
            'qty' => format_qty($value),
            'signed_qty' => ((float) $value > 0 ? '+' : '').format_qty($value),
            'money' => format_rupiah($value),
            'month' => substr((string) $value, 0, 7),
            'date' => \Illuminate\Support\Carbon::parse($value)->translatedFormat('j M Y'),
            default => (string) $value,
        };
    };

    $documentDate = $data['date'] ?? null;
    $documentDate = $documentDate instanceof \DateTimeInterface
        ? \Illuminate\Support\Carbon::instance($documentDate)->translatedFormat('j F Y')
        : ($documentDate === null ? '—' : \Illuminate\Support\Carbon::parse($documentDate)->translatedFormat('j F Y'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $data['title'] }} — {{ $data['number'] }}</title>
    <style>
        @page { margin: 24px 26px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        .kop { border-bottom: 2px solid #047857; padding-bottom: 8px; margin-bottom: 10px; }
        .kop .eyebrow { font-size: 8px; letter-spacing: 1px; text-transform: uppercase; color: #047857; margin: 0; }
        .kop h1 { font-size: 16px; margin: 3px 0 1px; }
        .kop .sub { font-size: 9px; color: #475569; margin: 0; }
        .qr { float: right; width: 72px; height: 72px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .meta td { padding: 2px 4px; vertical-align: top; font-size: 9px; }
        .meta .label { color: #64748b; width: 110px; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 4px 5px; }
        table.items th { background: #f1f5f9; font-size: 8px; text-transform: uppercase; letter-spacing: .4px; text-align: left; }
        table.items td.num { text-align: right; }
        table.items tr.total td { background: #f8fafc; font-weight: bold; }
        .notes { margin-top: 10px; font-size: 9px; color: #334155; }
        .signatures { width: 100%; margin-top: 26px; border-collapse: collapse; }
        .signatures td { width: 33%; text-align: center; vertical-align: bottom; font-size: 9px; }
        .signatures .space { height: 48px; }
        .signatures .line { border-top: 1px solid #475569; padding-top: 4px; margin: 0 10px; font-weight: bold; }
        .signatures .role { color: #64748b; font-size: 8px; }
        .footer { position: fixed; bottom: -10px; left: 0; right: 0; font-size: 7px; color: #94a3b8; text-align: right; }
    </style>
</head>
<body>
    <div class="kop">
        @if ($data['qr'] !== null)
            <img src="{{ $data['qr'] }}" class="qr" alt="QR {{ $data['number'] }}">
        @endif
        <p class="eyebrow">Ruang Obat · {{ $data['title'] }}</p>
        <h1>{{ $data['number'] }}</h1>
        <p class="sub">
            {{ $data['facility'] ?? '—' }}
            @if (! empty($data['status'])) · {{ $data['status'] }} @endif
            · {{ $documentDate }}
        </p>
    </div>

    @if (! empty($data['meta']))
        <table class="meta">
            @foreach ($data['meta'] as $label => $value)
                <tr>
                    <td class="label">{{ $label }}</td>
                    <td>: {{ $value ?? '—' }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <table class="items">
        <thead>
            <tr>
                <th style="width: 26px;">#</th>
                @foreach ($data['columns'] as $column)
                    <th>{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($data['rows'] as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    @foreach ($data['columns'] as $columnIndex => $column)
                        <td class="{{ in_array($column['format'], ['qty', 'signed_qty', 'money'], true) ? 'num' : '' }}">
                            {{ $format($row[$columnIndex] ?? null, $column['format']) }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($data['columns']) + 1 }}" style="text-align:center; color:#94a3b8;">{{ __('export.pdf.empty') }}</td>
                </tr>
            @endforelse
        </tbody>
        @if (! empty($data['totals']))
            @foreach ($data['totals'] as $total)
                <tr class="total">
                    <td colspan="{{ count($data['columns']) }}" style="text-align:right;">{{ $total['label'] }}</td>
                    <td class="num">{{ $total['value'] }}</td>
                </tr>
            @endforeach
        @endif
    </table>

    @if (! empty($data['notes']))
        <div class="notes"><strong>{{ __('export.pdf.notes') }}</strong> {{ $data['notes'] }}</div>
    @endif

    <table class="signatures">
        <tr>
            @foreach ($data['signatures'] as $signature)
                <td>
                    <div class="role">{{ $signature['label'] }}</div>
                    <div class="space"></div>
                    <div class="line">{{ $signature['name'] !== '' ? $signature['name'] : '&nbsp;' }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    <div class="footer">{{ __('export.pdf.printed', ['date' => now()->translatedFormat('j M Y H:i')]) }} · Ruang Obat</div>
</body>
</html>
