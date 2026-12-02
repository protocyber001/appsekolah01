<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MarkdownHelper — Smart Markdown Parser untuk Forum
 * ═══════════════════════════════════════════════════════════════════════════
 * Parse basic Markdown syntax dengan aman (XSS-protected)
 * Syntax yang didukung:
 *   **text** → <strong>text</strong>
 *   *text* → <em>text</em>
 *   [text](url) → <a href="url">text</a>
 *   Newline → <br>
 * ═══════════════════════════════════════════════════════════════════════════
 */

class MarkdownHelper
{
    /**
     * Parse Markdown syntax dengan XSS protection
     *
     * @param string $text Teks dengan Markdown syntax
     *
     * @return string HTML yang sudah di-escape
     */
    public static function parse($text)
    {
        if (empty($text)) {
            return '';
        }

        // 1. HTML escape terlebih dahulu (XSS protection)
        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        // 2. Parse Markdown syntax
        // **text** → <strong>text</strong> (untuk bold)
        $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text);

        // *text* → <em>text</em> (untuk italic)
        // Perhatian: hindari conflict dengan ** (bold)
        // Jadi kita hanya replace * yang TIDAK double
        $text = preg_replace('/(?<!\*)\*([^\*]+)\*(?!\*)/s', '<em>$1</em>', $text);

        // [text](url) → <a href="url" target="_blank">text</a> (untuk link)
        // Validasi URL: http, https, atau relative path
        $text = preg_replace_callback(
            '/\[([^\]]+)\]\(([^\)]+)\)/s',
            function ($matches) {
                $linkText = $matches[1];
                $href = $matches[2];

                // Validasi URL (block javascript:, data:, dll)
                if (preg_match('/^(https?:\/\/|\/)/i', $href)) {
                    return '<a href="' . htmlspecialchars(
                        $href,
                        ENT_QUOTES,
                    ) . '" target="_blank">' . $linkText . '</a>';
                }
                // Jika URL invalid, return text aja
                return $linkText;
            },
            $text
        );

        // 3. Newline → <br> (harus di akhir agar tidak merusak tag HTML)
        $text = nl2br($text);

        return $text;
    }

    /**
     * Parse dengan limit length (untuk preview)
     *
     * @param string $text Teks dengan Markdown syntax
     * @param int $limit Jumlah karakter maksimal (0 = unlimited)
     *
     * @return string HTML yang sudah di-escape
     */
    public static function parsePreview($text, $limit = 200)
    {
        if (empty($text)) {
            return '';
        }

        // Truncate plain text terlebih dahulu
        $plainText = strip_tags($text);
        if ($limit > 0 && strlen($plainText) > $limit) {
            $text = substr($plainText, 0, $limit) . '...';
        }

        return self::parse($text);
    }
}
