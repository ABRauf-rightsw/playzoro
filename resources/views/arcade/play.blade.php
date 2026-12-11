@php
    $ruleset=$game->settings;
    $stat=$records[$game->id]??null;
    $remaining=max(0,$ruleset['plays']-($stat->plays??0));
    $instructions=[
        'prism'=>['Swipe or tap two neighbouring gems to swap them.','Match 3 to clear. Match 4 to clear a line, or 5 to clear a colour. Falling gems can chain up to 5× points.'],
        'orbit'=>['Tap anywhere or press Space to switch between rings.','Catch the gold star at the top of the orbit. Avoid red flares. Three hits end your flight.'],
        'catch'=>['Drag, tap a lane or use ← and → to move.','Position your collector under each coin. Every catch earns 10 points. The pace increases as you play.'],
        'memory'=>['Tap two tiles to reveal their symbols.','Match every pair before the clock runs out for 100 points. Choose a larger board for a harder round.'],
        'runner'=>['Tap or press Space to jump.','Clear the barriers and collect airborne coins. One collision ends your run.'],
    ][$game->slug];
    $locked=$ruleset['plans']&&!in_array($plan['id'],$ruleset['plans']);
@endphp
<a class="arena-back" href="/portal/games">← All games</a>
<section class="play-room {{ $game->slug }}" data-game="{{ $game->slug }}" data-id="{{ $game->id }}" data-cooldown="{{ $ruleset['cooldown'] }}" data-remaining="{{ $remaining }}">
    <div class="game-screen">
        <div class="hud">
            <div><small>Score</small><strong data-score>0</strong></div>
            <div><small>Time left</small><strong data-time>{{ $ruleset['seconds'] }}s</strong></div>
            <div><small>Best</small><strong data-best>{{ $stat->best??0 }}</strong></div>
        </div>
        <div class="time-rail"><div></div></div>
        <div class="playfield">
            <canvas width="1000" height="800" tabindex="0" aria-label="{{ $game->name }} game board" data-board></canvas>
            <div class="start-panel">
                <div class="game-kicker">{{ $ruleset['category'] }}</div>
                <h2>{{ $game->name }}</h2>
                <p>{{ $instructions[0] }}</p>
                @if($game->slug==='memory')
                <select aria-label="Difficulty">@foreach([1=>'Easy · 4 pairs',2=>'Medium · 6 pairs',3=>'Hard · 8 pairs'] as $n=>$label)@if($n>=$ruleset['difficulty'])<option value="{{ $n }}">{{ $label }}</option>@endif @endforeach</select>
                @endif
                @if($locked||$ruleset['maintenance']||!$remaining)
                    <strong>{{ $locked?'A different plan is required.':($ruleset['maintenance']?'Under maintenance':'Daily play limit reached') }}</strong>
                @else
                    <button type="button" data-start>Start game</button>
                @endif
            </div>
        </div>
        <output aria-live="polite">Ready to play</output>
        <div data-result hidden><x-ad placement="after" :plan="$plan"/><x-ad placement="result" :plan="$plan"/></div>
    </div>
    <section class="game-guide">
        <div class="game-kicker">How to play</div>
        <h3>{{ $game->name }}</h3>
        <p>{{ $instructions[1] }}</p>
        <div class="row prize"><img src="/coin.svg" alt=""> Up to {{ $ruleset['max'] }} coins per game</div>
        <dl>
            <dt>Plays left</dt><dd data-remaining-count>{{ $remaining }}</dd>
            <dt>Daily coins</dt><dd><span data-earned>{{ $stat->earned??0 }}</span> / {{ $ruleset['daily'] }}</dd>
            <dt>Minimum score</dt><dd>{{ $ruleset['minimum'] }}</dd>
            <dt>Points per coin</dt><dd>{{ $ruleset['divisor'] }}</dd>
            <dt>Cooldown</dt><dd>{{ $ruleset['cooldown'] }}s</dd>
        </dl>
        <x-ad placement="before" :plan="$plan"/>
    </section>
</section>