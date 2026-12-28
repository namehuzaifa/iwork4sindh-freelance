@props(['done', 'total', 'note' => null])
@if ($total)<div class="adm-progress"><span>{{ $done }} of {{ $total }}</span><i><b style="width:{{ round(100 * $done / $total) }}%"></b></i>@if ($note)<small>{{ $note }}</small>@endif</div>@else<span class="adm-none">—</span>@endif
