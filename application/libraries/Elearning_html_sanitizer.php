<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Small allow-list sanitizer for teacher-authored rich text. It deliberately
 * removes scripts, event handlers, embedded documents and unsafe URL schemes.
 */
class Elearning_html_sanitizer
{
    public function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') return '';
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="nos-root">' . $html . '</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors(); libxml_use_internal_errors($previous);
        $root = $dom->getElementById('nos-root');
        if (!$root) return '';
        $allowed = ['p', 'br', 'strong', 'b', 'em', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'a', 'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'code', 'pre', 'span', 'hr'];
        $blocked = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'option', 'link', 'meta', 'base', 'svg', 'math'];
        foreach (iterator_to_array($root->getElementsByTagName('*')) as $node) {
            $tag = strtolower($node->nodeName);
            if (in_array($tag, $blocked, true)) { $node->parentNode->removeChild($node); continue; }
            if (!in_array($tag, $allowed, true)) {
                $text = $dom->createTextNode($node->textContent);
                $node->parentNode->replaceChild($text, $node);
                continue;
            }
            foreach (iterator_to_array($node->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                $value = trim($attribute->value);
                $keep = false;
                if ($tag === 'a' && $name === 'href') $keep = $this->safeUrl($value, ['http', 'https', 'mailto']);
                elseif ($tag === 'a' && in_array($name, ['title', 'target'], true)) $keep = $name === 'title' || $value === '_blank';
                elseif ($tag === 'a' && $name === 'rel') $keep = true;
                elseif ($tag === 'img' && $name === 'src') $keep = $this->safeUrl($value, ['http', 'https'], true);
                elseif ($tag === 'img' && in_array($name, ['alt', 'title', 'width', 'height'], true)) $keep = true;
                elseif (in_array($tag, ['td', 'th'], true) && in_array($name, ['colspan', 'rowspan'], true)) $keep = true;
                if (!$keep) $node->removeAttribute($attribute->name);
            }
            if ($tag === 'a' && $node->getAttribute('target') === '_blank' && stripos($node->getAttribute('rel'), 'noopener') === false) $node->setAttribute('rel', 'noopener noreferrer');
        }
        $html = '';
        foreach ($root->childNodes as $child) $html .= $dom->saveHTML($child);
        return $html;
    }

    private function safeUrl(string $url, array $schemes, bool $relative = false): bool
    {
        if ($url === '') return false;
        if (preg_match('/[\x00-\x1F\x7F]/', $url)) return false;
        if ($relative && strncmp($url, '/', 1) === 0 && strncmp($url, '//', 2) !== 0) return true;
        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme'])) return false;
        return in_array(strtolower($parts['scheme']), $schemes, true);
    }
}
