<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Modules\Announcements\Models\NewsPost;
use Modules\Announcements\Support\Markdown;

function newsPost(array $attributes = []): NewsPost
{
    return NewsPost::query()->create([
        'title' => 'Dues reminder',
        'category' => 'news',
        'body' => 'Please pay before the AGM.',
        'audience' => 'public',
        'level' => 'national',
        'author_id' => User::factory()->create()->id,
        'published_at' => now()->subHour(),
        ...$attributes,
    ]);
}

function newsForm(array $overrides = []): array
{
    return [
        'title' => 'Third-term calendar',
        'category' => 'circular',
        'audience' => 'public',
        'excerpt' => 'Resumption and vacation dates.',
        'body' => "## Dates\n\n- Resumption: 6 April",
        'action' => 'publish',
        ...$overrides,
    ];
}

// ---------------------------------------------------------------- writing

it('lets a chapter executive publish news for their own chapter only', function () {
    $org = membershipOrg();
    $this->actingAsRole(Role::ChapterExecutive, $org['kanoChapter']->id);

    $this->post(route('news.store'), newsForm(['area' => 'chapter:'.$org['kanoChapter']->id]))
        ->assertRedirect(route('news.manage'));

    $post = NewsPost::query()->where('title', 'Third-term calendar')->sole();
    expect($post->level)->toBe('chapter')
        ->and($post->chapter_id)->toBe($org['kanoChapter']->id)
        ->and($post->state_id)->toBe($org['kano']->id)
        ->and($post->category)->toBe('circular')
        ->and($post->isPublished())->toBeTrue();

    // Another chapter is not on offer, and another area's posts are out of reach.
    $this->post(route('news.store'), newsForm(['area' => 'chapter:'.$org['katsinaNorth']->id]))->assertSessionHasErrors('area');

    $other = newsPost(['level' => 'chapter', 'state_id' => $org['katsina']->id, 'chapter_id' => $org['katsinaNorth']->id]);
    $this->get(route('news.edit', $other))->assertForbidden();
    $this->put(route('news.update', $other), newsForm())->assertForbidden();
    $this->delete(route('news.destroy', $other))->assertForbidden();

    $this->get(route('news.manage'))->assertOk()->assertSee('Third-term calendar')->assertDontSee($other->title);
});

it('schedules a post for later, keeps drafts private, and unpublishes', function () {
    $this->actingAsRole(Role::NationalExecutive);

    $at = now()->addDays(2)->setTime(9, 0);
    $this->post(route('news.store'), newsForm(['publish_at' => $at->timezone(config('app.timezone'))->format('Y-m-d\TH:i')]))
        ->assertRedirect(route('news.manage', ['tab' => 'scheduled']));

    $post = NewsPost::query()->sole();
    expect($post->isScheduled())->toBeTrue()->and($post->isPublished())->toBeFalse();

    // Editors can preview it; the public cannot see it yet.
    $this->get(route('news.show', $post))->assertOk()->assertSee('Scheduled for');
    auth()->logout();
    $this->get(route('news.show', $post))->assertNotFound();
    $this->get(route('news.index'))->assertDontSee('Third-term calendar');

    $this->travelTo($at->copy()->addMinute());
    $this->get(route('news.index'))->assertSee('Third-term calendar');
});

it('saves drafts and lets editors delete posts', function () {
    $this->actingAsRole(Role::NationalExecutive);

    $this->post(route('news.store'), newsForm(['action' => 'draft']))->assertRedirect(route('news.manage', ['tab' => 'drafts']));
    $post = NewsPost::query()->sole();
    expect($post->published_at)->toBeNull();

    $this->get(route('news.manage', ['tab' => 'drafts']))->assertOk()->assertSee('Third-term calendar');

    $this->delete(route('news.destroy', $post))->assertRedirect(route('news.manage'));
    expect(NewsPost::query()->count())->toBe(0);
});

it('attaches files and a cover, and serves them to readers', function () {
    $this->actingAsRole(Role::NationalExecutive);

    $this->post(route('news.store'), newsForm([
        'files' => [UploadedFile::fake()->create('Third term circular.pdf', 120, 'application/pdf')],
        'cover' => UploadedFile::fake()->image('cover.png', 1200, 675),
    ]))->assertSessionHasNoErrors();

    $post = NewsPost::query()->sole();
    $file = $post->getFirstMedia('files');
    expect($file)->not->toBeNull()->and($file->name)->toBe('Third term circular')
        ->and($post->hasCover())->toBeTrue();

    auth()->logout();
    $this->get(route('news.show', $post))->assertOk()->assertSee('Third term circular')->assertSee(route('news.file', [$post, $file]), false);
    $this->get(route('news.file', [$post, $file]))->assertOk()->assertDownload('third-term-circular.pdf');
    $this->get($post->coverUrl())->assertOk();

    // A media id from another post is not served through this one.
    $other = newsPost();
    $this->get(route('news.file', [$other, $file]))->assertNotFound();
});

