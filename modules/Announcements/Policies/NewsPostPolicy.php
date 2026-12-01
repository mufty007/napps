<?php

namespace Modules\Announcements\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Support\Scope\ActiveContext;
use Modules\Announcements\Models\NewsPost;

/**
 * - manage: executives with "announcements.send" at or above the post's area
 *   (national everything, a state its own and its chapters', a chapter its own).
 * - view: published public posts for anyone; members-only posts for members;
 *   drafts and scheduled posts for their managers (preview).
 */
class NewsPostPolicy
{
    public function __construct(private readonly ActiveContext $context) {}

    public function manage(User $user, NewsPost $post): bool
    {
        return $this->context->allows('announcements.send') && $post->isManageableBy($this->context);
    }

    public function view(?User $user, NewsPost $post): bool
    {
        if ($user !== null && $this->manage($user, $post)) {
            return true;
        }

        if (! $post->isPublished()) {
            return false;
        }

        return ! $post->isMembersOnly() || self::isMember($this->context);
    }

    /** Proprietors, staff and executives; not parents or the public. */
    public static function isMember(ActiveContext $context): bool
    {
        return $context->role() !== null && $context->role() !== Role::Parent;
    }
}
