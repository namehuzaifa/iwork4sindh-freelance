@props(['package', 'all' => null])
{{-- What a package gives: delivery, revisions and what is included. "all": every line of the service, so missing ones show too. --}}
@use('App\Models\Service')
<ul class="fl-gets">
  <li><i class="bi bi-clock"></i><span><b>{{ Service::daysLabel($package['days']) }}</b> delivery</span></li>
  <li><i class="bi bi-arrow-repeat"></i><b>{{ Service::revisionsLabel($package['revisions']) }}</b></li>
  @foreach ($all ?? $package['features'] as $feature)
    @if (in_array($feature, $package['features'], true))<li><i class="bi bi-check-lg is-yes"></i>{{ $feature }}</li>
    @else<li class="is-no"><i class="bi bi-dash"></i><span class="sr-only">Not included: </span>{{ $feature }}</li>@endif
  @endforeach
</ul>
