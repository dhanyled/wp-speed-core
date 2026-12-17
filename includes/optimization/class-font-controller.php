<?php
declare(strict_types=1);

namespace WPSpeedCore\Optimization;

if (!defined('ABSPATH')) {
    exit;
}

class FontController {
    public function __construct() {
        if (!is_admin()) {
            add_filter('style_loader_tag', [$this, 'add_font_display_swap'], 10, 4);
            add_filter('wp_resource_hints', [$this, 'add_font_hints'], 10, 2);
            add_action('send_headers', [$this, 'send_early_hints']);
        }
    }

    public function add_font_display_swap(string $html, string $handle, string $href, string $media): string {
        if (\WPSpeedCore\Kernel::is_bypassed()) {
            return $html;
        }

        if (strpos($href, 'fonts.googleapis.com/css') !== false && strpos($href, 'display=') === false) {
            $sep = (strpos($href, '?') !== false) ? '&amp;' : '?';
            $html = str_replace($href, $href . $sep . 'display=swap', $html);
        }
        return $html;
    }

    public function add_font_hints(array $urls, string $relation_type): array {
        if ($relation_type === 'dns-prefetch') {
            $urls[] = '//fonts.googleapis.com';
            $urls[] = '//fonts.gstatic.com';
        } elseif ($relation_type === 'preconnect') {
            $urls[] = [
                'href'        => 'https://fonts.gstatic.com',
                'crossorigin' => 'anonymous',
            ];
        }
        return $urls;
    }

    /**
     * Send HTTP Link headers for Cloudflare 103 Early Hints & faster font/CSS discovery.
     */
    public function send_early_hints(): void {
        if (headers_sent() || \WPSpeedCore\Kernel::is_bypassed()) {
            return;
        }

        header('Link: <https://fonts.gstatic.com>; rel=preconnect; crossorigin', false);
        header('Link: <https://fonts.googleapis.com>; rel=preconnect', false);
    }
}
