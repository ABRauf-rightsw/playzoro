<div class="row"><p>{{ $items->where('active',true)->count() }} published · {{ $items->where('active',false)->count() }} disabled</p><a href="/admin/plan-requests?status=Pending">Review plan requests →</a><a href="/admin/memberships">Membership history →</a></div>
<details class="plan-create" @if($errors->any() && !old('id')) open @endif>
    <summary>＋ Create plan</summary>
    <p>Enter start times in Pakistan time, separated by commas. A new plan stays hidden until you select Active.</p>
    @include('editor',['item'=>null])
</details>
@foreach($items as $item)
    @php($settings=$item->settings)
    <details class="plan-manage" style="--tier:{{ $settings['color'] }}" @if($errors->any() && old('id')==$item->id) open @endif>
        <summary><span class="plan-identity"><i data-lucide="gem"></i><b>{{ $item->name }}</b><small>{{ $item->active?'Published':'Disabled' }}</small></span>
        <span>PKR {{ number_format($settings['price']) }} · {{ $settings['days']?$settings['days'].' days':'Unlimited' }}</span>
        <span>{{ $settings['mining']?count($settings['starts']).' sessions · '.$settings['minutes'].' min':'Mining paused' }}</span>
        <strong>Edit plan <i data-lucide="chevron-down"></i></strong></summary>
        <p>Times use Pakistan time. Separate times and benefits with commas. @if($item->slug!=='basic')Clear Active to stop new purchases and retain existing memberships.@endif</p>
        @include('editor',['item'=>$item])
    </details>
@endforeach