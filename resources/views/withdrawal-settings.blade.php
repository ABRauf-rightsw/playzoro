<article>
<div class="row"><h3>Manual withdrawals</h3><a href="/admin/redemptions">Review requests →</a></div>
<p>Players can request EasyPaisa or JazzCash transfers. Staff send the payment separately and record the transaction ID here.</p>
<form action="/admin/coin-rate" method="post">@csrf
<input type="hidden" name="operation" value="withdrawals">
<div class="metrics">
@foreach(['minimum'=>'Minimum coins','maximum'=>'Maximum per request','daily'=>'Daily coin limit (PKT)','fee_pkr'=>'Fee (PKR)'] as $field=>$label)
<label>{{ $label }}<input required type="number" min="{{ $field==='fee_pkr'?0:1 }}" name="{{ $field }}" value="{{ old($field,$rules[$field]) }}"></label>
@endforeach
</div>
@if(config('zoro.payouts'))
<label><input type="checkbox" name="redemption" value="1" @checked($rules['redemption'])> Accept withdrawal requests</label>
@else
<p>Set ZORO_PAYOUTS=true in the server environment and clear the configuration cache to enable requests.</p>
@endif
<button>Save withdrawal settings</button>
</form></article>