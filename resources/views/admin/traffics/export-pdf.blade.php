<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Export Data Traffic - Zafar Group</title>
    <style>
        @page { margin: 18px 20px; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #111827; font-size: 9px; line-height: 1.35; }
        .doc-header { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .doc-header td { border: 0; border-bottom: 2px solid #005C3B; padding: 0 0 8px; vertical-align: bottom; }
        .doc-header h1 { margin: 0; font-size: 16px; color: #1E1E1E; line-height: 1.2; }
        .doc-header .subtitle { margin: 2px 0 0; color: #6B7280; font-size: 9.5px; }
        .doc-header .exported { text-align: right; color: #6B7280; font-size: 9px; white-space: nowrap; }
        .data-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .data-table thead { display: table-header-group; }
        .data-table tr { page-break-inside: avoid; }
        .data-table th, .data-table td { border: 1px solid #DDE3EA; padding: 5px 6px; vertical-align: middle; word-wrap: break-word; }
        .data-table th { background: #005C3B; color: #ffffff; font-weight: bold; font-size: 8px; text-transform: uppercase; letter-spacing: 0.02em; text-align: center; }
        .data-table tbody tr:nth-child(even) { background: #F8FAFC; }
        .center { text-align: center; }
        .nowrap { white-space: nowrap; }
        .url { font-size: 8px; color: #4B5563; word-break: break-all; }
        .empty { padding: 36px; text-align: center; color: #9CA3AF; border: 1px dashed #DDE3EA; border-radius: 6px; }
        .meta { margin-top: 10px; font-size: 9.5px; color: #4B5563; text-align: right; }
    </style>
</head>
<body>
    <table class="doc-header">
        <tr>
            <td>
                <h1>Data Traffic</h1>
                <p class="subtitle">Zafar Group Travel Umroh &amp; Haji</p>
            </td>
            <td class="exported">Diekspor pada: {{ $exportedAt }}</td>
        </tr>
    </table>

    @if($traffics->isEmpty())
    <div class="empty">Tidak ada data traffic untuk diexport.</div>
    @else
    <table class="data-table">
        <colgroup>
            <col style="width: 4%;">
            <col style="width: 10%;">
            <col style="width: 11%;">
            <col style="width: 10%;">
            <col style="width: 10%;">
            <col style="width: 10%;">
            <col style="width: 12%;">
            <col style="width: 16%;">
            <col style="width: 7%;">
            <col style="width: 10%;">
        </colgroup>
        <thead>
            <tr>
                <th>No</th>
                <th>Waktu</th>
                <th>Nama</th>
                <th>No WhatsApp</th>
                <th>Kategori Layanan</th>
                <th>Layanan</th>
                <th>Item</th>
                <th>Asal Kunjungan</th>
                <th>Device</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($traffics as $t)
            <tr>
                <td class="center">{{ $loop->iteration }}</td>
                <td class="center nowrap">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $t->nama ?: '-' }}</td>
                <td class="nowrap">{{ $t->no_hp ?: '-' }}</td>
                <td>{{ $t->category ?: '-' }}</td>
                <td>{{ $t->service ?: '-' }}</td>
                <td>{{ $t->item ?: '-' }}</td>
                <td class="url">{{ $t->referrer ?: '-' }}</td>
                <td class="center nowrap">{{ $t->device ?: '-' }}</td>
                <td class="center">{{ \App\Models\Customer::STATUSES[$t->status] ?? ucfirst((string) $t->status) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="meta">Total: <strong>{{ $traffics->count() }}</strong> data</div>
    @endif
</body>
</html>
