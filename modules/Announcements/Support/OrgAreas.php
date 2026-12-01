<?php

namespace Modules\Announcements\Support;

use App\Enums\ScopeLevel;
use App\Models\Chapter;
use App\Models\School;
use App\Models\State;
use App\Support\Scope\ActiveContext;

/**
 * Where in the org chain the active role may publish (events, news, jobs):
 * national can pick anywhere, a state itself or one of its chapters, a
 * chapter itself. A chapter item also records its state, so state executives
 * see it. Job listings may also belong to a school (its proprietor posts them).
 */
class OrgAreas
{
    /** @var array<string, array<string, string>> */
    private array $options = [];

    public function __construct(private readonly ActiveContext $context) {}

    /**
     * @return array<string, string> "national" | "state:{id}" | "chapter:{id}" | "school:{id}" => label
     */
    public function options(bool $withSchool = false): array
    {
        $cacheKey = $withSchool ? 'school' : 'org';

        if (isset($this->options[$cacheKey])) {
            return $this->options[$cacheKey];
        }

        $options = [];

        switch ($this->context->level()) {
            case ScopeLevel::National:
                $options['national'] = __('NAPPS National');
                foreach (State::query()->orderBy('name')->get(['id', 'name']) as $state) {
                    $options['state:'.$state->id] = __(':name State', ['name' => $state->name]);
                }
                foreach (Chapter::query()->with('state:id,name')->orderBy('name')->get(['id', 'name', 'state_id']) as $chapter) {
                    $options['chapter:'.$chapter->id] = $chapter->name.' ('.$chapter->state?->name.')';
                }
                break;

            case ScopeLevel::State:
                $state = State::query()->find($this->context->stateId(), ['id', 'name']);
                if ($state) {
                    $options['state:'.$state->id] = __(':name State', ['name' => $state->name]);
                    foreach (Chapter::query()->where('state_id', $state->id)->orderBy('name')->get(['id', 'name']) as $chapter) {
                        $options['chapter:'.$chapter->id] = $chapter->name;
                    }
                }
                break;

            case ScopeLevel::Chapter:
                $chapter = Chapter::query()->find($this->context->chapterId(), ['id', 'name']);
                if ($chapter) {
                    $options['chapter:'.$chapter->id] = $chapter->name;
                }
                break;

            case ScopeLevel::School:
                $school = $withSchool ? School::query()->find($this->context->schoolId(), ['id', 'name']) : null;
                if ($school) {
                    $options['school:'.$school->id] = $school->name;
                }
                break;

            default:
                break;
        }

        return $this->options[$cacheKey] = $options;
    }

    public function default(bool $withSchool = false): ?string
    {
        return array_key_first($this->options($withSchool));
    }

    /**
     * Columns for an area key the active role may use.
     *
     * @return array{level: string, state_id: int|null, chapter_id: int|null, school_id?: int|null}
     */
    public function resolve(string $key, bool $withSchool = false): array
    {
        abort_unless(array_key_exists($key, $this->options($withSchool)), 403);

        if ($key === 'national') {
            return ['level' => 'national', 'state_id' => null, 'chapter_id' => null];
        }

        [$type, $id] = explode(':', $key, 2);

        if ($type === 'state') {
            return ['level' => 'state', 'state_id' => (int) $id, 'chapter_id' => null];
        }

        if ($type === 'school') {
            $school = School::query()->findOrFail((int) $id, ['id', 'state_id', 'chapter_id']);

            return ['level' => 'school', 'state_id' => $school->state_id, 'chapter_id' => $school->chapter_id, 'school_id' => $school->id];
        }

        $chapter = Chapter::query()->findOrFail((int) $id, ['id', 'state_id']);

        return ['level' => 'chapter', 'state_id' => $chapter->state_id, 'chapter_id' => $chapter->id];
    }

    /**
     * The area key an existing item sits in.
     */
    public static function keyFor(?string $level, ?int $stateId, ?int $chapterId, ?int $schoolId = null): ?string
    {
        return match ($level) {
            'national' => 'national',
            'state' => $stateId ? 'state:'.$stateId : null,
            'chapter' => $chapterId ? 'chapter:'.$chapterId : null,
            'school' => $schoolId ? 'school:'.$schoolId : null,
            default => null,
        };
    }
}
