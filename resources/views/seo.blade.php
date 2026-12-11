<link rel="icon" href="{{ $site['logo'] }}">
@if($seo)
<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
@foreach($seo['alternates'] as $language=>$href)
<link rel="alternate" hreflang="{{ $language }}" href="{{ $href }}">
@endforeach
<meta property="og:title" content="{{ $seo['title'] }}">
<meta property="og:site_name" content="{{ $brand->name }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="{{ str_replace('-','_',$seo['lang']) }}">
<meta property="og:url" content="{{ $seo['canonical'] }}">
<meta property="og:description" content="{{ $seo['description'] }}">
<meta property="og:image" content="{{ $seo['image'] }}">
<meta property="og:image:alt" content="{{ $brand->name }} virtual rewards arcade">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seo['title'] }}">
<meta name="twitter:description" content="{{ $seo['description'] }}">
<meta name="twitter:image:alt" content="{{ $brand->name }} virtual rewards arcade">
<meta name="twitter:image" content="{{ $seo['image'] }}">
@if(request()->routeIs('home') && config('services.google.verification'))
<meta name="google-site-verification" content="{{ config('services.google.verification') }}">
@endif
<script type="application/ld+json">{!! json_encode($seo['schema'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
@else
<title>{{ $nav[$tab??''] ?? str(request()->segment(1))->headline() }} · {{ $brand->name }}</title>
<meta name="robots" content="noindex,nofollow">
@endif