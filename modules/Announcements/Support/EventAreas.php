<?php

namespace Modules\Announcements\Support;

use App\Enums\ScopeLevel;
use App\Models\Chapter;
use App\Models\State;
use App\Support\Scope\ActiveContext;

/**
 * Where in the org chain an executive may organise events: national can
 * pick anywhere, a state itself or one of its chapters, a chapter itself.
 * A chapter event also records its state, so state executives see it.
 */
class EventAreas
{
    /** @var array<string, string>|null */
    private ?array $options = null;

    public function __construct(private readonly ActiveContext $context) {}

    /**
     * @return array<string, string> "national" | "state:{id}" | "chapter:{id}" => label
     */
    public function options(): array
    {
        if ($this->options !== null) {
            return $this->options;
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

            default:
                break;
        }

        return $this->options = $options;
    }

    public function default(): ?string
    {
        return array_key_first($this->options());
    }

    /**
     * Columns for an area key the active role may use.
     *
     * @return array{level: string, state_id: int|null, chapter_id: int|null}
     */
    public function resolve(string $key): array
    {
        abort_unless(array_key_exists($key, $this->options()), 403);

        if ($key === 'national') {
            return ['level' => 'national', 'state_id' => null, 'chapter_id' => null];
        }

        [$type, $id] = explode(':', $key, 2);

        if ($type === 'state') {
            return ['level' => 'state', 'state_id' => (int) $id, 'chapter_id' => null];
        }

        $chapter = Chapter::query()->findOrFail((int) $id, ['id', 'state_id']);

        return ['level' => 'chapter', 'state_id' => $chapter->state_id, 'chapter_id' => $chapter->id];
    }
}
