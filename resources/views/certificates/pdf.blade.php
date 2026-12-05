<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Security-Policy" content="default-src 'none'; img-src data:; font-src data:; style-src 'unsafe-inline'">
    <title>{{ $certificate->certificate_number }}</title>
    <style>
        @font-face { font-family: 'Noto Sans Bengali'; src: url(data:font/ttf;base64,{{ $font }}) format('truetype'); font-weight: 100 900; }
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: 'Noto Sans Bengali', Arial, sans-serif; margin: 0; color: #16271b; }
        article { box-sizing: border-box; border: 4px double #087d34; min-height: 174mm; text-align: center; padding: 9mm 16mm; }
        h1 { font-size: 31px; color: #087d34; margin: 6mm 0 3mm; }
        h2 { font-size: 24px; margin: 2mm 0; }
        p { margin: 1.5mm 0; }
        .brand { display: flex; gap: 8mm; align-items: center; justify-content: center; }
        .brand img { width: 62px; height: 62px; object-fit: contain; }
        .code { margin: 3mm auto 0; width: 92px; display: block; }
        a { color: #143d23; font-size: 13px; overflow-wrap: anywhere; }
    </style>
</head>
<body>
<article>
    <div class="brand">
        <img src="data:image/jpeg;base64,{{ $logo }}" alt="">
        <strong>{{ __('landing.institute', [], $locale) }}</strong>
        <img src="data:image/jpeg;base64,{{ $partner }}" alt="">
    </div>
    <h1>{{ __('certificates.print_title', [], $locale) }}</h1>
    <p>{{ __('certificates.awarded', [], $locale) }}</p>
    <h2>{{ $info['holder_'.$locale] ?? $info['holder_en'] ?? '' }}</h2>
    <p>{{ __('certificates.course_completion', [], $locale) }}</p>
    <h2>{{ $info['course_'.$locale] ?? $info['course_en'] ?? '' }}</h2>
    <p>{{ $certificate->certificate_number }} · {{ Carbon\CarbonImmutable::parse($certificate->issued_at, 'UTC')->tz('Asia/Dhaka')->format('d-m-Y') }}</p>
    <img class="code" src="data:image/png;base64,{{ $qr }}" alt="{{ __('certificates.qr_alt', [], $locale) }}">
    <a href="{{ $verification }}">{{ $verification }}</a>
</article>
</body>
</html>
