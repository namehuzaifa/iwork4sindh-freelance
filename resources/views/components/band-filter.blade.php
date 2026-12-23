@props(['name', 'bands', 'selected' => [], 'per' => ''])
{{-- Price filter: dollars, with about the same in rupees below. $bands is a list from config/marketplace.php --}}
@use('App\Support\Money')
@php
  $choices = config("marketplace.$bands");
  $dollars = array_map(fn ($band) => Money::band($band, per: $per), $choices);
  $rupees = array_map(fn ($band) => Money::bandInRupees($band, $per), $choices);
@endphp
<x-filter-pills :name="$name" :options="$dollars" :hints="$rupees" :selected="$selected" />
