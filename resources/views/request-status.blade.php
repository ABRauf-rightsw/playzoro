
@if($latestRequest)
    <article class="row" role="status">
        <div>
            <small>Plan request #{{ $latestRequest->id }} · {{ $latestRequest->created_at->tz(config('zoro.zone'))->format('d M Y, g:i A') }} PKT</small>
            <h3>{{ $latestRequest->terms['name'] }} · {{ $latestRequest->status }}</h3>
            @if($latestRequest->status==='Pending')
                <p>Sent to the admin for review. Your current plan stays active until approval.</p>
            @endif
            @if($latestRequest->decision)<p>{{ $latestRequest->decision }}</p>@endif
        </div>
        @if($latestRequest->status==='Pending')
            <x-submit class="ghost" path="/plan-requests/{{ $latestRequest->id }}/decision" :fields="['status'=>'Cancelled']">Cancel request</x-submit>
        @endif
    </article>
@endif
@if($latestRequest?->status!=='Pending')<p>Select a paid plan to send a request to the admin. No payment is taken here.</p>@endif