@php
    $periods = [
        'Tất cả thời gian' => ['', ''],
        'Hôm nay' => [today()->toDateString(), today()->toDateString()],
        'Tuần này' => [today()->startOfWeek()->toDateString(), today()->endOfWeek()->toDateString()],
        'Tháng này' => [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()],
        'Tháng trước' => [today()->subMonthNoOverflow()->startOfMonth()->toDateString(), today()->startOfMonth()->subDay()->toDateString()],
        'Năm nay' => [today()->startOfYear()->toDateString(), today()->endOfYear()->toDateString()],
    ];
    $currentPeriod = array_search([$from, $to], $periods, true);
    $active = $r->anyFilled(['q','from','to','status','dept','person','urgency','saved']);
@endphp
<form class="toolbar filters incoming-filters" action="{{ route('in.index') }}">
    @if($table)<input type="hidden" name="table" value="1">@endif
    <div class="in-search">
        <button aria-label="Tìm văn bản"><i class="bi bi-search"></i></button>
        <input name="q" type="search" placeholder="Tìm số ký hiệu, trích yếu, cơ quan…" value="{{ $r->q }}">
    </div>
    <div class="in-period">
        <i class="bi bi-calendar3"></i>
        <select aria-label="Thời gian" id="period">
            @foreach($periods as $label => [$start, $end])
                <option value="{{ $start }}|{{ $end }}" @selected($currentPeriod === $label)>{{ $label }}</option>
            @endforeach
            <option value="custom" @selected($currentPeriod === false)>Tùy chọn</option>
        </select>
    </div>
    <select name="status" aria-label="Trạng thái" onchange="this.form.requestSubmit()">
        <option value="">Trạng thái</option>
        @foreach(App\Models\Record::FLOW['in'] as $state)
            <option @selected($r->status === $state)>{{ $state }}</option>
        @endforeach
    </select>
    <select name="dept" aria-label="Phòng ban" onchange="this.form.requestSubmit()">
        <option value="">Phòng ban</option>
        @foreach($users->pluck('department')->unique() as $department)
            <option @selected($r->dept === $department)>{{ $department }}</option>
        @endforeach
    </select>
    <button type="button" class="btn" data-open="filters"><i class="bi bi-sliders"></i> Lọc thêm</button>
    <dialog id="filters">
        <section>
            <h5>Lọc văn bản đến</h5>
            <div class="fields">
                <label>Từ ngày<input type="date" name="from" value="{{ $from }}"></label>
                <label>Đến ngày<input type="date" name="to" value="{{ $to }}"></label>
                <label>Hạn xử lý
                    <select name="urgency">
                        <option value="">Tất cả</option>
                        @foreach(['danger'=>'Quá hạn','warning'=>'Sắp đến hạn','success'=>'Trong hạn'] as $key=>$label)
                            <option value="{{ $key }}" @selected($r->urgency===$key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Người phụ trách
                    <select name="person">
                        <option value="">Tất cả</option>
                        @foreach($users as $person)
                            <option value="{{ $person->id }}" data-dept="{{ $person->department }}" @selected($person->id==$r->person)>{{ $person->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="full"><input type="checkbox" name="saved" value="1" @checked($r->boolean('saved'))> Chỉ hiện văn bản đã lưu tham khảo</label>
            </div>
            <div class="text-right mt-3">
                <a class="btn float-left" href="{{ route('in.index', ['table' => $table ? 1 : null]) }}">Đặt lại</a>
                <button type="button" class="btn" onclick="this.closest('dialog').close()">Đóng</button>
                <button class="btn btn-primary">Áp dụng</button>
            </div>
        </section>
    </dialog>
    @if($active)
        <a class="btn" title="Xóa bộ lọc" href="{{ route('in.index', ['table'=>$table?1:null]) }}"><i class="bi bi-x-lg"></i></a>
    @endif
    <div class="in-switch">
        <a title="Hộp thư" class="{{ !$table?'current':'' }}" href="{{ route('in.index', Arr::except($filters, 'p')) }}"><i class="bi bi-layout-split"></i></a>
        <a title="Dạng bảng" class="{{ $table?'current':'' }}" href="{{ route('in.index',['table'=>1]+Arr::except($filters, 'p')) }}"><i class="bi bi-table"></i></a>
    </div>
    <a id="incoming-export" class="btn" href="{{ route('in.index', ['excel'=>1]+$filters) }}"><i class="bi bi-file-earmark-excel-fill"></i> Xuất Excel</a>
    @if(App\Models\Record::canCreate('in',$u))
        <button class="btn btn-primary" type="button" data-open="new"><i class="bi bi-plus-lg"></i> Vào sổ văn bản</button>
    @endif
</form>