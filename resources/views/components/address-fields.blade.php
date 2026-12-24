{{-- Name, phone and address. "from" is anything with those fields, such as a saved address. --}}
@props(['geo', 'from' => null])
@php $district = (int) old('district_id', $from?->district_id); @endphp
<x-input name="name" :label="__('Full name')" :value="$from?->name" required maxlength="80" autocomplete="name" />
<x-input name="phone" type="tel" :label="__('Mobile number')" :value="$from?->phone" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" />
<x-select name="district_id" :label="__('District')" :options="$geo->districts()" :value="$from?->district_id" :empty="__('Choose your district')" required data-district="{{ url('/areas') }}" />
<x-select name="upazila_id" :label="__('Upazila or thana')" :options="$district ? $geo->upazilas($district) : []" :value="$from?->upazila_id" :empty="__('Choose your upazila or thana')" required data-upazila />
<x-textarea name="line" wide="sm:col-span-2" rows="2" :label="__('Village or area, road and house')" :value="$from?->line" required maxlength="200" autocomplete="street-address" />
