@php
    $icon = match (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION))) {
        'pdf' => 'pdf-fill text-danger',
        'doc', 'docx' => 'word-fill text-primary',
        'xls', 'xlsx' => 'excel-fill text-success',
        'jpg', 'jpeg', 'png' => 'image-fill text-info',
        default => 'text-fill text-secondary',
    };
@endphp
<div class="file">
    <i class="bi bi-file-earmark-{{ $icon }}" aria-hidden="true"></i>
    <a class="text-truncate flex-fill" href="{{ route('attachments.show', [$d, $i]) }}"
       data-mime="{{ $file['mime'] }}" title="{{ $file['name'] }}" target="_blank" rel="noopener">{{ $file['name'] }}</a>
    <small class="file-size text-nowrap">{{ App\Services\Attachments::sizeLabel($file) }}</small>
    <a download title="Tải về" aria-label="Tải về {{ $file['name'] }}" href="{{ route('attachments.show', [$d, $i, 'download' => 1]) }}">
        <i class="bi bi-download"></i>
    </a>
</div>
