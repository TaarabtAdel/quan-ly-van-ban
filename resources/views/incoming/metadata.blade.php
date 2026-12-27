<h5 class="in-info-heading">Thông tin văn bản</h5>
<dl class="in-info {{ $d->owner ? 'in-info-wide' : '' }}">
    @foreach([
        'Số đến' => $d->incomingNumber(),
        'Cơ quan gửi' => $d->details['sender'] ?? null,
        'Ngày văn bản' => empty($d->details['dated']) ? null : \Illuminate\Support\Carbon::parse($d->details['dated'])->format('d/m/Y'),
        'Ngày đến' => $d->registerDate()->format('d/m/Y'),
        'Người ký' => $d->details['signer'] ?? null,
        'Lĩnh vực' => $d->details['field'] ?? null,
        'Lãnh đạo phụ trách' => $users[$d->reviewer]->name ?? null,
        ...($d->owner ? [
            'Người chủ trì' => $users[$d->owner]->name,
            'Phòng xử lý' => $users[$d->owner]->department,
        ] : []),
        'Hạn xử lý' => $d->due?->format('d/m/Y'),
        'Độ khẩn' => $d->details['priority'] ?? 'Thường',
        'Độ mật' => $d->secret ? 'Mật' : 'Thường',
        'Số trang' => $d->details['pages'] ?? null,
        'Người vào sổ' => $users[$d->author]->name,
    ] as $key => $value)
        <dt>{{ $key }}</dt><dd>{{ $value ?: '—' }}</dd>
    @endforeach

    @if($d->people)<dt>Phối hợp</dt><dd>{{ $users->only($d->people)->pluck('name')->join(', ') }}</dd>@endif
</dl>