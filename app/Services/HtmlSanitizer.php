<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike',
        'h1', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote',
        'pre', 'code', 'a', 'span',
    ];

    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed',
        'svg', 'math', 'form', 'input', 'textarea', 'button',
    ];

    public function sanitize(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        if ($raw === '<p><br></p>' || $raw === '<p></p>') {
            return '';
        }

        $previousErrorSetting = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<div>'.$raw.'</div>';
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?>'.$wrapped,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorSetting);

        $root = $dom->getElementsByTagName('div')->item(0);
        if (! $root) {
            return e(strip_tags($raw));
        }

        $this->cleanNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        $cleaned = trim($output);
        if ($cleaned === '<p><br></p>' || $cleaned === '<p></p>') {
            return '';
        }

        return $cleaned;
    }

    private function cleanNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! ($child instanceof DOMElement)) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }

            $this->cleanNode($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $this->cleanAttributes($child, $tag);
        }
    }

    private function cleanAttributes(DOMElement $element, string $tag): void
    {
        $toRemove = [];
        foreach ($element->attributes as $attr) {
            $name = strtolower($attr->nodeName);
            if ($tag === 'a' && $name === 'href') {
                if (! $this->isSafeUrl($attr->nodeValue)) {
                    $toRemove[] = $attr->nodeName;
                }
                continue;
            }

            if ($name === 'class') {
                $safeClasses = collect(preg_split('/\s+/', (string) $attr->nodeValue) ?: [])
                    ->filter(fn ($cls) => str_starts_with($cls, 'ql-'))
                    ->implode(' ');
                if ($safeClasses !== '') {
                    $element->setAttribute('class', $safeClasses);
                    continue;
                }
            }

            $toRemove[] = $attr->nodeName;
        }

        foreach ($toRemove as $attrName) {
            $element->removeAttribute($attrName);
        }

        if ($tag === 'a' && $element->hasAttribute('href')) {
            $element->setAttribute('target', '_blank');
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function isSafeUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return false;
        }

        if (str_starts_with($trimmed, '/') || str_starts_with($trimmed, '#')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }
}
