@php
    $placements=$tab==='games'?['game-start','game-break']:['mining-start'];
@endphp
@foreach($placements as $placement)
    @php($ad=App\Services\AdPlacement::pick($list('ads'),$placement,$plan,$game->id??null))
    @if($ad)
        <template data-break="{{ $placement }}" data-ad-id="{{ $ad->id }}" data-duration="{{ $ad->settings['duration']??5 }}" data-interval="{{ $ad->settings['interval']??60 }}" data-repeat="{{ !empty($ad->settings['repeat'])?1:0 }}">
            @include('ad-creative',['creative'=>$ad])
        </template>
    @endif
@endforeach