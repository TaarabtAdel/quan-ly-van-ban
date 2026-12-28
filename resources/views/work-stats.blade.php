@php
$cards=['sent'=>['Tôi giao','#2457ad'],'mine'=>['Tôi nhận','#7254bc'],'ontime'=>['Xong đúng hạn','#158052'],'late'=>['Xong trễ hạn','#a85b0b'],'running'=>['Đang trong hạn','#077575'],'overdue'=>['Đang quá hạn','#bd3434']];
$scope=isset($record)&&$record?['record_id'=>$record]:[];
@endphp
<div class="stat-grid">
@foreach($cards as $key=>[$label,$ink])
<a class="panel stat-card" style="--tone:{{$ink}}" href="{{route('work.index',$scope+['filter'=>$key])}}">
<span><i class="bi bi-{{['send','inbox','check-circle','clock-history','hourglass-split','exclamation-triangle'][$loop->index]}}"></i>{{$label}}</span>
<strong>{{$jobs->filter(fn($j)=>App\Services\WorkBoard::matches($j,$u,$key))->count()}}</strong>
</a>
@endforeach
</div>
