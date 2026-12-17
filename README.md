# FoF Pinned Posts

![License](https://img.shields.io/badge/license-MIT-blue.svg) [![Latest Stable Version](https://img.shields.io/packagist/v/fof/pinned-posts.svg)](https://packagist.org/packages/fof/pinned-posts) [![OpenCollective](https://img.shields.io/badge/opencollective-fof-blue.svg)](https://opencollective.com/fof/donate)

A [Flarum](https://flarum.org) extension. Pin the most useful replies of a discussion so readers find them right below the first post.

![Pinned posts shown below the first post of a discussion](https://raw.githubusercontent.com/FriendsOfFlarum/pinned-posts/2.x/screenshots/pinned-posts.png)

- Moderators and admins pin or unpin a reply from its controls menu (**Pin to top** / **Unpin**).
- Pinned replies appear in a **Pinned posts** section directly below the first post, in discussion order, each with a short excerpt and a link to jump to it. More than three collapse behind **Show more**.
- In the discussion itself, a pinned reply is labelled **Pinned by {user}**. Anyone who can see the post can see who pinned it.
- The author is notified when their post is pinned (an in-forum alert, which they can turn off in their notification settings).
- Only visible replies can be pinned: not the first post, event posts or hidden posts. A hidden post that was already pinned can still be unpinned, and is left out of the section.

![A pinned reply's label, and the Pin to top control of another reply](https://raw.githubusercontent.com/FriendsOfFlarum/pinned-posts/2.x/screenshots/pin-control.png)

On a phone:

![The pinned posts section and the Pin to top control, on a phone](https://raw.githubusercontent.com/FriendsOfFlarum/pinned-posts/2.x/screenshots/mobile.png)

### Settings and permissions

- **Pin posts** permission (Moderate section), given to Moderators by default. It can be scoped to tags.
- **Maximum pinned posts per discussion**, 5 by default. Each pinned post is loaded with its discussion, so keep this small.

### Integrations

- [Realtime](https://docs.flarum.org/extensions/realtime): signed-in readers see pins and unpins appear without reloading.
- [Audit](https://docs.flarum.org/extensions/audit): pins and unpins are logged as `post.pinned` and `post.unpinned`.
- [MCP](https://github.com/flarum/mcp): AI assistants connected by someone who can pin posts are told how to pin, unpin and list them.
- [Best Answer](https://github.com/FriendsOfFlarum/best-answer): a pinned post that is also the best answer is left out of the section, as it's already shown in the first post. It stays pinned.

### API

- `PATCH /api/posts/{id}` with `{"data": {"type": "posts", "id": "{id}", "attributes": {"isPinned": true}}}` pins a post (`false` unpins it).
- Posts have `isPinned`, `pinnedAt` and a `pinnedBy` relationship.
- `GET /api/posts?filter[discussion]={id}&filter[pinned]=true` lists a discussion's pinned posts, leaving out hidden ones. Use `false` for the rest.
- Discussions have `canPinPosts` and a `pinnedPosts` relationship, included by default when showing a discussion.

### Installation

Requires Flarum 2.1.0-beta.5 or later.

```sh
composer require fof/pinned-posts:"*"
```

### Updating

```sh
composer update fof/pinned-posts
php flarum migrate
php flarum cache:clear
```

### Links

[![OpenCollective](https://img.shields.io/badge/donate-friendsofflarum-44AEE5?style=for-the-badge&logo=open-collective)](https://opencollective.com/fof/donate)

- [Packagist](https://packagist.org/packages/fof/pinned-posts)
- [GitHub](https://github.com/FriendsOfFlarum/pinned-posts)
- [Discuss](https://discuss.flarum.org/d/40709-fof-pinned-posts)

An extension by [FriendsOfFlarum](https://github.com/FriendsOfFlarum).
