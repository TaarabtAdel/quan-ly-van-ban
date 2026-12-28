<div class="admin-log"><table><thead><tr><th>#</th><th>Thời gian</th><th>Người thực hiện</th><th>Hoạt động</th><th>Chi tiết</th></tr></thead>
<tbody>
@forelse($entries as [$at,$actor,$action,$detail])
<tr><td>{{$loop->iteration}}</td><td>{{\Illuminate\Support\Carbon::parse($at)->format('d/m/Y H:i')}}</td><td>{{$users[$actor]->name??'—'}}</td><td><i class="bi bi-journal-text"></i> {{$action}}</td><td>{{$detail}}</td></tr>
@empty
<tr><td colspan="5">Chưa có hoạt động.</td></tr>
@endforelse
</tbody></table></div>
