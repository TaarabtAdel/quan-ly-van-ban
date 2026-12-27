<table class="table table-hover incoming-table" aria-label="{{ $menu[$page] }}">
    <thead>
        <tr>
            <th><input type="checkbox" aria-label="Chọn tất cả trên trang" @disabled($rows->isEmpty())></th>
            @if($page === 'in')<th scope="col">Số đến</th>@endif
            @foreach(['Số ký hiệu','Trích yếu',$page === 'in' ? 'Cơ quan gửi' : 'Nơi nhận','Trạng thái','Hạn xử lý',$page === 'in' ? 'Chủ trì' : 'Người soạn',$page === 'in' ? 'Ngày đến' : 'Ngày soạn'] as $column)
                <th scope="col">{{ $column }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $x)
            @php
                $position = ($r->integer('p', 1) - 1) * $size + $loop->index;
                $mailPage = intdiv($position, $mailboxSize) + 1;
            @endphp
            <tr>
                <td><input type="checkbox" value="{{ $x->id }}" aria-label="Chọn {{ $x->label() }}"></td>
                @if($page === 'in')<td class="text-right" title="{{ $x->code }}">{{ $x->incomingNumber() }}</td>@endif
                <td><a href="{{ route($page.'.show', ['record'=>$x, 'p'=>$mailPage > 1 ? $mailPage : null]+$filters) }}"><strong>{{ $x->label() }}</strong></a></td>
                <td class="in-summary" title="{{ $x->title }}"><span>{{ $x->title }}</span></td>
                <td class="text-truncate" title="{{ $x->details[$page === 'in' ? 'sender' : 'recipient'] ?? '' }}">{{ $x->details[$page === 'in' ? 'sender' : 'recipient'] ?? '—' }}</td>
                <td>@include('correspondence.tags', ['document'=>$x])</td>
                <td>
                    @if($x->due)
                        {{ $x->due->format('d/m/Y') }}
                        @if($x->finished)
                            @if($x->finished->gt($x->due->copy()->endOfDay()))
                                <span class="deadline danger">Trễ hạn</span>
                            @else
                                <span class="deadline on-time">Đúng hạn</span>
                            @endif
                        @else
                            <span class="deadline {{ $x->urgency() }}">{{ $x->deadlineLabel() }}</span>
                        @endif
                    @else
                        —
                    @endif
                </td>
                <td>{{ $users[$page === 'in' ? $x->owner : $x->author]->name ?? '—' }}</td>
                <td>{{ $x->registerDate()->format('d/m/Y') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
