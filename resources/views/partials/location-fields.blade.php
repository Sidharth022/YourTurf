@inject('ytLocationService', 'App\Services\LocationService')
@php
    $stateName = $stateName ?? 'state';
    $cityName = $cityName ?? 'city';
    $stateId = $stateId ?? $stateName;
    $cityId = $cityId ?? $cityName;
    $stateLabel = $stateLabel ?? 'State';
    $cityLabel = $cityLabel ?? 'City';
    $stateValue = trim((string) ($stateValue ?? ''));
    $cityValue = trim((string) ($cityValue ?? ''));
    $stateColClass = $stateColClass ?? 'col-md-6';
    $cityColClass = $cityColClass ?? 'col-md-6';
    $labelClass = $labelClass ?? 'form-label small fw-semibold';
    $selectClass = trim('form-select ' . ($selectSize ?? ''));
    $stateEmptyValue = $stateEmptyValue ?? '';
    $cityEmptyValue = $cityEmptyValue ?? '';
    $stateEmptyLabel = $stateEmptyLabel ?? 'Select State';
    $cityEmptyLabel = $cityEmptyLabel ?? 'Select City';
    $needStateLabel = $needStateLabel ?? 'Select state first';
    $allCitiesWhenEmpty = (bool) ($allCitiesWhenEmpty ?? false);
    $stateRequired = (bool) ($stateRequired ?? false);
    $cityRequired = (bool) ($cityRequired ?? false);
    $stateStepRequired = (bool) ($stateStepRequired ?? false);
    $cityStepRequired = (bool) ($cityStepRequired ?? false);
    $withGroupWrapper = $withGroupWrapper ?? true;
    $wrapperClass = $wrapperClass ?? 'row g-2';
    $extraCities = $extraCities ?? [];

    $statesList = $ytLocationService->getStates();
    $matchedStateName = '';
    foreach ($statesList as $st) {
        if (
            $stateValue !== ''
            && (strcasecmp($stateValue, $st['name']) === 0 || ($st['code'] !== '' && strcasecmp($stateValue, $st['code']) === 0))
        ) {
            $matchedStateName = $st['name'];
            break;
        }
    }

    $isEmptyStateValue = $stateValue === '' || strcasecmp($stateValue, 'all') === 0 || ($stateEmptyValue !== '' && strcasecmp($stateValue, $stateEmptyValue) === 0);

    $citiesList = [];
    if (! $isEmptyStateValue) {
        $citiesList = $ytLocationService->cityNames($matchedStateName !== '' ? $matchedStateName : $stateValue);
    } elseif ($allCitiesWhenEmpty) {
        $citiesList = $ytLocationService->cityNames(null);
    }

    if (! empty($extraCities)) {
        $citiesList = collect($citiesList)
            ->merge($extraCities)
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    $hasSelectedCityMatch = false;
    foreach ($citiesList as $cityItem) {
        if ($cityValue !== '' && strcasecmp($cityValue, $cityItem) === 0) {
            $hasSelectedCityMatch = true;
            break;
        }
    }
    $isEmptyCityValue = $cityValue === '' || strcasecmp($cityValue, 'all') === 0 || ($cityEmptyValue !== '' && strcasecmp($cityValue, $cityEmptyValue) === 0);
@endphp

@if ($withGroupWrapper)
<div class="{{ $wrapperClass }}" data-location-group data-states-url="{{ route('locations.states') }}" data-cities-url="{{ route('locations.cities') }}">
@endif
    <div class="{{ $stateColClass }}">
        <label for="{{ $stateId }}" class="{{ $labelClass }}">{{ $stateLabel }}@if($stateRequired || $stateStepRequired) *@endif</label>
        <select
            id="{{ $stateId }}"
            name="{{ $stateName }}"
            class="{{ $selectClass }}"
            data-location-state
            data-selected="{{ $matchedStateName !== '' ? $matchedStateName : $stateValue }}"
            data-empty-value="{{ $stateEmptyValue }}"
            data-empty-label="{{ $stateEmptyLabel }}"
            @if ($stateRequired) required @endif
            @if ($stateStepRequired) data-step-required @endif
        >
            <option value="{{ $stateEmptyValue }}" @selected($isEmptyStateValue)>{{ $stateEmptyLabel }}</option>
            @foreach ($statesList as $st)
                <option value="{{ $st['name'] }}" data-code="{{ $st['code'] }}" @selected(strcasecmp($matchedStateName, $st['name']) === 0)>
                    {{ $st['name'] }}
                </option>
            @endforeach
            @if (! $isEmptyStateValue && $matchedStateName === '')
                <option value="{{ $stateValue }}" selected>{{ $stateValue }}</option>
            @endif
        </select>
    </div>

    <div class="{{ $cityColClass }}">
        <label for="{{ $cityId }}" class="{{ $labelClass }}">{{ $cityLabel }}@if($cityRequired || $cityStepRequired) *@endif</label>
        <select
            id="{{ $cityId }}"
            name="{{ $cityName }}"
            class="{{ $selectClass }}"
            data-location-city
            data-selected="{{ $cityValue }}"
            data-empty-value="{{ $cityEmptyValue }}"
            data-empty-label="{{ $cityEmptyLabel }}"
            data-need-state-label="{{ $needStateLabel }}"
            data-all-cities-when-empty="{{ $allCitiesWhenEmpty ? 'true' : 'false' }}"
            @if ($cityRequired) required @endif
            @if ($cityStepRequired) data-step-required @endif
        >
            <option value="{{ $cityEmptyValue }}" @selected($isEmptyCityValue)>
                {{ ($isEmptyStateValue && ! $allCitiesWhenEmpty && $isEmptyCityValue) ? $needStateLabel : $cityEmptyLabel }}
            </option>
            @foreach ($citiesList as $cityItem)
                <option value="{{ $cityItem }}" @selected(! $isEmptyCityValue && strcasecmp($cityValue, $cityItem) === 0)>
                    {{ $cityItem }}
                </option>
            @endforeach
            @if (! $isEmptyCityValue && ! $hasSelectedCityMatch)
                <option value="{{ $cityValue }}" selected>{{ $cityValue }}</option>
            @endif
        </select>
    </div>
@if ($withGroupWrapper)
</div>
@endif
