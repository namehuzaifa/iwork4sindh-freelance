<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Text with simple formatting from the editor (public/assets/js/editor.js): paragraphs, bold, italic, underline,
 * two heading sizes, lists and quotes. It is saved as HTML that clean() rebuilt from scratch: only the tags below,
 * never an attribute, so no link, picture, style or script can get through. Text saved before the editor existed
 * is plain and is shown as paragraphs.
 */
class RichText
{
    /** Tags that hold lines of text. "div" comes from browsers that use it for a new line; it becomes a paragraph. */
    private const BLOCKS = ['p' => 'p', 'div' => 'p', 'h1' => 'h3', 'h2' => 'h3', 'h3' => 'h3', 'h4' => 'h4', 'h5' => 'h4', 'h6' => 'h4', 'blockquote' => 'blockquote', 'pre' => 'p'];

    private const LISTS = ['ul', 'ol'];

    private const INLINE = ['strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em', 'u' => 'u'];

    /** Dropped with everything inside them. */
    private const DROP = ['script', 'style', 'template', 'noscript', 'iframe', 'object', 'embed', 'svg', 'math', 'head', 'title', 'meta', 'link',
        'img', 'picture', 'video', 'audio', 'canvas', 'input', 'button', 'select', 'textarea', 'form', 'frame', 'frameset', 'applet', 'base', 'map', 'area'];

    /** Saved HTML always starts with one of these, so plain text from before the editor is told apart. */
    private const SAVED = '/^<(p|h3|h4|ul|ol|blockquote)>/';

    /** The value to save: clean HTML, or null when there is no text. Plain text becomes paragraphs. */
    public static function clean(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if ($value[0] !== '<') {
            $html = self::fromPlain($value); // the editor always sends tags first; anything else is plain text
        } else {
            $dom = new DOMDocument;
            $previous = libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="UTF-8"><body>'.$value.'</body>', LIBXML_NONET | LIBXML_NOBLANKS);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $body = $dom->getElementsByTagName('body')->item(0);
            $html = $body ? self::blocks($body) : '';
        }

        // Empty lines a person left at the start or end go; several in a row in between become one
        $html = preg_replace('#(<p>(\s|<br>)*</p>)+$#u', '', preg_replace('#^(<p>(\s|<br>)*</p>)+#u', '', $html));
        $html = preg_replace('#(<p>(\s|<br>)*</p>)+#u', '<p><br></p>', $html);

        return self::text($html) === '' ? null : $html;
    }

