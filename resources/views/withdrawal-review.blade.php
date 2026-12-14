<article>
<div class="row"><small>Withdrawal #{{ $row->id }} · {{ $row->created_at->timezone(config('zoro.zone'))->format('d M Y, h:i A') }} PKT</small><strong>{{ $row->status }}</strong></div>
<h3>{{ $row->user->name }} · PKR {{ number_format($row->paisa/100,2) }}</h3>
<p>Player #{{ $row->user_id }} · {{ $row->user->email }} · {{ $row->method }}</p>
<p>{{ number_format($row->amount) }} coins requested @if($row->balance_before!==null) · {{ number_format($row->balance_before) }} before request · {{ $row->coins_per_pkr }} coins/PKR · Fee PKR {{ $row->fee_pkr }} @endif · {{ number_format($row->user->wallet->balance) }} available now</p>
@if($row->reviewer_id)<small>Reviewer #{{ $row->reviewer_id }}</small>@endif
@if(in_array($row->status,['Pending','Under Review','Approved']))
@if($row->user_id==$me->id)
<p>Another finance admin must handle your withdrawal.</p>
@elseif($row->reviewer_id && $row->reviewer_id!=$me->id)
<p>Assigned to another reviewer. Do not send funds.</p>
@else
@if(!$row->reviewer_id)
<p>Start review to lock this request and reveal the transfer number. Do not pay before review.</p>
<x-submit path="/decision/redemptions/{{ $row->id }}" :fields="['status'=>'Under Review']">Start review</x-submit>
@elseif(config('zoro.payouts'))
<h3>{{ $row->method }} · {{ $row->account }}</h3>
<p>Send PKR {{ number_format($row->paisa/100,2) }} manually. Check the provider history first to avoid duplicate payment.</p>
<form action="/decision/redemptions/{{ $row->id }}" method="post">@csrf
<label>Transfer ID<input name="transfer_reference" required minlength="3" maxlength="80" pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,79}"></label>
<label><input required type="checkbox" name="transferred" value="1"> I confirmed the transfer was successful.</label>
<button name="status" value="Paid">Approve &amp; mark paid</button>
</form>
@endif
<details><summary>Reject unpaid request</summary>
<form method="post" action="/decision/redemptions/{{ $row->id }}">@csrf
<label>Reason for player<input required maxlength="1000" name="decision"></label><button class="ghost" name="status" value="Rejected">Reject &amp; return coins</button>
</form></details>
@endif
@else
<p>{{ $row->account }} @if($row->transfer_reference) · Transfer ID {{ $row->transfer_reference }} @endif {{ $row->decision }}</p>
@endif
</article>