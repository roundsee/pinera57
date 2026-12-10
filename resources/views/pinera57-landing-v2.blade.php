@php
    $landingHtml = file_get_contents(storage_path('upload/pinera57-landing-v2.html'));
    $siteConfigJson = json_encode(
        \App\Support\SiteConfig::get(),
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ) ?: '{}';
    $configScript = '<script>window.__SITE_CONFIG__ = ' . $siteConfigJson . ';</script>';
    $landingHtml = str_replace('<body>', '<body>' . $configScript, $landingHtml);
@endphp
{!! $landingHtml !!}
