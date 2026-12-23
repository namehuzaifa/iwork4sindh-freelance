{{-- Who signed the undertaking of $contract, with name, signature and date. For its two sides and admins only. --}}
@include('undertakings._fonts')
<div class="fl-signed">
  @foreach (['Client' => $contract->client, 'Freelancer' => $contract->freelancer] as $side => $person)
    @php $signed = $contract->undertakingOf($person); @endphp
    <div>
      <small>{{ $side }}</small>
      <div class="fl-signed__mark">@if ($signed)<x-signature :undertaking="$signed" />@else<span class="text-muted">Not signed yet</span>@endif</div>
      <strong class="break-anywhere" dir="auto">{{ $signed?->name ?? $person->full_name }}</strong>
      @if ($signed)<span>{{ $signed->signed_at->format('j M Y, g:i A') }}</span>@endif
      @if ($signed && ! empty($details))<span class="break-anywhere">{{ $signed->isTyped() ? 'Typed' : 'Drawn' }} · read in {{ $signed::document($signed->version)[$signed->language]['language'] }} · version {{ $signed->version }}{{ $signed->ip ? ' · IP '.$signed->ip : '' }}</span>@endif
    </div>
  @endforeach
</div>
