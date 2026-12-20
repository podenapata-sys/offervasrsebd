<?php

if (! function_exists('static_site')) {
    /** True while `php artisan site:export` renders pages for GitHub Pages. */
    function static_site(): bool
    {
        return (bool) config('app.static_export', false);
    }
}

if (! function_exists('clean_html')) {
    /**
     * Light sanitiser for admin-written HTML (product descriptions, pages):
     * keeps formatting tags, drops scripts, inline event handlers and javascript: URLs.
     */
    function clean_html(?string $html): string
    {
        if (blank($html)) {
            return '';
        }
        $allowed = '<p><br><b><strong><i><em><u><s><ul><ol><li><h2><h3><h4><h5><blockquote><a><img><table><thead><tbody><tr><td><th><span><hr><figure><figcaption>';
        $html = strip_tags(preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\1>#is', '', $html), $allowed);
        $html = preg_replace('#\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
        $html = preg_replace('#(href|src)\s*=\s*(["\'])\s*(javascript|vbscript|data):[^"\']*\2#i', '$1="#"', $html);

        return $html;
    }
}

if (! function_exists('video_embed_url')) {
    /** Turn a YouTube or Facebook video link into an embeddable URL. */
    function video_embed_url(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }
        if (preg_match('#(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})#', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1];
        }
        if (str_contains($url, 'facebook.com') || str_contains($url, 'fb.watch')) {
            return 'https://www.facebook.com/plugins/video.php?href='.rawurlencode($url).'&show_text=false';
        }

        return null;
    }
}
