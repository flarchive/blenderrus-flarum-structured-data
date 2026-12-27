<?php

/*
 * Copyright (c) 2026 Grigoriy Skidan
 * SPDX-License-Identifier: MIT
 */

use BlenderRUS\StructuredData\AddStructuredData;
use Flarum\Extend;

return [
    (new Extend\Frontend('forum'))->content(AddStructuredData::class),
    (new Extend\Frontend('admin'))->js(__DIR__.'/js/admin.js'),
    new Extend\Locales(__DIR__.'/locale'),
    (new Extend\Settings())
        ->default('blenderrus-structured-data.discussions', '1')
        ->default('blenderrus-structured-data.profiles', '1')
        ->default('blenderrus-structured-data.lists', '1'),
];
