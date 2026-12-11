@php($retry=$tab==='plans' && $errors->any() && (string)old('id')===(string)$item?->id)
@php($defaults=$tab==='plans' && !$item ? array_replace($items->firstWhere('slug','basic')->settings,['price'=>null,'days'=>30,'description'=>'','benefits'=>[],'featured'=>false]) : [])
<form method="post" action="/admin/{{ $tab }}" enctype="multipart/form-data">@csrf
@if($tab==='faqs')<p>Use {free_plan}, {daily_windows} or {redemption_status} to display current platform settings.</p>@endif
<input type="hidden" name="id" value="{{ $item?->id }}">
<div class="grid md:grid-cols-2 gap-4"><label>Name<input name="name" value="{{ $retry?old('name'):$item?->name }}" required></label><label>Position<input name="position" type="number" min="0" value="{{ $retry?old('position'):($item?->position??0) }}"></label>
@if($tab==='media')<label>Upload image<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>@endif
@foreach($fields as $key=>$rule)
@php($value=$retry?old('fields.'.$key):($item?->settings[$key]??$defaults[$key]??null))
<label>{{ str($key)->headline() }} @if(str_starts_with($rule,'array')) (comma-separated) @endif
@if($rule==='boolean')<input type="checkbox" name="fields[{{ $key }}]" @checked($value)>
@elseif(str_starts_with($rule,'in:'))<select name="fields[{{ $key }}]">@foreach(explode(',',substr($rule,3)) as $opt)<option @selected($value===$opt)>{{ $opt }}</option>@endforeach</select>
@elseif(in_array($key,['body','description','details','starts','benefits']))<textarea name="fields[{{ $key }}]">{{ is_array($value)?implode(', ',$value):$value }}</textarea>
@else<input name="fields[{{ $key }}]" type="{{ str_starts_with($rule,'integer')?'number':($rule==='hex_color'?'color':'text') }}" value="{{ is_array($value)?implode(', ',$value):$value }}">@endif</label>
@endforeach</div>
@if(!in_array($item?->slug,['brand','rules','basic']))<label><input type="checkbox" name="active" @checked($retry?old('active'):$item?->active)> Active</label>@endif<button>Save {{ str($tab)->singular() }}</button></form>