<?php

namespace Database\Seeders;

use App\Models\Carton;
use App\Models\ProcessStage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $stages = [
            ['code' => 'TRACKING_START', 'name' => 'Awal tracking (setelah PAC/PAD)', 'sequence_no' => 1],
            ['code' => 'FINISH_GOOD', 'name' => 'Finish Good', 'sequence_no' => 2],
            ['code' => 'FINAL_INSPECTION', 'name' => 'Final Inspection', 'sequence_no' => 3],
            ['code' => 'READY_TO_SHIP', 'name' => 'Siap Pengiriman', 'sequence_no' => 4],
            ['code' => 'SHIPPED', 'name' => 'Dikirim', 'sequence_no' => 5],
        ];

        foreach ($stages as $stage) {
            ProcessStage::updateOrCreate(['code' => $stage['code']], [...$stage, 'is_active' => true]);
        }

        $operator = User::updateOrCreate(
            ['email' => env('DEMO_USER_EMAIL', 'operator@carton.local')],
            [
                'name' => 'Operator Demo',
                'password' => Hash::make(env('DEMO_USER_PASSWORD', 'Demo12345!')),
                'role' => 'admin',
                'is_active' => true,
            ],
        );

        $startStage = ProcessStage::where('code', 'TRACKING_START')->firstOrFail();
        $finishStage = ProcessStage::where('code', 'FINISH_GOOD')->firstOrFail();

        foreach ([
            [
                'barcode_value' => 'DEMO-CTN-0001',
                'buyer' => 'DEMO BUYER',
                'order_no' => 'DEMO-ORDER-001',
                'style_code' => 'DEMO-STYLE-A',
                'color_batch' => 'BLACK',
                'po_no' => 'DEMO-PO-001',
                'current_location' => 'ZONE A',
                'piece_qty' => null,
                'stage' => $finishStage,
                'notes' => 'Data demonstrasi, bukan data inventaris perusahaan.',
            ],
            [
                'barcode_value' => 'DEMO-CTN-0002',
                'buyer' => 'DEMO BUYER',
                'order_no' => 'DEMO-ORDER-001',
                'style_code' => 'DEMO-STYLE-A',
                'color_batch' => 'WHITE',
                'po_no' => 'DEMO-PO-001',
                'current_location' => 'ZONE B',
                'piece_qty' => null,
                'stage' => $startStage,
                'notes' => 'Data demonstrasi, bukan data inventaris perusahaan.',
            ],
            [
                'barcode_value' => '393591980115866459',
                'buyer' => 'COBODY',
                'order_no' => '87088670',
                'style_code' => '6337425-23',
                'color_batch' => null,
                'po_no' => 'PO102958_0104',
                'current_location' => null,
                'piece_qty' => 8,
                'stage' => $startStage,
                'notes' => 'Contoh label: SSCC-18 (AI 00), booking 87088670, tujuan Dubai 0104, kuantitas 6 pcs ukuran 14C dan 2 pcs ukuran 14D. Status awal hanya data demo; verifikasi hasil scan sebelum dipakai operasional.',
            ],
            [
                'barcode_value' => '001000000000816865428',
                'buyer' => null,
                'order_no' => null,
                'style_code' => '5423',
                'color_batch' => '107',
                'po_no' => '1375435',
                'product_code' => '0046038691',
                'current_location' => null,
                'piece_qty' => 3,
                'barcode_aliases' => ['0046038691', '400460386919'],
                'stage' => $startStage,
                'notes' => 'Data demo dari label BSI pada foto: PO 1375435, style 5423, warna 107, SKU 0046038691, dan qty per carton 3. Identitas barcode perlu diverifikasi sebelum dipakai operasional.',
            ],
        ] as $sample) {
            $carton = Carton::firstOrCreate(
                ['barcode_value' => $sample['barcode_value']],
                [
                    'buyer' => $sample['buyer'],
                    'order_no' => $sample['order_no'],
                    'product_code' => $sample['product_code'] ?? null,
                    'style_code' => $sample['style_code'],
                    'color_batch' => $sample['color_batch'],
                    'po_no' => $sample['po_no'],
                    'current_location' => $sample['current_location'],
                    'carton_qty' => 1,
                    'piece_qty' => $sample['piece_qty'],
                    'source_type' => 'demo',
                    'current_stage_id' => $sample['stage']->id,
                    'registered_at' => now()->subMinutes($sample['stage']->sequence_no * 14),
                ],
            );

            foreach ($sample['barcode_aliases'] ?? [] as $barcodeAlias) {
                $carton->barcodeAliases()->firstOrCreate(['barcode_value' => $barcodeAlias]);
            }

            $carton->events()->firstOrCreate(
                [
                    'stage_id' => $sample['stage']->id,
                    'event_type' => 'registration',
                    'notes' => $sample['notes'],
                ],
                [
                    'user_id' => $operator->id,
                    'event_status' => 'recorded',
                    'event_time' => $carton->registered_at,
                ],
            );
        }
    }
}
