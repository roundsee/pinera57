@php
    $landingHtml = file_get_contents(resource_path('views/pinera57-landing-v2.html'));
    $siteConfig = \App\Support\SiteConfig::get();
    $siteConfigJson = json_encode(
        $siteConfig,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ) ?: '{}';
    $configScript = '<script>window.__SITE_CONFIG__ = ' . $siteConfigJson . ';</script>';
    $landingHtml = str_replace('<body>', '<body>' . $configScript, $landingHtml);

    $theme = array_merge([
        'd1' => '#0a1628', 'd3' => '#0e3a7a', 'ac' => '#f5921a', 'bg' => '#f5f8ff',
        'font' => 'poppins', 'radius' => 'pill',
    ], is_array($siteConfig['theme'] ?? null) ? $siteConfig['theme'] : []);

    $hex = fn (string $value, string $fallback): string => preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : $fallback;
    $mix = function (string $a, string $b, float $t): string {
        $channels = fn (string $x): array => array_map(fn (int $i): int => hexdec(substr($x, $i, 2)), [1, 3, 5]);
        $from = $channels($a);
        $to = $channels($b);
        $out = '#';
        foreach ($from as $i => $v) {
            $out .= str_pad(dechex((int) round($v + ($to[$i] - $v) * $t)), 2, '0', STR_PAD_LEFT);
        }
        return $out;
    };

    $fonts = [
        'poppins' => ['Montserrat', 'Poppins'],
        'inter' => ['Inter', 'Inter'],
        'jakarta' => ['Plus Jakarta Sans', 'Plus Jakarta Sans'],
        'playfair' => ['Playfair Display', 'Poppins'],
    ];
    $radii = ['pill' => ['50px', '14px'], 'soft' => ['10px', '10px'], 'sharp' => ['2px', '0px']];

    $d1 = $hex((string) $theme['d1'], '#0a1628');
    $d3 = $hex((string) $theme['d3'], '#0e3a7a');
    $ac = $hex((string) $theme['ac'], '#f5921a');
    $bg = $hex((string) $theme['bg'], '#f5f8ff');
    $font = $fonts[$theme['font']] ?? $fonts['poppins'];
    $radius = $radii[$theme['radius']] ?? $radii['pill'];
    $d2 = $mix($d1, $d3, 0.5);
    $ac2 = $mix($ac, '#000000', 0.14);

    $families = collect(array_unique($font))->map(fn (string $f): string => 'family=' . str_replace(' ', '+', $f) . ':wght@400;600;700;800')->implode('&');
    $themeStyle = '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?' . $families . '&display=swap">'
        . '<style id="site-theme">:root{'
        . '--blue-900:' . $d1 . ';--blue-800:' . $d2 . ';--blue-700:' . $d3 . ';--blue-600:' . $d3 . ';'
        . '--orange-300:' . $ac . ';--orange-400:' . $ac . ';--orange-500:' . $ac2 . ';'
        . '--cream:' . $bg . ';--blue-50:' . $bg . ';'
        . '--radius:' . $radius[1] . ';--tr:' . $radius[0] . ';'
        . "--font-head:'" . $font[0] . "';--font-body:'" . $font[1] . "';"
        . '}</style>';
    $landingHtml = str_replace('</head>', $themeStyle . '</head>', $landingHtml);
@endphp
{!! $landingHtml !!}
