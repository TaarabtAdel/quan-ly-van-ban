<table class="table table-hover text-nowrap">
    <thead>
        <tr>
            @foreach(['Số đến','Số ký hiệu','Trích yếu','Cơ quan gửi','Trạng thái','Hạn xử lý','Người xử lý','Ngày đến'] as $column)
                <th>{{ $column }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $x)
            <tr onclick="location.href=this.querySelector('a').href">
                <td title="{{ $x->code }}">{{ $x->incomingNumber() }}</td>
                <td><a href="{{ route('in.show', ['record'=>$x]+$filters) }}"><strong>{{ $x->label() }}</strong></a></td>
                <td class="text-truncate" title="{{ $x->title }}">{{ $x->title }}</td>
                <td class="text-truncate" title="{{ $x->details['sender'] ?? '' }}">{{ $x->details['sender'] ?? '—' }}</td>
                <td>@include('incoming.tags', ['document'=>$x])</td>
                <td>@include('due')</td>
                <td>{{ $users[$x->owner]->name ?? '—' }}</td>
                <td>{{ $x->registerDate()->format('d/m/Y') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>