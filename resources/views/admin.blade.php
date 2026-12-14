@extends('layout')
@section('content')
@if($tab==='dashboard')
@include('operations')
@elseif($tab==='plans')
@include('manage-plans')
@elseif($tab==='health')@foreach($health as $name=>$value)<div class="line row">{{ $name }}<b>{{ $value }}</b></div>@endforeach
@elseif($tab==='coin-rate')
    @include('coin-rate')
@elseif($tab==='ads')
    @include('ad-manager')
@elseif($fields)
<p>List fields use commas. Dates and start times use Pakistan time. Image paths come from the media library.</p>
@if(!in_array($tab,['games','site','settings']))<details><summary>＋ Add {{ str($tab)->singular() }}</summary>@include('editor',['item'=>null])</details>@endif
@foreach($items as $item)<details><summary>#{{ $item->id }} · {{ $item->name }} <small>{{ $item->active?'Published':'Disabled' }}</small></summary>
@if($tab==='media')<img class="max-w-48" src="{{ $item->settings['path'] }}" alt="">@endif
@include('editor',['item'=>$item])</details>@endforeach
@else
<form class="filters"><label>Period<select name="period"><option value="">Custom or all</option>@foreach(['today','yesterday','week','month','quarter','year'] as $period)<option value="{{ $period }}" @selected(request('period')===$period)>{{ ucfirst($period) }}</option>@endforeach</select></label>
@if($tab==='users')<label>Account<select name="state"><option value="">Any</option>@foreach(['active','suspended'] as $state)<option @selected(request('state')===$state)>{{ $state }}</option>@endforeach</select></label>@endif
@if($tab==='mining')<label>Session<select name="state"><option value="">Any status</option>@foreach(['running'=>'Mining in progress','waiting'=>'Awaiting settlement','completed'=>'Completed'] as $value=>$title)<option value="{{ $value }}" @selected(request('state')===$value)>{{ $title }}</option>@endforeach</select></label>@endif
<label>Search<input name="q" value="{{ request('q') }}"></label>
@foreach(['from','to'] as $key)<label>{{ ucfirst($key) }}<input name="{{ $key }}" type="date" value="{{ request($key) }}"></label>@endforeach
@foreach(['ad_id'=>['ad-events'],'game_id'=>['rounds'],'user_id'=>['plan-requests','payments','memberships','wallets','rounds','mining','transactions','claims','tickets','referrals','redemptions','security','audit'],'plan_id'=>['plan-requests','payments','memberships'],'type'=>['transactions'],'status'=>['plan-requests','payments','rounds','tickets','redemptions']] as $key=>$tabs)@if(in_array($tab,$tabs))<label>{{ str($key)->headline() }}<input name="{{ $key }}" value="{{ request($key) }}"></label>@endif @endforeach
<button>Filter</button><a href="/admin/{{ $tab }}">Reset</a></form>
<div class="row"><small>{{ $rows->total() }} records @if($summary)· {{ $summary }}@endif</small><div class="flex gap-3">@foreach(['csv','xlsx','pdf'] as $ext)<a href="{{ request()->fullUrlWithQuery(['export'=>$ext]) }}">{{ strtoupper($ext) }}</a>@endforeach</div></div>
@if($tab==='tickets')@include('tickets',['tickets'=>$rows])
@else
@forelse($rows as $row)
@if($tab==='plan-requests')
    @include('plan-review')
    @continue
@endif
@if($tab==='users')
@php($canMove=$me->can('plans') && !$me->is($row) && ($me->allows('roles') || !count($row->role?->permissions??[])))
@if($canMove)
    @include('assign-plan')
@endif
<details class="person-record"><summary>
    <span><b>{{ $row->name }}</b><small>{{ $row->email }}</small></span>
    <span>{{ $row->role?->name }}<small>#{{ $row->id }} · {{ $row->suspended?'Suspended':'Active' }}</small></span>
    @can('plans')<span>{{ $row->latestMembership?->terms['name']??'No plan' }}<small>{{ $row->latestMembership?->ends_at?->isPast()?'Expired':($row->latestMembership?->ends_at?->tz(config('zoro.zone'))->format('d M Y')??($row->latestMembership?'Unlimited':'—')) }}</small></span>@endcan
    <div class="flex flex-wrap gap-3 items-center">
        @if($canMove)
            <button type="button" aria-haspopup="dialog" aria-controls="move-plan-{{ $row->id }}" onclick="event.preventDefault();event.stopPropagation();document.getElementById(this.getAttribute('aria-controls')).showModal()"><i data-lucide="gem"></i>Assign plan</button>
        @endif
        <strong>Manage <i data-lucide="chevron-down"></i></strong>
    </div>
