<?php

/*
 * This file is part of fof/pinned-posts.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\PinnedPosts\Filter;

use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\Filter\FilterInterface;
use Flarum\Search\SearchState;
use Flarum\Search\ValidateFilterTrait;
use Illuminate\Database\Eloquent\Builder;

/**
 * Matches the same posts as the discussion's pinnedPosts relationship, which leaves out hidden ones.
 *
 * @implements FilterInterface<DatabaseSearchState>
 */
class PinnedFilter implements FilterInterface
{
    use ValidateFilterTrait;

    public function getFilterKey(): string
    {
        return 'pinned';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        // The trait's asBool() takes only "1"; API clients also send "true".
        $pinned = filter_var($this->asString($value), FILTER_VALIDATE_BOOLEAN) !== $negate;

        $state->getQuery()->where(function (Builder $query) use ($pinned) {
            $pinned
                ? $query->whereNotNull('posts.pinned_at')->whereNull('posts.hidden_at')
                : $query->whereNull('posts.pinned_at')->orWhereNotNull('posts.hidden_at');
        });
    }
}
