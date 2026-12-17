@props(['selected' => 'PK', 'for' => null])
<select name="phone_country" aria-label="Country calling code" @if ($for) data-phone-for="{{ $for }}" @endif {{ $attributes->class('select phone-code-select') }}>
  @foreach (\App\Models\Country::options() as $code => $item)
    <option value="{{ $code }}" title="{{ $item['name'] }}" @selected($code === $selected)>{{ mb_chr(ord($code[0]) + 127397).mb_chr(ord($code[1]) + 127397) }} {{ $item['dial'] }}</option>
  @endforeach
</select>
