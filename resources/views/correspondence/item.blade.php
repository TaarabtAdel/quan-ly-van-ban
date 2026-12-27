<a class="item {{ $d?->id===$x->id?'chosen':'' }}" href="{{ route($page.'.show', ['record'=>$x]+$filters) }}">
    <span class="item-heading">
        <strong>{{ $page === 'out' && !$x->code ? 'Chưa có số' : $x->label() }}</strong>
        @if($page === 'in')<small title="{{ $x->code }}">Số đến {{ $x->incomingNumber() }}</small>@endif
        <time>{{ $x->registerDate()->format('d/m') }}</time>
    </span>
    <div>{{ $x->title }}</div>
    <small class="sender"><i class="bi {{ $page === 'in' ? 'bi-bank2' : 'bi-send-fill' }}"></i> {{ $x->details[$page === 'in' ? 'sender' : 'recipient'] ?? '—' }}</small>
    <span class="in-labels">
        @include('correspondence.tags', ['document'=>$x])
        @if($x->deadlineLabel())
            <span class="deadline {{ $x->urgency() }}" title="{{ $x->due->format('d/m/Y') }}">{{ $x->deadlineLabel() }}</span>
        @endif
        @if($x->files)<small><i class="bi bi-paperclip"></i>{{ count($x->files) }}</small>@endif
        @if(isset($bookmarks[$x->id]))<i class="bi bi-bookmark-fill text-primary" title="Đã lưu tham khảo"></i>@endif
        @php $personId = $page === 'out' ? $x->author : $x->owner; @endphp
        @if($personId)<b class="in-owner" title="{{ $users[$personId]->name }}">{{ $initial($users[$personId]->name) }}</b>@endif
    </span>
</a>