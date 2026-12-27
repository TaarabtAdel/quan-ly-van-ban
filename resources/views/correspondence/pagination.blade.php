@php
    $current = $r->integer('p', 1);
    $total = $list->count();
    $last = max(1, (int) ceil($total / $size));
    $start = ($current - 1) * $size;
    $url = fn ($number) => route($page.'.index', ['p'=>$number, 'table'=>$table ? 1 : null] + $filters);
    $pages = collect([1, $current - 1, $current, $current + 1, $last])
        ->filter(fn ($number) => $number >= 1 && $number <= $last)->unique()->sort()->values();
@endphp
<div role="navigation" class="pager incoming-pager" aria-label="Phân trang {{ $menu[$page] }}">
    <span class="mr-auto">Hiển thị {{ $rows->isEmpty() ? 0 : $start + 1 }}–{{ $rows->isEmpty() ? 0 : $start + $rows->count() }} / {{ $total }}</span>
    @if($current > 1)
        <a class="btn" href="{{ $url($current - 1) }}" aria-label="Trang trước"><i class="bi bi-chevron-left"></i></a>
    @endif
    @foreach($pages as $index => $number)
        @if($index && $number > $pages[$index - 1] + 1)<span>…</span>@endif
        <a class="btn {{ $number === $current ? 'btn-primary' : '' }}" @if($number === $current) aria-current="page" @endif href="{{ $url($number) }}">{{ $number }}</a>
    @endforeach
    @if($current < $last)
        <a class="btn" href="{{ $url($current + 1) }}" aria-label="Trang sau"><i class="bi bi-chevron-right"></i></a>
    @endif
</div>
