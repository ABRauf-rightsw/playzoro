<dialog id="move-plan-{{ $row->id }}" aria-labelledby="move-title-{{ $row->id }}" style="margin:auto;width:min(92vw,460px);background:#101c20;color:#effffa;border:1px solid #33564f;border-radius:20px;padding:24px;max-height:90dvh;overflow:auto;box-shadow:0 0 0 100vmax #020809b8">
    <h3 id="move-title-{{ $row->id }}">Assign plan</h3>
    <p style="overflow-wrap:anywhere">{{ $row->name }} · {{ $row->email }}</p>
    <small>Current membership · {{ $row->latestMembership?->terms['name']??'None' }} {{ $row->latestMembership?->ends_at?->isPast()?'(expired)':'' }}</small>
    <form action="/admin/users" method="post">
        @csrf
        <input type="hidden" name="operation" value="assign">
        <input type="hidden" name="id" value="{{ $row->id }}">
        <input type="hidden" name="membership_id" value="{{ $row->latestMembership?->id??0 }}">
        <label>New plan
            <select name="plan" required autofocus>
                <option value="">Choose a plan</option>
                @foreach($list('plans') as $choice)
                    @continue($row->latestMembership?->plan_id==$choice->id && !$row->latestMembership->ends_at?->isPast())
                    <option value="{{ $choice->id }}">{{ $choice->name }} · PKR {{ number_format($choice->settings['price']) }} · {{ $choice->settings['days']?$choice->settings['days'].' days':'Unlimited' }}</option>
                @endforeach
            </select>
        </label>
        <label>Reason (visible in membership history)<input name="reason" required maxlength="300" placeholder="Why is this plan changing?"></label>
        <p>The new plan starts immediately and replaces the current plan. Remaining days do not carry over. No payment is collected.</p>
        <div class="row">
            <button type="button" class="ghost" onclick="this.closest('dialog').close()">Cancel</button>
            <button type="submit">Confirm assignment</button>
        </div>
    </form>
</dialog>