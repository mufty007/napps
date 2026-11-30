<?php

namespace Modules\Fees\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Fees\Enums\FeePaymentMethod;
use Modules\Fees\Enums\InvoiceStatus;
use Modules\Fees\Enums\ReminderKind;
use Modules\Fees\Models\FeeInvoice;
use Modules\Fees\Models\FeePayment;
use Modules\Fees\Models\FeeReminder;
use Modules\Fees\Models\FeeStructure;

/**
 * Local-only sample fees for Al-Ihsan Model Academy: two fee structures and
 * a spread of invoices that fills every ageing bucket, a part payment, an
 * invoice already escalated to a claim, and two children of the demo parent
 * (Aisha Garba) so the parent portal has something to show.
 */
class FeesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::withoutGlobalScopes()->where('name', 'Al-Ihsan Model Academy')->first();

        if (! $school) {
            return;
        }

        $parent = User::query()->where('phone', '+2348000000007')->first();
        $bursar = User::query()->where('phone', '+2348000000005')->first();

        $primary = $this->structure($school, 'Primary 1–3', 'First term', [
            ['Tuition', 120_000_00],
            ['Textbooks', 25_000_00],
            ['Uniform', 18_000_00],
            ['ICT and library', 7_000_00],
        ]);

        $nursery = $this->structure($school, 'Nursery', 'First term', [
            ['Tuition', 90_000_00],
            ['Activity and snacks', 10_000_00],
        ]);

        // [ref, student, structure, guardian name, guardian phone, guardian user, due offset (days), paid kobo, status override]
        $rows = [
            ['FEE-DEMO-001', 'Amina Garba', $primary, 'Aisha Garba', '+2348000000007', $parent, 10, 0, null],
            ['FEE-DEMO-002', 'Yusuf Garba', $nursery, 'Aisha Garba', '+2348000000007', $parent, -30, 100_000_00, null],
            ['FEE-DEMO-003', 'Zainab Musa', $primary, 'Mal. Musa Danjuma', '+2348057654321', null, 5, 0, null],
            ['FEE-DEMO-004', 'Ibrahim Danladi', $primary, 'Mrs. Hauwa Danladi', '+2348031230004', null, -12, 0, null],
            ['FEE-DEMO-005', 'Maryam Sule', $primary, 'Alhaji Sule Kabir', '+2348031230005', null, -40, 60_000_00, null],
            ['FEE-DEMO-006', 'Hassan Abubakar', $primary, 'Mrs. Rakiya Abubakar', '+2348031230006', null, -75, 0, null],
            ['FEE-DEMO-007', 'Fatima Okoro', $primary, 'Mr. Emeka Okoro', '+2348031230007', null, -120, 40_000_00, null],
            ['FEE-DEMO-008', 'Khadija Bello', $nursery, 'Hajiya Bello', '+2348031230008', null, -20, 100_000_00, null],
            ['FEE-DEMO-009', 'Musa Yakubu', $nursery, 'Mal. Yakubu Isa', '+2348031230009', null, 14, 0, InvoiceStatus::Draft],
        ];

        foreach ($rows as [$reference, $student, $structure, $guardianName, $phone, $guardian, $offset, $paid, $override]) {
            $total = (int) $structure->items->sum('amount_kobo');
            $due = today()->addDays($offset);

            $invoice = FeeInvoice::withoutGlobalScopes()->firstOrCreate(['reference' => $reference], [
                'school_id' => $school->getKey(),
                'student_name' => $student,
                'guardian_user_id' => $guardian?->getKey(),
                'guardian_name' => $guardianName,
                'guardian_phone' => $phone,
                'fee_structure_id' => $structure->getKey(),
                'lines' => $structure->items->map(fn ($i) => ['name' => $i->name, 'amount_kobo' => $i->amount_kobo])->values()->all(),
                'total_kobo' => $total,
                'paid_kobo' => $paid,
                'due_date' => $due,
                'status' => $override ?? $this->statusFor($total, $paid, $offset),
                'issued_at' => $override === InvoiceStatus::Draft ? null : now()->subDays(max(1, 30 - $offset)),
            ]);

            if ($invoice->wasRecentlyCreated) {
                $this->payAndRemind($invoice, $paid, $offset, $bursar);
            }
        }

        // An invoice 102 days overdue that the school has already escalated (see ClaimsDemoSeeder).
        $escalated = FeeInvoice::withoutGlobalScopes()->firstOrCreate(['reference' => 'FEE-DEMO-010'], [
            'school_id' => $school->getKey(),
            'student_name' => 'Daniel Okonkwo',
            'guardian_name' => 'Mrs. Grace Okonkwo',
            'guardian_phone' => '+2348024119002',
            'lines' => [['name' => 'Tuition and levies, second child', 'amount_kobo' => 312_500_00]],
            'total_kobo' => 312_500_00,
            'paid_kobo' => 0,
            'due_date' => today()->subDays(102),
            'status' => InvoiceStatus::Overdue,
            'issued_at' => now()->subDays(140),
            'claim_reference' => 'CLM-KN-2026-002',
            'escalated_at' => now()->subDays(6),
        ]);

        if ($escalated->wasRecentlyCreated) {
            $this->payAndRemind($escalated, 0, -102, $bursar);
        }

        $this->seedSchoolBoard('Kano Capital International School', '+2348000000015', 'KC', [
            ['Tuition', 185_000_00],
            ['Lab and ICT', 22_000_00],
            ['Sports', 8_000_00],
        ], [
            ['Halima Sani', 'Hauwa Dankano', '+2348000000017', '+2348000000017', 8, 215_000_00],
            ['Abdullahi Sule', 'Mallam Abdullahi Sule', '+2348032001001', null, -128, 0],
            ['Blessing Eze', 'Mrs. Ngozi Eze', '+2348091007707', null, -18, 100_000_00],
            ['Mustapha Ibrahim', 'Alhaji Ibrahim Musa', '+2348060404040', null, 20, 0],
            ['Grace Okoro', 'Chinedu Okeke', '+2348000000018', '+2348000000018', -5, 215_000_00],
            ['Sani Bello', 'Mrs. Bello', '+2348038880006', null, -55, 50_000_00],
            ['Aisha Mohammed', 'Mal. Mohammed', '+2348038880007', null, -95, 0],
        ]);

        $this->seedSchoolBoard('Tarauni Heritage Academy', '+2348000000028', 'TH', [
            ['Tuition', 140_000_00],
            ['Books', 20_000_00],
            ['Transport', 15_000_00],
        ], [
            ['Rahama Bello', 'Mal. Bello', '+2348037001001', null, 12, 0],
            ['Ibrahim Shehu', 'Mrs. Shehu', '+2348037001002', null, -22, 80_000_00],
            ['Zainab Audu', 'Alhaji Audu', '+2348037001003', null, -48, 0],
            ['Chisom Eze', 'Mr. Eze', '+2348037001004', null, -8, 175_000_00],
            ['Umar Danladi', 'Hajiya Danladi', '+2348037001005', null, -110, 40_000_00],
            ['Fatima Yusuf', 'Mal. Yusuf', '+2348037001006', null, 25, 0],
        ]);

        $this->seedSchoolBoard('Daura Model International School', '+2348000000014', 'DM', [
            ['Tuition', 110_000_00],
            ['Boarding', 45_000_00],
            ['Uniform', 12_000_00],
        ], [
            ['Sadiq Ahmed', 'Mal. Ahmed', '+2348068001001', null, 6, 0],
            ['Maryam Dankano', 'Hauwa Dankano', '+2348000000017', '+2348000000017', -15, 100_000_00],
            ['Bello Sani', 'Alhaji Sani', '+2348068001003', null, -70, 0],
            ['Amina Lawal', 'Mrs. Lawal', '+2348068001004', null, -35, 80_000_00],
            ['Yusuf Musa', 'Mal. Musa', '+2348068001005', null, 18, 167_000_00],
        ]);

        $this->seedSchoolBoard('Kaduna Hillcrest Schools', '+2348000000024', 'KH', [
            ['Tuition', 200_000_00],
            ['ICT', 25_000_00],
            ['Sports', 10_000_00],
        ], [
            ['Tunde Audu', 'Zuwaira Aliyu', '+2348000000026', '+2348000000026', 4, 235_000_00],
            ['Aisha Yahaya', 'Dr. Musa Yahaya', '+2348000000023', '+2348000000023', -12, 100_000_00],
            ['David Okeke', 'Mrs. Okeke', '+2348077001003', null, -40, 0],
            ['Hauwa Balarabe', 'Mal. Balarabe', '+2348077001004', null, -85, 50_000_00],
            ['Ibrahim Nwosu', 'Ifeanyi Nwosu', '+2348000000025', '+2348000000025', 15, 0],
            ['Sarah Mohammed', 'Mrs. Mohammed', '+2348077001006', null, -3, 235_000_00],
        ]);
    }

    /**
     * @param  list<array{0: string, 1: int}>  $items
     * @param  list<array{0: string, 1: string, 2: string, 3: ?string, 4: int, 5: int}>  $rows
     */
    private function seedSchoolBoard(string $schoolName, string $bursarPhone, string $code, array $items, array $rows): void
    {
        $school = School::withoutGlobalScopes()->where('name', $schoolName)->first();
        $bursar = User::query()->where('phone', $bursarPhone)->first();

        if (! $school) {
            return;
        }

        $structure = $this->structure($school, 'General — first term', 'First term', $items);

        foreach ($rows as $i => [$student, $guardianName, $phone, $guardianPhone, $offset, $paid]) {
            $guardian = $guardianPhone ? User::query()->where('phone', $guardianPhone)->first() : null;
            $total = (int) $structure->items->sum('amount_kobo');
            $reference = sprintf('FEE-DEMO-%s-%03d', $code, $i + 1);

            $invoice = FeeInvoice::withoutGlobalScopes()->firstOrCreate(['reference' => $reference], [
                'school_id' => $school->getKey(),
                'student_name' => $student,
                'guardian_user_id' => $guardian?->getKey(),
                'guardian_name' => $guardianName,
                'guardian_phone' => $phone,
                'fee_structure_id' => $structure->getKey(),
                'lines' => $structure->items->map(fn ($item) => ['name' => $item->name, 'amount_kobo' => $item->amount_kobo])->values()->all(),
                'total_kobo' => $total,
                'paid_kobo' => $paid,
                'due_date' => today()->addDays($offset),
                'status' => $this->statusFor($total, $paid, $offset),
                'issued_at' => now()->subDays(max(1, 30 - $offset)),
            ]);

            if ($invoice->wasRecentlyCreated) {
                $this->payAndRemind($invoice, $paid, $offset, $bursar);
            }
        }
    }

    /**
     * @param  list<array{0: string, 1: int}>  $items
     */
    private function structure(School $school, string $name, string $term, array $items): FeeStructure
    {
        $structure = FeeStructure::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->getKey(), 'name' => $name, 'academic_year' => '2026/2027', 'term' => $term],
            ['active' => true],
        );

        if ($structure->wasRecentlyCreated) {
            foreach ($items as $i => [$itemName, $kobo]) {
                $structure->items()->create(['name' => $itemName, 'amount_kobo' => $kobo, 'sort' => $i]);
            }
        }

        return $structure->load('items');
    }

    private function statusFor(int $total, int $paid, int $offset): InvoiceStatus
    {
        return match (true) {
            $paid >= $total => InvoiceStatus::Paid,
            $offset < 0 => InvoiceStatus::Overdue,
            $paid > 0 => InvoiceStatus::Partial,
            default => InvoiceStatus::Issued,
        };
    }

    private function payAndRemind(FeeInvoice $invoice, int $paid, int $offset, ?User $bursar): void
    {
        if ($paid > 0) {
            FeePayment::query()->create([
                'fee_invoice_id' => $invoice->getKey(),
                'amount_kobo' => $paid,
                'method' => $offset % 2 === 0 ? FeePaymentMethod::Cash : FeePaymentMethod::Transfer,
                'reference' => 'DEMO-'.$invoice->getKey(),
                'recorded_by' => $bursar?->getKey(),
                'paid_at' => now()->subDays(max(1, abs($offset) - 5)),
            ]);
        }

        // Reminders already sent for the days it has been late.
        $late = -$offset;

        foreach ([[ReminderKind::On, 0], [ReminderKind::Week, 7], [ReminderKind::Fortnight, 14], [ReminderKind::Month, 30]] as [$kind, $days]) {
            if ($late >= $days && $invoice->status !== InvoiceStatus::Paid && $invoice->status !== InvoiceStatus::Draft) {
                FeeReminder::query()->create([
                    'fee_invoice_id' => $invoice->getKey(),
                    'channel' => 'sms',
                    'sent_at' => now()->subDays($late - $days),
                    'kind' => $kind,
                ]);
            }
        }
    }
}
