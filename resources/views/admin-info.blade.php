<div class="admin-info">
@foreach($info as [$symbol,$label,$value])
<div><i class="bi bi-{{$symbol}}"></i>{{$label}}<span>{{$value}}
@if($symbol==='device-hdd' && $disk)<progress max="100" value="{{$disk['percent']}}"></progress>@endif
</span></div>
@endforeach
</div>
