<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Export Data Traffic - Zafar Group</title>
    <style>
        @page { margin: 22px 24px 26px; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #111827; font-size: 9px; line-height: 1.35; }
        .report-header { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .report-header td { border: 0; padding: 0 0 9px; vertical-align: bottom; border-bottom: 2px solid #005C3B; }
        .report-header .title { margin: 0; font-size: 17px; font-weight: bold; color: #005C3B; line-height: 1.2; }
        .report-header .subtitle { margin: 2px 0 0; color: #6B7280; font-size: 9px; }
        .report-header .meta { text-align: right; color: #4B5563; font-size: 8.5px; white-space: nowrap; line-height: 1.45; }
        .report-header .meta strong { color: #005C3B; }
        .summary-bar { width: 100%; border-collapse: collapse; margin-bottom: 7px; }
        .summary-bar td { border: 0; padding: 0; font-size: 8.5px; color: #4B5563; }
        .summary-bar td:last-child { text-align: right; }
        .data-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .data-table thead { display: table-header-group; }
        .data-table tr { page-break-inside: avoid; }
        .data-table th, .data-table td { border: 1px solid #DDE3EA; padding: 5px 6px; vertical-align: middle; word-wrap: break-word; }
        .data-table th { background: #005C3B; color: #ffffff; font-weight: bold; font-size: 7.8px; text-transform: uppercase; letter-spacing: 0.02em; text-align: center; line-height: 1.25; }
        .data-table tbody tr.alt td { background: #F8FAFC; }
        .center { text-align: center; }
        .nowrap { white-space: nowrap; }
        .url { font-size: 7.5px; color: #4B5563; word-break: break-all; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 7.5px; font-weight: bold; white-space: nowrap; }
        .badge-amber { background: #FEF3C7; color: #92400E; }
        .badge-blue { background: #DBEAFE; color: #1E40AF; }
        .badge-green { background: #D1FAE5; color: #065F46; }
        .badge-red { background: #FEE2E2; color: #991B1B; }
        .badge-gray { background: #E5E7EB; color: #374151; }
        .empty { padding: 36px; text-align: center; color: #9CA3AF; border: 1px dashed #DDE3EA; border-radius: 6px; }
    </style>
</head>
<body>
    <table class="report-header">
        <tr>
            <td>
                <div class="title">Data Traffic</div>
                <div class="subtitle">Zafar Group Travel Umroh &amp; Haji</div>
            </td>
            <td class="meta">
                Diekspor pada<br>
                <strong>{{ $exportedAt }}</strong>
            </td>
        </tr>
    </table>

    @if($traffics->isEmpty())
    <div class="empty">Tidak ada data traffic untuk diexport.</div>
    @else
    <table class="summary-bar">
        <tr>
            <td>Total: <strong>{{ $traffics->count() }}</strong> data</td>
            <td>Kategori · Layanan · Item</td>
        </tr>
    </table>

    <table class="data-table">
        <colgroup>
            <col style="width: 4%;">
            <col style="width: 9%;">
            <col style="width: 13%;">
            <col style="width: 10%;">
            <col style="width: 10%;">
            <col style="width: 8%;">
            <col style="width: 9%;">
            <col style="width: 10%;">
            <col style="width: 15%;">
            <col style="width: 6%;">
            <col style="width: 6%;">
        </colgroup>
        <thead>
            <tr>
                <th>No</th>
                <th>Waktu</th>
                <th>Halaman</th>
                <th>Nama</th>
                <th>No WhatsApp</th>
                <th>Kategori</th>
                <th>Layanan</th>
                <th>Item</th>
                <th>Asal Kunjungan</th>
                <th>Device</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($traffics as $t)
            @php
                $context = $t->resolvedContext();
                $statusValue = (string) $t->status;
                $statusText = \App\Models\Customer::STATUSES[$statusValue] ?? ucfirst($statusValue);
                $statusBadge = [
                    'baru' => 'badge-amber',
                    'dihubungi' => 'badge-blue',
                    'pelanggan' => 'badge-green',
                    'konversi' => 'badge-green',
                    'batal' => 'badge-red',
                ][$statusValue] ?? 'badge-gray';
            @endphp
            <tr class="{{ $loop->even ? 'alt' : '' }}">
                <td class="center">{{ $loop->iteration }}</td>
                <td class="center nowrap">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $t->pageLabel() ?: '-' }}</td>
                <td>{{ $t->nama ?: '-' }}</td>
                <td class="nowrap">{{ $t->no_hp ?: '-' }}</td>
                <td>{{ $context['category'] ?: '-' }}</td>
                <td>{{ $context['service'] ?: '-' }}</td>
                <td>{{ $context['item'] ?: '-' }}</td>
                <td class="url">{{ $t->referrer ?: '-' }}</td>
                <td class="center nowrap">{{ $t->device ?: '-' }}</td>
                <td class="center"><span class="badge {{ $statusBadge }}">{{ $statusText }}</span></td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</body>
</html>
