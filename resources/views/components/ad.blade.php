@props(['placement','plan'=>null])
@foreach($list('ads') as $ad)
@if($ad->current()&&$ad->settings['placement']===$placement&&($plan['ads']??true)&&(!$ad->settings['plans']||in_array($plan['id']??0,$ad->settings['plans'])))
<div data-ad="{{ $ad->id }}"><small>Advertisement</small>@include('ad-creative',['creative'=>$ad])</div>
@endif
@endforeach