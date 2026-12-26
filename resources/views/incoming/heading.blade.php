@php
    $flow = App\Models\Record::FLOW['in'];
    $stage = array_search($d->status, $flow, true);
    $saved = isset($bookmarks[$d->id]);
@endphp
<div class="incoming-heading">
    <div class="in-summary">
        <div class="in-labels">
            @include('incoming.tags', ['document'=>$d])
            @if(!empty($d->details['type']))<span class="in-status">{{ $d->details['type'] }}</span>@endif
        </div>
        <h4>{{ $d->label() }}</h4>
        <div class="leadline">{{ $d->title }}</div>
    </div>
    @if($d->due)
        <div class="postmark {{ $d->urgency() }}" title="Hạn xử lý {{ $d->due->format('d/m/Y') }}">
            <div class="seal">HẠN<strong>{{ $d->due->format('d/m') }}</strong>{{ $d->due->format('Y') }}</div>
            <svg viewBox="0 0 58 55" aria-hidden="true">
                @foreach([6,17,28,39] as $y)
                    <path d="M1 {{ $y }} q7 -5 14 0 t14 0 t14 0 t14 0" />
                @endforeach
            </svg>
            <b>{{ $d->deadlineLabel() ?? 'Đã hoàn thành' }}</b>
        </div>
    @endif
    <div class="in-more">
        <button type="button" data-open="more-actions" aria-label="Thao tác khác" title="Thao tác khác"><i class="bi bi-three-dots-vertical"></i></button>
        <dialog id="more-actions">
            <section>
                <h5>Thao tác khác</h5>
                <a class="btn" href="{{ route('out.index', ['new'=>1,'parent'=>$d->id]) }}"><i class="bi bi-reply"></i> Soạn trả lời</a>
                <button class="btn float-right" onclick="this.closest('dialog').close()">Đóng</button>
            </section>
        </dialog>
    </div>
</div>
<ol class="in-flow" aria-label="Quy trình văn bản đến">
    @foreach($flow as $index => $state)
        <li class="{{ $index < $stage ? 'passed' : ($index === $stage ? 'current' : '') }}"
            @if($index === $stage) aria-current="step" @endif>
            <b>
                @if($index < $stage)<i class="bi bi-check-lg"></i>
                @elseif($loop->last)<i class="bi bi-archive-fill"></i>
                @else{{ $loop->iteration }}@endif
            </b>
            <span>{{ $loop->last && $stage !== 4 ? 'Lưu hồ sơ' : $state }}</span>
        </li>
    @endforeach
</ol>
<div class="toolbar in-actions">
    @foreach($actions as $op=>$caption)
        @continue($op==='comment')
        <button class="btn {{ $loop->first?'btn-primary':'' }}" data-open="{{ $op }}"><i class="bi bi-pen"></i> {{ $caption }}</button>
        @include('form',['kind'=>'in'])
    @endforeach
    <form method="post" action="{{ route('in.bookmark', $d) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="saved" value="{{ $saved?0:1 }}">
        <button class="btn {{ $saved?'text-primary':'' }}" aria-pressed="{{ $saved?'true':'false' }}" title="{{ $saved?'Bỏ lưu tham khảo':'Lưu riêng cho tài khoản của bạn' }}">
            <i class="bi {{ $saved?'bi-bookmark-check-fill':'bi-eye-fill' }}"></i> {{ $saved?'Đã lưu tham khảo':'Lưu tham khảo' }}
        </button>
    </form>
    @if(isset($actions['comment']))
        <button class="btn" data-open="comment"><i class="bi bi-chat-dots"></i> Ghi ý kiến</button>
        @include('form',['kind'=>'in','op'=>'comment','caption'=>$actions['comment']])
    @endif
</div>