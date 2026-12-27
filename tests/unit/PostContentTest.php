<?php

/*
 * Copyright (c) 2026 Grigoriy Skidan
 * SPDX-License-Identifier: MIT
 */

namespace BlenderRUS\StructuredData\Tests\unit;

use BlenderRUS\StructuredData\PostContent;
use PHPUnit\Framework\TestCase;

final class PostContentTest extends TestCase
{
    public function testFullText(): void
    {
        $text = str_repeat('длинное сообщение ', 500).'end';
        $html = '<p>Some<b>thing</b> &amp; text<br>next</p><p>'.$text.'</p>';
        self::assertSame("Something & text\nnext\n".$text, PostContent::extract($html)['text']);
    }

    public function testImagesAndEmoji(): void
    {
        $html = '<img class="emoji" alt="🔥" src="https://example.org/emoji.png">'
            .'<img src="https://example.org/a.png"><img src="javascript:invalid">';
        self::assertSame(['text' => '🔥', 'image' => ['https://example.org/a.png']], PostContent::extract($html));
    }

    public function testNonContent(): void
    {
        self::assertSame([], PostContent::extract('<script>secret</script><div hidden>secret</div><style>body{}</style>'));
    }
}
