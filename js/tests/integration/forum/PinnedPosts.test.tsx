import bootstrapForum from '@flarum/jest-config/src/bootstrap/forum';
import app from 'flarum/forum/app';
import Extend from 'flarum/common/extenders';
import DiscussionModel from 'flarum/common/models/Discussion';
import type Discussion from 'flarum/common/models/Discussion';
import type Post from 'flarum/common/models/Post';
import mq from 'mithril-query';
import extend from '../../../src/forum/extend';
import PinnedPosts from '../../../src/forum/components/PinnedPosts';
import { canTogglePin, syncPinnedRelationship, visiblePinnedPosts } from '../../../src/forum/pinnedPosts';

const post = (id: number, attributes: Record<string, unknown> = {}) => ({
  type: 'posts',
  id: String(id),
  attributes: { number: id, contentType: 'comment', contentHtml: `<p>Reply ${id}</p>`, createdAt: '2026-12-01T10:00:00Z', ...attributes },
  relationships: { discussion: { data: { type: 'discussions', id: '1' } }, user: { data: { type: 'users', id: '2' } } },
});

// jsdom has no innerText, which core's getPlainContent() reads.
if (!('innerText' in HTMLElement.prototype)) {
  Object.defineProperty(HTMLElement.prototype, 'innerText', {
    get(this: HTMLElement) {
      return this.textContent;
    },
  });
}

beforeAll(() => {
  bootstrapForum();
  app.bootExtensions({ 'fof-pinned-posts': { extend } });
  app.boot();
  app.translator.addTranslations({
    'fof-pinned-posts.forum.pinned_posts.heading': '{count, plural, one {Pinned post} other {Pinned posts}}',
    'fof-pinned-posts.forum.pinned_posts.show_more_button': 'Show {count} more',
    'fof-pinned-posts.forum.pinned_posts.show_less_button': 'Show less',
    'fof-pinned-posts.forum.pinned_posts.jump_button': 'Jump to post',
    'fof-pinned-posts.forum.post.pinned': 'Pinned',
  });

  app.store.pushPayload({
    data: {
      type: 'discussions',
      id: '1',
      attributes: { title: 'Email setup', slug: '1-email-setup', canPinPosts: true },
      relationships: {
        firstPost: { data: { type: 'posts', id: '1' } },
        pinnedPosts: { data: ['6', '3', '5', '4', '7'].map((id) => ({ type: 'posts', id })) },
        posts: { data: ['1', '2', '3', '4', '5', '6', '7', '8', '9'].map((id) => ({ type: 'posts', id })) },
      },
    },
    included: [
      { type: 'users', id: '2', attributes: { username: 'alice', displayName: 'alice', slug: 'alice' } },
      post(1),
      post(2),
      post(3, { isPinned: true }),
      post(4, { isPinned: true }),
      post(5, { isPinned: true, hiddenAt: '2026-12-02T10:00:00Z' }),
      post(6, { isPinned: true }),
      post(7, { isPinned: true }),
      post(9, { isApproved: false }),
      { type: 'posts', id: '8', attributes: { number: 8, contentType: 'discussionRenamed' }, relationships: { discussion: { data: { type: 'discussions', id: '1' } } } },
    ],
  });
});

const discussion = () => app.store.getById<Discussion>('discussions', '1')!;
const getPost = (id: string) => app.store.getById<Post>('posts', id)!;

it('lists visible pinned posts in discussion order, leaving out hidden ones', () => {
  expect(visiblePinnedPosts(discussion()).map((p) => p.id())).toEqual(['3', '4', '6', '7']);
});

it('offers the pin control only on replies that can be pinned', () => {
  expect(canTogglePin(getPost('1'))).toBe(false); // first post
  expect(canTogglePin(getPost('8'))).toBe(false); // event post
  expect(canTogglePin(getPost('2'))).toBe(true);
  expect(canTogglePin(getPost('9'))).toBe(false); // awaiting approval
  expect(canTogglePin(getPost('5'))).toBe(true); // hidden, but pinned: can still be unpinned
});

it('collapses to three previews with a toggle for the rest', () => {
  const output = mq(PinnedPosts, { discussion: discussion() });

  expect(output.find('.PinnedPostPreview')).toHaveLength(3);
  output.should.contain('Reply 3');
  output.should.contain('Show 1 more');

  output.click('.PinnedPosts-toggle');

  expect(output.find('.PinnedPostPreview')).toHaveLength(4);
  output.should.contain('Show less');
});

it('leaves out the best answer, which fof/best-answer already shows under the first post', () => {
  // Registered here so the tests above run as on a forum without fof/best-answer.
  new Extend.Model(DiscussionModel).hasOne('bestAnswerPost').extend(app, { name: 'fof-best-answer', exports: {} });

  discussion().pushData({
    attributes: { hasBestAnswer: 4 },
    relationships: { bestAnswerPost: { data: { type: 'posts', id: '4' } } },
  });
  expect(visiblePinnedPosts(discussion()).map((p) => p.id())).toEqual(['3', '6', '7']);

  // It isn't shown in a hidden first post.
  getPost('1').pushAttributes({ hiddenAt: '2026-12-02T10:00:00Z' });
  expect(visiblePinnedPosts(discussion()).map((p) => p.id())).toEqual(['3', '4', '6', '7']);
  getPost('1').pushAttributes({ hiddenAt: null });

  // Nor in a first post that isn't number 1, which flarum/gdpr can leave by deleting a user's posts.
  getPost('1').pushAttributes({ number: 2 });
  expect(visiblePinnedPosts(discussion()).map((p) => p.id())).toEqual(['3', '4', '6', '7']);
  getPost('1').pushAttributes({ number: 1 });

  discussion().pushAttributes({ hasBestAnswer: false });
  expect(visiblePinnedPosts(discussion()).map((p) => p.id())).toEqual(['3', '4', '6', '7']);
});

it('mirrors a pin and an unpin in the discussion relationship', () => {
  const reply = getPost('2');

  reply.pushAttributes({ isPinned: true });
  syncPinnedRelationship(discussion(), reply);
  expect(visiblePinnedPosts(discussion()).map((p) => p.id())).toEqual(['2', '3', '4', '6', '7']);

  reply.pushAttributes({ isPinned: false });
  syncPinnedRelationship(discussion(), reply);
  expect(visiblePinnedPosts(discussion()).map((p) => p.id())).toEqual(['3', '4', '6', '7']);
});

it('leaves out a pinned post that was removed from the stream', () => {
  discussion().removePost('7');

  expect(visiblePinnedPosts(discussion()).map((p) => p.id())).toEqual(['3', '4', '6']);
});
