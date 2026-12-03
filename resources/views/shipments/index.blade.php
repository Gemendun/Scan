@extends('layouts.app')

@section('title', 'Pengiriman')
@section('section', 'Pengiriman')

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">OUTBOUND CONTROL</p><h1>Pengiriman</h1><p class="muted">Siapkan kelompok shipment, verifikasi daftar karton, lalu konfirmasi keluar.</p></div>
</div>

<section class="panel form-panel">
    <div class="panel-heading"><div><h2>Siapkan shipment</h2><p>Masukkan barcode yang terdaftar, satu per baris (atau dipisahkan koma). Konfirmasi keluar dilakukan setelah pengecekan.</p></div><span class="tag">DRAFT</span></div>
    <form method="post" action="{{ route('shipments.store') }}" class="form-grid compact-grid">
        @csrf
        <label>Nomor shipment <span class="required">*</span><input name="shipment_no" value="{{ old('shipment_no') }}" required maxlength="80" placeholder="Nomor shipment unik"></label>
        <label>Referensi order / dokumen<input name="reference_no" value="{{ old('reference_no') }}" maxlength="255" placeholder="Nomor referensi"></label>
        <label>Truck / container<input name="truck_or_container" value="{{ old('truck_or_container') }}" maxlength="255" placeholder="Nomor truck atau container"></label>
        <label class="span-2">Barcode karton <span class="required">*</span><textarea name="barcodes" rows="4" required placeholder="DEMO-CTN-0001&#10;DEMO-CTN-0002">{{ old('barcodes') }}</textarea></label>
        <div class="form-actions span-2"><button class="button primary" type="submit">Simpan draft shipment</button></div>
    </form>
</section>

<section class="panel table-panel">
    <div class="panel-heading"><div><h2>Daftar shipment</h2><p>Semua persiapan dan konfirmasi pengiriman.</p></div></div>
    <div class="shipment-list">
        @forelse($shipments as $shipment)
            <article class="shipment-card">
                <div class="shipment-header">
                    <div><span class="status-pill {{ $shipment->status === 'dispatched' ? 'pill-green' : 'pill-amber' }}">{{ $shipment->status === 'dispatched' ? 'Terkirim' : 'Persiapan' }}</span><h3>{{ $shipment->shipment_no }}</h3><p>{{ $shipment->reference_no ?? 'Tanpa referensi' }} · {{ $shipment->truck_or_container ?? 'Truck/container belum dicatat' }}</p></div>
                    <div class="shipment-meta"><strong>{{ $shipment->cartons->count() }} karton</strong><small>Dibuat {{ $shipment->created_at->format('d/m/Y H:i') }} · {{ $shipment->creator->name }}</small>@if($shipment->dispatched_at)<small>Dikonfirmasi {{ $shipment->dispatched_at->format('d/m/Y H:i') }} · {{ $shipment->confirmer?->name }}</small>@endif</div>
                </div>
                <div class="shipment-cartons">@foreach($shipment->cartons as $carton)<a href="{{ route('tracking.index', ['barcode' => $carton->barcode_value]) }}"><strong>{{ $carton->barcode_value }}</strong><span>{{ $carton->currentStage?->name ?? 'Belum ada status' }}</span></a>@endforeach</div>
                @if($shipment->status === 'prepared')
                    <form method="post" action="{{ route('shipments.dispatch', $shipment) }}" class="dispatch-form" onsubmit="return confirm('Konfirmasi shipment ini dan tandai semua karton sebagai Dikirim? Tindakan ini tercatat sebagai riwayat.');">
                        @csrf<button class="button primary" type="submit">Konfirmasi karton keluar →</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="empty-state">Belum ada shipment. Buat draft di atas untuk memulai.</div>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $shipments->links() }}</div>
</section>
@endsection
