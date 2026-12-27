<h5>Thông tin văn bản</h5>
<dl class="in-info">
    @foreach([
        'Nơi nhận' => $d->details['recipient'] ?? null,
        'Lĩnh vực' => $d->details['field'] ?? null,
        'Lãnh đạo duyệt' => $users[$d->reviewer]->name ?? null,
        'Phòng soạn thảo' => $users[$d->author]->department ?? $d->details['department'] ?? null,
        'Hạn xử lý' => $d->due?->format('d/m/Y'),
        'Số trang' => $d->details['pages'] ?? null,
        'Người soạn' => $users[$d->author]->name,
    ] as $label => $value)
        <dt>{{ $label }}</dt><dd>{{ $value ?: '—' }}</dd>
    @endforeach
</dl>
