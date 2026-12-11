@foreach($tickets as $ticket)<details><summary>#{{ $ticket->id }} · {{ $ticket->subject }} · {{ $ticket->status }}</summary>
<p>{{ $ticket->category }} · {{ $ticket->priority }} · Assigned to {{ $ticket->assigned_id??'—' }}</p>
@foreach($ticket->replies as $reply)<article><b>{{ $reply->user_id===$ticket->user_id?'Player':'Support' }}</b><p>{{ $reply->message }}</p>@if($reply->attachment)<a href="/file/support/{{ $reply->id }}">Download attachment</a>@endif</article>@endforeach
@if($ticket->status!=='Closed')
<form action="/ticket/{{ $ticket->id }}" method="post" enctype="multipart/form-data">@csrf
@if($ticket->user_id!==$me->id)<label>Status<select name="status">@foreach(['In Progress','Awaiting User Response','Resolved','Closed'] as $s)<option @selected($ticket->status===$s)>{{ $s }}</option>@endforeach</select></label><label>Priority<select name="priority">@foreach(['Normal','High','Urgent'] as $s)<option @selected($ticket->priority===$s)>{{ $s }}</option>@endforeach</select></label><label>Assign to staff ID<input name="assigned_id" type="number" value="{{ $ticket->assigned_id }}"></label>@endif
<label>Reply<textarea name="message" required></textarea></label><input type="file" name="attachment" accept="image/png,image/jpeg,image/webp"><button>Send reply</button></form>
@if($ticket->user_id===$me->id)<x-submit path="/ticket/{{ $ticket->id }}" :fields="['close'=>1]" class="ghost">Close ticket</x-submit>@endif
@endif</details>@endforeach{{ $tickets->links() }}