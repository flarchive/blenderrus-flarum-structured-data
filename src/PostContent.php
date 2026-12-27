<?php

/*
 * Copyright (c) 2026 Grigoriy Skidan
 * SPDX-License-Identifier: MIT
 */

namespace BlenderRUS\StructuredData;

use DOMDocument;
use DOMElement;
use DOMXPath;

final class PostContent
{
    /** @return array{text?: string, image?: list<string>} */
    public static function extract(string $html): array
    {
        $dom = new DOMDocument();
        $dom->loadHTML('<meta charset="utf-8"><body>'.$html.'</body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//script|//style|//template|//*[@hidden]') ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $node->parentNode?->removeChild($node);
            }
        }

        $images = [];
        foreach ($dom->getElementsByTagName('img') as $img) {
            $src = $img->getAttribute('src');
            if (preg_match('/\bemoji\b/i', $img->getAttribute('class'))) {
                $img->parentNode?->insertBefore($dom->createTextNode($img->getAttribute('alt')), $img);
            } elseif (preg_match('~^https?://~i', $src) && filter_var($src, FILTER_VALIDATE_URL)) {
                $images[$src] = $src;
            }
        }

        // Separate blocks without breaking adjacent inline elements or losing indentation in code.
        foreach ($xpath->query('//br|//p|//div|//li|//blockquote|//pre|//tr|//td|//h1|//h2|//h3|//h4|//h5|//h6') ?: [] as $block) {
            if ($block instanceof DOMElement) {
                $block->appendChild($dom->createTextNode("\n"));
            }
        }

        $content = [];
        $text = trim($dom->textContent);
        if ($text !== '') {
            $content['text'] = $text;
        }
        if ($images) {
            $content['image'] = array_values($images);
        }

        return $content;
    }
}
