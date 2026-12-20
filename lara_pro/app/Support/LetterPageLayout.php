<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use Barryvdh\DomPDF\Facade\Pdf;

final class LetterPageLayout
{
    /** @return array<int, array{body: string, first: bool, last: bool}> */
    public static function pages(array $letter): array
    {
        $blocks = self::blocks((string) ($letter['body'] ?? ''));
        $pages = [];
        $cursor = 0;
        $fitCache = [];
        $fits = static function (string $body, bool $first, bool $last) use ($letter, &$fitCache): bool {
            $key = ($first ? '1' : '0').($last ? '1' : '0').sha1($body);

            return $fitCache[$key] ??= self::fitsOnPage($letter, $body, $first, $last);
        };

        while ($cursor < count($blocks)) {
            $first = $pages === [];
            $remaining = array_slice($blocks, $cursor);
            if ($fits(self::join($remaining), $first, true)) {
                $pages[] = ['body' => self::join($remaining), 'first' => $first, 'last' => true];
                break;
            }

            $maximum = count($remaining) - 1;
            $low = 1;
            $high = $maximum;
            $take = 0;
            while ($low <= $high) {
                $middle = intdiv($low + $high, 2);
                if ($fits(self::join(array_slice($remaining, 0, $middle)), $first, false)) {
                    $take = $middle;
                    $low = $middle + 1;
                } else {
                    $high = $middle - 1;
                }
            }

            if ($take === 0) {
                $parts = self::splitBlock($blocks[$cursor]);
                if (count($parts) > 1) {
                    array_splice($blocks, $cursor, 1, $parts);
                    continue;
                }
                $take = 1;
            }

            $pages[] = [
                'body' => self::join(array_slice($blocks, $cursor, $take)),
                'first' => $first,
                'last' => false,
            ];
            $cursor += $take;
        }

        return $pages ?: [['body' => '', 'first' => true, 'last' => true]];
    }

    private static function fitsOnPage(array $letter, string $body, bool $first, bool $last): bool
    {
        $letter = array_merge([
            'document_type' => 'Official Letter',
            'date_label' => '',
            'recipient_name' => '',
            'recipient_role' => '',
            'recipient_company' => '',
            'recipient_address' => '',
            'subject' => '',
            'greeting' => 'Dear Sir/Madam,',
            'closing' => 'Kind regards,',
            'signatory_name' => '',
            'signatory_title' => '',
        ], $letter);
        $measurements = [];
        $pdf = Pdf::loadView('admin.letters.pdf', [
            'letter' => $letter,
            'pages' => [['body' => $body, 'first' => $first, 'last' => $last]],
            'backgroundSrc' => null,
        ])->setPaper('a4', 'portrait');
        $dompdf = $pdf->getDomPDF();
        DocumentTypography::registerDompdfFonts($dompdf);
        DocumentTypography::useCssLineHeights($dompdf);
        $dompdf->setCallbacks([['event' => 'end_frame', 'f' => static function ($frame) use (&$measurements): void {
            $node = $frame->get_node();
            if (! $node instanceof DOMElement) {
                return;
            }
            $classes = explode(' ', $node->getAttribute('class'));
            foreach (['letter-content', 'letter-body', 'letter-signoff'] as $class) {
                if (in_array($class, $classes, true)) {
                    $measurements[$class] = $frame->get_position('y') + $frame->get_padding_box()['h'];
                }
            }
        }]]);
        $dompdf->render();

        $end = $measurements[$last ? 'letter-signoff' : 'letter-body'] ?? INF;
        $safeBottom = $measurements['letter-content'] ?? -INF;

        return $dompdf->getCanvas()->get_page_count() === 1 && $end <= $safeBottom - 3;
    }

    /** @return list<string> */
    private static function blocks(string $body): array
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div>'.$body.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $blocks = [];
        $inline = '';
        $flushInline = static function () use (&$inline, &$blocks): void {
            if (trim(strip_tags($inline)) !== '') {
                $blocks[] = '<p>'.$inline.'</p>';
            }
            $inline = '';
        };

        foreach ($document->documentElement->childNodes as $node) {
            if ($node instanceof DOMElement && in_array($node->tagName, ['ul', 'ol'], true)) {
                $flushInline();
                $number = max(1, (int) $node->getAttribute('start'));
                foreach ($node->childNodes as $item) {
                    if ($item instanceof DOMElement && $item->tagName === 'li') {
                        $blocks[] = self::listOpen($node->tagName, $number).$document->saveHTML($item).'</'.$node->tagName.'>';
                        $number++;
                    }
                }
            } elseif ($node instanceof DOMElement && $node->tagName === 'p') {
                $flushInline();
                $blocks[] = $document->saveHTML($node);
            } else {
                $inline .= $node instanceof DOMElement ? $document->saveHTML($node) : e($node->textContent);
            }
        }
        $flushInline();