</summary>
@else
<details><summary>@if($tab==='mining'){{ $row->completed_at?'Completed':($row->due_at->isFuture()?'Mining in progress':'Awaiting settlement') }} · @endif#{{ $row->id }} · {{ $row->name??$row->action??$row->type??$row->status??('Player '.($row->user_id??'')) }} · {{ $row->created_at?->tz(config('zoro.zone'))->format('M d, H:i') }}</summary>
@endif
<dl>@foreach(App\Services\ReportService::row($row) as $key=>$value)<dt>{{ str($key)->headline() }}</dt><dd>{{ $value }}</dd>@endforeach</dl>
@if(in_array($tab,['audit','security']))<p>{{ $row->detail }} · {{ $row->ip }}</p>@endif
@if(in_array($tab,['payments','memberships']))<p>{{ $row->terms['name'] }} · PKR {{ $row->terms['price'] }} · {{ implode(', ',$row->terms['benefits']) }}</p>@endif
@if($tab==='users')<p>{{ $row->role?->name }} @can('wallet') · {{ $row->wallet?->balance }} coins @endcan</p>
<div class="flex flex-wrap gap-3">@foreach(['memberships','mining','rounds','payments','transactions'] as $key)@if(isset($nav[$key]))<a href="/admin/{{ $key }}?user_id={{ $row->id }}">{{ $nav[$key] }}</a>@endif @endforeach</div>
<form action="/admin/users" method="post" x-data="{op:'notify'}">@csrf<input type="hidden" name="id" value="{{ $row->id }}"><input type="hidden" name="nonce" value="{{ Str::uuid() }}">
<label>Action<select name="operation" x-model="op"><option value="notify">Send notification</option><option>{{ $row->suspended?'activate':'suspend' }}</option><option value="revoke">Revoke sessions</option>@can('wallet')<option value="adjust">Adjust coins</option>@endcan @can('plans')<option value="extend">Extend current plan</option>@endcan @can('roles')<option>role</option>@endcan</select></label>
<label x-show="op==='adjust'">Signed coin amount<input name="amount" type="number"></label><label x-show="op==='extend'">Days<input name="days" type="number"></label>

<label x-show="op==='role'">Role<select name="role">@foreach($roles as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach</select></label>
<label>Reason or message<input required name="reason"></label><button>Apply action</button></form>
@elseif(in_array($tab,['payments','redemptions']))
<p>Account · {{ $row->account }} · {{ $tab==='payments'?$row->method['name']:$row->method }}</p>
@if($row->receipt)<a href="/file/receipt/{{ $row->id }}">Download receipt</a>@endif
@if(in_array($row->status,['Pending','Under Review'])||($tab==='redemptions'&&$row->status==='Approved'))
<form method="post" action="/decision/{{ $tab }}/{{ $row->id }}">@csrf<label>Verification decision<select name="status" required><option value="">Choose after verification</option>@if($row->status==='Pending')<option>Under Review</option>@endif<option>{{ $row->status==='Approved'?'Paid':'Approved' }}</option><option>Rejected</option></select></label><label>Remarks<textarea name="decision" required></textarea></label><button>Record decision</button></form>@endif
@elseif($tab==='roles'&&!in_array($row->name,['Super Administrator','Registered User']))
<form method="post" action="/admin/roles">@csrf<input type="hidden" name="id" value="{{ $row->id }}">@foreach(config('zoro.permissions') as $permission)<label><input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission,$row->permissions))> {{ $permission }}</label>@endforeach<button>Update permissions</button></form>
@endif</details>
@empty<p>No records match your filters.</p>@endforelse
{{ $rows->links() }}@endif @endif
@endsection