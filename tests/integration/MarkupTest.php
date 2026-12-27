<?php

/*
 * Copyright (c) 2026 Grigoriy Skidan
 * SPDX-License-Identifier: MIT
 */

namespace BlenderRUS\StructuredData\Tests\integration;

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;

final class MarkupTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->extension('blenderrus-structured-data');
        $time = '2026-01-01 10:00:00';
        $posts = [];
        for ($i = 1; $i <= 23; ++$i) {
            $posts[] = [
                'id' => $i, 'number' => $i, 'discussion_id' => 1,
                'created_at' => $time, 'user_id' => $i === 2 ? 1 : 2,
                'type' => 'comment', 'content' => "<t>Message $i</t>",
                'hidden_at' => $i === 3 ? $time : null,
            ];
        }
        $posts[0]['content'] = '<t>Тест &lt;/script&gt; &amp; text</t>';
        $this->prepareDatabase([
            'users' => [$this->normalUser()],
            'discussions' => [[
                'id' => 1, 'title' => 'Test thread', 'slug' => 'test-thread',
                'created_at' => $time, 'last_posted_at' => $time,
                'user_id' => 2, 'first_post_id' => 1, 'last_post_id' => 23,
                'last_post_number' => 23, 'comment_count' => 22,
            ]],
            'posts' => $posts,
        ]);
    }

    private function schema(string $path, array $options = []): ?array
    {
        $response = $this->send($this->request('GET', $path, $options)->withHeader('Accept', 'text/html'));
        self::assertSame(200, $response->getStatusCode());
        $html = (string) $response->getBody();
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches);
        self::assertLessThanOrEqual(1, count($matches[1]));

        return isset($matches[1][0]) ? json_decode($matches[1][0], true, flags: JSON_THROW_ON_ERROR) : null;
    }

    public function testGuestDiscussion(): void
    {
        $data = $this->schema('/d/1-test-thread');
        self::assertSame('DiscussionForumPosting', $data['@type']);
        self::assertSame('Тест </script> & text', $data['text']);
        self::assertSame('http://localhost/u/normal', $data['author']['url']);
        self::assertSame(21, $data['commentCount']);
        self::assertSame('http://localhost/d/1-test-thread/2', $data['comment'][0]['url']);
        self::assertSame(array_map(fn ($n) => "Message $n", [2, ...range(4, 21)]), array_column($data['comment'], 'text'));
        self::assertArrayNotHasKey('dateModified', $data);
    }

    public function testPermalinkToLastPage(): void
    {
        $data = $this->schema('/d/1-test-thread/23');
        self::assertSame('http://localhost/d/1-test-thread', $data['url']);
        self::assertSame($data['url'].'?page=2', $data['mainEntityOfPage']);
        self::assertArrayNotHasKey('text', $data);
        self::assertSame(['Message 22', 'Message 23'], array_column($data['comment'], 'text'));
    }

    public function testProfile(): void
    {
        $data = $this->schema('/u/normal');
        self::assertSame('ProfilePage', $data['@type']);
        self::assertSame(['@type' => 'Person', 'name' => 'normal', 'url' => 'http://localhost/u/normal'], $data['mainEntity']);
    }

    public function testIndex(): void
    {
        $data = $this->schema('/');
        self::assertSame('ItemList', $data['@type']);
        self::assertSame('Test thread', $data['itemListElement'][0]['name']);
    }

    public function testExcludedUser(): void
    {
        $this->setting('blenderrus-structured-data.excluded_users', 'other, NORMAL');
        self::assertNull($this->schema('/d/1-test-thread'));
        self::assertNull($this->schema('/u/normal'));
        self::assertNull($this->schema('/'));
    }

    public function testAdministrator(): void
    {
        self::assertNull($this->schema('/d/1-test-thread', ['authenticatedAs' => 1]));
    }

    public function testSwitch(): void
    {
        $this->setting('blenderrus-structured-data.discussions', '0');
        self::assertNull($this->schema('/d/1-test-thread'));
    }

    public function testSiteExclusionAndAdminExclusionAreAdditive(): void
    {
        $this->setting('blenderrus-structured-data.site_excluded_users', 'normal');
        $this->setting('blenderrus-structured-data.excluded_users', 'other');
        self::assertNull($this->schema('/d/1-test-thread'));
    }

    public function testLikes(): void
    {
        $this->extension('flarum-likes');
        $this->prepareDatabase(['post_likes' => [['post_id' => 2, 'user_id' => 2]]]);
        $data = $this->schema('/d/1-test-thread');
        self::assertSame('https://schema.org/LikeAction', $data['comment'][0]['interactionStatistic'][0]['interactionType']);
        self::assertSame(1, $data['comment'][0]['interactionStatistic'][0]['userInteractionCount']);
    }

    public function testHiddenTopic(): void
    {
        $this->database()->table('discussions')->where('id', 1)->update(['hidden_at' => '2026-01-02 12:00:00']);
        $response = $this->send($this->request('GET', '/d/1-test-thread')->withHeader('Accept', 'text/html'));
        self::assertSame(404, $response->getStatusCode());
        self::assertStringNotContainsString('application/ld+json', (string) $response->getBody());
    }

    public function testQueryStringIsNotPartOfTheDiscussionUrl(): void
    {
        $data = $this->schema('/d/1-test-thread?utm_source=example');
        self::assertSame('http://localhost/d/1-test-thread', $data['url']);
        self::assertSame($data['url'], $data['mainEntityOfPage']);
    }

    public function testExcludedReplyDoesNotHideTheDiscussion(): void
    {
        $this->setting('blenderrus-structured-data.excluded_users', 'admin');
        $data = $this->schema('/d/1-test-thread');
        self::assertSame('Message 4', $data['comment'][0]['text']);
    }
}