        return $blocks;
    }

    /**
     * Concatenate blocks for one page. Each list item is its own block so it
     * can move between pages; consecutive items of the same list are merged
     * back into one list so spacing and numbering read as a single list.
     *
     * @param  list<string>  $blocks
     */
    private static function join(array $blocks): string
    {
        $html = '';
        $open = null;

        foreach ($blocks as $block) {
            $list = self::listBlock($block);
            $continues = $list !== null && $open !== null && ! $list['continued'] && $list['tag'] === $open['tag']
                && ($list['tag'] === 'ul' || $list['start'] === $open['next']);

            if ($continues) {
                $html = substr($html, 0, -strlen('</'.$open['tag'].'>')).$list['items'].'</'.$open['tag'].'>';
                $open['next']++;

                continue;
            }

            $html .= $block;
            $open = $list !== null && ! $list['continued']
                ? ['tag' => $list['tag'], 'next' => $list['start'] + 1]
                : null;
        }

        return $html;
    }

    /** @return array{tag: string, start: int, continued: bool, items: string}|null */
    private static function listBlock(string $block): ?array
    {
        if (! preg_match('~^<(ul|ol)((?:\s+[a-z-]+="[^"]*")*)>(.*)</\1>$~s', $block, $match)) {
            return null;
        }

        preg_match('~\sstart="(\d+)"~', $match[2], $start);

        return [
            'tag' => $match[1],
            'start' => max(1, (int) ($start[1] ?? 1)),
            'continued' => str_contains($match[2], 'data-continued'),
            'items' => $match[3],
        ];
    }

    private static function listOpen(string $tag, int $number, bool $continued = false): string
    {
        $attributes = $tag === 'ol' && $number > 1 ? ' start="'.$number.'"' : '';

        return '<'.$tag.$attributes.($continued ? ' data-continued="1"' : '').'>';
    }

    /**
     * Split one block that cannot fit on a page into two halves at a word
     * boundary, keeping bold, italic, underline and line breaks, and keeping
     * a list item inside its list (the second half continues without a marker).
     *
     * @return list<string>
     */
    private static function splitBlock(string $block): array
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div>'.$block.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = null;
        foreach ($document->documentElement->childNodes as $node) {
            if ($node instanceof DOMElement) {
                $root = $node;
                break;
            }
        }

        if ($root === null) {
            return [$block];
        }

        $list = self::listBlock($block);
        $content = $root;
        if ($list !== null) {
            foreach ($root->childNodes as $node) {
                if ($node instanceof DOMElement && $node->tagName === 'li') {
                    $content = $node;
                    break;
                }
            }
        }

        $pieces = [];
        self::collectPieces($content, [], $pieces);

        $wordIndexes = array_keys(array_filter($pieces, static fn (array $piece): bool => ! $piece['br'] && trim($piece['text']) !== ''));
        if (count($wordIndexes) < 2) {
            if ($wordIndexes === []) {
                return [$block];
            }

            // One very long word: split its characters in half.
            $index = $wordIndexes[0];
            $text = $pieces[$index]['text'];
            if (mb_strlen(trim($text)) < 2) {
                return [$block];
            }
            $middle = intdiv(mb_strlen($text), 2);
            array_splice($pieces, $index, 1, [
                ['text' => mb_substr($text, 0, $middle), 'tags' => $pieces[$index]['tags'], 'br' => false],
                ['text' => mb_substr($text, $middle), 'tags' => $pieces[$index]['tags'], 'br' => false],
            ]);
            $splitAt = $index + 1;
        } else {
            $splitAt = $wordIndexes[intdiv(count($wordIndexes), 2)];
        }

        $first = self::renderPieces(array_slice($pieces, 0, $splitAt));
        $second = self::renderPieces(array_slice($pieces, $splitAt));

        if ($list !== null) {
            return [
                self::listOpen($list['tag'], $list['start'], $list['continued']).'<li>'.$first.'</li></'.$list['tag'].'>',
                self::listOpen($list['tag'], $list['start'], true).'<li>'.$second.'</li></'.$list['tag'].'>',
            ];
        }

        return ['<p>'.$first.'</p>', '<p>'.$second.'</p>'];
    }

    /**
     * Flatten inline content into word-sized pieces, each carrying the inline
     * formatting tags that wrap it.
     *
     * @param  list<string>  $tags
     * @param  list<array{text: string, tags: list<string>, br: bool}>  $pieces
     */
    private static function collectPieces(DOMNode $node, array $tags, array &$pieces): void
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                foreach (preg_split('/(?<=\s)(?=\S)/u', (string) $child->nodeValue) ?: [] as $word) {
                    if ($word !== '') {
                        $pieces[] = ['text' => $word, 'tags' => $tags, 'br' => false];
                    }
                }
            } elseif ($child instanceof DOMElement) {
                if ($child->tagName === 'br') {
                    $pieces[] = ['text' => '', 'tags' => $tags, 'br' => true];
                } else {
                    self::collectPieces($child, in_array($child->tagName, ['strong', 'em', 'u'], true) ? [...$tags, $child->tagName] : $tags, $pieces);
                }
            }
        }
    }

    /** @param  list<array{text: string, tags: list<string>, br: bool}>  $pieces */
    private static function renderPieces(array $pieces): string
    {
        $html = '';
        $open = [];

        foreach ($pieces as $piece) {
            $common = 0;
            while ($common < count($open) && $common < count($piece['tags']) && $open[$common] === $piece['tags'][$common]) {
                $common++;
            }
            while (count($open) > $common) {
                $html .= '</'.array_pop($open).'>';
            }
            foreach (array_slice($piece['tags'], $common) as $tag) {
                $html .= '<'.$tag.'>';
                $open[] = $tag;
            }

            $html .= $piece['br'] ? '<br>' : e($piece['text']);
        }

        while ($open !== []) {
            $html .= '</'.array_pop($open).'>';
        }

        return trim($html);
    }
}
