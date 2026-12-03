@extends('layouts.app')

@section('title', 'Data Karton')
@section('section', 'Data Karton')

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">MASTER DATA</p><h1>Data Karton</h1><p class="muted">Daftarkan barcode terverifikasi dan cari karton berdasarkan identitas atau order.</p></div>
    <a class="button primary" href="#register-carton">＋ Daftarkan karton</a>
</div>

<section class="panel form-panel" id="register-carton">
    <div class="panel-heading"><div><h2>Daftarkan barcode karton</h2><p>Gunakan barcode unik dari label existing; jangan membuat barcode dari ringkasan stok Excel.</p></div><span class="tag">INPUT MANUAL</span></div>
    <form method="post" action="{{ route('cartons.store') }}" class="form-grid">
        @csrf
        <label class="span-2">Barcode karton <span class="required">*</span><input name="barcode_value" value="{{ old('barcode_value') }}" maxlength="120" required autofocus autocomplete="off" placeholder="Scan atau ketik barcode unik"></label>
        <label>Tahap awal <span class="required">*</span><select name="stage_id" required><option value="">Pilih tahap</option>@foreach($stages as $stage)<option value="{{ $stage->id }}" @selected(old('stage_id') == $stage->id)>{{ $stage->name }}</option>@endforeach</select></label>
        <label>Order / PO<input name="order_no" value="{{ old('order_no') }}" placeholder="Nomor order"></label>
        <label>Buyer<input name="buyer" value="{{ old('buyer') }}" placeholder="Nama buyer"></label>
        <label>Manufacturing order<input name="manufacturing_order" value="{{ old('manufacturing_order') }}" placeholder="Nomor MO"></label>
        <label>Kode produk / style<input name="product_code" value="{{ old('product_code') }}" placeholder="Kode produk"></label>
        <label>Style<input name="style_code" value="{{ old('style_code') }}" placeholder="Kode style"></label>
        <label>Warna / batch<input name="color_batch" value="{{ old('color_batch') }}" placeholder="Warna atau batch"></label>
        <label>Nomor PO<input name="po_no" value="{{ old('po_no') }}" placeholder="Nomor PO"></label>
        <label>Lokasi tercatat<input name="current_location" value="{{ old('current_location') }}" placeholder="Contoh: Zone A / bin"></label>
        <label>Jumlah karton<input type="number" name="carton_qty" value="{{ old('carton_qty', 1) }}" min="1" required></label>
        <label>Jumlah pcs (opsional)<input type="number" name="piece_qty" value="{{ old('piece_qty') }}" min="0"></label>
        <div class="form-actions span-2"><button class="button primary" type="submit">Simpan karton</button></div>
    </form>
</section>

<section class="panel table-panel">
    <div class="panel-heading"><div><h2>Daftar karton</h2><p>{{ number_format($cartons->total()) }} identitas karton tercatat</p></div></div>
    <form method="get" action="{{ route('cartons.index') }}" class="search-bar">
        <span class="search-symbol">⌕</span><input type="search" name="q" value="{{ $search }}" placeholder="Cari barcode, order, PO, atau buyer…" aria-label="Cari karton"><button class="button secondary" type="submit">Cari</button>@if($search)<a class="text-link" href="{{ route('cartons.index') }}">Hapus filter</a>@endif
    </form>
    <div class="table-wrap"><table><thead><tr><th>Barcode</th><th>Order / PO</th><th>Buyer / Style</th><th>Warna</th><th>Tahap terakhir</th><th>Lokasi terakhir</th><th>Waktu daftar</th></tr></thead><tbody>
    @forelse($cartons as $carton)
        <tr><td><a class="barcode-link" href="{{ route('tracking.index', ['barcode' => $carton->barcode_value]) }}">{{ $carton->barcode_value }}</a><small>{{ $carton->source_type === 'demo' ? 'DATA DEMO' : 'BARCODE TERCATAT' }}</small></td><td>{{ $carton->order_no ?? '—' }}<small>{{ $carton->po_no ?? 'PO —' }}</small></td><td>{{ $carton->buyer ?? '—' }}<small>{{ $carton->style_code ?? '—' }}</small></td><td>{{ $carton->color_batch ?? '—' }}</td><td><span class="status-pill">{{ $carton->currentStage?->name ?? 'Belum ada status' }}</span></td><td>{{ $carton->current_location ?? '—' }}</td><td>{{ $carton->registered_at->format('d/m/Y H:i') }}</td></tr>
    @empty<tr><td colspan="7"><div class="empty-state">Tidak ada karton ditemukan. Pastikan barcode yang didaftarkan sudah terverifikasi.</div></td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination-wrap">{{ $cartons->links() }}</div>
</section>
@endsection
