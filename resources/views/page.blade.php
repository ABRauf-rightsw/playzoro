@extends('layout')
@section('content')
<main class="wrap section reading">
    <nav aria-label="Breadcrumb"><a href="/">{{ $brand->name }}</a> / {{ $page->name }}</nav>
    <h1>{{ $page->name }}</h1>
    <p class="whitespace-pre-line">{{ $page->settings['body'] }}</p>
    <h2>Questions about this policy?</h2>
    <p>Include the date and relevant request number when contacting support. Keep passwords and verification codes private.</p>
    <nav class="reading-links" aria-label="Help">
        <a href="{{ $list('sections')->contains('slug','contact')?'/#contact':'/portal/support' }}">Contact support ↗</a>
        <a href="/guides/coins-and-withdrawals">Check current withdrawal rules ↗</a>
    </nav>
</main>
@endsection