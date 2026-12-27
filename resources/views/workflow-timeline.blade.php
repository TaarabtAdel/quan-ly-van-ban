<section class="workflow-log" aria-label="Luồng xử lý">
    <h5>Luồng xử lý</h5>

    @if($waiting)
        <div class="workflow-row workflow-waiting">
            <span class="workflow-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
            <div>
                Đang chờ <strong>{{ $waiting['person'] }}</strong>
                <small>{{ $waiting['action'] }}@if($d->due) · hạn {{ $d->due->format('d/m/Y') }}@endif</small>
            </div>
        </div>
    @endif

    @foreach($steps as $step)
        @php
            $snapshot = json_decode($step->snapshot, true);
            $assignment = $d->kind === 'in' && !empty($snapshot['owner'])
                && in_array($step->action, ['Bút phê, giao xử lý', 'Đổi người xử lý', 'Chuyển xử lý'], true);
            $submitted = $d->kind === 'out' && $step->action === 'Trình duyệt' && !empty($snapshot['reviewer']);
            $deadline = empty($snapshot['due']) ? null : \Illuminate\Support\Carbon::parse($snapshot['due'])
                ->timezone(config('app.timezone'))->format('d/m/Y');
            $actorName = $users[$step->actor]->name;
            $letters = collect(preg_split('/\s+/u', trim($actorName)))->take(-2)
                ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
            $timestamp = \Illuminate\Support\Carbon::parse($step->created_at);
        @endphp
        <details class="workflow-entry">
            <summary class="workflow-row" title="Xem chi tiết bước xử lý">
                <span aria-hidden="true" class="workflow-icon tone-{{ $loop->index % 4 }}">{{ $letters }}</span>
                <span class="workflow-text">
                    <strong>{{ $actorName }}</strong>
                    <span class="workflow-action {{ $assignment || $submitted ? 'text-primary' : '' }}">{{ in_array($step->action, ['Vào sổ', 'Soạn dự thảo']) ? 'Vào sổ / soạn mới' : $step->action }}</span>
                    @if($submitted)
                        <small class="d-block">→ {{ $users[$snapshot['reviewer']]->name }}@if($deadline) · hạn {{ $deadline }}@endif</small>
                    @elseif($assignment)
                        <small class="d-block">→ {{ $users[$snapshot['owner']]->name }}@if($deadline) · hạn {{ $deadline }}@endif</small>
                    @endif
                </span>
                <time datetime="{{ $timestamp->toIso8601String() }}">{{ $timestamp->format('d/m/Y H:i') }}</time>
            </summary>
            <div class="workflow-snapshot">
                <strong>{{ $snapshot['status'] }}</strong> · {{ $snapshot['title'] }}
                @foreach(['owner' => 'Chủ trì', 'reviewer' => 'Người duyệt'] as $key => $label)
                    @if(isset($snapshot[$key]))
                        <div>{{ $label }} · {{ $users[$snapshot[$key]]->name }}</div>
                    @endif
                @endforeach
                @if($deadline)
                    <div>Hạn · {{ $deadline }}</div>
                @endif
                @if(!empty($snapshot['details']['body']))
                    <div class="mt-1">{{ $snapshot['details']['body'] }}</div>
                @endif
            </div>
        </details>
        @if(filled($step->note))
            <p class="workflow-note">{{ $step->note }}</p>
        @endif
    @endforeach
</section>
