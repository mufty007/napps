<?php

namespace Modules\Records\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Records\Enums\StudentStatus;
use Modules\Records\Enums\TransferStatus;
use Modules\Records\Models\StaffMember;
use Modules\Records\Models\Student;
use Modules\Records\Models\TransferRequest;

/**
 * Local sample registers for Al-Ihsan and Kano Capital: pupils (including the
 * demo parent's children), staff, one cleared transfer and one pending block.
 */
class RecordsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $alIhsan = School::withoutGlobalScopes()->where('name', 'Al-Ihsan Model Academy')->first();
        $kanoCapital = School::withoutGlobalScopes()->where('name', 'Kano Capital International School')->first();
        $tarauni = School::withoutGlobalScopes()->where('name', 'Tarauni Heritage Academy')->first();

        if (! $alIhsan) {
            return;
        }

        $parent = User::query()->where('phone', '+2348000000007')->first();
        $parent2 = User::query()->where('phone', '+2348000000017')->first();
        $parent3 = User::query()->where('phone', '+2348000000018')->first();
        $bashir = User::query()->where('phone', '+2348000000004')->first();
        $tijjani = User::query()->where('phone', '+2348000000016')->first();
        $staffUser = User::query()->where('phone', '+2348000000006')->first();

        $students = [
            [$alIhsan, 'ALI-2024-014', 'Amina', 'Garba', 'Primary 2', $parent, 'Aisha Garba', '+2348000000007', StudentStatus::Active, 0, true],
            [$alIhsan, 'ALI-2024-015', 'Yusuf', 'Garba', 'Nursery 2', $parent, 'Aisha Garba', '+2348000000007', StudentStatus::Active, 0, true],
            [$alIhsan, 'ALI-2023-088', 'Zainab', 'Musa', 'Primary 3', null, 'Mal. Musa Danjuma', '+2348057654321', StudentStatus::Active, 0, true],
            [$alIhsan, 'ALI-2023-102', 'Ibrahim', 'Danladi', 'Primary 1', null, 'Mrs. Hauwa Danladi', '+2348031230004', StudentStatus::Active, 170_000_00, true],
            [$alIhsan, 'ALI-2022-044', 'Maryam', 'Sule', 'Primary 3', null, 'Alhaji Sule Kabir', '+2348031230005', StudentStatus::Active, 110_000_00, true],
            [$alIhsan, 'ALI-2021-019', 'Hassan', 'Abubakar', 'Primary 2', null, 'Mrs. Rakiya Abubakar', '+2348031230006', StudentStatus::Active, 170_000_00, true],
            [$alIhsan, 'ALI-2020-007', 'Fatima', 'Okoro', 'Primary 3', $parent3, 'Chinedu Okeke', '+2348000000018', StudentStatus::Active, 130_000_00, true],
            [$alIhsan, 'ALI-2019-055', 'Khadija', 'Bello', 'Nursery 1', null, 'Hajiya Bello', '+2348031230008', StudentStatus::Active, 0, true],
            [$alIhsan, 'ALI-2018-033', 'Musa', 'Yakubu', 'Nursery 2', null, 'Mal. Yakubu Isa', '+2348031230009', StudentStatus::Active, 0, false],
            [$alIhsan, 'ALI-2017-011', 'Daniel', 'Okonkwo', 'Primary 2', null, 'Mrs. Grace Okonkwo', '+2348024119002', StudentStatus::Active, 312_500_00, true],
            [$alIhsan, 'ALI-2016-002', 'Sadiya', 'Lawal', 'Primary 1', $parent2, 'Hauwa Dankano', '+2348000000017', StudentStatus::Transferred, 0, true],
            [$alIhsan, 'ALI-2015-090', 'Abdul', 'Usman', 'Primary 3', null, 'Mal. Usman Bello', '+2348035550190', StudentStatus::Exited, 45_000_00, true],
        ];

        if ($kanoCapital) {
            $students = array_merge($students, [
                [$kanoCapital, 'KC-2024-201', 'Halima', 'Sani', 'JSS 1', $parent2, 'Hauwa Dankano', '+2348000000017', StudentStatus::Active, 0, true],
                [$kanoCapital, 'KC-2023-118', 'Abdullahi', 'Sule', 'JSS 2', null, 'Mallam Abdullahi Sule', '+2348032001001', StudentStatus::Active, 485_000_00, true],
                [$kanoCapital, 'KC-2022-077', 'Blessing', 'Eze', 'SSS 1', null, 'Mrs. Ngozi Eze', '+2348091007707', StudentStatus::Active, 95_000_00, true],
                [$kanoCapital, 'KC-2021-040', 'Mustapha', 'Ibrahim', 'JSS 3', null, 'Alhaji Ibrahim Musa', '+2348060404040', StudentStatus::Active, 0, true],
                [$kanoCapital, 'KC-2020-015', 'Grace', 'Okoro', 'SSS 2', $parent3, 'Chinedu Okeke', '+2348000000018', StudentStatus::Active, 0, true],
            ]);
        }

        $created = [];

        foreach ($students as [$school, $admission, $first, $last, $class, $guardian, $gName, $gPhone, $status, $owing, $consent]) {
            $student = Student::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id, 'admission_no' => $admission],
                [
                    'first_name' => $first,
                    'last_name' => $last,
                    'class_name' => $class,
                    'guardian_user_id' => $guardian?->id,
                    'guardian_name' => $gName,
                    'guardian_phone' => $gPhone,
                    'status' => $status,
                    'enrolled_at' => now()->subYears(random_int(1, 4))->subDays(random_int(0, 200)),
                    'exited_at' => $status === StudentStatus::Active ? null : now()->subMonths(random_int(1, 8)),
                    'debtor_check_consent' => $consent,
                    'outstanding_kobo' => $owing,
                ],
            );
            $created[$admission] = $student;
        }

        foreach ([
            [$alIhsan, $staffUser, 'Ibrahim Musa', 'Class teacher — Primary 2', '+2348000000006', '-3 years', null],
            [$alIhsan, null, 'Hajara Abdullahi', 'Head teacher', '+2348031112200', '-6 years', null],
            [$alIhsan, null, 'Suleiman Bello', 'ICT teacher', '+2348031112201', '-2 years', null],
            [$alIhsan, null, 'Nafisa Ali', 'Nursery teacher', '+2348031112202', '-4 years', null],
            [$alIhsan, null, 'John Okoro', 'PE teacher', '+2348031112203', '-5 years', '-8 months'],
        ] as [$school, $user, $name, $title, $phone, $started, $left]) {
            StaffMember::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id, 'phone' => $phone],
                [
                    'user_id' => $user?->id,
                    'name' => $name,
                    'role_title' => $title,
                    'started_at' => now()->modify($started),
                    'left_at' => $left ? now()->modify($left) : null,
                ],
            );
        }

        if ($kanoCapital) {
            foreach ([
                ['Rukayya Abdullahi', 'Bursar', '+2348000000015', '-2 years'],
                ['Yakubu Shehu', 'Vice principal', '+2348032223300', '-7 years'],
                ['Comfort Adeyemi', 'English teacher', '+2348032223301', '-1 year'],
            ] as [$name, $title, $phone, $started]) {
                StaffMember::withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $kanoCapital->id, 'phone' => $phone],
                    [
                        'user_id' => $phone === '+2348000000015' ? User::query()->where('phone', $phone)->value('id') : null,
                        'name' => $name,
                        'role_title' => $title,
                        'started_at' => now()->modify($started),
                    ],
                );
            }
        }

        // Cleared transfer: Sadiya Lawal moved from Al-Ihsan to Tarauni.
        if ($tarauni && isset($created['ALI-2016-002']) && $tijjani) {
            TransferRequest::query()->firstOrCreate(
                [
                    'school_id' => $alIhsan->id,
                    'to_school_id' => $tarauni->id,
                    'student_id' => $created['ALI-2016-002']->id,
                ],
                [
                    'requested_by' => $tijjani->id,
                    'status' => TransferStatus::Cleared,
                    'sla_due_at' => now()->subDays(10),
                    'response_notes' => 'No outstanding fees. Records pack ready for collection.',
                    'responded_by' => $bashir?->id,
                    'responded_at' => now()->subDays(12),
                    'outstanding_kobo' => 0,
                ],
            );
        }

        // Pending transfer blocked by arrears on Daniel Okonkwo.
        if ($kanoCapital && isset($created['ALI-2017-011']) && $bashir) {
            TransferRequest::query()->firstOrCreate(
                [
                    'school_id' => $alIhsan->id,
                    'to_school_id' => $kanoCapital->id,
                    'student_id' => $created['ALI-2017-011']->id,
                    'status' => TransferStatus::Pending,
                ],
                [
                    'requested_by' => User::query()->where('phone', '+2348000000015')->value('id') ?? $bashir->id,
                    'sla_due_at' => now()->addDays(3),
                    'outstanding_kobo' => 312_500_00,
                ],
            );
        }

        $this->bulkFillRegisters();
    }

    /**
     * Spread more pupils and staff across active demo schools so registers
     * and debtor checks feel populated.
     */
    private function bulkFillRegisters(): void
    {
        $firsts = ['Amina', 'Yusuf', 'Fatima', 'Ibrahim', 'Zainab', 'Musa', 'Hauwa', 'Sani', 'Maryam', 'Abdul', 'Blessing', 'Chinedu', 'Rahama', 'Umar', 'Grace', 'Halima', 'Daniel', 'Sadiya', 'Mustapha', 'Ngozi'];
        $lasts = ['Bello', 'Musa', 'Garba', 'Sule', 'Ahmed', 'Okoro', 'Lawal', 'Ibrahim', 'Abdullahi', 'Danjuma', 'Shehu', 'Eze', 'Yahaya', 'Audu', 'Nwosu', 'Tukur', 'Dankano', 'Aliyu', 'Mohammed', 'Usman'];
        $classes = ['Nursery 1', 'Nursery 2', 'Primary 1', 'Primary 2', 'Primary 3', 'Primary 4', 'Primary 5', 'Primary 6', 'JSS 1', 'JSS 2', 'JSS 3', 'SSS 1'];
        $roles = ['Class teacher', 'Subject teacher', 'Head of department', 'Admin clerk', 'Lab attendant', 'Librarian', 'Counsellor'];

        $schools = School::withoutGlobalScopes()
            ->where('membership_status', '!=', 'pending')
            ->orderBy('id')
            ->get();

        foreach ($schools as $school) {
            $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $school->name) ?? 'SCH', 0, 3));

            for ($i = 1; $i <= 12; $i++) {
                $admission = sprintf('%s-BULK-%03d', $prefix, $i);
                $owing = match (true) {
                    $i % 7 === 0 => random_int(40_000, 280_000) * 100,
                    $i % 5 === 0 => random_int(20_000, 90_000) * 100,
                    default => 0,
                };

                Student::withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $school->id, 'admission_no' => $admission],
                    [
                        'first_name' => $firsts[($i + $school->id) % count($firsts)],
                        'last_name' => $lasts[($i * 3 + $school->id) % count($lasts)],
                        'class_name' => $classes[($i + $school->id) % count($classes)],
                        'guardian_name' => 'Guardian '.$admission,
                        'guardian_phone' => '+23480'.str_pad((string) (($school->id * 1000 + $i) % 100_000_000), 8, '0', STR_PAD_LEFT),
                        'status' => $i === 12 ? StudentStatus::Exited : StudentStatus::Active,
                        'enrolled_at' => now()->subYears(random_int(0, 3))->subDays(random_int(10, 300)),
                        'exited_at' => $i === 12 ? now()->subMonths(random_int(1, 6)) : null,
                        'debtor_check_consent' => $i % 4 !== 0,
                        'outstanding_kobo' => $owing,
                    ],
                );
            }

            for ($i = 1; $i <= 4; $i++) {
                $phone = '+234809'.str_pad((string) (($school->id * 10 + $i) % 1_000_000_000), 9, '0', STR_PAD_LEFT);
                StaffMember::withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $school->id, 'phone' => $phone],
                    [
                        'name' => $firsts[($i + 5) % count($firsts)].' '.$lasts[($school->id + $i) % count($lasts)],
                        'role_title' => $roles[($i + $school->id) % count($roles)],
                        'started_at' => now()->subYears(random_int(1, 6)),
                    ],
                );
            }
        }
    }
}
