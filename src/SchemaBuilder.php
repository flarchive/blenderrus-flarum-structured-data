<?php

/*
 * Copyright (c) 2026 Grigoriy Skidan
 * SPDX-License-Identifier: MIT
 */

namespace BlenderRUS\StructuredData;

use Flarum\Frontend\Document;
use Flarum\Http\UrlGenerator;
use stdClass;

/** A single guest API document. Never fetch extra posts or private user attributes. */
final class SchemaBuilder
{
    /** @var array<string, array<int|string, stdClass>> */
    private array $resources = [];

    /** @var list<string> */
    private array $excluded;

    /** @param stdClass[] $included */
    public function __construct(private UrlGenerator $urls, array $included, string $exclude)
    {
        foreach ($included as $resource) {
            $this->resources[$resource->type][$resource->id] = $resource;
        }
        $this->excluded = array_map('trim', explode(',', mb_strtolower($exclude)));
    }

    /** @return array<string, mixed>|null */
    private function person(?stdClass $user): ?array
    {
        $a = $user->attributes ?? null;
        if (empty($a->displayName) || empty($a->username) || in_array(mb_strtolower($a->username), $this->excluded, true)) {
            return null;
        }
        $person = ['@type' => 'Person', 'name' => $a->displayName];
        if (!empty($a->slug)) {
            $person['url'] = $this->urls->to('forum')->route('user', ['username' => $a->slug]);
        }

        return $person;
    }

    /** @return array<string, mixed>|null */
    private function author(stdClass $resource): ?array
    {
        $id = $resource->relationships->user->data->id ?? null;

        return $this->person($this->resources['users'][$id] ?? null);
    }

    /** @return array<string, mixed>|null */
    public function profile(stdClass $user): ?array
    {
        $person = $this->person($user);
        if (!isset($person['url'])) {
            return null;
        }

        return ['@type' => 'ProfilePage', 'url' => $person['url'], 'mainEntity' => $person];
    }

    private function discussionUrl(stdClass $topic): ?string
    {
        $a = $topic->attributes;
        if (empty($a->slug) || empty($a->title) || ($a->isHidden ?? false) || ($a->isPrivate ?? false)
            || !($a->isApproved ?? true) || !$this->author($topic)) {
            return null;
        }

        return $this->urls->to('forum')->route('discussion', ['id' => $a->slug]);
    }

    /**
     * @param stdClass[] $topics
     * @return array<string, mixed>|null
     */
    public function discussionList(array $topics): ?array
    {
        $items = [];
        foreach ($topics as $topic) {
            if (($topic->type ?? '') !== 'discussions' || !($url = $this->discussionUrl($topic))) {
                continue;
            }
            $items[] = [
                '@type' => 'ListItem',
                'position' => count($items) + 1,
                'name' => $topic->attributes->title,
                'url' => $url,
            ];
        }

        return $items ? ['@type' => 'ItemList', 'itemListElement' => $items] : null;
    }

    /**
     * @param array<int|string> $pageIds
     * @return array<string, mixed>|null
     */
    public function discussion(stdClass $topic, array $pageIds, int $page): ?array
    {
        $url = $this->discussionUrl($topic);
        $firstId = $topic->relationships->firstPost->data->id ?? null;
        $first = $this->resources['posts'][$firstId] ?? null;
        if (!$url || !$first || !$pageIds) {
            return null;
        }

        // Flarum also includes the first and last posts and sometimes quoted posts.
        // On later pages link to the original without copying off-page text.
        $onPage = in_array($firstId, $pageIds, true);
        $opening = $this->post($first, $topic, $onPage);
        if (!$opening || (!$onPage && $page === 1)) {
            return null;
        }
        $a = $topic->attributes;
        $schema = [
            '@type' => 'DiscussionForumPosting',
            'mainEntityOfPage' => Document::setPageParam($url, $page),
            'url' => $url,
            'headline' => $a->title,
        ] + $opening;
        if (isset($a->commentCount)) {
            $schema['commentCount'] = max(0, $a->commentCount - 1);
        }
        if (isset($a->viewCount) && is_int($a->viewCount) && $a->viewCount >= 0) {
            $schema['interactionStatistic'][] = $this->counter('ViewAction', $a->viewCount);
        }
        foreach ($pageIds as $id) {
            $post = $this->resources['posts'][$id] ?? null;
            if (!$post || $id === $firstId || empty($post->attributes->number)) {
                continue;
            }
            if ($reply = $this->post($post, $topic, true)) {
                $schema['comment'][] = [
                    '@type' => 'Comment',
                    'url' => $this->urls->to('forum')->route('discussion', ['id' => $a->slug, 'near' => $post->attributes->number]),
                ] + $reply;
            }
        }

        return $onPage || isset($schema['comment']) ? $schema : null;
    }

    /** @return array<string, mixed>|null */
    private function post(stdClass $post, stdClass $topic, bool $includeContent): ?array
    {
        $a = $post->attributes;
        if (($post->relationships->discussion->data->id ?? null) !== $topic->id
            || ($a->contentType ?? '') !== 'comment' || empty($a->createdAt)
            || ($a->isHidden ?? false) || ($a->renderFailed ?? false) || !($a->isApproved ?? true)
            || !($author = $this->author($post))) {
            return null;
        }

        $data = ['author' => $author, 'datePublished' => $a->createdAt];
        if (!$includeContent) {
            return $data;
        }
        $content = PostContent::extract($a->contentHtml ?? '');
        if (!$content) {
            return null;
        }
        if (!empty($a->editedAt) && $a->editedAt !== $a->createdAt) {
            $data['dateModified'] = $a->editedAt;
        }
        if (isset($a->likesCount) && $a->likesCount > 0) {
            $data['interactionStatistic'][] = $this->counter('LikeAction', $a->likesCount);
        }

        return $data + $content;
    }

    /** @return array<string, int|string> */
    private function counter(string $action, int $count): array
    {
        return ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/'.$action, 'userInteractionCount' => $count];
    }
}
