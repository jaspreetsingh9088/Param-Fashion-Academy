<?php
/** Allow-list HTML sanitizer for rich text saved from the admin editor. */

function clean_html(string $html): string {
    $html = trim($html);
    if ($html === '') return '';
    $allowed = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'h2' => ['id'], 'h3' => ['id'], 'h4' => ['id'], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
        'a' => ['href', 'title', 'target', 'rel'], 'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'figure' => [], 'figcaption' => [], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
        'hr' => [], 'span' => [], 'code' => [], 'pre' => [],
    ];
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('__root');
    if (!$root) return '';
    $walk = function (DOMNode $node) use (&$walk, $allowed, $doc) {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'svg', 'math'], true)) {
                    $node->removeChild($child); continue;
                }
                if ($tag === 'h1') { // only one H1 per page: demote
                    $h2 = $doc->createElement('h2');
                    while ($child->firstChild) $h2->appendChild($child->firstChild);
                    $node->replaceChild($h2, $child); $child = $h2; $tag = 'h2';
                }
                if (!isset($allowed[$tag])) {
                    $walk($child);
                    while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                    $node->removeChild($child); continue;
                }
                foreach (iterator_to_array($child->attributes) as $attr) {
                    $name = strtolower($attr->name);
                    if (!in_array($name, $allowed[$tag], true)) { $child->removeAttribute($attr->name); continue; }
                    if (in_array($name, ['href', 'src'], true)) {
                        $v = trim($attr->value);
                        if (!preg_match('#^(https?://|/|mailto:|tel:|\#|[a-z0-9_\-./]+$)#i', $v) || preg_match('#^\s*(javascript|data|vbscript):#i', $v)) {
                            $child->removeAttribute($attr->name);
                        }
                    }
                }
                if ($tag === 'a') {
                    $href = $child->getAttribute('href');
                    $internal = $href === '' || preg_match('#^(/|\#|tel:|mailto:)#', $href) || (setting('site_url') && strpos($href, (string)setting('site_url')) === 0);
                    if ($internal) { $child->removeAttribute('target'); $child->removeAttribute('rel'); }
                    elseif ($child->getAttribute('target') === '_blank') $child->setAttribute('rel', 'noopener');
                }
                if ($tag === 'img' && !$child->hasAttribute('loading')) $child->setAttribute('loading', 'lazy');
                $walk($child);
            } elseif ($child instanceof DOMComment) {
                $node->removeChild($child);
            }
        }
    };
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
    return trim($out);
}

/** Plain text field: strip tags, trim, limit length. */
function clean_text($s, int $max = 500): string {
    $s = trim(strip_tags((string)$s));
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s) ?? '';
    return mb_substr($s, 0, $max);
}
