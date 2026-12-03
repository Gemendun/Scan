<?php

namespace Tests\Feature;

use App\Models\Carton;
use App\Models\CartonBarcodeAlias;
use App\Models\ProcessStage;
use App\Models\ShipmentBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CartonTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private ProcessStage $startStage;

    private ProcessStage $finishStage;

    private ProcessStage $shippedStage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['is_active' => true]);
        $this->startStage = ProcessStage::create([
            'code' => 'TRACKING_START',
            'name' => 'Awal tracking',
            'sequence_no' => 1,
            'is_active' => true,
        ]);
        $this->finishStage = ProcessStage::create([
            'code' => 'FINISH_GOOD',
            'name' => 'Finish Good',
            'sequence_no' => 2,
            'is_active' => true,
        ]);
        $this->shippedStage = ProcessStage::create([
            'code' => 'SHIPPED',
            'name' => 'Dikirim',
            'sequence_no' => 3,
            'is_active' => true,
        ]);
    }

    public function test_active_operator_can_sign_in(): void
    {
        $user = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => Hash::make('Secret123!'),
            'is_active' => true,
        ]);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'operator@example.test',
            'password' => 'Secret123!',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_operator_cannot_sign_in(): void
    {
        User::factory()->create([
            'email' => 'inactive@example.test',
            'password' => Hash::make('Secret123!'),
            'is_active' => false,
        ]);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'inactive@example.test',
            'password' => 'Secret123!',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registering_a_carton_creates_its_initial_history(): void
    {
        $this->actingAs($this->operator)
            ->post(route('cartons.store'), [
                'barcode_value' => 'CARTON-001',
                'stage_id' => $this->startStage->id,
                'carton_qty' => 1,
                'order_no' => 'ORDER-01',
            ])
            ->assertRedirect(route('cartons.index'));

        $this->assertDatabaseHas('cartons', [
            'barcode_value' => 'CARTON-001',
            'current_stage_id' => $this->startStage->id,
        ]);
        $this->assertDatabaseHas('carton_events', [
            'stage_id' => $this->startStage->id,
            'event_type' => 'registration',
        ]);
    }

    public function test_duplicate_barcode_cannot_be_registered_twice(): void
    {
        $this->makeCarton('DUPLICATE-001', $this->startStage);

        $this->actingAs($this->operator)
            ->from(route('cartons.index'))
            ->post(route('cartons.store'), [
                'barcode_value' => 'DUPLICATE-001',
                'stage_id' => $this->startStage->id,
                'carton_qty' => 1,
            ])
            ->assertRedirect(route('cartons.index'))
            ->assertSessionHasErrors('barcode_value');

        $this->assertDatabaseCount('cartons', 1);
    }

    public function test_eligibility_scan_is_recorded_without_advancing_the_process_stage(): void
    {
        $carton = $this->makeCarton('CARTON-002', $this->startStage);

        $this->actingAs($this->operator)
            ->post(route('tracking.store'), [
                'barcode_value' => $carton->barcode_value,
                'result' => 'eligible',
                'stage_id' => $this->finishStage->id,
                'notes' => 'Lolos validasi batch.',
            ])
            ->assertRedirect(route('tracking.index', ['barcode' => $carton->barcode_value]));

        $this->assertDatabaseHas('cartons', [
            'id' => $carton->id,
            'current_stage_id' => $this->startStage->id,
        ]);
        $this->assertDatabaseCount('carton_events', 1);
        $this->assertDatabaseHas('eligibility_checks', [
            'carton_id' => $carton->id,
            'barcode_value' => $carton->barcode_value,
            'stage_id' => $this->finishStage->id,
            'result' => 'eligible',
            'notes' => 'Lolos validasi batch.',
        ]);
    }

    public function test_unknown_barcode_is_recorded_as_ineligible_for_monitoring(): void
    {
        $this->actingAs($this->operator)
            ->post(route('tracking.store'), [
                'barcode_value' => 'UNKNOWN-001',
                'result' => 'ineligible',
                'stage_id' => $this->startStage->id,
            ])
            ->assertRedirect(route('tracking.index', ['barcode' => 'UNKNOWN-001']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('carton_events', 0);
        $this->assertDatabaseHas('eligibility_checks', [
            'carton_id' => null,
            'barcode_value' => 'UNKNOWN-001',
            'stage_id' => $this->startStage->id,
            'result' => 'ineligible',
            'notes' => 'Barcode belum terdaftar.',
        ]);
    }

    public function test_unknown_barcode_cannot_be_recorded_as_eligible(): void
    {
        $this->actingAs($this->operator)
            ->from(route('tracking.index'))
            ->post(route('tracking.store'), [
                'barcode_value' => 'UNKNOWN-002',
                'result' => 'eligible',
                'stage_id' => $this->startStage->id,
            ])
            ->assertRedirect(route('tracking.index'))
            ->assertSessionHasErrors('result');

        $this->assertDatabaseCount('eligibility_checks', 0);
    }

    public function test_upc_alias_resolves_to_its_carton_and_records_the_scanned_code(): void
    {
        $carton = $this->makeCarton('001000000000816865428', $this->startStage);
        CartonBarcodeAlias::create([
            'carton_id' => $carton->id,
            'barcode_value' => '400460386919',
        ]);

        $this->actingAs($this->operator)
            ->get(route('tracking.index', ['barcode' => '400460386919']))
            ->assertOk()
            ->assertSee($carton->barcode_value)
            ->assertSee('Kode terbaca: 400460386919')
            ->assertSee('name="barcode_value" value="400460386919"', false);

        $this->actingAs($this->operator)
            ->post(route('tracking.store'), [
                'barcode_value' => '400460386919',
                'result' => 'eligible',
                'stage_id' => $this->finishStage->id,
            ])
            ->assertRedirect(route('tracking.index', ['barcode' => '400460386919']));

        $this->assertDatabaseHas('eligibility_checks', [
            'carton_id' => $carton->id,
            'barcode_value' => '400460386919',
            'stage_id' => $this->finishStage->id,
            'result' => 'eligible',
        ]);
    }

    public function test_ambiguous_barcode_alias_cannot_be_assigned_to_a_carton(): void
    {
        $firstCarton = $this->makeCarton('AMBIGUOUS-001', $this->startStage);
        $secondCarton = $this->makeCarton('AMBIGUOUS-002', $this->finishStage);
        CartonBarcodeAlias::create([
            'carton_id' => $firstCarton->id,
            'barcode_value' => '0046038691',
        ]);
        CartonBarcodeAlias::create([
            'carton_id' => $secondCarton->id,
            'barcode_value' => '0046038691',
        ]);

        $this->actingAs($this->operator)
            ->get(route('tracking.index', ['barcode' => '0046038691']))
            ->assertOk()
            ->assertSee('cocok dengan lebih dari satu karton')
            ->assertDontSee('Catat tidak layak — barcode tidak terdaftar');

        $this->actingAs($this->operator)
            ->from(route('tracking.index', ['barcode' => '0046038691']))
            ->post(route('tracking.store'), [
                'barcode_value' => '0046038691',
                'result' => 'ineligible',
                'stage_id' => $this->startStage->id,
            ])
            ->assertRedirect(route('tracking.index', ['barcode' => '0046038691']))
            ->assertSessionHasErrors('barcode_value');

        $this->assertDatabaseCount('eligibility_checks', 0);
    }

    public function test_shipped_carton_cannot_be_scanned_for_eligibility_again(): void
    {
        $carton = $this->makeCarton('CARTON-SHIPPED', $this->shippedStage);

        $this->actingAs($this->operator)
            ->from(route('tracking.index'))
            ->post(route('tracking.store'), [
                'barcode_value' => $carton->barcode_value,
                'result' => 'eligible',
                'stage_id' => $this->finishStage->id,
            ])
            ->assertRedirect(route('tracking.index'))
            ->assertSessionHasErrors('barcode_value');

        $this->assertDatabaseCount('eligibility_checks', 0);
    }

    public function test_tracking_screen_explains_manual_eligibility_validation(): void
    {
        $carton = $this->makeCarton('CARTON-ELIGIBILITY', $this->startStage);
        $carton->eligibilityChecks()->create([
            'stage_id' => $this->finishStage->id,
            'barcode_value' => $carton->barcode_value,
            'result' => 'eligible',
            'user_id' => $this->operator->id,
            'checked_at' => now(),
        ]);

        $this->actingAs($this->operator)
            ->get(route('tracking.index', ['barcode' => $carton->barcode_value]))
            ->assertOk()
            ->assertSee('Hasil pemeriksaan')
            ->assertSee('Layak lanjut')
            ->assertSee('Tidak layak')
            ->assertSeeInOrder(['Hasil pemeriksaan', 'Tahap proses', 'Catatan (opsional)'])
            ->assertSee('Pencatatan ini tidak mengubah tahap proses.')
            ->assertSee('Pilih tahap');

        $this->get(route('tracking.index', ['barcode' => $carton->barcode_value]))
            ->assertSee('Riwayat karton')
            ->assertSee('Karton didaftarkan')
            ->assertSee('Layak lanjut')
            ->assertDontSee('Riwayat proses lainnya')
            ->assertDontSee('Riwayat hasil validasi');
    }

    public function test_dashboard_monitors_eligibility_results(): void
    {
        $carton = $this->makeCarton('CARTON-MONITOR', $this->startStage);
        $carton->eligibilityChecks()->create([
            'barcode_value' => $carton->barcode_value,
            'result' => 'eligible',
            'stage_id' => $this->finishStage->id,
            'user_id' => $this->operator->id,
            'checked_at' => now(),
        ]);

        $this->actingAs($this->operator)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Hasil Scan')
            ->assertSee('Layak lanjut')
            ->assertSee($carton->barcode_value);
    }

    public function test_authenticated_operator_can_open_all_main_pages(): void
    {
        $this->actingAs($this->operator);

        $this->get(route('dashboard'))->assertOk()->assertSee('Dashboard');
        $this->get(route('cartons.index'))->assertOk()->assertSee('Data Karton');
        $this->get(route('tracking.index'))->assertOk()->assertSee('Scan & Tracking');
        $this->get(route('inspections.index'))->assertOk()->assertSee('Final Inspection');
        $this->get(route('shipments.index'))->assertOk()->assertSee('Pengiriman');
    }

    public function test_mobile_tracking_view_hides_other_navigation(): void
    {
        $this->actingAs($this->operator)
            ->get(route('tracking.index', ['mobile' => 1]))
            ->assertOk()
            ->assertSee('class="mobile-tracking-view"', false)
            ->assertSee('name="mobile" value="1"', false)
            ->assertDontSee('Dashboard')
            ->assertDontSee('Final Inspection')
            ->assertDontSee('Pengiriman');
    }

    public function test_mobile_tracking_update_returns_to_mobile_tracking_view(): void
    {
        $carton = $this->makeCarton('MOBILE-001', $this->startStage);

        $this->actingAs($this->operator)
            ->post(route('tracking.store'), [
                'barcode_value' => $carton->barcode_value,
                'result' => 'ineligible',
                'stage_id' => $this->startStage->id,
                'mobile' => 1,
            ])
            ->assertRedirect(route('tracking.index', [
                'barcode' => $carton->barcode_value,
                'mobile' => 1,
            ]));
    }

    public function test_dispatch_confirms_each_carton_and_keeps_a_shipment_event(): void
    {
        $carton = $this->makeCarton('CARTON-003', $this->finishStage);
        $shipment = ShipmentBatch::create([
            'shipment_no' => 'SHIP-001',
            'status' => 'prepared',
            'created_by' => $this->operator->id,
        ]);
        $shipment->cartons()->attach($carton->id);

        $this->actingAs($this->operator)
            ->post(route('shipments.dispatch', $shipment))
            ->assertRedirect(route('shipments.index'));

        $this->assertDatabaseHas('shipment_batches', [
            'id' => $shipment->id,
            'status' => 'dispatched',
            'confirmed_by' => $this->operator->id,
        ]);
        $this->assertDatabaseHas('cartons', [
            'id' => $carton->id,
            'current_stage_id' => $this->shippedStage->id,
        ]);
        $this->assertDatabaseHas('carton_events', [
            'carton_id' => $carton->id,
            'shipment_batch_id' => $shipment->id,
            'event_type' => 'shipment',
        ]);
    }

    public function test_sample_inspection_is_saved_separately_from_carton_status(): void
    {
        $carton = $this->makeCarton('CARTON-004', $this->finishStage);

        $this->actingAs($this->operator)
            ->post(route('inspections.store'), [
                'batch_ref' => 'ORDER-04',
                'sample_barcode' => $carton->barcode_value,
                'result' => 'passed',
                'sample_quantity' => 2,
                'notes' => 'Sampel sesuai.',
            ])
            ->assertRedirect(route('inspections.index'));

        $this->assertDatabaseHas('inspection_records', [
            'batch_ref' => 'ORDER-04',
            'sample_carton_id' => $carton->id,
            'inspector_id' => $this->operator->id,
            'result' => 'passed',
            'sample_quantity' => 2,
        ]);
        $this->assertSame($this->finishStage->id, $carton->fresh()->current_stage_id);
        $this->assertDatabaseCount('inspection_records', 1);
    }

    private function makeCarton(string $barcode, ProcessStage $stage): Carton
    {
        $carton = Carton::create([
            'barcode_value' => $barcode,
            'carton_qty' => 1,
            'source_type' => 'manual',
            'current_stage_id' => $stage->id,
            'registered_at' => now(),
        ]);

        $carton->events()->create([
            'stage_id' => $stage->id,
            'user_id' => $this->operator->id,
            'event_type' => 'registration',
            'event_status' => 'recorded',
            'event_time' => now(),
        ]);

        return $carton;
    }
}
