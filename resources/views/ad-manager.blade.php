@php
    $places=['mining-start'=>'Start mining · before session','game-start'=>'Before game','game-break'=>'During game','public'=>'Homepage','dashboard'=>'Dashboard','mining'=>'Mining page · banner only','games'=>'Games page','before'=>'Game instructions','after'=>'After game','result'=>'Game results','sidebar'=>'Sidebar','mobile'=>'Mobile footer'];
@endphp
<article>
    <div class="row"><h3>Ad placements</h3><a href="/admin/ad-events">View activity ↗</a></div>
    <p><b>For the Start mining button</b>, select Start mining · before session. Mining page only shows a banner on the page.</p>
    <p>Use separate campaigns for mining, game starts and timed breaks. The first eligible ad by position wins each break. Ad-free plans are always excluded.</p>
    <p>Breaks only appear in rounds longer than the interval. A 60-second break fits a 75-second round, but not a 45-second round.</p>
</article>
@foreach(collect([null])->concat($items) as $ad)
    @php
        $retry=$errors->any() && (string)old('id')===(string)$ad?->id;
        $s=$retry?old('fields',[]):($ad?->settings??[]);
        $saved=$ad && session('saved_ad')==$ad->id;
        $live=$ad?->settings??[];
        $placement=$s['placement']??'mining-start';
        $provider=$s['provider']??'banner';
    @endphp
    <details class="campaign" @if($retry || $saved) open @endif>
        <summary>{{ $ad?->name??'＋ Create ad' }} @if($ad) · {{ $places[$live['placement']]??$live['placement'] }} · {{ $ad->active?'Enabled':'Off' }} @if($ad->active && !$ad->current()) · Outside schedule @endif @if($live['placement']==='game-break') · {{ $live['interval']??60 }}s @endif @endif @if($retry) · Unsaved changes @endif</summary>
        @if($retry)
            <p role="alert" style="color:#ffb4bf"><b>Changes were not saved.</b> {{ $errors->first() }}</p>
        @endif
        <form action="/admin/ads" method="post" x-data="{place: @js($placement), source: @js($provider)}">
            @csrf
            <input type="hidden" name="id" value="{{ $ad?->id }}">
            <div class="grid md:grid-cols-2 gap-4">
                <label>Campaign name<input required name="name" value="{{ $retry?old('name'):$ad?->name }}"></label>
                <label>Position · lowest first<input required type="number" min="0" name="position" value="{{ $retry?old('position'):($ad?->position??0) }}"></label>
                <label>Placement<select x-model="place" name="fields[placement]">@foreach($places as $key=>$label)<option value="{{ $key }}" @selected($placement===$key)>{{ $label }}</option>@endforeach</select></label>
                <label>Ad source<select x-model="source" name="fields[provider]"><option value="banner">Image &amp; link</option><option value="direct" @selected($provider==='direct')>Direct link · optional sponsor visit</option><option value="adsterra" @selected($provider==='adsterra')>Adsterra · 300 × 250</option></select></label>
            </div>
            <div x-show="place==='mining'" x-cloak>
                <p>This banner appears on the Mining page only. To show an ad when a player clicks Start mining, change placement.</p>
                <button type="button" class="ghost" @click="place='mining-start'">Show before mining instead</button>
            </div>
            <p x-show="place==='mining-start'" x-cloak>Players see this ad when they click Start mining on the dashboard or Mining Center. After the countdown, they confirm to start the session.</p>
            <div x-show="source!=='adsterra'">
                <label x-show="source==='banner'">Banner image URL or local path<input name="fields[banner]" value="{{ $s['banner']??'' }}" :required="source==='banner'" :disabled="source!=='banner'"></label>
                <label>Destination URL (HTTPS)<input x-ref="destination" type="url" name="fields[url]" value="{{ $s['url']??'' }}" :required="source!=='adsterra'" :disabled="source==='adsterra'"></label>
                <small x-show="source==='direct'">The campaign name and a Visit sponsor link appear on a card. The sponsor opens only if the player chooses to visit. Use a link approved for this placement.</small>
            </div>
            <div x-show="source==='adsterra'" x-cloak>
                <label>Adsterra banner script URL<input x-ref="script" name="fields[script]" :disabled="source!=='adsterra'" value="{{ $s['script']??'' }}" :required="source==='adsterra'" placeholder="https://…/your-unit-key/invoke.js"></label>
                <button type="button" class="ghost" @click="$refs.destination.value=$refs.script.value;source='direct'">Use this URL as a direct link</button>
                <small>Copy only the src URL from your 300 × 250 iframe banner. Use an approved unit for this placement. No HTML, popunders or forced clicks.</small>
            </div>
            <div x-show="['game-start','game-break','mining-start'].includes(place)" x-cloak>
                <label>Ad duration in seconds (1–30)<input type="number" name="fields[duration]" min="1" max="30" value="{{ $s['duration']??5 }}"></label>
                <small>Before play, Continue unlocks when the timer ends. During play, the game pauses and resumes automatically.</small>
            </div>
            <div x-show="place==='game-break'" x-cloak>
                <label>Show after this many seconds of play<input type="number" name="fields[interval]" min="5" max="3600" value="{{ $s['interval']??60 }}"></label>
                <label><input type="checkbox" name="fields[repeat]" @checked($s['repeat']??false)> Repeat at this interval</label>
            </div>
            <div x-show="['game-start','game-break'].includes(place)" x-cloak>
                <b>Games · leave empty for all</b>
                <div class="flex gap-4 flex-wrap">@foreach($list('games') as $choice)<label><input type="checkbox" name="fields[games][]" value="{{ $choice->id }}" @checked(in_array($choice->id,$s['games']??[]))> {{ $choice->name }}</label>@endforeach</div>
            </div>
            <b>Plans · leave empty for all ad-supported plans</b>
            <div class="flex gap-4 flex-wrap">@foreach($list('plans') as $choice)<label><input type="checkbox" name="fields[plans][]" value="{{ $choice->id }}" @checked(in_array($choice->id,$s['plans']??[]))> {{ $choice->name }} {{ $choice->settings['ads']?'':'(ad-free)' }}</label>@endforeach</div>
            <div class="grid md:grid-cols-2 gap-4">@foreach(['from'=>'Start','until'=>'End'] as $key=>$label)<label>{{ $label }} · PKT (optional)<input type="datetime-local" name="fields[{{ $key }}]" value="{{ !empty($s[$key])?str_replace(' ','T',substr($s[$key],0,16)):'' }}"></label>@endforeach</div>
            <label><input type="checkbox" name="active" value="1" @checked($retry?old('active'):$ad?->active)> Enabled</label>
            <button>Save ad</button>
        </form>
    </details>
@endforeach