@props(['id' => 'loc', 'country' => null, 'city' => null])
{{-- Country + city. Submits country_code and city. Behaviour: FL.wireLocation in app.js --}}
<div class="field"><label class="label" for="{{ $id }}">Country <span class="req">*</span></label>
  <select class="select" id="{{ $id }}" name="country_code" data-country required>
    <option value="">Select country</option>
    @foreach (\App\Models\Country::options() as $code => $item)
      <option value="{{ $code }}" @selected($code === $country)>{{ $item['name'] }}</option>
    @endforeach
  </select><x-error for="country_code" /></div>
<div class="field"><label class="label" for="{{ $id }}City">City <span class="req">*</span></label>
  <select class="select" id="{{ $id }}City" data-city-for="{{ $id }}" required></select>
  <input class="input mt-4" data-city-other="{{ $id }}" placeholder="Type your city" aria-label="Type your city" data-name="City" maxlength="120" hidden>
  <input type="hidden" name="city" data-city-value="{{ $id }}" value="{{ $city }}"><x-error for="city" /></div>
