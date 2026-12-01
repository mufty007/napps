<?php

namespace Modules\Announcements\Seeders;

use App\Models\Chapter;
use App\Models\School;
use App\Models\State;
use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Announcements\Models\Election;
use Modules\Announcements\Models\Event;
use Modules\Announcements\Models\EventCheckin;
use Modules\Announcements\Models\EventRsvp;
use Modules\Announcements\Models\JobApplication;
use Modules\Announcements\Models\JobListing;
use Modules\Announcements\Models\NewsPost;

class AnnouncementsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->where('phone', '+2348000000001')->first()
            ?? User::query()->first();

        $kanoChapter = User::query()->where('phone', '+2348000000003')->first() ?? $author;
        $katsinaState = User::query()->where('phone', '+2348000000010')->first() ?? $author;

        if (! $author) {
            return;
        }

        $news = [
            [
                'slug' => 'welcome-to-napps-member-schools',
                'title' => 'Welcome to the NAPPS Member Schools platform',
                'category' => 'press',
                'pinned' => true,
                'excerpt' => 'One home for dues, fees, claims and community across every chapter.',
                'body' => "Proprietors can now apply for membership online, pay dues, and follow chapter and state updates from one place.\n\n## What you can do today\n\n- **Membership:** apply, pay dues and download your certificate.\n- **Fees:** send term invoices to parents and track arrears.\n- **Claims:** escalate long-overdue accounts to chapter mediation.\n- **Jobs:** post vacancies and review applicants with their CVs.\n\n## Parents\n\nParents are added by their chapter. They sign in with the phone number the chapter registered.\n\n> One association, one platform, every chapter.",
                'published_at' => now()->subDays(12),
            ],
            [
                'slug' => 'circular-2026-third-term-calendar',
                'title' => 'Circular: third-term calendar and resumption dates',
                'category' => 'circular',
                'audience' => 'members',
                'excerpt' => 'Agreed resumption, mid-term and vacation dates for member schools in Kano State.',
                'body' => "Dear proprietors,\n\nThe state executive agreed the following dates with the Ministry of Education:\n\n1. **Resumption:** Monday 6 April\n2. **Mid-term break:** 14 to 15 May\n3. **Vacation:** Friday 24 July\n\nPlease share these dates with parents through your fee invoices.\n\nThe signed circular is attached.",
                'published_at' => now()->subDays(4),
                'state' => 'Kano',
                'author' => $kanoChapter,
            ],
            [
                'slug' => 'spotlight-ungogo-bright-future-reading-week',
                'title' => 'Spotlight: Ungogo school turns reading week into a community festival',
                'category' => 'spotlight',
                'excerpt' => 'Parents, local authors and 400 pupils joined a week of reading, spelling bees and story time.',
                'body' => "Ungogo Bright Future Academy invited parents and two local authors for a week of reading.\n\nThe proprietor says attendance rose and two new families enrolled after the event.\n\nWant your school featured? Tell your chapter executive.",
                'published_at' => now()->subDays(6),
                'chapter' => 'Kano Chapter',
                'author' => $kanoChapter,
            ],
            [
                'slug' => 'scheduled-agm-accreditation-notice',
                'title' => 'Notice: AGM accreditation opens next week',
                'category' => 'notice',
                'excerpt' => 'Bring your membership certificate QR code for accreditation.',
                'body' => 'Accreditation for the chapter AGM opens next Monday. Each school sends one voting delegate.',
                'published_at' => now()->addDays(3)->setTime(9, 0),
            ],
            [
                'slug' => 'kano-chapter-dues-reminder-march',
                'title' => 'Kano Chapter: annual dues reminder',
                'excerpt' => 'Schools still owing 2026 annual dues should pay before the chapter AGM.',
                'body' => "Dear proprietors,\n\nPlease clear outstanding NAPPS annual dues and the Kano State development levy before 31 March.\n\nPay from Membership → Dues in the app. Receipts are issued instantly for online payments.\n\nHadiza Ibrahim\nChapter Executive, Kano Chapter",
                'published_at' => now()->subDays(5),
                'author' => $kanoChapter,
            ],
            [
                'slug' => 'katsina-north-training-day',
                'title' => 'Katsina North training day for bursars',
                'excerpt' => 'Hands-on training on invoicing, reminders and transfer clearance.',
                'body' => "The Katsina North Chapter will host a bursar training day at the Daura secretariat.\n\nBring a phone with the NAPPS app installed. Data import from Excel will be demonstrated.",
                'published_at' => now()->subDays(2),
                'author' => $katsinaState,
            ],
            [
                'slug' => 'national-legal-panel-expanded',
                'title' => 'National legal panel expands to more states',
                'excerpt' => 'Approved barristers can now receive claim files from Kano and Katsina schools.',
                'body' => "NAPPS national has onboarded additional barristers to the legal panel.\n\nSchools with accounts more than 90 days overdue can escalate to a claim pack. Chapter mediation remains the preferred first step.",
                'published_at' => now()->subDay(),
            ],
            [
                'slug' => 'draft-platform-uptime-notice',
                'title' => 'Scheduled maintenance window (draft)',
                'excerpt' => 'Draft notice — not yet published.',
                'body' => 'We plan a short maintenance window next Sunday 02:00–04:00 WAT.',
                'published_at' => null,
            ],
            [
                'slug' => 'kaduna-central-chapter-live',
                'title' => 'Kaduna Central Chapter is live on the platform',
                'excerpt' => 'Schools in Kaduna North and South can now apply, pay dues and use claims.',
                'body' => "Welcome to Kaduna Central Chapter proprietors.\n\nStart with Membership → Apply, then invite your bursar. The chapter executive can enrol parents for the parent portal.",
                'published_at' => now()->subHours(20),
            ],
            [
                'slug' => 'debtor-check-consent-reminder',
                'title' => 'Reminder: capture debtor-check consent at enrolment',
                'excerpt' => 'Without consent, other member schools cannot see outstanding fees on transfer.',
                'body' => "When you enrol a pupil, tick the debtor-check consent box (or capture it on the paper form).\n\nSchools that skip this step cannot use transfer clearance to spot arrears.",
                'published_at' => now()->subDays(1),
                'author' => $kanoChapter,
            ],
            [
                'slug' => 'fee-structure-templates-ready',
                'title' => 'Fee structure templates for first term',
                'excerpt' => 'Copy nursery, primary or JSS packs and adjust the amounts.',
                'body' => "Bursars: open Fees → Structures and duplicate a template instead of building from scratch.\n\nKeep amounts in naira; the platform stores kobo.",
                'published_at' => now()->subDays(3),
            ],
        ];

        foreach ($news as $row) {
            $chapter = isset($row['chapter']) ? Chapter::query()->where('name', $row['chapter'])->first() : null;
            $stateId = $chapter->state_id ?? (isset($row['state']) ? State::query()->where('name', $row['state'])->value('id') : null);

            NewsPost::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'title' => $row['title'],
                    'category' => $row['category'] ?? 'news',
                    'excerpt' => $row['excerpt'],
                    'body' => $row['body'],
                    'audience' => $row['audience'] ?? 'public',
                    'pinned' => $row['pinned'] ?? false,
                    'level' => $chapter ? 'chapter' : ($stateId ? 'state' : 'national'),
                    'state_id' => $stateId,
                    'chapter_id' => $chapter?->id,
                    'author_id' => ($row['author'] ?? $author)->id,
                    'published_at' => $row['published_at'],
                ],
            );
        }

        $events = [
            [
                'slug' => 'kano-chapter-fee-collection-webinar',
                'title' => 'Fee collection webinar for Kano chapter schools',
                'kind' => 'webinar',
                'summary' => 'Practical session on term invoicing, reminders and arrears ageing.',
                'body' => 'Join the chapter executive and bursars for a live walkthrough of the fees module.',
                'online_url' => 'https://meet.example.com/napps-kano-fees',
                'starts_at' => now()->addDays(10)->setTime(16, 0),
                'ends_at' => now()->addDays(10)->setTime(17, 30),
                'author' => $kanoChapter,
                'chapter' => 'Kano Chapter',
                'audience' => 'members',
            ],
            [
                'slug' => 'katsina-north-agm-2026',
                'title' => 'Katsina North Chapter AGM 2026',
                'kind' => 'agm',
                'summary' => 'Annual general meeting with one-school-one-vote elections.',
                'body' => 'Venue: Daura LGA hall. Agenda and candidate list will be published one week before.',
                'venue' => 'Daura LGA Hall',
                'starts_at' => now()->addDays(28)->setTime(10, 0),
                'ends_at' => now()->addDays(28)->setTime(15, 0),
                'author' => $katsinaState,
                'chapter' => 'Katsina North Chapter',
                'audience' => 'members',
            ],
            [
                'slug' => 'national-proprietors-forum',
                'title' => 'National proprietors forum (hybrid)',
                'kind' => 'meeting',
                'summary' => 'Policy updates, debtor check consent, and platform roadmap.',
                'venue' => 'NAPPS National Secretariat, Abuja',
                'online_url' => 'https://meet.example.com/napps-national-forum',
                'starts_at' => now()->addDays(45)->setTime(9, 30),
                'ends_at' => now()->addDays(45)->setTime(13, 0),
            ],
            [
                'slug' => 'landlord-dispute-clinic',
                'title' => 'Landlord & lease clinic',
                'kind' => 'event',
                'summary' => 'Model lease walkthrough with the legal panel.',
                'venue' => 'Kano Chapter secretariat',
                'starts_at' => now()->addDays(16)->setTime(15, 0),
                'ends_at' => now()->addDays(16)->setTime(17, 0),
                'author' => $kanoChapter,
                'chapter' => 'Kano Chapter',
                'capacity' => 2, // small on purpose: shows the waitlist in the demo
            ],
            [
                'slug' => 'kano-state-bursars-training',
                'title' => 'Bursars training: receipts, reconciliation and arrears',
                'kind' => 'training',
                'summary' => 'A hands-on morning for school bursars across Kano State.',
                'venue' => 'Kano State NAPPS office, Nassarawa',
                'starts_at' => now()->addDays(21)->setTime(9, 0),
                'ends_at' => now()->addDays(21)->setTime(13, 0),
                'author' => $kanoChapter,
                'state' => 'Kano',
            ],
        ];

        foreach ($events as $row) {
            // The organiser's place in the org chain decides who manages the event.
            $chapter = isset($row['chapter']) ? Chapter::query()->where('name', $row['chapter'])->first() : null;
            $stateId = $chapter->state_id ?? (isset($row['state']) ? State::query()->where('name', $row['state'])->value('id') : null);

            Event::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'title' => $row['title'],
                    'kind' => $row['kind'],
                    'summary' => $row['summary'],
                    'body' => $row['body'] ?? null,
                    'venue' => $row['venue'] ?? null,
                    'online_url' => $row['online_url'] ?? null,
                    'capacity' => $row['capacity'] ?? null,
                    'starts_at' => $row['starts_at'],
                    'ends_at' => $row['ends_at'],
                    'audience' => $row['audience'] ?? 'public',
                    'level' => $chapter ? 'chapter' : ($stateId ? 'state' : 'national'),
                    'state_id' => $stateId,
                    'chapter_id' => $chapter?->id,
                    'author_id' => ($row['author'] ?? $author)->id,
                    'published_at' => now()->subDays(3),
                ],
            );
        }

        // School vacancies are posted by the school's proprietor (applications reach them);
        // the chapter posts its own secretariat role.
        $jobs = [
            [
                'slug' => 'primary-teacher-al-ihsan',
                'title' => 'Primary class teacher (Basic 3–5)',
                'school' => 'Al-Ihsan Model Academy',
                'poster' => '+2348000000004',
                'location' => 'Nassarawa, Kano',
                'employment_type' => 'full_time',
                'category' => 'teaching',
                'openings' => 2,
                'salary' => [85000, 120000],
                'contact_phone' => '+2348000000005',
                'summary' => 'Warm, organised class teacher for Basic 3–5 in a growing member school.',
                'body' => "Al-Ihsan Model Academy is looking for two class teachers for Basic 3 to 5.\n\n## What you will do\n\n- Teach English, Mathematics and Basic Science to one class\n- Keep records and write termly reports\n- Meet parents at open days\n\n## What we offer\n\n- Salary paid on the 25th of every month\n- Lunch and a transport allowance\n- Training with the NAPPS Kano Chapter",
                'requirements' => "NCE or B.Ed\nTRCN registration (or in progress)\nAt least two years in a primary classroom\nLives within reach of Nassarawa",
                'closes_at' => now()->addMonth(),
            ],
            [
                'slug' => 'secondary-science-kano-capital',
                'title' => 'Basic Science teacher (JS 1–3)',
                'school' => 'Kano Capital International School',
                'poster' => '+2348000000004',
                'location' => 'Tarauni, Kano',
                'employment_type' => 'contract',
                'category' => 'teaching',
                'salary' => [100000, 140000],
                'summary' => 'Two-term contract covering Basic Science and Basic Technology.',
                'body' => "Two terms remain in this session. Immediate start preferred.\n\nYou will teach JS 1 to JS 3 and run the Thursday science club.",
                'requirements' => "B.Sc (Ed) or B.Sc in a science subject\nComfortable running practicals",
                'closes_at' => now()->addDays(5),
            ],
            [
                'slug' => 'bursar-daura-model',
                'title' => 'School bursar',
                'school' => 'Daura Model International School',
                'poster' => '+2348000000014',
                'location' => 'Daura, Katsina',
                'employment_type' => 'full_time',
                'category' => 'finance',
                'salary' => [90000, null],
                'apply_method' => 'email',
                'contact_email' => 'admin@dauramodel.example',
                'contact_phone' => '+2348000000014',
                'summary' => 'Bursar familiar with fee collection, bank reconciliation and NAPPS dues.',
                'body' => "Responsible for term invoicing, parent receipts and monthly reports to the proprietor.\n\nMust be comfortable with phones and Excel.",
                'requirements' => "OND or HND in Accounting\nExcel and mobile banking\nReferences from a previous employer",
                'closes_at' => now()->addWeeks(3),
            ],
            [
                'slug' => 'security-officer-tarauni',
                'title' => 'School security officer',
                'school' => 'Tarauni Heritage Academy',
                'poster' => '+2348000000016',
                'location' => 'Tarauni, Kano',
                'employment_type' => 'full_time',
                'category' => 'support',
                'salary' => [45000, 55000],
                'contact_phone' => '+2348000000016',
                'summary' => 'Day-shift gate and premises security for a primary and secondary school.',
                'body' => 'Must live within commuting distance of Unguwa Uku. References required.',
                'closes_at' => now()->addMonth(),
            ],
            [
                'slug' => 'maths-teacher-kaduna-hillcrest',
                'title' => 'Mathematics teacher (JSS / SSS)',
                'school' => 'Kaduna Hillcrest Schools',
                'poster' => '+2348000000023',
                'location' => 'Kaduna North',
                'employment_type' => 'full_time',
                'category' => 'teaching',
                'salary' => [120000, 160000],
                'summary' => 'Full-time maths teacher for junior and senior secondary, WAEC and NECO classes.',
                'body' => "Teach Mathematics from JSS 1 to SS 3 and prepare SS 3 for WAEC and NECO.\n\nCompetitive salary and NAPPS member benefits.",
                'requirements' => "B.Sc or B.Ed Mathematics\nTRCN preferred\nWAEC marking experience is a plus",
                'closes_at' => now()->addWeeks(4),
            ],
            [
                'slug' => 'nursery-assistant-ungogo',
                'title' => 'Nursery assistant',
                'school' => 'Ungogo Bright Future Academy',
                'poster' => '+2348000000027',
                'location' => 'Ungogo, Kano',
                'employment_type' => 'part_time',
                'category' => 'support',
                'salary' => [40000, null],
                'summary' => 'Warm, patient assistant for Nursery 1–2 classrooms, mornings only.',
                'body' => 'NCE Early Childhood preferred. Immediate start.',
                'closes_at' => now()->addWeeks(3),
            ],
            [
                'slug' => 'kano-chapter-admin-officer',
                'title' => 'Chapter administrative officer',
                'chapter' => 'Kano Chapter',
                'poster' => '+2348000000003',
                'location' => 'Kano Chapter secretariat',
                'employment_type' => 'full_time',
                'category' => 'administration',
                'salary' => [110000, 130000],
                'summary' => 'Run the chapter secretariat: records, meetings, dues follow-up and the NAPPS platform.',
                'body' => "The Kano Chapter needs an organised administrative officer to keep the secretariat running.\n\nYou will keep minutes, follow up dues with schools, prepare AGM accreditation and support schools on the platform.",
                'requirements' => "HND or degree in any field\nConfident with computers and WhatsApp\nFluent in Hausa and English",
                'closes_at' => now()->addWeeks(2),
            ],
            [
                'slug' => 'nysc-ict-teacher-barnawa',
                'title' => 'ICT teacher (NYSC corps member)',
                'school' => 'Barnawa Prestige Academy',
                'poster' => '+2348000000025',
                'location' => 'Barnawa, Kaduna',
                'employment_type' => 'internship',
                'category' => 'teaching',
                'salary' => [30000, null],
                'summary' => 'Corps members serving in Kaduna: teach Computer Studies from Basic 4 to JSS 3.',
                'body' => 'Monthly allowance on top of the federal allowance. Accommodation support available.',
                'closes_at' => null,
                'filled' => true,
            ],
        ];

        $users = User::query()->whereIn('phone', collect($jobs)->pluck('poster')->unique()->all())->get()->keyBy('phone');
        $schools = School::withoutGlobalScopes()->whereIn('name', collect($jobs)->pluck('school')->filter()->all())->get()->keyBy('name');

        foreach ($jobs as $row) {
            $school = isset($row['school']) ? $schools->get($row['school']) : null;
            $chapter = isset($row['chapter']) ? Chapter::query()->where('name', $row['chapter'])->first() : null;

            $job = JobListing::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'title' => $row['title'],
                    'school_name' => $school->name ?? ($row['school'] ?? null),
                    'school_id' => $school?->id,
                    'level' => $school ? 'school' : ($chapter ? 'chapter' : 'national'),
                    'state_id' => $school->state_id ?? $chapter?->state_id,
                    'chapter_id' => $school->chapter_id ?? $chapter?->id,
                    'location' => $row['location'],
                    'employment_type' => $row['employment_type'],
                    'category' => $row['category'],
                    'openings' => $row['openings'] ?? 1,
                    'salary_min' => $row['salary'][0] * 100,
                    'salary_max' => isset($row['salary'][1]) ? $row['salary'][1] * 100 : null,
                    'apply_method' => $row['apply_method'] ?? 'platform',
                    'contact_email' => $row['contact_email'] ?? null,
                    'contact_phone' => $row['contact_phone'] ?? null,
                    'summary' => $row['summary'],
                    'body' => $row['body'],
                    'requirements' => $row['requirements'] ?? null,
                    'author_id' => ($users->get($row['poster']) ?? $author)->id,
                    'published_at' => now()->subHours(random_int(2, 96)),
                    'closes_at' => $row['closes_at'],
                    'filled_at' => ($row['filled'] ?? false) ? now()->subDays(2) : null,
                ],
            );

            if ($job->slug === 'primary-teacher-al-ihsan') {
                $this->applicants($job);
            }
        }

        $this->engagement($author);
    }

    /**
     * A few people applying for the Al-Ihsan role, at different stages.
     */
    private function applicants(JobListing $job): void
    {
        $people = [
            ['Aisha Musa Danjuma', '+2348031110001', 'aisha.danjuma@example.com', 'Gwale, Kano', 'nce', 4, JobApplication::NEW, 'I have taught Basic 4 for four years at a community school in Gwale. I love phonics and I run a reading corner in my class. I would like to grow in a structured school like yours.'],
            ['Ibrahim Sule', '+2348031110002', null, 'Nassarawa, Kano', 'bachelors', 6, JobApplication::SHORTLISTED, 'B.Ed Primary Education (BUK), six years teaching Basic 3 to 5. TRCN registered. I live ten minutes from the school.'],
            ['Grace Okafor', '+2348031110003', 'grace.okafor@example.com', 'Sabon Gari, Kano', 'pgde', 3, JobApplication::INTERVIEW, 'Science graduate with a PGDE. I teach Basic Science with simple experiments pupils can do at home, and I have helped pupils prepare for common entrance.'],
            ['Musa Abdullahi', '+2348031110004', null, 'Dala, Kano', 'ssce', 0, JobApplication::REJECTED, 'I finished secondary school and I am waiting for admission. I am patient with children and I have helped at my church Sunday school.'],
        ];

        foreach ($people as $i => [$name, $phone, $email, $location, $qualification, $years, $status, $note]) {
            JobApplication::query()->firstOrNew(['job_listing_id' => $job->id, 'phone' => $phone])
                ->forceFill([
                    'name' => $name,
                    'email' => $email,
                    'location' => $location,
                    'qualification' => $qualification,
                    'experience_years' => $years,
                    'cover_note' => $note,
                    'status' => $status,
                    'viewed_at' => $status === JobApplication::NEW ? null : now()->subDays(1),
                    'status_changed_at' => now()->subDays(3 - min($i, 2)),
                    'consented_at' => now()->subDays(4 - $i),
                    'created_at' => now()->subDays(4 - $i),
                ])
                ->save();
        }
    }

    /**
     * Agenda and minutes, RSVPs, a past event with check-ins, and a Kano chapter election.
     */
    private function engagement(User $author): void
    {
        $agm = Event::query()->where('slug', 'katsina-north-agm-2026')->first();
        $agm?->forceFill(['agenda' => [
            ['time' => '10:00', 'title' => 'Registration and accreditation of schools'],
            ['time' => '10:30', 'title' => 'Opening prayer and welcome address'],
            ['time' => '11:00', 'title' => 'Chapter treasurer\'s report'],
            ['time' => '12:00', 'title' => 'Election of chapter officers (one school, one vote)'],
            ['time' => '14:30', 'title' => 'Any other business and closing'],
        ]])->save();

        // A finished meeting, with minutes and a QR check-in list.
        $past = Event::query()->updateOrCreate(
            ['slug' => 'kano-chapter-quarterly-meeting'],
            [
                'title' => 'Kano Chapter quarterly meeting',
                'kind' => 'meeting',
                'summary' => 'Dues, the new platform and the term calendar.',
                'venue' => 'Kano Chapter secretariat',
                'starts_at' => now()->subWeeks(3)->setTime(10, 0),
                'ends_at' => now()->subWeeks(3)->setTime(12, 30),
                'audience' => 'members',
                'level' => 'chapter',
                'state_id' => Chapter::query()->where('name', 'Kano Chapter')->value('state_id'),
                'chapter_id' => Chapter::query()->where('name', 'Kano Chapter')->value('id'),
                'author_id' => $author->id,
                'published_at' => now()->subWeeks(5),
                'agenda' => [
                    ['time' => '10:00', 'title' => 'Welcome and attendance'],
                    ['time' => '10:20', 'title' => 'Dues position and payment options'],
                    ['time' => '11:15', 'title' => 'Demonstration of the member platform'],
                    ['time' => '12:00', 'title' => 'Term calendar and AOB'],
                ],
                'minutes' => "Present: 24 proprietors and the chapter executive.\n\n1. Dues: members were reminded to pay annual dues online.\n2. Platform: proprietors will receive parent enrolment training next month.\n3. Next meeting: first Saturday of next term.",
            ],
        );

        $people = User::query()
            ->whereIn('phone', ['+2348000000004', '+2348000000005', '+2348000000014', '+2348000000003'])
            ->get()
            ->keyBy('phone');

        foreach ($people as $phone => $person) {
            EventRsvp::query()->updateOrCreate(
                ['event_id' => $past->id, 'user_id' => $person->id],
                ['status' => 'going'],
            );

            if ($phone !== '+2348000000014') {
                EventCheckin::query()->firstOrCreate(
                    ['event_id' => $past->id, 'user_id' => $person->id],
                    ['checked_in_at' => $past->starts_at->copy()->addMinutes(random_int(-20, 15)), 'checked_in_by' => $author->id, 'method' => EventCheckin::PASS],
                );
            }
        }

        // toBase(): Eloquent's only() filters by primary key, not by these phone keys.
        foreach ($people->toBase()->only(['+2348000000004', '+2348000000005']) as $person) {
            // Two going fills the lease clinic (capacity 2), so the demo shows a full event with a waitlist.
            foreach (['kano-chapter-fee-collection-webinar' => 'going', 'landlord-dispute-clinic' => 'going'] as $slug => $status) {
                $event = Event::query()->where('slug', $slug)->first();

                if ($event) {
                    EventRsvp::query()->updateOrCreate(['event_id' => $event->id, 'user_id' => $person->id], ['status' => $status]);
                }
            }
        }

        // Kano Chapter officer election, open for voting.
        $kanoChapter = Chapter::query()->where('name', 'Kano Chapter')->first();
        $chapterExec = $people->get('+2348000000003') ?? $author;

        if (! $kanoChapter) {
            return;
        }

        $election = Election::query()->firstOrCreate(
            ['title' => 'Kano Chapter chairman 2026', 'chapter_id' => $kanoChapter->id],
            [
                'description' => 'Choose the chairman who will lead the chapter for the next two years. One vote per active member school.',
                'state_id' => $kanoChapter->state_id,
                'status' => Election::OPEN,
                'closes_at' => now()->addWeeks(2),
                'created_by' => $chapterExec->id,
            ],
        );

        if (! $election->candidates()->exists()) {
            $alIhsan = School::withoutGlobalScopes()->where('name', 'Al-Ihsan Model Academy')->first();
            $capital = School::withoutGlobalScopes()->where('name', 'Kano Capital International School')->first();

            $election->candidates()->createMany([
                ['name' => 'Alhaji Bashir Lawan', 'school_id' => $alIhsan?->id, 'statement' => 'Faster dues-to-service turnaround and a chapter legal clinic every term.', 'sort' => 1],
                ['name' => 'Hajiya Rabi Sule', 'school_id' => $capital?->id, 'statement' => 'Teacher training days in every LGA and fairer levies for small schools.', 'sort' => 2],
                ['name' => 'Malam Ibrahim Danladi', 'school_id' => null, 'statement' => 'A stronger voice for nursery and primary schools at the ministry.', 'sort' => 3],
            ]);
        }
    }
}
