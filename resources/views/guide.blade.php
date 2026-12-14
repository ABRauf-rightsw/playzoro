@extends('layout')
@section('content')
@php
    $urdu=($guide['lang']??'')==='ur-PK';
    $rules=$list('settings')->first()->settings;
    $enabled=config('zoro.payouts') && $rules['redemption'];
    $free=$list('plans')->firstWhere('slug','basic');
@endphp
<main class="wrap section reading" dir="{{ $urdu?'rtl':'ltr' }}">
    <nav class="row" aria-label="Breadcrumb">
        <a href="/">{{ $brand->name }}</a>
        @isset($guide['alternate'])<a href="/guides/{{ $guide['alternate'] }}" lang="{{ $urdu?'en-PK':'ur-PK' }}">{{ $urdu?'Read in English':'اردو میں پڑھیں' }}</a>@endisset
    </nav>
    <h1>{{ $guide['heading'] }}</h1>
    <p class="lead">{{ $guide['intro'] }}</p>
    @if($slug==='coins-and-withdrawals')
        <div class="rule-note" aria-label="Withdrawal status">
        @if($enabled)
            <h2>Current redemption terms</h2>
            <p>{{ $rules['coins_per_pkr'] }} coins per PKR · Fee PKR {{ $rules['fee_pkr'] }} per request. Request {{ $rules['minimum'] }} to {{ $rules['maximum'] }} coins, up to {{ $rules['daily'] }} coins per day.</p>
            <p>{{ $rules['eligible']?'Eligibility is limited to selected plans.':'All plans can apply.' }} Check your wallet for available methods. Requests require review and the fee reduces the amount received.</p>
        @else
            <h2>Cash redemption is disabled</h2>
            <p>You cannot withdraw coins to a bank account or mobile wallet. The reference rate is {{ number_format($rules['coins_per_pkr']) }} coins per PKR. No withdrawal fee applies while payouts are off. Never pay someone to unlock a withdrawal.</p>
        @endif
        </div>
    @elseif($slug==='mining-and-games' && $free?->settings['mining'])
        <div class="rule-note"><h2>{{ $free->name }} schedule in Pakistan time</h2>
        <p>{{ implode(' · ',array_map(fn($slot)=>date('g:i A',strtotime($slot)), $free->settings['starts'])) }} PKT</p>
        <p>{{ $free->settings['window'] }} minutes to start · {{ $free->settings['minutes'] }} minutes per session · {{ $free->settings['cap'] }} coin daily mining cap.</p></div>
    @endif
    @foreach($guide['sections'] as $heading=>$copy)
        <section @if(str_starts_with($heading,'Ghar ')||str_starts_with($heading,'Kya ')) lang="ur-Latn-PK" @endif>
            <h2>{{ $heading }}</h2><p>{{ $copy }}</p>
        </section>
        @if(isset($guide['alternate']) && $loop->iteration===3)
            <section id="calculator" class="rule-note" x-data="{gross:3000, cost:400, hours:4, get valid(){return [this.gross,this.cost,this.hours].every(v=>Number.isFinite(v)&&v>=0)&&this.hours>0}, money(n){return new Intl.NumberFormat('en-PK',{maximumFractionDigits:2}).format(n)}}">
                <h2>{{ $urdu?'اپنے کام کا معاوضہ نکالیں':'Calculate your freelance rate in PKR' }}</h2>
                <p>{{ $urdu?'مثال کی جگہ اپنی رقم اور کل وقت درج کریں۔ ٹیکس شامل نہیں ہے۔':'Replace the example amounts with your quote, total costs and hours, including revisions. This estimate excludes tax.' }}</p>
                <div class="grid gap-3 sm:grid-cols-3">
                    <label>{{ $urdu?'معاوضہ (روپے)':'Quote (PKR)' }}<input type="number" min="0" step="any" x-model.number="gross" value="3000"></label>
                    <label>{{ $urdu?'خرچ (روپے)':'Costs (PKR)' }}<input type="number" min="0" step="any" x-model.number="cost" value="400"></label>
                    <label>{{ $urdu?'کل گھنٹے':'Hours' }}<input type="number" min="0.01" step="any" x-model.number="hours" value="4"></label>
                </div>
                <output aria-live="polite" class="block mt-4 font-bold">
                    <span x-show="valid">{{ $urdu?'خالص رقم':'Net' }} <bdi dir="ltr">PKR <span x-text="money(gross-cost)">2,600</span></bdi> · {{ $urdu?'فی گھنٹہ':'Per hour' }} <bdi dir="ltr">PKR <span x-text="valid?money((gross-cost)/hours):'—'">650</span></bdi></span>
                    <span x-show="!valid" x-cloak>{{ $urdu?'رقم درست درج کریں۔ گھنٹے صفر سے زیادہ ہوں۔':'Use nonnegative amounts and more than zero hours.' }}</span>
                </output>
            </section>
        @endif
    @endforeach
    @if(isset($guide['alternate']) || $slug==='student-freelancing-pakistan')
        <h2>{{ $urdu?'مزید معلومات':'Further reading' }}</h2>
        <p><a href="https://digiskills.pk/FAQs.aspx">{{ $urdu?'ڈیجی اسکلز کی مفت تربیت':'DigiSkills training and eligibility' }}</a> · <a href="https://www.secp.gov.pk/media-center/press-releases/secp-warns-public-against-investing-in-fraudulent-investment-and-ponzi-schemes/">{{ $urdu?'ایس ای سی پی کی تنبیہ':'SECP warning on fraudulent schemes' }}</a></p>
    @else
        <h2>Next steps</h2>
        <p>@if($list('sections')->contains('slug','plans-section') && $list('plans')->isNotEmpty())<a href="/#plans-section">Compare membership plans</a> · @endif<a href="/portal/support">Get account support</a></p>
    @endif
    <nav class="reading-links" aria-label="Related guides" dir="ltr" lang="en-PK">
        @foreach(config('guides') as $key=>$entry)
            @if($key!==$slug && $key!==($guide['alternate']??''))<a lang="{{ $entry['lang']??'en-PK' }}" href="/guides/{{ $key }}">{{ $entry['title'] }} ↗</a>@endif
        @endforeach
    </nav>
</main>
@endsection