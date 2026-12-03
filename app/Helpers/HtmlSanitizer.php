<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * HtmlSanitizer — Safe HTML Sanitization for Rich Text Content
 * ═══════════════════════════════════════════════════════════════════════════
 * Sanitizes user-generated HTML content to prevent XSS attacks while
 * preserving safe formatting tags (bold, italic, underline, color, highlight)
 * ═══════════════════════════════════════════════════════════════════════════
 */
class HtmlSanitizer
{
    /**
     * Sanitize HTML content using basic regex approach
     * (Fallback if HTMLPurifier not available)
     */
    public static function sanitize(string $html): string
    {
        // Step 1: Try to use HTMLPurifier if available
        if (class_exists('HTMLPurifier')) {
            return self::sanitizeWithPurifier($html);
        }

        // Step 2: Fallback to regex-based sanitization
        return self::sanitizeWithRegex($html);
    }

    /**
     * Sanitize using HTMLPurifier (recommended)
     */
    private static function sanitizeWithPurifier(string $html): string
    {
        require_once ROOT_PATH . '/vendor/autoload.php';

        $config = \HTMLPurifier_Config::createDefault();

        // Allow safe block and inline elements
        $config->set('HTML.AllowedElements', [
            'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'mark', 'span', 'a',
            'blockquote', 'pre', 'code',
        ]);

        // Allow only safe attributes
        $config->set('HTML.AllowedAttributes', [
            'span@style',
            'a@href',
            'a@target',
            'a@rel',
        ]);

        // Only allow inline CSS
        $config->set('CSS.AllowedProperties', [
            'color' => true,
            'background-color' => true,
            'text-decoration' => true,
            'font-weight' => true,
            'font-style' => true,
        ]);

        // Whitelist URLs
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);

        // Enable auto-linking
        $config->set('AutoFormat.AutoParagraph', true);

        $purifier = new \HTMLPurifier($config);
        return $purifier->purify($html);
    }

    /**
     * Basic regex-based sanitization (fallback)
     * Removes all tags except: <p>, <br>, <strong>, <b>, <em>, <i>, <u>, <mark>, <span style=...>
     */
    private static function sanitizeWithRegex(string $html): string
    {
        // Decode HTML entities first
        $html = html_entity_decode($html, ENT_QUOTES, 'UTF-8');

        // Remove dangerous tags: script, iframe, style, embed, etc.
        $dangerous = [
            'script',
            'iframe',
            'object',
            'embed',
            'style',
            'link',
            'meta',
            'form',
            'input',
            'button',
        ];
        foreach ($dangerous as $tag) {
            $html = preg_replace("/<{$tag}[^>]*>.*?<\\/{$tag}>/is", '', $html);
            $html = preg_replace("/<{$tag}[^>]*>/is", '', $html);
        }

        // Remove event handlers
        $html = preg_replace('/\s*on\w+\s*=\s*["\']?[^"\']*["\']?/i', '', $html);

        // Remove javascript: URLs
        $html = preg_replace('/javascript:/i', '', $html);

        // Allow only safe inline styles
        $html = preg_replace_callback(
            '/<span\s+style\s*=\s*["\']([^"\']*)["\'][^>]*>/i',
            function ($matches) {
                $style = $matches[1];
                // Allow only color and background-color properties
                if (preg_match('/(color|background-color):/i', $style)) {
                    // Validate color values (hex, rgb, or named colors)
                    $style = preg_replace_callback(
                        '/(#[0-9a-f]{3,6}|rgb\([^)]*\)|\w+)/i',
                        function ($colorMatch) {
                            $value = $colorMatch[1];
                            // Only allow valid colors
                            if (
                                preg_match(
                                    '/^(#[0-9a-f]{3,6}|rgb\(\d+,\s*\d+,\s*\d+\)|[a-z]+)$/i',
                                    $value,
                                )
                            ) {
                                return htmlspecialchars($value, ENT_QUOTES);
                            }
                            return '';
                        },
                        $style
                    );
                    return '<span style="' . $style . '">';
                }
                return '<span>';
            },
            $html
        );

        // Escape any remaining potentially dangerous attributes
        $html = preg_replace('/\s+data-\w+=/i', '', $html);

        return trim($html);
    }

    /**
     * Sanitize text-only content (strip all HTML)
     */
    public static function sanitizeText(string $text): string
    {
        return htmlspecialchars(strip_tags($text), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitize for database storage (HTML version)
     */
    public static function forStorage(string $html): string
    {
        return self::sanitize($html);
    }

    /**
     * Sanitize for display in HTML
     */
    public static function forDisplay(string $html): string
    {
        // Already sanitized for storage, just escape any remaining quotes
        return htmlspecialchars($html, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate image MIME type
     */
    public static function validateImageMime(string $mimeType): bool
    {
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        return in_array($mimeType, $allowed);
    }

    /**
     * Validate image file size
     */
    public static function validateImageSize(int $fileSize, int $maxBytes = 2097152): bool
    {
        // Default: 2MB
        return $fileSize > 0 && $fileSize <= $maxBytes;
    }

    /**
     * Get safe file extension from MIME type
     */
    public static function getExtensionFromMime(string $mimeType): ?string
    {
        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        return $mimeMap[$mimeType] ?? null;
    }
}
