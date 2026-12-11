<div class="plan-list" x-data="{selected:null}">
    @foreach($list('plans') as $item)
        @php($p=$item->settings)
        <article id="plan-{{ $item->id }}" class="plan-option {{ $p['featured']?'recommended':'' }}" style="--tier:{{ $p['color'] }}" data-plan="{{ $item->slug }}">
            <div class="plan-row">
                <div class="tier-title">
                    <div class="glyph"><i data-lucide="{{ $p['icon'] }}"></i></div>
                    <div><h3>{{ $item->name }}</h3>@if($p['featured'])<small>{{ $site['featured_label'] }}</small>@endif</div>
                </div>
                <div class="price"><strong>PKR {{ number_format($p['price']) }}</strong><small>{{ $p['days']?$p['days'].' '.__('days'):__('Unlimited') }}</small></div>
                @if($p['mining'])
                    <div><b>{{ count($p['starts']) }}</b><small>{{ __('Sessions / day') }}</small></div>
                    <div><b>{{ number_format(intdiv($p['coins']*$p['percent'],100)) }}</b><small>{{ __('Coins / session') }}</small></div>
                @else<div class="paused">{{ __('Mining paused') }}</div>@endif
                <button class="reveal" :aria-expanded="selected==={{ $item->id }}" aria-controls="terms-{{ $item->id }}" @click="selected=selected==={{ $item->id }}?null:{{ $item->id }}">{{ __('Details') }}<i data-lucide="chevron-down"></i></button>
                @if(isset($membership) && $membership->plan_id==$item->id)
                    <span class="btn ghost">Current plan</span>
                @elseif($p['price'] && auth()->check())
                    @if(($latestRequest??null)?->status==='Pending')
                        <span class="btn ghost">{{ $latestRequest->plan_id==$item->id?'Pending':'On hold' }}</span>
                    @else
                        <form method="post" action="/action/request-plan" @submit="$el.querySelector('button').disabled=true">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $item->id }}">
                            <button class="btn {{ $p['featured']?'':'ghost' }}" style="width:100%">{{ $site['plan_button'] }} <i data-lucide="arrow-up-right"></i></button>
                        </form>
                    @endif
                @else
                    <a class="btn {{ $p['featured']?'':'ghost' }}" href="{{ $p['price']?'/portal/plans#plan-'.$item->id:(auth()->check()?'/portal/mining':'/register') }}">{{ $p['price']?$site['plan_button']:$site['free_button'] }} <i data-lucide="arrow-up-right"></i></a>
                @endif
            </div>
            <div class="plan-terms" id="terms-{{ $item->id }}" x-show="selected==={{ $item->id }}" x-cloak>
                <p>{{ $p['description'] }}</p>
                @if($p['mining'])
                    <div>{{ $p['minutes'] }} {{ __('min per session') }} · {{ $p['window'] }} {{ __('min activation window') }} · {{ number_format($p['cap']) }} {{ __('daily mining cap') }}</div>
                    <div class="slot-list"><small>{{ __('Starts in Pakistan time') }}</small>@foreach($p['starts'] as $time)<time>{{ $time }}</time>@endforeach</div>
                @endif
                <div class="perks">@foreach($p['benefits'] as $benefit)<span><i data-lucide="check"></i>{{ $benefit }}</span>@endforeach</div>
            </div>
        </article>
    @endforeach
</div>