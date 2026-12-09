<?php

/*
 * This file is part of fof/pinned-posts.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\PinnedPosts\Notification;

use Flarum\Database\AbstractModel;
use Flarum\Notification\AlertableInterface;
use Flarum\Notification\Blueprint\BlueprintInterface;
use Flarum\Post\Post;
use Flarum\User\User;

class PostPinnedBlueprint implements BlueprintInterface, AlertableInterface
{
    public function __construct(
        public Post $post,
        public ?User $actor
    ) {
    }

    public function getSubject(): ?AbstractModel
    {
        return $this->post;
    }

    public function getFromUser(): ?User
    {
        return $this->actor;
    }

    public function getData(): mixed
    {
        return null;
    }

    public static function getType(): string
    {
        return 'postPinned';
    }

    public static function getSubjectModel(): string
    {
        return Post::class;
    }
}