it('refuses unsafe uploads and too many files', function () {
    $this->actingAsRole(Role::NationalExecutive);

    $this->post(route('news.store'), newsForm(['files' => [UploadedFile::fake()->create('run.exe', 10, 'application/x-msdownload')]]))
        ->assertSessionHasErrors('files.0');

    $six = collect(range(1, 6))->map(fn ($i) => UploadedFile::fake()->create("file-$i.pdf", 10, 'application/pdf'))->all();
    $this->post(route('news.store'), newsForm(['files' => $six]))->assertSessionHasErrors('files');
});

// ---------------------------------------------------------------- reading

it('renders Markdown safely', function () {
    $html = (string) Markdown::render("# Big\n\n**bold** <script>alert(1)</script> [x](javascript:alert(1))\nnext line");

    expect($html)->toContain('<h2>Big</h2>')
        ->toContain('<strong>bold</strong>')
        ->toContain('<br>')
        ->not->toContain('<script')
        ->not->toContain('javascript:');
});

it('shows the article page with its body, byline and more news', function () {
    $post = newsPost(['title' => 'Platform is live', 'body' => "## Getting started\n\n- Pay dues online", 'excerpt' => 'One home for every chapter.']);
    newsPost(['title' => 'Older story', 'published_at' => now()->subDays(3)]);

    $this->get(route('news.show', $post))
        ->assertOk()
        ->assertSee('Platform is live')
        ->assertSee('<h2>Getting started</h2>', false)
        ->assertSee('NAPPS National')
        ->assertSee('1 min read')
        ->assertSee('More from NAPPS')
        ->assertSee('Older story')
        ->assertSee('<meta property="og:title"', false);
});

it('keeps members-only posts for members', function () {
    $post = newsPost(['title' => 'Members circular', 'audience' => 'members', 'body' => 'Secret dues schedule']);
    $file = $post->addMedia(UploadedFile::fake()->create('schedule.pdf', 10, 'application/pdf'))->toMediaCollection('files');

    // Guests: not listed; the link shows a sign-in prompt, not the story.
    $this->get(route('news.index'))->assertDontSee('Members circular');
    $this->get(route('news.show', $post))->assertOk()->assertSee('This update is for member schools')->assertDontSee('Secret dues schedule');
    $this->get(route('news.file', [$post, $file]))->assertNotFound();

    // Parents are signed in but are not members.
    $this->actingAsRole(Role::Parent);
    $this->get(route('news.show', $post))->assertOk()->assertDontSee('Secret dues schedule');

    $org = membershipOrg();
    $this->actingAsRole(Role::Proprietor, memberSchool($org['kanoChapter'])->id);
    $this->get(route('news.index'))->assertSee('Members circular');
    $this->get(route('news.show', $post))->assertOk()->assertSee('Secret dues schedule');
    $this->get(route('news.file', [$post, $file]))->assertOk();
});

it('filters news by category and search, with pinned posts first', function () {
    newsPost(['title' => 'Pinned welcome', 'pinned' => true, 'published_at' => now()->subWeek()]);
    newsPost(['title' => 'Fresh circular', 'category' => 'circular']);

    $this->get(route('news.index'))->assertOk()->assertSeeInOrder(['Pinned welcome', 'Fresh circular']);
    $this->get(route('news.index', ['category' => 'circular']))->assertSee('Fresh circular')->assertDontSee('Pinned welcome');
    $this->get(route('news.index', ['q' => 'welcome']))->assertSee('Pinned welcome')->assertDontSee('Fresh circular');
});

it('previews Markdown for editors only', function () {
    $this->postJson(route('markdown.preview'), ['body' => '**hi**'])->assertUnauthorized();

    $this->actingAsRole(Role::Parent);
    $this->postJson(route('markdown.preview'), ['body' => '**hi**'])->assertForbidden();

    $this->actingAsRole(Role::NationalExecutive);
    $this->postJson(route('markdown.preview'), ['body' => '**hi**'])->assertOk()->assertJson(['html' => "<p><strong>hi</strong></p>\n"]);
});
