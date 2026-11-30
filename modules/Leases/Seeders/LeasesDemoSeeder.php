<?php

namespace Modules\Leases\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Leases\Enums\DisputeStatus;
use Modules\Leases\Enums\LeaseStatus;
use Modules\Leases\Enums\RentFrequency;
use Modules\Leases\Models\Lease;
use Modules\Leases\Models\LeaseDispute;
use Modules\Leases\Models\LeaseRentPayment;

/**
 * Sample premises leases for Al-Ihsan, Kano Capital and Daura — one expiring
 * soon, one in dispute with the legal panel, and paid rent history.
 */
class LeasesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $bashir = User::query()->where('phone', '+2348000000004')->first();
        $nasiru = User::query()->where('phone', '+2348000000014')->first();
        $lawyer = User::query()->where('phone', '+2348000000008')->first();
        $lawyer2 = User::query()->where('phone', '+2348000000020')->first();

        $alIhsan = School::withoutGlobalScopes()->where('name', 'Al-Ihsan Model Academy')->first();
        $kanoCapital = School::withoutGlobalScopes()->where('name', 'Kano Capital International School')->first();
        $daura = School::withoutGlobalScopes()->where('name', 'Daura Model International School')->first();
        $tarauni = School::withoutGlobalScopes()->where('name', 'Tarauni Heritage Academy')->first();

        if (! $alIhsan) {
            return;
        }

        $leases = [
            [
                'school' => $alIhsan,
                'landlord_name' => 'Alhaji Ibrahim Dantata',
                'landlord_phone' => '+2348039001001',
                'property_address' => '12 Zaria Road, Gyadi-Gyadi, Kano',
                'start_date' => now()->subYears(2)->startOfMonth(),
                'end_date' => now()->addDays(55),
                'rent_kobo' => 2_500_000_00,
                'rent_frequency' => RentFrequency::Yearly,
                'status' => LeaseStatus::Active,
                'notes' => 'Main campus. Renewal talks started; landlord proposing 15% increase.',
                'opened_by' => $bashir,
                'payments' => [
                    [2_500_000_00, '-24 months', 'transfer', '2024 rent'],
                    [2_500_000_00, '-12 months', 'transfer', '2025 rent'],
                ],
            ],
            [
                'school' => $alIhsan,
                'landlord_name' => 'Hajiya Amina Bello',
                'landlord_phone' => '+2348039001002',
                'property_address' => 'Annex block, off Zaria Road, Gyadi-Gyadi',
                'start_date' => now()->subYear()->startOfMonth(),
                'end_date' => now()->addMonths(11),
                'rent_kobo' => 350_000_00,
                'rent_frequency' => RentFrequency::Termly,
                'status' => LeaseStatus::Active,
                'notes' => 'Nursery annex rented separately.',
                'opened_by' => $bashir,
                'payments' => [
                    [350_000_00, '-10 months', 'cash', 'First term'],
                    [350_000_00, '-6 months', 'transfer', 'Second term'],
                    [350_000_00, '-2 months', 'transfer', 'Third term'],
                ],
            ],
        ];

        if ($kanoCapital) {
            $leases[] = [
                'school' => $kanoCapital,
                'landlord_name' => 'Kano Properties Ltd',
                'landlord_phone' => '+2348039002002',
                'property_address' => 'Plot 4, Maiduguri Road, Tarauni, Kano',
                'start_date' => now()->subYears(5)->startOfMonth(),
                'end_date' => now()->addMonths(7),
                'rent_kobo' => 4_800_000_00,
                'rent_frequency' => RentFrequency::Yearly,
                'status' => LeaseStatus::Active,
                'notes' => null,
                'opened_by' => $bashir,
                'payments' => [
                    [4_800_000_00, '-17 months', 'transfer', '2025 rent'],
                ],
            ];
        }

        if ($daura && $nasiru) {
            $leases[] = [
                'school' => $daura,
                'landlord_name' => 'Alhaji Sani Dankano',
                'landlord_phone' => '+2348067008800',
                'property_address' => "Emir's Palace Road, Daura",
                'start_date' => now()->subYears(3)->startOfMonth(),
                'end_date' => now()->addMonths(14),
                'rent_kobo' => 180_000_00,
                'rent_frequency' => RentFrequency::Monthly,
                'status' => LeaseStatus::Disputed,
                'notes' => 'Landlord locked the borehole after a rent dispute. Chapter notified.',
                'opened_by' => $nasiru,
                'payments' => [
                    [180_000_00, '-3 months', 'cash', null],
                    [180_000_00, '-2 months', 'cash', null],
                ],
                'dispute' => [
                    'summary' => 'Landlord cut water supply after demanding a mid-lease rent increase of 40%. Lease forbids mid-term changes.',
                    'status' => DisputeStatus::Legal,
                    'lawyer' => $lawyer ?? $lawyer2,
                ],
            ];
        }

        if ($tarauni && $bashir) {
            $leases[] = [
                'school' => $tarauni,
                'landlord_name' => 'Mallam Yusuf Gaya',
                'landlord_phone' => '+2348094003303',
                'property_address' => '7 Hadejia Road, Unguwa Uku, Tarauni',
                'start_date' => now()->subYears(4)->startOfMonth(),
                'end_date' => now()->subMonths(2),
                'rent_kobo' => 1_800_000_00,
                'rent_frequency' => RentFrequency::Yearly,
                'status' => LeaseStatus::Expired,
                'notes' => 'Holding over month-to-month while new lease is drafted.',
                'opened_by' => User::query()->where('phone', '+2348000000016')->first() ?? $bashir,
                'payments' => [
                    [1_800_000_00, '-14 months', 'transfer', 'Last annual rent'],
                ],
                'dispute' => [
                    'summary' => 'Negotiated a phased 15% yearly increase over three years; awaiting signed addendum.',
                    'status' => DisputeStatus::ChapterHelp,
                    'lawyer' => null,
                ],
            ];
        }

        foreach ($leases as $row) {
            $lease = Lease::withoutGlobalScopes()->firstOrCreate(
                [
                    'school_id' => $row['school']->id,
                    'property_address' => $row['property_address'],
                ],
                [
                    'landlord_name' => $row['landlord_name'],
                    'landlord_phone' => $row['landlord_phone'],
                    'start_date' => $row['start_date'],
                    'end_date' => $row['end_date'],
                    'rent_kobo' => $row['rent_kobo'],
                    'rent_frequency' => $row['rent_frequency'],
                    'status' => $row['status'],
                    'notes' => $row['notes'],
                ],
            );

            if ($lease->wasRecentlyCreated) {
                foreach ($row['payments'] as [$amount, $when, $method, $notes]) {
                    LeaseRentPayment::query()->create([
                        'lease_id' => $lease->id,
                        'amount_kobo' => $amount,
                        'paid_at' => now()->modify($when),
                        'method' => $method,
                        'recorded_by' => $row['opened_by']?->id,
                        'notes' => $notes,
                    ]);
                }
            }

            if (! empty($row['dispute']) && ! $lease->disputes()->exists()) {
                $dispute = $row['dispute'];
                LeaseDispute::query()->create([
                    'lease_id' => $lease->id,
                    'school_id' => $row['school']->id,
                    'opened_by' => $row['opened_by']?->id,
                    'summary' => $dispute['summary'],
                    'status' => $dispute['status'],
                    'assigned_lawyer_id' => $dispute['lawyer']?->id,
                    'resolved_at' => null,
                ]);
            }
        }
    }
}
