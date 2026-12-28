@if(!$closed && ($leader || App\Models\Record::clerk($u)))
<details id="new-task" @if(request('new') || request('record_id')) open @endif>
<summary>＋ Tách việc từ văn bản đến hoặc tạo nhiệm vụ độc lập</summary>
<form method="post" action="{{route('missions.update')}}"><input type="hidden" name="work" value="{{(int)($page==='work')}}">@csrf
<input type="hidden" name="month" value="{{$month}}">
<label>Văn bản nguồn<select name="record_id"><option value="">Nhiệm vụ độc lập</option>
@foreach($all->where('kind','in') as $doc)
<option value="{{$doc->id}}" @selected($doc->id===request()->integer('record_id'))>{{$doc->symbol}} · {{$doc->title}}</option>
@endforeach
</select></label>
<label>Cấp giao<select name="origin">@foreach(['Xã','Tỉnh','Trung ương'] as $level)<option>{{$level}}</option>@endforeach</select></label>
<label>Lĩnh vực<select name="sector">@foreach(config('committee.sectors') as $sector)<option>{{$sector}}</option>@endforeach</select></label>
<label>Nhiệm vụ thuộc trách nhiệm của xã<input name="title" required list="existing" value="{{old('title')}}"></label>
<datalist id="existing">@foreach($missions as $job)<option value="{{$job->title}}"></option>@endforeach</datalist>
<button class="btn btn-primary" name="op" value="create">Tạo nhiệm vụ</button>
</form>
@if($missions->count() && $all->where('kind','in')->count())
<form method="post" action="{{route('missions.update')}}"><input type="hidden" name="work" value="{{(int)($page==='work')}}">@csrf
<input type="hidden" name="month" value="{{$month}}">
<label>Văn bản trùng việc<select name="record_id" required>
@foreach($all->where('kind','in') as $doc)
<option value="{{$doc->id}}" @selected($doc->id===request()->integer('record_id'))>{{$doc->symbol}} · {{$doc->title}}</option>
@endforeach
</select></label>
<label>Nhiệm vụ đã có<select name="mission" required>
@foreach($missions as $existing)<option value="{{$existing->id}}">{{$existing->title}}</option>@endforeach
</select></label>
<button class="btn" name="op" value="link">Liên kết việc đã có</button>
</form>
@endif
</details>
@endif
