<form class="d-inline-block" method="post" action="{{ route('in.bookmark', $d) }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="saved" value="{{ $saved?0:1 }}">
    <button class="btn {{ $saved?'text-primary':'' }}" aria-pressed="{{ $saved?'true':'false' }}" title="{{ $saved?'Bỏ lưu tham khảo':'Lưu riêng cho tài khoản của bạn' }}">
        <i class="bi {{ $saved?'bi-bookmark-check-fill':'bi-eye-fill' }}"></i> {{ $saved?'Đã lưu tham khảo':'Lưu tham khảo' }}
    </button>
</form>
