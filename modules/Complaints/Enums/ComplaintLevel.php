<?php

namespace Modules\Complaints\Enums;

use App\Enums\Role;

/**
 * Who is handling a complaint. Complaints climb this ladder when they are
 * escalated: chapter → state → national, with the legal panel beside it.
 */
enum ComplaintLevel: string
{
    case Chapter = 'chapter';
    case State = 'state';
    case National = 'national';
    case Legal = 'legal';

    public function label(): string
    {
        return match ($this) {
            self::Chapter => __('Chapter'),
            self::State => __('State'),
            self::National => __('National'),
            self::Legal => __('Legal panel'),
        };
    }

    /** "Your chapter executives", for the school's side of the screen. */
    public function handlerLabel(): string
    {
        return match ($this) {
            self::Chapter => __('Chapter executives'),
            self::State => __('State executives'),
            self::National => __('National secretariat'),
            self::Legal => __('Legal panel'),
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Chapter => __('Best for most matters. Your chapter knows the area and can mediate.'),
            self::State => __('When the chapter could not help, or the complaint is about the chapter.'),
            self::National => __('Matters of national policy, or when the state could not help.'),
            self::Legal => __('You need legal advice, a letter from a lawyer or representation.'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Chapter => 'map-pin',
            self::State => 'map',
            self::National => 'landmark',
            self::Legal => 'scale',
        };
    }

    /** Position on the ladder (legal sits at the top). */
    public function rank(): int
    {
        return match ($this) {
            self::Chapter => 1,
            self::State => 2,
            self::National => 3,
            self::Legal => 4,
        };
    }

    /** The executive role that works complaints at this level (legal is handled by the assigned lawyer). */
    public function role(): ?Role
    {
        return match ($this) {
            self::Chapter => Role::ChapterExecutive,
            self::State => Role::StateExecutive,
            self::National => Role::NationalExecutive,
            self::Legal => null,
        };
    }

    /** The level an executive role works at. */
    public static function forRole(?Role $role): ?self
    {
        return match ($role) {
            Role::ChapterExecutive => self::Chapter,
            Role::StateExecutive => self::State,
            Role::NationalExecutive, Role::Secretariat => self::National,
            Role::LegalPanel => self::Legal,
            default => null,
        };
    }

    /**
     * Levels above this one that a complaint can be escalated to.
     *
     * @return list<self>
     */
    public function above(): array
    {
        return array_values(array_filter(self::cases(), fn (self $level) => $level->rank() > $this->rank()));
    }
}
