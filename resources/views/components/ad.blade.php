@props(['placement','plan'=>null])
@foreach($list('ads') as $ad)
@if($ad->current()&&$ad->settings['placement']===$placement&&($plan['ads']??true)&&(!$ad->settings['plans']||in_array($plan['id']??0,$ad->settings['plans'])))
<a data-ad="{{ $ad->id }}" rel="sponsored noopener" target="_blank" href="{{ $ad->settings['url'] }}"><small>Advertisement</small><img loading="lazy" src="{{ $ad->settings['banner'] }}" alt="{{ $ad->name }}"></a>
@endif
@endforeach