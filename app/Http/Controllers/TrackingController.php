<?php

namespace App\Http\Controllers;

use App\Models\Carton;
use App\Models\CartonBarcodeAlias;
use App\Models\EligibilityCheck;
use App\Models\InspectionRecord;
use App\Models\ProcessStage;
use App\Models\ShipmentBatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
        }

        if (! Auth::user()->is_active) {
            Auth::logout();

            return back()->withErrors(['email' => 'Akun ini sedang dinonaktifkan.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function dashboard(): View
    {
        return view('dashboard', [
            'checkCount' => EligibilityCheck::count(),
            'eligibleCount' => EligibilityCheck::where('result', 'eligible')->count(),
            'ineligibleCount' => EligibilityCheck::where('result', 'ineligible')->count(),
            'unknownBarcodeCount' => EligibilityCheck::whereNull('carton_id')->count(),
            'recentChecks' => EligibilityCheck::with(['carton', 'stage', 'user'])->latest('checked_at')->limit(12)->get(),
        ]);
    }

    public function cartons(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $cartons = Carton::with('currentStage')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('barcode_value', 'like', "%{$search}%")
                        ->orWhere('order_no', 'like', "%{$search}%")
                        ->orWhere('po_no', 'like', "%{$search}%")
                        ->orWhere('buyer', 'like', "%{$search}%");
                });
            })
            ->latest('registered_at')
            ->paginate(12)
            ->withQueryString();

        return view('cartons.index', [
            'cartons' => $cartons,
            'stages' => ProcessStage::where('is_active', true)->where('code', '!=', 'SHIPPED')->orderBy('sequence_no')->get(),
            'search' => $search,
        ]);
    }

    public function storeCarton(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'barcode_value' => ['required', 'string', 'max:120', 'unique:cartons,barcode_value'],
            'product_code' => ['nullable', 'string', 'max:255'],
            'order_no' => ['nullable', 'string', 'max:255'],
            'buyer' => ['nullable', 'string', 'max:255'],
            'manufacturing_order' => ['nullable', 'string', 'max:255'],
            'style_code' => ['nullable', 'string', 'max:255'],
            'color_batch' => ['nullable', 'string', 'max:255'],
            'po_no' => ['nullable', 'string', 'max:255'],
            'current_location' => ['nullable', 'string', 'max:255'],
            'carton_qty' => ['required', 'integer', 'min:1', 'max:65535'],
            'piece_qty' => ['nullable', 'integer', 'min:0'],
            'stage_id' => ['required', 'exists:process_stages,id'],
        ]);

        $stage = ProcessStage::where('is_active', true)->findOrFail($data['stage_id']);
        abort_if($stage->code === 'SHIPPED', 422, 'Status Dikirim hanya dapat dicatat melalui konfirmasi shipment.');
        unset($data['stage_id']);

        DB::transaction(function () use ($data, $stage, $request) {
            $carton = Carton::create([
                ...$data,
                'source_type' => 'manual',
                'current_stage_id' => $stage->id,
                'registered_at' => now(),
            ]);

            $carton->events()->create([
                'stage_id' => $stage->id,
                'user_id' => $request->user()->id,
                'event_type' => 'registration',
                'event_status' => 'recorded',
                'event_time' => now(),
                'notes' => 'Karton didaftarkan pada sistem tracking.',
            ]);
        });

        return redirect()->route('cartons.index')->with('success', 'Karton dan status awal berhasil didaftarkan.');
    }

    public function tracking(Request $request): View
    {
        $barcode = trim((string) $request->query('barcode', ''));
        $cartonMatches = $barcode === '' ? new EloquentCollection : $this->findCartonsByScannedBarcode($barcode);
        $ambiguousBarcode = $cartonMatches->count() > 1;
        $carton = $ambiguousBarcode ? null : $cartonMatches->first();
        $history = collect();

        if ($carton) {
            $carton->load(['currentStage', 'events.stage', 'events.user', 'events.shipmentBatch', 'eligibilityChecks.user', 'eligibilityChecks.stage']);
            $processHistory = $carton->events->map(fn ($event) => [
                'title' => match ($event->event_type) {
                    'registration' => 'Karton didaftarkan',
                    'shipment' => 'Pengiriman dikonfirmasi',
                    default => 'Tahap proses dicatat',
                },
                'type' => $event->event_type === 'shipment' ? 'SHIPMENT' : strtoupper($event->event_type),
                'stage' => $event->stage?->name,
                'result' => null,
                'notes' => $event->notes,
                'time' => $event->event_time,
                'user' => $event->user?->name,
                'shipment' => $event->shipmentBatch?->shipment_no,
            ]);
            $eligibilityHistory = $carton->eligibilityChecks->map(fn ($check) => [
                'title' => $check->result === 'eligible' ? 'Layak lanjut' : 'Tidak layak',
                'type' => 'HASIL VALIDASI',
                'stage' => $check->stage?->name,
                'result' => $check->result,
                'notes' => $check->notes,
                'time' => $check->checked_at,
                'user' => $check->user?->name,
                'shipment' => null,
            ]);
            $history = $processHistory->concat($eligibilityHistory)->sortByDesc('time')->values();
        }

        return view('tracking.index', [
            'barcode' => $barcode,
            'carton' => $carton,
            'ambiguousBarcode' => $ambiguousBarcode,
            'stages' => ProcessStage::where('is_active', true)->where('code', '!=', 'SHIPPED')->orderBy('sequence_no')->get(),
            'history' => $history,
        ]);
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'barcode_value' => ['required', 'string', 'max:120'],
            'result' => ['required', Rule::in(['eligible', 'ineligible'])],
            'stage_id' => ['required', 'exists:process_stages,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $stage = ProcessStage::where('is_active', true)->find($data['stage_id']);
        if (! $stage || $stage->code === 'SHIPPED') {
            return back()->withErrors(['stage_id' => 'Pilih tahap proses aktif selain Dikirim.'])->withInput();
        }

        $cartonMatches = $this->findCartonsByScannedBarcode($data['barcode_value']);
        if ($cartonMatches->count() > 1) {
            return back()->withErrors(['barcode_value' => 'Barcode cocok dengan beberapa karton. Gunakan barcode karton unik untuk mencatat hasil.'])->withInput();
        }

        $carton = $cartonMatches->first();
        if (! $carton && $data['result'] !== 'ineligible') {
            return back()->withErrors(['result' => 'Barcode yang belum terdaftar tidak dapat dinyatakan layak.'])->withInput();
        }
        if ($carton?->currentStage()->where('code', 'SHIPPED')->exists()) {
            return back()->withErrors(['barcode_value' => 'Karton yang sudah dikonfirmasi terkirim tidak dapat dipindai kembali.'])->withInput();
        }

        EligibilityCheck::create([
            'carton_id' => $carton?->id,
            'stage_id' => $stage->id,
            'barcode_value' => $data['barcode_value'],
            'result' => $data['result'],
            'user_id' => $request->user()->id,
            'checked_at' => now(),
            'notes' => $data['notes'] ?? ($carton ? null : 'Barcode belum terdaftar.'),
        ]);

        $trackingParameters = ['barcode' => $data['barcode_value']];
        if ($request->boolean('mobile')) {
            $trackingParameters['mobile'] = 1;
        }

        return redirect()->route('tracking.index', $trackingParameters)
            ->with('success', $data['result'] === 'eligible'
                ? 'Hasil pemeriksaan: layak lanjut. Hasil tersimpan untuk monitoring.'
                : 'Hasil pemeriksaan: tidak layak. Hasil tersimpan untuk monitoring.');
    }

    public function inspections(): View
    {
        return view('inspections.index', [
            'inspections' => InspectionRecord::with(['sampleCarton', 'inspector'])->latest('inspection_time')->paginate(12),
        ]);
    }

    public function storeInspection(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'batch_ref' => ['required', 'string', 'max:255'],
            'sample_barcode' => ['nullable', 'string', 'max:120'],
            'inspection_time' => ['nullable', 'date'],
            'result' => ['required', Rule::in(['passed', 'failed', 'hold'])],
            'sample_quantity' => ['required', 'integer', 'min:1', 'max:65535'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $sampleCarton = null;
        if (! empty($data['sample_barcode'])) {
            $sampleCarton = Carton::where('barcode_value', $data['sample_barcode'])->first();
            if (! $sampleCarton) {
                return back()->withErrors(['sample_barcode' => 'Barcode sampel belum terdaftar.'])->withInput();
            }
        }

        InspectionRecord::create([
            'batch_ref' => $data['batch_ref'],
            'sample_carton_id' => $sampleCarton?->id,
            'inspector_id' => $request->user()->id,
            'inspection_time' => $data['inspection_time'] ?? now(),
            'result' => $data['result'],
            'sample_quantity' => $data['sample_quantity'],
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('inspections.index')->with('success', 'Hasil final inspection sampel berhasil disimpan.');
    }

    public function shipments(): View
    {
        return view('shipments.index', [
            'shipments' => ShipmentBatch::with(['cartons.currentStage', 'creator', 'confirmer'])->latest()->paginate(12),
        ]);
    }

    public function storeShipment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shipment_no' => ['required', 'string', 'max:80', 'unique:shipment_batches,shipment_no'],
            'reference_no' => ['nullable', 'string', 'max:255'],
            'truck_or_container' => ['nullable', 'string', 'max:255'],
            'barcodes' => ['required', 'string', 'max:10000'],
        ]);

        $barcodes = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $data['barcodes'])))));
        if (count($barcodes) === 0) {
            return back()->withErrors(['barcodes' => 'Masukkan setidaknya satu barcode karton.'])->withInput();
        }

        $cartons = Carton::whereIn('barcode_value', $barcodes)->get();
        if ($cartons->count() !== count($barcodes)) {
            $found = $cartons->pluck('barcode_value')->all();
            $missing = array_values(array_diff($barcodes, $found));

            return back()->withErrors(['barcodes' => 'Barcode belum terdaftar: '.implode(', ', $missing)])->withInput();
        }

        $reservedBarcodes = Carton::whereIn('barcode_value', $barcodes)
            ->whereHas('shipments')
            ->pluck('barcode_value');
        if ($reservedBarcodes->isNotEmpty()) {
            return back()->withErrors(['barcodes' => 'Karton sudah dimasukkan ke shipment lain: '.$reservedBarcodes->implode(', ')])->withInput();
        }

        $alreadyShipped = $cartons->filter(fn (Carton $carton) => $carton->currentStage?->code === 'SHIPPED');
        if ($alreadyShipped->isNotEmpty()) {
            return back()->withErrors(['barcodes' => 'Karton sudah dikonfirmasi terkirim: '.$alreadyShipped->pluck('barcode_value')->implode(', ')])->withInput();
        }

        DB::transaction(function () use ($data, $cartons, $request) {
            $lockedCartons = Carton::whereIn('id', $cartons->modelKeys())->lockForUpdate()->get();
            $reserved = $lockedCartons->filter(fn (Carton $carton) => $carton->shipments()->exists());
            if ($reserved->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'barcodes' => 'Karton sudah dimasukkan ke shipment lain: '.$reserved->pluck('barcode_value')->implode(', '),
                ]);
            }

            $shipment = ShipmentBatch::create([
                'shipment_no' => $data['shipment_no'],
                'reference_no' => $data['reference_no'] ?? null,
                'truck_or_container' => $data['truck_or_container'] ?? null,
                'status' => 'prepared',
                'created_by' => $request->user()->id,
            ]);
            $shipment->cartons()->attach($lockedCartons->modelKeys());
        });

        return redirect()->route('shipments.index')->with('success', 'Shipment disiapkan. Periksa kembali daftar karton sebelum konfirmasi keluar.');
    }

    public function dispatchShipment(Request $request, ShipmentBatch $shipment): RedirectResponse
    {
        if ($shipment->status !== 'prepared') {
            return back()->withErrors(['shipment' => 'Shipment ini sudah diproses dan tidak dapat dikonfirmasi ulang.']);
        }

        $stage = ProcessStage::where('code', 'SHIPPED')->where('is_active', true)->first();
        if (! $stage) {
            return back()->withErrors(['shipment' => 'Tahap Dikirim belum tersedia. Jalankan seeder tahapan proses terlebih dahulu.']);
        }

        DB::transaction(function () use ($shipment, $stage, $request) {
            $lockedShipment = ShipmentBatch::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            if ($lockedShipment->status !== 'prepared') {
                throw ValidationException::withMessages(['shipment' => 'Shipment sudah tidak dalam status persiapan.']);
            }

            $cartons = $lockedShipment->cartons()->with('currentStage')->lockForUpdate()->get();
            if ($cartons->isEmpty()) {
                throw ValidationException::withMessages(['shipment' => 'Shipment tidak memiliki karton.']);
            }

            foreach ($cartons as $carton) {
                if ($carton->currentStage?->code === 'SHIPPED') {
                    throw ValidationException::withMessages(['shipment' => "Karton {$carton->barcode_value} sudah tercatat terkirim."]);
                }

                $carton->update(['current_stage_id' => $stage->id]);
                $carton->events()->create([
                    'stage_id' => $stage->id,
                    'user_id' => $request->user()->id,
                    'shipment_batch_id' => $lockedShipment->id,
                    'event_type' => 'shipment',
                    'event_status' => 'recorded',
                    'event_time' => now(),
                    'notes' => 'Karton dikonfirmasi keluar untuk shipment '.$lockedShipment->shipment_no.'.',
                ]);
                $lockedShipment->cartons()->updateExistingPivot($carton->id, ['confirmed_out_at' => now()]);
            }

            $lockedShipment->update([
                'status' => 'dispatched',
                'confirmed_by' => $request->user()->id,
                'dispatched_at' => now(),
            ]);
        });

        return redirect()->route('shipments.index')->with('success', 'Shipment dan status terkirim semua karton berhasil dikonfirmasi.');
    }

    private function findCartonsByScannedBarcode(string $barcode): EloquentCollection
    {
        $cartons = Carton::where('barcode_value', $barcode)->get();
        if ($cartons->isNotEmpty()) {
            return $cartons;
        }

        $cartonIds = CartonBarcodeAlias::where('barcode_value', $barcode)
            ->distinct()
            ->pluck('carton_id');

        return Carton::whereIn('id', $cartonIds)->get();
    }
}
