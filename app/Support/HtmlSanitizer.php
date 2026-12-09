<?php

namespace App\Support;

/**
 * Minimal allow-list sanitizer for admin-authored page content.
 * Strips scripts, event handlers and javascript: URLs.
 */
class HtmlSanitizer
{
    protected const ALLOWED = '<p><br><strong><b><em><i><u><h2><h3><h4><ul><ol><li><a><blockquote><hr><span><table><thead><tbody><tr><th><td>';

    public static function clean(?string $html): string
    {
        $html = strip_tags((string) $html, self::ALLOWED);

        // Remove event handler and style attributes.
        $html = preg_replace('/\s+(on\w+|style)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);

        // Neutralise dangerous URL schemes.
        $html = preg_replace('/(href|src)\s*=\s*(["\']?)\s*(javascript|data|vbscript):[^"\'>\s]*\2/i', '$1="#"', $html);

        return trim((string) $html);
    }

    /**
     * Convert plain text with blank-line paragraphs into HTML paragraphs.
     */
    public static function fromText(string $text): string
    {
        return collect(preg_split('/\R{2,}/', trim($text)))
            ->map(fn ($p) => '<p>'.nl2br(e(trim($p))).'</p>')
            ->implode("\n");
    }
}
