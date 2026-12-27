<span class="in-status stage-{{ array_search($document->status, App\Models\Record::FLOW[$page], true) }}">{{ $document->status }}</span>
@if($document->secret)<span class="in-status bg-danger text-white">Mật</span>@endif
@if(in_array($document->details['priority'] ?? null, ['Khẩn','Hỏa tốc']))
    <span class="in-status text-white {{ $document->details['priority']==='Khẩn'?'urgent':'bg-danger' }}">{{ $document->details['priority'] }}</span>
@endif