    /** The words without formatting: for excerpts, emails, counting and search snippets. */
    public static function text(?string $value): string
    {
        $value = (string) $value;
        if (! preg_match(self::SAVED, $value)) {
            return trim($value);
        }
        $value = preg_replace(['#<br>#', '#<li>#', '#</(p|h3|h4|li|blockquote|ul|ol)>|<(ul|ol)>#'], ["\n", '• ', "\n"], $value);
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace(["/[ \t]+\n/", "/\n{3,}/"], ["\n", "\n\n"], $value));
    }

    /** Characters a reader sees, for the minimum and maximum lengths. */
    public static function length(?string $value): int
    {
        return mb_strlen(preg_replace('/\s+/u', ' ', self::text($value)));
    }

    /** One line for cards and lists. */
    public static function excerpt(?string $value, int $limit = 200): string
    {
        return Str::limit(Str::squish(self::text($value)), $limit);
    }

    /** Ready to print. Cleaned again on the way out, so nothing saved another way can slip through. */
    public static function html(?string $value): HtmlString
    {
        $value = (string) $value;

        return new HtmlString(preg_match(self::SAVED, $value) ? (string) self::clean($value) : self::fromPlain(trim($value)));
    }

    /** Cleans these fields of a request before it is validated. "jobs.*.description" cleans that field in every row of a list. */
    public static function prepare(Request $request, array $fields): void
    {
        $clean = fn ($value) => self::clean(is_string($value) ? $value : null);
        foreach ($fields as $field) {
            [$list, $key] = array_pad(explode('.*.', $field, 2), 2, null);
            if (! $request->has($list)) {
                continue;
            }
            $value = $request->input($list);
            $request->merge([$list => match (true) {
                $key === null => $clean($value),
                is_array($value) => array_map(fn ($row) => is_array($row) && isset($row[$key]) ? [$key => $clean($row[$key])] + $row : $row, $value),
                default => $value, // not a list: the validator says so
            }]);
        }
    }

    /** Paragraphs from text without tags: an empty line starts a new paragraph, a line break stays one. */
    public static function fromPlain(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        if ($text === '') {
            return '';
        }

        return collect(preg_split("/\n\s*\n/", $text))->map(fn ($p) => trim($p))->filter(fn ($p) => $p !== '')
            ->map(fn ($p) => '<p>'.preg_replace('/[ \t]*\n[ \t]*/', '<br>', e($p)).'</p>')->implode('');
    }

    /** Children of the body, a quote or a list item: blocks as they are, loose words gathered into paragraphs. */
    private static function blocks(DOMNode $parent, bool $inQuote = false): string
    {
        $out = '';
        $line = '';
        $flush = function () use (&$out, &$line) {
            if (trim(str_replace('<br>', '', $line)) !== '') {
                $out .= '<p>'.self::trimBreaks($line).'</p>';
            }
            $line = '';
        };
        foreach ($parent->childNodes as $node) {
            $tag = $node instanceof DOMElement ? strtolower($node->nodeName) : null;
            if ($tag !== null && in_array($tag, self::DROP, true)) {
                continue;
            }
            if ($tag !== null && isset(self::BLOCKS[$tag])) {
                $flush();
                $to = self::BLOCKS[$tag];
                if ($to === 'blockquote' && ! $inQuote) {
                    $inner = self::blocks($node, true);
                    $out .= $inner !== '' ? "<blockquote>{$inner}</blockquote>" : '';
                } elseif (self::hasBlockChild($node)) {
                    $out .= self::blocks($node, $inQuote); // e.g. a <div> around a list: keep what is inside
                } else {
                    $inner = self::trimBreaks(self::inline($node));
                    $out .= $to === 'blockquote' ? "<p>{$inner}</p>" : "<{$to}>{$inner}</{$to}>";
                }
            } elseif ($tag !== null && in_array($tag, self::LISTS, true)) {
                $flush();
                $out .= self::listHtml($node);
            } elseif ($tag === 'li') {
                $flush();
                $out .= self::listHtml($node->ownerDocument->createElement('ul')->appendChild($node->cloneNode(true))->parentNode);
            } else {
                $line .= self::inline($node);
            }
        }
        $flush();

        return $out;
    }

    private static function listHtml(DOMNode $list): string
    {
        $tag = strtolower($list->nodeName) === 'ol' ? 'ol' : 'ul';
        $items = '';
        foreach ($list->childNodes as $node) {
            if (! $node instanceof DOMElement) {
                if (trim($node->textContent) !== '') {
                    $items .= '<li>'.e(trim($node->textContent)).'</li>';
                }

                continue;
            }
            $name = strtolower($node->nodeName);
            if (in_array($name, self::DROP, true)) {
                continue;
            }
            if (in_array($name, self::LISTS, true)) {
                $items .= self::listHtml($node); // a nested list right inside the list: still shown

                continue;
            }
            $text = '';
            $nested = '';
            foreach ($node->childNodes as $child) {
                $childTag = $child instanceof DOMElement ? strtolower($child->nodeName) : null;
                if ($childTag !== null && in_array($childTag, self::DROP, true)) {
                    continue;
                }
                if ($childTag !== null && in_array($childTag, self::LISTS, true)) {
                    $nested .= self::listHtml($child);
                } elseif ($childTag !== null && isset(self::BLOCKS[$childTag])) {
                    $text .= ($text !== '' ? '<br>' : '').self::trimBreaks(self::inline($child));
                } else {
                    $text .= self::inline($child);
                }
            }
            $text = self::trimBreaks($text);
            if ($text !== '' || $nested !== '') {
                $items .= "<li>{$text}{$nested}</li>";
            }
        }

        return $items === '' ? '' : "<{$tag}>{$items}</{$tag}>";
    }

    /** Words with bold, italic, underline and line breaks. Anything else keeps only its words. */
    private static function inline(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return e(preg_replace('/[\x{00A0}\s]+/u', ' ', $node->textContent));
        }
        if (! $node instanceof DOMElement) {
            return '';
        }
        $tag = strtolower($node->nodeName);
        if (in_array($tag, self::DROP, true)) {
            return '';
        }
        if ($tag === 'br') {
            return '<br>';
        }
        $inner = '';
        foreach ($node->childNodes as $child) {
            $inner .= self::inline($child);
        }
        if (isset(self::INLINE[$tag]) && trim(strip_tags($inner)) !== '') {
            $to = self::INLINE[$tag];

            return "<{$to}>{$inner}</{$to}>";
        }
        if (isset(self::BLOCKS[$tag]) || $tag === 'li') {
            return $inner === '' ? '' : $inner.'<br>'; // a block inside a line: keep it on its own line
        }

        return $inner;
    }

    private static function hasBlockChild(DOMNode $node): bool
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && (isset(self::BLOCKS[strtolower($child->nodeName)]) || in_array(strtolower($child->nodeName), [...self::LISTS, 'li'], true))) {
                return true;
            }
        }

        return false;
    }

    private static function trimBreaks(string $html): string
    {
        return preg_replace('#^(\s|<br>)+|(\s|<br>)+$#u', '', $html);
    }
}
