<nav class="ops-links" aria-label="Manage">
@foreach(['users'=>['users','Customers','Users',''],'plan-requests'=>['layers','Plan requests','Pending plan requests','?status=Pending'],'plans'=>['gem','Manage plans',null,''],'redemptions'=>['wallet','Withdrawals','Pending withdrawals',''],'payments'=>['credit-card','Pending payments','Pending','?status=Pending'],'mining'=>['pickaxe','Mining now','Mining now','?state=running'],'tickets'=>['headphones','Support tickets',null,'']] as $section=>[$icon,$name,$metric,$query])
    @if(isset($nav[$section]))
        <a href="/admin/{{ $section }}{{ $query }}"><i data-lucide="{{ $icon }}"></i><span>{{ $name }}</span>@if($metric)<strong>{{ number_format($metrics[$metric]) }}</strong>@endif<i data-lucide="arrow-up-right"></i></a>
    @endif
@endforeach
</nav>
<div class="row period-tools"><div><h3>Performance</h3><small>Registrations and verified payments in Pakistan time</small></div>
<form><select aria-label="Reporting period" name="days" onchange="this.form.submit()">@foreach([7,14,30] as $n)<option value="{{ $n }}" @selected($days===$n)>Last {{ $n }} days</option>@endforeach</select></form></div>
@if($chart)
<article class="trend">
    <div class="row"><div><small>New registrations</small><h2>{{ number_format($metrics['New registrations']) }}</h2></div>
    <div><small>Previous {{ $days }} days</small><h3>{{ number_format($metrics['Previous period']) }}</h3></div>
    @isset($metrics['Verified PKR'])<div><small>Verified payments</small><h3>PKR {{ number_format($metrics['Verified PKR']) }}</h3></div>@endisset</div>
    @if(array_sum($chart))
        <div class="bars">@foreach($chart as $date=>$count)<div tabindex="0" aria-label="{{ $date }} · {{ $count }}" data-count="{{ $count }}" title="{{ $date }} · {{ $count }}" style="height:{{ $count?max(6,100*$count/max($chart)):2 }}%"></div>@endforeach</div>
        <div class="row"><small>{{ array_key_first($chart) }}</small><small>{{ array_key_last($chart) }}</small></div>
    @else<p>No registrations during this period.</p>@endif
</article>
@elseif(isset($metrics['Verified PKR']))<article>Verified payments · PKR {{ number_format($metrics['Verified PKR']) }}</article>@endif
<h3>Account and activity totals</h3>
<div class="metrics ops-stats">@foreach(collect($metrics)->except(['New registrations','Previous period','Verified PKR','Users','Mining now','Pending','Pending plan requests']) as $name=>$value)
    <article>{{ ['Approved'=>'Approved payments','Rejected'=>'Rejected payments','Completed'=>'Completed sessions'][$name]??$name }}<h3>{{ number_format($value) }}</h3></article>
@endforeach</div>
<h3>Recent activity</h3>
@forelse($recent as $entry)<div class="line row"><span>{{ $entry->action }}</span><small>{{ $entry->created_at->diffForHumans() }}</small></div>@empty<p>No recent actions.</p>@endforelse