<?php

namespace Modules\Complaints\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Modules\Complaints\Enums\ComplaintCategory;
use Modules\Complaints\Enums\ComplaintLevel;
use Modules\Complaints\Enums\ComplaintStatus;
use Modules\Complaints\Enums\UpdateType;
use Modules\Complaints\Models\Complaint;

/**
 * Sample complaints across Kano and Katsina North: one new and overdue, one
 * with the chapter, one escalated to the state, one with a panel lawyer, one
 * waiting for the school and one resolved with feedback.
 *
 * Written straight to the tables (no notifications are sent while seeding).
 */
class ComplaintsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $people = User::query()->whereIn('phone', [
            '+2348000000003', '+2348000000004', '+2348000000005', '+2348000000008', '+2348000000010',
            '+2348000000011', '+2348000000014', '+2348000000016', '+2348000000019', '+2348000000002',
        ])->get()->keyBy('phone');

        $school = fn (string $name) => School::withoutGlobalScopes()->with('state')->where('name', $name)->first();
        $user = fn (string $phone) => $people->get($phone);

        $alIhsan = $school('Al-Ihsan Model Academy');
        $kanoCapital = $school('Kano Capital International School');
        $tarauni = $school('Tarauni Heritage Academy');
        $daura = $school('Daura Model International School');

        if (! $alIhsan || ! $user('+2348000000004') || Complaint::query()->exists()) {
            return;
        }

        $hadiza = $user('+2348000000003');      // Kano chapter executive
        $bashir = $user('+2348000000004');      // proprietor, Al-Ihsan + Kano Capital
        $fatima = $user('+2348000000005');      // bursar, Al-Ihsan
        $lawyer = $user('+2348000000008');      // Barr. Yusuf Lawal
        $usman = $user('+2348000000010');       // Katsina state executive
        $maryam = $user('+2348000000011');      // Katsina North chapter executive
        $nasiru = $user('+2348000000014');      // proprietor, Daura Model
        $tijjani = $user('+2348000000016');     // proprietor, Tarauni Heritage
        $salma = $user('+2348000000019');       // staff, Daura Model

        $this->complaint($alIhsan, $bashir, [
            'category' => ComplaintCategory::Government,
            'subject' => 'Nassarawa LGA officials demanding a second signage levy',
            'description' => "Two officials from the Nassarawa LGA revenue office came on Monday and demanded ₦150,000 for \"school signage\" — we already paid the signage levy in January (receipt attached).\n\nThey said the gate would be sealed on Friday if we do not pay again. Three other schools on Zaria Road got the same visit.",
            'desired_outcome' => 'The chapter to raise it with the LGA chairman so the double charge is dropped for all member schools.',
            'level' => ComplaintLevel::Chapter,
            'status' => ComplaintStatus::InProgress,
            'handler' => $hadiza,
            'created' => now()->subDays(3)->setTime(9, 15),
            'first_response' => now()->subDays(3)->setTime(13, 40),
        ], [
            [$hadiza, UpdateType::Assigned, null, ['handler_id' => $hadiza?->id, 'name' => $hadiza?->name], '-3 days 13:30'],
            [$hadiza, UpdateType::Reply, 'Thank you, Alhaji. We have had the same report from two other schools. Please do not pay — the chapter chairman is meeting the LGA revenue director on Thursday. Can you send a photo of the demand notice they gave you?', ['side' => 'association'], '-3 days 13:40'],
            [$bashir, UpdateType::Reply, 'Noted, thank you. They did not leave a written notice — only a phone number. I will share it with you.', ['side' => 'school'], '-2 days 08:05'],
            [$hadiza, UpdateType::Note, 'Third school this week from Nassarawa. Raising it with the state as a pattern if Thursday’s meeting fails.', [], '-2 days 10:20', true],
        ]);

        $this->complaint($kanoCapital, $bashir, [
            'category' => ComplaintCategory::Parent,
            'subject' => 'Parent threatening the class teacher over withheld results',
            'description' => 'A parent owing two terms of fees came to the school yesterday shouting at the JSS2 class teacher because his son’s result was withheld. He threatened to “deal with” her and to report the school on radio. The teacher is afraid to come to work.',
            'desired_outcome' => 'Advice on how to handle this safely, and a letter from the chapter we can give the parent.',
            'level' => ComplaintLevel::Chapter,
            'status' => ComplaintStatus::Open,
            'urgent' => true,
            'created' => now()->subDays(4)->setTime(16, 5),
        ]);

        $this->complaint($tarauni, $tijjani, [
            'category' => ComplaintCategory::Property,
            'subject' => 'Landlord changed the locks on our annex during term',
            'description' => "Our landlord locked the annex block (four classrooms) on Saturday and says he has sold the building. Our lease runs to August 2027 and the rent is paid to date.\n\n120 pupils are now learning in the hall.",
            'desired_outcome' => 'Access back to the annex until the lease ends, or proper notice and a refund.',
            'level' => ComplaintLevel::Legal,
            'status' => ComplaintStatus::InProgress,
            'urgent' => true,
            'lawyer' => $lawyer,
            'created' => now()->subDays(9)->setTime(10, 0),
            'first_response' => now()->subDays(9)->setTime(15, 20),
            'escalated' => now()->subDays(7)->setTime(11, 0),
        ], [
            [$hadiza, UpdateType::Reply, 'We are calling the landlord today. Please send the tenancy agreement and the last rent receipt.', ['side' => 'association'], '-9 days 15:20'],
            [$tijjani, UpdateType::Reply, 'Sent both on the lease page. He is not answering our calls either.', ['side' => 'school'], '-8 days 09:00'],
            [$hadiza, UpdateType::Escalated, 'The landlord refused to meet the chapter. This needs a lawyer’s letter before the school loses the term.', ['from' => 'chapter', 'to' => 'legal', 'lawyer_id' => $lawyer?->id], '-7 days 11:00'],
            [$lawyer, UpdateType::Reply, 'I have the agreement. A letter goes to the landlord tomorrow giving him 48 hours to restore access. Do not remove anything from the annex yourselves.', ['side' => 'association'], '-6 days 14:00'],
        ]);

        if ($daura) {
            $this->complaint($daura, $nasiru, [
                'category' => ComplaintCategory::Security,
                'subject' => 'Threat letters left at the school gate',
                'description' => 'For two weeks, unsigned letters have been left at our gate demanding money “for protection”. The police post at Daura has the letters. Parents are starting to keep children at home.',
                'desired_outcome' => 'The association to press the state security council for patrols around schools in Daura.',
                'level' => ComplaintLevel::State,
                'status' => ComplaintStatus::InProgress,
                'urgent' => true,
                'handler' => $usman,
                'created' => now()->subDays(6)->setTime(8, 30),
                'first_response' => now()->subDays(6)->setTime(9, 45),
                'escalated' => now()->subDays(5)->setTime(12, 0),
            ], [
                [$maryam, UpdateType::Reply, 'We have informed the DPO and two other Daura schools received the same letters. Escalating to the state so this reaches the security council.', ['side' => 'association'], '-6 days 09:45'],
                [$maryam, UpdateType::Escalated, 'Affects several schools in Daura; the state executive sits on the security council.', ['from' => 'chapter', 'to' => 'state'], '-5 days 12:00'],
                [$usman, UpdateType::Assigned, null, ['handler_id' => $usman?->id, 'name' => $usman?->name], '-5 days 13:00'],
                [$usman, UpdateType::Reply, 'Raised at yesterday’s security council meeting. Patrols around Daura schools start Monday. Please keep reporting any new letters here.', ['side' => 'association'], '-2 days 17:10'],
            ]);

            if ($salma) {
                $this->complaint($daura, $salma, [
                    'category' => ComplaintCategory::OtherSchool,
                    'subject' => 'Pupils moved to a new school without clearing fees',
                    'description' => 'Six pupils left after first term for a new school in Daura town. All six owe at least one term. The new school admitted them without asking us for clearance.',
                    'level' => ComplaintLevel::Chapter,
                    'status' => ComplaintStatus::AwaitingSchool,
                    'handler' => $maryam,
                    'created' => now()->subDays(5)->setTime(11, 0),
                    'first_response' => now()->subDays(4)->setTime(10, 0),
                ], [
                    [$maryam, UpdateType::Status, 'Please list the six pupils and the amount each owes, so we can raise it with the other proprietor.', ['from' => 'open', 'to' => 'awaiting_school'], '-4 days 10:00'],
                ]);
            }
        }

        $this->complaint($alIhsan, $fatima, [
            'category' => ComplaintCategory::Association,
            'subject' => 'Dues paid by transfer still showing as owing',
            'description' => 'We paid this year’s annual dues by bank transfer on 3 March but the dashboard still shows the full amount owing, and the certificate cannot be downloaded.',
            'level' => ComplaintLevel::Chapter,
            'status' => ComplaintStatus::Resolved,
            'handler' => $hadiza,
            'created' => now()->subDays(20)->setTime(10, 30),
            'first_response' => now()->subDays(20)->setTime(12, 0),
            'resolved' => now()->subDays(18)->setTime(15, 0),
            'resolution' => 'Payment found on the chapter account and recorded against Al-Ihsan. The certificate is now available.',
            'satisfied' => true,
        ], [
            [$hadiza, UpdateType::Reply, 'Please share the transfer reference and we will match it with the bank statement.', ['side' => 'association'], '-20 days 12:00'],
            [$fatima, UpdateType::Reply, 'Reference: NIP/0303/88214.', ['side' => 'school'], '-20 days 12:30'],
            [$hadiza, UpdateType::Resolved, 'Payment found on the chapter account and recorded against Al-Ihsan. The certificate is now available.', [], '-18 days 15:00'],
            [$fatima, UpdateType::Feedback, 'Thank you, sorted quickly.', ['satisfied' => true], '-18 days 16:10'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{0: ?User, 1: UpdateType, 2: ?string, 3: array<string, mixed>, 4: string, 5?: bool}>  $thread
     */
    private function complaint(School $school, ?User $opener, array $data, array $thread = []): void
    {
        if ($opener === null) {
            return;
        }

        /** @var Carbon $created */
        $created = $data['created'];
        $year = $created->year;
        $prefix = sprintf('CMP-%s-%d-', $school->state->code ?? 'NG', $year);
        $count = Complaint::query()->where('reference', 'like', $prefix.'%')->count();

        $complaint = new Complaint([
            'reference' => $prefix.str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT),
            'school_id' => $school->id,
            'opened_by' => $opener->id,
            'category' => $data['category'],
            'subject' => $data['subject'],
            'description' => $data['description'],
            'desired_outcome' => $data['desired_outcome'] ?? null,
            'urgent' => $data['urgent'] ?? false,
            'level' => $data['level'],
            'status' => $data['status'],
            'handler_id' => ($data['handler'] ?? null) instanceof User ? $data['handler']->id : null,
            'lawyer_id' => ($data['lawyer'] ?? null) instanceof User ? $data['lawyer']->id : null,
            'first_response_at' => $data['first_response'] ?? null,
            'escalated_at' => $data['escalated'] ?? null,
            'resolved_at' => $data['resolved'] ?? null,
            'resolution' => $data['resolution'] ?? null,
            'satisfied' => $data['satisfied'] ?? null,
        ]);
        $complaint->created_at = $created;
        $complaint->updated_at = $created;
        $complaint->last_activity_at = $created;
        $complaint->save();

        $complaint->updates()->create(['user_id' => $opener->id, 'type' => UpdateType::Opened, 'meta' => ['level' => 'chapter']])
            ->forceFill(['created_at' => $created, 'updated_at' => $created])->save();

        $last = $created;

        foreach ($thread as $entry) {
            [$by, $type, $body, $meta, $when] = $entry;
            $at = Carbon::parse($when);

            $update = $complaint->updates()->create([
                'user_id' => $by?->id,
                'type' => $type,
                'body' => $body,
                'internal' => $entry[5] ?? false,
                'meta' => $meta === [] ? null : $meta,
            ]);
            $update->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
            $last = $at->max($last);
        }

        $complaint->forceFill(['last_activity_at' => $last, 'updated_at' => $last])->save();
    }
}
