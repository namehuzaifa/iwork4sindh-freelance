@props(['current'])
{{-- Two ways to hire: invite a person, or order a service at a fixed price. --}}
<nav class="fl-tabbar" aria-label="Find">
  @foreach (['find-talent' => ['Freelancers', 'bi-people'], 'services' => ['Services', 'bi-bag-check']] as $name => [$label, $icon])
    <a href="{{ route($name) }}" @class(['is-active' => $current === $name]) @if ($current === $name) aria-current="page" @endif><i class="bi {{ $icon }}" style="margin-right:7px"></i>{{ $label }}</a>
  @endforeach
</nav>
