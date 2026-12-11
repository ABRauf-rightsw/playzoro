<article>
    <div class="row">
        <div><small>Request #{{ $row->id }} · {{ $row->created_at->tz(config('zoro.zone'))->format('d M Y, g:i A') }} PKT</small>
        <h3>{{ $row->user->name }} · {{ $row->terms['name'] }}</h3></div>
        <b>{{ $row->status }}</b>
    </div>
    <p>Player #{{ $row->user_id }} · {{ $row->user->email }} · PKR {{ number_format($row->terms['price']) }} · {{ $row->terms['days']?$row->terms['days'].' days':'Unlimited' }}</p>
    @if($row->status==='Pending')
        @if(!$me->can('review-plan-request', $row))
            <p>Another authorized admin must review your request.</p>
        @else
            @if($row->user_id==$me->id)
                <strong>This request is for your own account.</strong>
            @endif
            <p>Approval activates this plan immediately using the requested terms. Verify any required payment separately.</p>
            <form action="/plan-requests/{{ $row->id }}/decision" method="post">
                @csrf
                <label>Message to player (optional)<input name="decision" maxlength="500"></label>
                <div class="flex gap-3">
                    <button name="status" value="Approved" @if($row->user_id==$me->id) onclick="return confirm('Activate this plan on your own account?')" @endif>Approve &amp; activate</button>
                    <button class="ghost" name="status" value="Rejected">Reject</button>
                </div>
            </form>
        @endif
    @else
        <small>{{ $row->reviewer_id?'Reviewed by admin #'.$row->reviewer_id:'Cancelled by player' }} · {{ $row->updated_at->tz(config('zoro.zone'))->format('d M Y, g:i A') }} PKT</small>
        @if($row->decision)<p>{{ $row->decision }}</p>@endif
    @endif
</article>