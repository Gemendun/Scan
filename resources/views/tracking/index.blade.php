@extends('layouts.app')

@section('title', 'Scan & Tracking')
@section('section', 'Scan & Tracking')

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">CARTON TRACEABILITY</p><h1>Scan & Tracking</h1><p class="muted">Pindai barcode untuk melihat karton dan mencatat hasil validasi kelayakan.</p></div>
</div>

<section class="panel scan-panel">
    <form method="get" action="{{ route('tracking.index') }}" class="scan-search">
        @if(request()->boolean('mobile'))<input type="hidden" name="mobile" value="1">@endif
        <label for="barcode-search">Cari identitas karton</label>
        <div class="scan-input-wrap"><span>⌕</span><input id="barcode-search" type="search" name="barcode" value="{{ $barcode }}" placeholder="Scan barcode karton…" autocomplete="off" autofocus><button class="button primary" type="submit">Cari karton</button></div>
        <small>Scanner USB/Bluetooth yang berfungsi sebagai input keyboard dapat digunakan.</small>
    </form>
</section>

@if($barcode && $ambiguousBarcode)
    <div class="alert warning">Barcode <strong>{{ $barcode }}</strong> cocok dengan lebih dari satu karton. Gunakan SSCC/barcode karton yang unik agar hasil scan tidak salah dicatat.</div>
@elseif($barcode && ! $carton)
    <div class="alert warning">Barcode <strong>{{ $barcode }}</strong> belum terdaftar. Catat sebagai tidak layak agar hasil scan tetap masuk monitoring.</div>
    <section class="panel form-panel">
        <div class="panel-heading"><div><h2>Hasil validasi</h2><p>Barcode tidak terdaftar tidak dapat dinyatakan layak.</p></div></div>
        <form method="post" action="{{ route('tracking.store') }}" class="form-grid compact-grid">
            @csrf<input type="hidden" name="barcode_value" value="{{ $barcode }}"><input type="hidden" name="result" value="ineligible">
            @if(request()->boolean('mobile'))<input type="hidden" name="mobile" value="1">@endif
            <label>Tahap proses <span class="required">*</span><select name="stage_id" required><option value="">Pilih tahap</option>@foreach($stages as $stage)<option value="{{ $stage->id }}" @selected(old('stage_id') == $stage->id)>{{ $stage->name }}</option>@endforeach</select></label>
            <div class="form-actions"><button class="button primary" type="submit">Catat tidak layak — barcode tidak terdaftar</button></div>
        </form>
    </section>
    @unless(request()->boolean('mobile'))
        <a class="button secondary" href="{{ route('cartons.index') }}">Buka data karton</a>
    @endunless
@endif

@if($carton)
    @php($latestEligibilityCheck = $carton->eligibilityChecks->first())
    <section class="panel carton-summary">
        <div class="carton-summary-top">
            <div><p class="eyebrow">IDENTITAS BARCODE</p><h2 class="barcode-title">{{ $carton->barcode_value }}</h2><p class="muted">Terdaftar {{ $carton->registered_at->format('d M Y, H:i') }} · {{ $carton->source_type === 'demo' ? 'Data demonstrasi' : 'Barcode tercatat' }}@if($barcode !== $carton->barcode_value) · Kode terbaca: {{ $barcode }}@endif</p></div>
            <div class="current-status"><small>HASIL VALIDASI TERAKHIR</small><strong>{{ $latestEligibilityCheck ? ($latestEligibilityCheck->result === 'eligible' ? 'Layak lanjut' : 'Tidak layak') : 'Belum diperiksa' }}</strong><span>{{ $latestEligibilityCheck ? $latestEligibilityCheck->checked_at->format('d M Y, H:i') : 'Belum ada hasil scan' }}</span></div>
        </div>
        <div class="detail-grid">
            <div><small>Buyer</small><strong>{{ $carton->buyer ?? '—' }}</strong></div><div><small>Order</small><strong>{{ $carton->order_no ?? '—' }}</strong></div><div><small>PO</small><strong>{{ $carton->po_no ?? '—' }}</strong></div>
            <div><small>MO / Style</small><strong>{{ $carton->manufacturing_order ?? '—' }} / {{ $carton->style_code ?? '—' }}</strong></div><div><small>Produk / Warna</small><strong>{{ $carton->product_code ?? '—' }} / {{ $carton->color_batch ?? '—' }}</strong></div><div><small>Qty</small><strong>{{ $carton->carton_qty }} karton · {{ $carton->piece_qty ?? '—' }} pcs</strong></div>
        </div>
    </section>

    <section class="panel form-panel">
        <div class="panel-heading"><div><h2>Catat hasil validasi</h2><p>Petugas memeriksa karton per batch dan memilih hasilnya. Pencatatan ini tidak mengubah tahap proses.</p></div></div>
        <form method="post" action="{{ route('tracking.store') }}" class="form-grid compact-grid">
            @csrf<input type="hidden" name="barcode_value" value="{{ $barcode }}">
            @if(request()->boolean('mobile'))<input type="hidden" name="mobile" value="1">@endif
            <label>Hasil pemeriksaan <span class="required">*</span><select name="result" required><option value="">Pilih hasil</option><option value="eligible" @selected(old('result') === 'eligible')>Layak lanjut</option><option value="ineligible" @selected(old('result') === 'ineligible')>Tidak layak</option></select></label>
            <label>Tahap proses <span class="required">*</span><select name="stage_id" required><option value="">Pilih tahap</option>@foreach($stages as $stage)<option value="{{ $stage->id }}" @selected(old('stage_id') == $stage->id)>{{ $stage->name }}</option>@endforeach</select></label>
            <label class="span-2">Catatan (opsional)<input name="notes" value="{{ old('notes') }}" maxlength="2000" placeholder="Keterangan hasil validasi"></label>
            <div class="form-actions span-2"><button class="button primary" type="submit">Simpan hasil scan</button></div>
        </form>
    </section>

    <section class="panel timeline-panel">
        <div class="panel-heading"><div><h2>Riwayat karton</h2><p>{{ $history->count() }} catatan · terbaru ditampilkan lebih dahulu</p></div></div>
        <div class="timeline">
            @forelse($history as $entry)
                <article class="timeline-item"><span class="timeline-dot {{ $entry['result'] === 'eligible' || $entry['type'] === 'SHIPMENT' ? 'shipment-dot' : '' }}"></span><div class="timeline-body"><div class="timeline-title"><strong>{{ $entry['title'] }}</strong><span class="event-type">{{ $entry['type'] }}</span></div><p>Tahap: {{ $entry['stage'] ?? '—' }} · {{ $entry['notes'] ?: 'Tidak ada catatan tambahan.' }}</p><small>{{ $entry['time']->format('d F Y · H:i:s') }} · {{ $entry['user'] ?? 'Petugas' }}@if($entry['shipment']) · {{ $entry['shipment'] }}@endif</small></div></article>
            @empty<div class="empty-state">Belum ada riwayat untuk karton ini.</div>@endforelse
        </div>
    </section>
@endif
@endsection
