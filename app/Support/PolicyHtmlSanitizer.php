<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans owner-written policy HTML (from the rich text editor) before it is stored
 * and shown publicly. Only basic document formatting survives; scripts, styles,
 * event handlers, images, iframes and unsafe link schemes are removed.
 */
class PolicyHtmlSanitizer
{
    public const MAX_INPUT_LENGTH = 100_000;

    private ?HtmlSanitizer $sanitizer = null;

    public function clean(?string $html): ?string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return null;
        }

        $clean = $this->sanitizer()->sanitize($html);

        // Editors sometimes emit non-breaking spaces for ordinary spaces.
        $clean = str_replace(["\u{00A0}", '&nbsp;'], ' ', $clean);
        // Drop empty paragraphs/headings left behind by the editor.
        $clean = preg_replace('#<(p|h2|h3|h4)>\s*(<br\s*/?>)?\s*</\1>#i', '', $clean) ?? $clean;
        $clean = trim($clean);

        // Nothing readable left (e.g. "<p><br></p>") -> treat as not written.
        return trim(html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5)) === '' ? null : $clean;
    }

    private function sanitizer(): HtmlSanitizer
    {
        if ($this->sanitizer) {
            return $this->sanitizer;
        }

        $config = (new HtmlSanitizerConfig())
            // Unknown tags are unwrapped (text kept); dangerous ones are dropped entirely.
            ->defaultAction(HtmlSanitizerAction::Block)
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('h2')
            ->allowElement('h3')
            ->allowElement('h4')
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('u')
            ->allowElement('s')
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('blockquote')
            ->allowElement('hr')
            ->allowElement('a', ['href', 'title'])
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowRelativeLinks(false)
            ->forceAttribute('a', 'rel', 'nofollow noopener noreferrer')
            ->forceAttribute('a', 'target', '_blank')
            ->withMaxInputLength(self::MAX_INPUT_LENGTH);

        foreach (['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'math', 'form', 'input', 'button', 'select', 'textarea', 'img', 'video', 'audio', 'head', 'title', 'meta', 'link'] as $element) {
            $config = $config->dropElement($element);
        }

        return $this->sanitizer = new HtmlSanitizer($config);
    }
}
