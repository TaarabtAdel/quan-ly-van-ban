<a class="item {{ $d?->id===$x->id?'chosen':'' }}" href="{{ route('in.show', ['record'=>$x]+$filters) }}">
    <span class="item-heading">
        <strong>{{ $x->label() }}</strong>
        <small title="{{ $x->code }}">Số đến {{ $x->incomingNumber() }}</small>
        <time>{{ $x->registerDate()->format('d/m') }}</time>
    </span>
    <div>{{ $x->title }}</div>
    <small class="sender"><i class="bi bi-bank2"></i> {{ $x->details['sender'] ?? '—' }}</small>
    <span class="in-labels">
        @include('incoming.tags', ['document'=>$x])
        @if($x->deadlineLabel())
            <span class="deadline {{ $x->urgency() }}" title="{{ $x->due->format('d/m/Y') }}">{{ $x->deadlineLabel() }}</span>
        @endif
        @if($x->files)<small><i class="bi bi-paperclip"></i>{{ count($x->files) }}</small>@endif
        @if(isset($bookmarks[$x->id]))<i class="bi bi-bookmark-fill text-primary" title="Đã lưu tham khảo"></i>@endif
        @if($x->owner)<b class="in-owner" title="{{ $users[$x->owner]->name }}">{{ $initial($users[$x->owner]->name) }}</b>@endif
    </span>
</a>