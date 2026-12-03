<?php

namespace Packages\Articles\Services;

/**
 * Allowlist-based HTML sanitizer for article body content (XSS hardening).
 */
class HtmlSanitizer
{
    /** @var list<string> */
    private array $allowedTags = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'blockquote',
        'ul', 'ol', 'li', 'a', 'img', 'h2', 'h3', 'h4',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'div', 'span', 'pre', 'code', 'hr',
    ];

    /** @var array<string, list<string>> */
    private array $allowedAttributes = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan'],
        'div' => ['class', 'style'],
        'span' => ['class', 'style'],
        'p' => ['class', 'style'],
        'h2' => ['class'],
        'h3' => ['class'],
        'h4' => ['class'],
        'table' => ['class'],
        'blockquote' => ['class'],
    ];

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $wrapped = '<?xml encoding="UTF-8"><div id="kpa-sanitize-root">'.$html.'</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $root = $dom->getElementById('kpa-sanitize-root');
        if (! $root) {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            return '';
        }

        $this->cleanNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $output;
    }

    private function cleanNode(\DOMNode $node): void
    {
        if (! $node->hasChildNodes()) {
            return;
        }

        /** @var list<\DOMNode> $children */
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);

                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE) {
                $node->removeChild($child);

                continue;
            }

            /** @var \DOMElement $child */
            $tag = strtolower($child->tagName);

            if (! in_array($tag, $this->allowedTags, true)) {
                // Drop dangerous containers entirely; unwrap harmless unknown wrappers.
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'link', 'meta', 'form'], true)) {
                    $node->removeChild($child);
                } else {
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                }

                continue;
            }

            $this->cleanAttributes($child, $tag);
            $this->cleanNode($child);
        }
    }

    private function cleanAttributes(\DOMElement $el, string $tag): void
    {
        $allowed = $this->allowedAttributes[$tag] ?? [];
        $toRemove = [];

        foreach ($el->attributes ?? [] as $attr) {
            $name = strtolower($attr->name);
            if (! in_array($name, $allowed, true)) {
                $toRemove[] = $name;

                continue;
            }

            $value = trim($attr->value);

            if (in_array($name, ['href', 'src'], true)) {
                if ($this->isDangerousUrl($value)) {
                    $toRemove[] = $name;

                    continue;
                }
            }

            if ($name === 'style') {
                $safe = $this->sanitizeStyle($value);
                if ($safe === '') {
                    $toRemove[] = $name;
                } else {
                    $el->setAttribute('style', $safe);
                }
            }

            if ($name === 'target' && $value === '_blank') {
                $el->setAttribute('rel', 'noopener noreferrer');
            }
        }

        foreach ($toRemove as $name) {
            $el->removeAttribute($name);
        }
    }

    private function isDangerousUrl(string $url): bool
    {
        if ($url === '' || str_starts_with($url, '#')) {
            return false;
        }

        $lower = strtolower($url);
        if (preg_match('/^\s*(javascript|data|vbscript)\s*:/i', $lower)) {
            return true;
        }

        return false;
    }

    private function sanitizeStyle(string $style): string
    {
        // Only allow text-align for Quill alignment
        $allowed = [];
        if (preg_match('/text-align\s*:\s*(left|right|center|justify)\s*;?/i', $style, $m)) {
            $allowed[] = 'text-align: '.strtolower($m[1]);
        }

        return implode('; ', $allowed);
    }
}
