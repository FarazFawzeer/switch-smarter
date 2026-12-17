<?php

if (! function_exists('storage_asset')) {
    /**
     * Generate a URL for a file stored in storage/app/public,
     * served via our own route instead of relying on the storage:link symlink.
     */
    function storage_asset(?string $path, ?int $width = null): ?string
    {
        if (! $path) {
            return null;
        }

        // ?w= asks for a small WebP copy (160 / 400 / 800 px wide) instead of the full photo
        return route('media.show', ['path' => $path] + ($width ? ['w' => $width] : []));
    }
}

if (! function_exists('user_avatar')) {
    /**
     * Profile photo URL for a user. When no photo is uploaded, a clean initials avatar is drawn
     * (an inline SVG, no file): the person's initials on a colour picked from their name, so the
     * same person always gets the same colour. Handles both upload locations: profile photos saved
     * under public/uploads/… and team/admin photos saved on the storage "public" disk.
     */
    function user_avatar(?string $path, ?string $name = null, int $width = 160): string
    {
        if ($path) {
            // a small copy is plenty for an avatar (160 px covers a 64 px circle on sharp screens)
            return str_starts_with($path, 'uploads/') ? asset($path) : storage_asset($path, $width);
        }

        return initials_avatar($name);
    }
}

if (! function_exists('initials_avatar')) {
    /** "Chamara Gunasekara" → a data: URL of a round-cornered SVG reading "CG". */
    function initials_avatar(?string $name): string
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $name));
        $words = array_values(array_filter(explode(' ', preg_replace('/[^\p{L}\p{N} ]/u', '', $name))));
        $initials = match (true) {
            count($words) >= 2 => mb_substr($words[0], 0, 1) . mb_substr($words[count($words) - 1], 0, 1),
            count($words) === 1 => mb_substr($words[0], 0, 1),
            default => '',
        };
        $initials = mb_strtoupper($initials);

        // muted tones that sit with the graphite / warm-grey / orange theme (light and dark), white text on each
        $palette = [
            ['#2B2C33', '#41434C'], // graphite
            ['#4A5566', '#606C7F'], // slate
            ['#A85A2C', '#C0703F'], // clay (close to the accent)
            ['#74665A', '#8A7B6E'], // taupe
            ['#3E6B67', '#52817C'], // muted teal
            ['#666645', '#7C7C5A'], // olive
            ['#4D6380', '#637996'], // stone blue
            ['#6A5265', '#80677A'], // muted plum
        ];
        [$from, $to] = $palette[$name === '' ? 6 : crc32(mb_strtolower($name)) % count($palette)];

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $to . '"/><stop offset="1" stop-color="' . $from . '"/></linearGradient></defs>'
            . '<rect width="64" height="64" fill="url(#g)"/>'
            . ($initials === ''
                // no name at all: a simple outline person instead of letters
                ? '<g fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".9"><circle cx="32" cy="26" r="8"/><path d="M18 47c2.5-7 8-10.5 14-10.5S43.5 40 46 47"/></g></svg>'
                : '<text x="32" y="32" dy=".35em" text-anchor="middle" fill="#fff" font-family="Inter, -apple-system, Segoe UI, Roboto, Arial, sans-serif" '
            . 'font-size="' . (mb_strlen($initials) > 1 ? 24 : 28) . '" font-weight="600" letter-spacing="-0.5">' . e($initials) . '</text></svg>');

        return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
    }
}

if (! function_exists('qty')) {
    /** Stock quantity as a whole number (Rev 9): 5.00 → "5", 1,250 → "1,250". */
    function qty($value): string
    {
        return number_format(round((float) $value), 0, '.', ',');
    }
}

if (! function_exists('money')) {
    /** Amount in QAR with 2 decimals. */
    function money($value): string
    {
        return 'QAR ' . number_format((float) $value, 2);
    }
}
