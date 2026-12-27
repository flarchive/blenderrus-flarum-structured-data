<?php

/*
 * Copyright (c) 2026 Grigoriy Skidan
 * SPDX-License-Identifier: MIT
 */

namespace BlenderRUS\StructuredData;

use Flarum\Frontend\Document;
use Flarum\Http\RequestUtil;
use Flarum\Http\UrlGenerator;
use Flarum\Settings\SettingsRepositoryInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AddStructuredData
{
    private const PREFIX = 'blenderrus-structured-data.';

    public function __construct(
        private UrlGenerator $urls,
        private SettingsRepositoryInterface $settings,
    ) {
    }

    public function __invoke(Document $document, ServerRequestInterface $request): void
    {
        $api = $document->payload['apiDocument'] ?? null;
        if (!isset($api->data) || !RequestUtil::getActor($request)->isGuest()
            || preg_match('/\b(noindex|none)\b/i', $document->meta['robots'] ?? '')) {
            return;
        }

        $data = $api->data;
        if (is_array($data) && (($data[0]->type ?? null) !== 'discussions')) {
            return;
        }
        $type = is_array($data) ? 'lists' : match ($data->type ?? '') {
            'discussions' => 'discussions',
            'users' => 'profiles',
            default => null,
        };
        if (!$type || !$this->settings->get(self::PREFIX.$type)) {
            return;
        }

        $exclude = $this->settings->get(self::PREFIX.'excluded_users', '').','.
            $this->settings->get(self::PREFIX.'site_excluded_users', '');
        $builder = new SchemaBuilder($this->urls, $api->included ?? [], $exclude);
        $schema = match ($type) {
            'discussions' => $builder->discussion($data, $api->meta->pagePostIds ?? [], $document->page ?? 1),
            'profiles' => $builder->profile($data),
            'lists' => $builder->discussionList($data),
        };

        if ($schema) {
            $json = json_encode(['@context' => 'https://schema.org'] + $schema,
                JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
            $document->head['blenderrus-structured-data'] = '<script type="application/ld+json">'.$json.'</script>';
        }
    }
}
