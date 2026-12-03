@extends('layouts.app')

@section('title', 'Monitoring Hasil Scan')
@section('section', 'Monitoring Hasil Scan')

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">MONITORING KELAYAKAN KARTON</p><h1>Hasil Scan</h1><p class="muted">Pantau hasil validasi petugas untuk setiap barcode karton.</p></div>
    <a class="button primary" href="{{ route('tracking.index') }}">Pindai / cari barcode</a>
</div>

<section class="stat-grid" aria-label="Ringkasan hasil scan">
    <article class="stat-card"><div class="stat-top"><span>Total hasil scan</span><span class="stat-icon blue">▤</span></div><strong>{{ number_format($checkCount) }}</strong><small>Semua pemeriksaan tercatat</small></article>
    <article class="stat-card"><div class="stat-top"><span>Layak lanjut</span><span class="stat-icon green">✓</span></div><strong>{{ number_format($eligibleCount) }}</strong><small>Hasil validasi petugas</small></article>
    <article class="stat-card"><div class="stat-top"><span>Tidak layak</span><span class="stat-icon amber">!</span></div><strong>{{ number_format($ineligibleCount) }}</strong><small>Termasuk barcode yang belum terdaftar</small></article>
    <article class="stat-card"><div class="stat-top"><span>Barcode tidak terdaftar</span><span class="stat-icon violet">?</span></div><strong>{{ number_format($unknownBarcodeCount) }}</strong><small>Perlu diverifikasi petugas</small></article>
</section>

<section class="panel table-panel">
    <div class="panel-heading"><div><h2>Hasil pemeriksaan terbaru</h2><p>Keputusan dicatat oleh petugas setelah validasi karton per batch.</p></div><span class="tag">MONITORING</span></div>
    <div class="table-wrap"><table><thead><tr><th>Barcode</th><th>Batch / Order / PO</th><th>Tahap</th><th>Hasil</th><th>Catatan</th><th>Petugas</th><th>Waktu scan</th></tr></thead><tbody>
    @forelse($recentChecks as $check)
        <tr>
            <td>@if($check->carton)<a class="barcode-link" href="{{ route('tracking.index', ['barcode' => $check->barcode_value]) }}">{{ $check->barcode_value }}</a>@else{{ $check->barcode_value }}<small>Barcode tidak terdaftar</small>@endif</td>
            <td>{{ $check->carton?->manufacturing_order ?? '—' }}<small>{{ $check->carton?->order_no ?? 'Order —' }} · {{ $check->carton?->po_no ?? 'PO —' }}</small></td>
            <td>{{ $check->stage?->name ?? '—' }}</td>
            <td><span class="status-pill {{ $check->result === 'eligible' ? 'pill-green' : 'pill-red' }}">{{ $check->result === 'eligible' ? 'Layak lanjut' : 'Tidak layak' }}</span></td>
            <td>{{ $check->notes ?? '—' }}</td>
            <td>{{ $check->user?->name ?? 'Petugas' }}</td>
            <td>{{ $check->checked_at->format('d/m/Y H:i:s') }}</td>
        </tr>
    @empty<tr><td colspan="7"><div class="empty-state">Belum ada hasil scan. Hasil pemeriksaan akan muncul di sini.</div></td></tr>@endforelse
    </tbody></table></div>
</section>
<p class="data-notice"><strong>Catatan:</strong> status layak/tidak layak merupakan hasil validasi petugas. Sistem belum menerapkan kriteria QC otomatis atau memajukan tahap proses.</p>
@endsection
