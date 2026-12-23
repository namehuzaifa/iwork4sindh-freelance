@props(['name', 'bands', 'selected' => [], 'per' => ''])
{{-- Price filter: dollars, with the same amounts in rupees below. $bands is a list from config/marketplace.php --}}
@foreach (config("marketplace.$bands") as $value => $band)
  <label class="check"><input type="checkbox" name="{{ $name }}[]" value="{{ $value }}" @checked(in_array($value, $selected, true))> <span>{{ \App\Support\Money::band($band, per: $per) }}<small>{{ \App\Support\Money::bandInRupees($band, $per) }}</small></span></label>
@endforeach
<p class="help mb-0 mt-2">Rupee amounts are approximate. Prices in every currency are included.</p>
