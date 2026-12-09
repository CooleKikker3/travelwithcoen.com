<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Converts a story's editor HTML to blocks the Android app can edit, and back.
 *
 *  - text:    paragraphs (blank line = new paragraph). Keeps the original HTML ("html") so bold/links survive
 *             as long as the text is not changed on the phone; a changed text becomes plain paragraphs.
 *  - heading: a sub-heading (h2/h3).
 *  - photo:   an image block (ImageBlock config: path, caption, alt, size, align, sensitive). The phone may
 *             send "photo" (the uuid of a photo it uploaded) instead of "path".
 *  - raw:     anything else (lists, quotes, collages…): shown on the phone, edited in the CMS, kept as it is.
 */
class StoryBlocks
{
    /** @return list<array<string, mixed>> */
    public static function fromHtml(?string $html): array
    {
        if (blank($html)) {
            return [];
        }

        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $body = $doc->getElementsByTagName('body')->item(0);

        $blocks = [];
        foreach ($body?->childNodes ?? [] as $node) {
            $outer = $doc->saveHTML($node);
            if ($node->nodeType === XML_TEXT_NODE) {
                if (trim($node->textContent) !== '') {
                    self::addText($blocks, trim($node->textContent), '<p>'.e(trim($node->textContent)).'</p>');
                }

                continue;
            }
            if (! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);
            if ($tag === 'p') {
                $text = self::text($node);
                if ($text !== '') {
                    self::addText($blocks, $text, $outer);
                }
            } elseif (in_array($tag, ['h1', 'h2', 'h3', 'h4'], true)) {
                $blocks[] = ['type' => 'heading', 'text' => trim($node->textContent), 'level' => $tag === 'h3' || $tag === 'h4' ? 3 : 2];
            } elseif ($tag === 'div' && $node->getAttribute('data-type') === 'customBlock' && $node->getAttribute('data-id') === 'image') {
                $config = json_decode($node->getAttribute('data-config'), true) ?: [];
                $path = is_array($config['path'] ?? null) ? (array_values($config['path'])[0] ?? null) : ($config['path'] ?? null);
                $blocks[] = ['type' => 'photo', 'path' => $path, 'url' => $path ? MediaStorage::url($path) : null] + array_intersect_key($config, array_flip(['caption', 'alt', 'size', 'align', 'sensitive']));
            } else {
                $blocks[] = ['type' => 'raw', 'html' => $outer, 'label' => self::rawLabel($node)];
            }
        }

        return $blocks;
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @param  callable(string): ?string  $photoPath  uuid of a photo uploaded from the phone → its stored path
     */
    public static function toHtml(array $blocks, callable $photoPath): string
    {
        $html = '';
        foreach ($blocks as $block) {
            $type = $block['type'] ?? null;
            if ($type === 'text') {
                $html .= filled($block['html'] ?? null)
                    ? $block['html']
                    : collect(preg_split('/\R\s*\R/', trim((string) ($block['text'] ?? ''))))->filter()
                        ->map(fn (string $p) => '<p>'.nl2br(e(trim($p)), false).'</p>')->join('');
            } elseif ($type === 'heading' && filled($block['text'] ?? null)) {
                $level = (int) ($block['level'] ?? 2) === 3 ? 3 : 2;
                $html .= "<h{$level}>".e(trim($block['text']))."</h{$level}>";
            } elseif ($type === 'photo') {
                $path = filled($block['photo'] ?? null) ? $photoPath($block['photo']) : ($block['path'] ?? null);
                if (! $path) {
                    continue;
                }
                $config = array_filter([
                    'path' => $path,
                    'caption' => $block['caption'] ?? null,
                    'alt' => $block['alt'] ?? null,
                    'size' => $block['size'] ?? null,
                    'align' => $block['align'] ?? null,
                ], fn ($v) => filled($v)) + ['sensitive' => (bool) ($block['sensitive'] ?? false)];
                $html .= '<div data-type="customBlock" data-config="'.e(json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)).'" data-id="image"></div>';
            } elseif ($type === 'raw') {
                $html .= (string) ($block['html'] ?? '');
            }
        }

        return $html !== '' ? $html : '<p></p>';
    }

    /** Consecutive paragraphs become one text block (separated by a blank line). */
    private static function addText(array &$blocks, string $text, string $html): void
    {
        $last = array_key_last($blocks);
        if ($last !== null && $blocks[$last]['type'] === 'text') {
            $blocks[$last]['text'] .= "\n\n".$text;
            $blocks[$last]['html'] .= $html;

            return;
        }
        $blocks[] = ['type' => 'text', 'text' => $text, 'html' => $html];
    }

    /** Text of a paragraph, with line breaks kept. */
    private static function text(DOMNode $node): string
    {
        return trim(self::rawText($node));
    }

    private static function rawText(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return $node->textContent;
        }
        if ($node instanceof DOMElement && strtolower($node->tagName) === 'br') {
            return '
';
        }
        $text = '';
        foreach ($node->childNodes as $child) {
            $text .= self::rawText($child);
        }

        return $text;
    }

    private static function rawLabel(DOMElement $node): string
    {
        return match (true) {
            $node->getAttribute('data-id') === 'collage' => 'Fotocollage',
            in_array(strtolower($node->tagName), ['ul', 'ol'], true) => 'Lijstje',
            strtolower($node->tagName) === 'blockquote' => 'Citaat',
            default => 'Opgemaakt stuk',
        };
    }
}
