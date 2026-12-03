@extends('layouts.app')

@section('title', 'Final Inspection')
@section('section', 'Final Inspection')

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">QUALITY CONTROL</p><h1>Final Inspection</h1><p class="muted">Catat pemeriksaan akhir berbasis sampel tanpa mengubah status tracking tiap karton.</p></div>
</div>

<section class="panel form-panel">
    <div class="panel-heading"><div><h2>Catat hasil pemeriksaan</h2><p>Gunakan referensi batch/order yang disepakati dan isi barcode sampel jika tersedia.</p></div><span class="tag">SAMPEL</span></div>
    <form method="post" action="{{ route('inspections.store') }}" class="form-grid compact-grid">
        @csrf
        <label>Referensi batch / order <span class="required">*</span><input name="batch_ref" value="{{ old('batch_ref') }}" required maxlength="255" placeholder="Nomor batch atau order"></label>
        <label>Barcode karton sampel (opsional)<input name="sample_barcode" value="{{ old('sample_barcode') }}" maxlength="120" placeholder="Barcode sampel yang diperiksa"></label>
        <label>Hasil pemeriksaan <span class="required">*</span><select name="result" required><option value="">Pilih hasil</option><option value="passed" @selected(old('result') === 'passed')>Lulus</option><option value="failed" @selected(old('result') === 'failed')>Tidak lulus</option><option value="hold" @selected(old('result') === 'hold')>Ditahan / perlu tindak lanjut</option></select></label>
        <label>Jumlah sampel <span class="required">*</span><input type="number" name="sample_quantity" value="{{ old('sample_quantity', 1) }}" min="1" max="65535" required></label>
        <label>Waktu inspeksi<input type="datetime-local" name="inspection_time" value="{{ old('inspection_time') }}"></label>
        <label class="span-2">Catatan<input name="notes" value="{{ old('notes') }}" maxlength="2000" placeholder="Temuan, tindakan, atau catatan pemeriksaan"></label>
        <div class="form-actions span-2"><button class="button primary" type="submit">Simpan pemeriksaan</button></div>
    </form>
</section>

<section class="panel table-panel">
    <div class="panel-heading"><div><h2>Riwayat pemeriksaan</h2><p>Hasil final inspection yang tercatat.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Referensi batch/order</th><th>Barcode sampel</th><th>Jumlah sampel</th><th>Hasil</th><th>Petugas</th><th>Catatan</th></tr></thead><tbody>
    @forelse($inspections as $inspection)
        <tr><td>{{ $inspection->inspection_time->format('d/m/Y H:i') }}</td><td>{{ $inspection->batch_ref }}</td><td>{{ $inspection->sampleCarton?->barcode_value ?? 'Tidak dikaitkan ke satu karton' }}</td><td>{{ $inspection->sample_quantity }}</td><td><span class="status-pill {{ $inspection->result === 'passed' ? 'pill-green' : ($inspection->result === 'failed' ? 'pill-red' : 'pill-amber') }}">{{ ['passed' => 'Lulus', 'failed' => 'Tidak lulus', 'hold' => 'Ditahan'][$inspection->result] }}</span></td><td>{{ $inspection->inspector->name }}</td><td>{{ $inspection->notes ?? '—' }}</td></tr>
    @empty<tr><td colspan="7"><div class="empty-state">Belum ada pemeriksaan sampel yang dicatat.</div></td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination-wrap">{{ $inspections->links() }}</div>
</section>
@endsection
