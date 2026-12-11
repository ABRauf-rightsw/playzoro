@php
    $arcade = $list('games')->sortBy(fn($entry) => [$entry->position, $entry->settings['featured'] ? 0 : 1, in_array($entry->slug,['prism','orbit']) ? 0 : 1, $entry->id]);
@endphp
<div class="arcade-shelf">
    @forelse($arcade as $gameItem)
        @php
            $settings=$gameItem->settings;
            $summary=$records[$gameItem->id]??null;
            $locked=isset($plan)&&$settings['plans']&&!in_array($plan['id'],$settings['plans']);
            $blocked=$settings['maintenance']||$locked;
        @endphp
        <article class="cabinet {{ $gameItem->slug }} {{ $loop->iteration<=2 && $arcade->count()>=5?'wide':'' }}">
            <div class="poster">
                @if($settings['thumbnail'])
                    <img loading="lazy" src="{{ $settings['thumbnail'] }}" alt="{{ $gameItem->name }} game preview" decoding="async" width="920" height="460">
                @else
                    <canvas width="920" height="460" data-art="{{ $gameItem->slug }}" aria-hidden="true"></canvas>
                @endif
                <span class="type">{{ $settings['category'] }}</span>
                <span class="length">{{ $settings['seconds'] }}s</span>
            </div>
            <div class="cabinet-info">
                <h3>{{ $gameItem->name }}</h3>
                <p>{{ $settings['description'] }}</p>
                <div class="row">
                    <div class="prize"><img src="/coin.svg" alt=""> Up to {{ $settings['max'] }} coins</div>
                    @if($blocked)
                        <span>{{ $locked?'Plan required':'Maintenance' }}</span>
                    @else
                        <a href="/portal/games?game={{ $gameItem->slug }}" aria-label="{{ $site['game_button'] }} · {{ $gameItem->name }}">{{ $site['game_button'] }} <i data-lucide="arrow-up-right"></i></a>
                    @endif
                </div>
                @isset($records)
                    <div class="row play-log"><small>Best · {{ $summary->best??0 }}</small><small>{{ max(0,$settings['plays']-($summary->plays??0)) }} plays left today</small></div>
                @endisset
            </div>
        </article>
    @empty
        <p>No games are available right now.</p>
    @endforelse
</div>