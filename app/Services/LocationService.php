<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class LocationService
{
    /**
     * Return sorted India states as [['name' => ..., 'code' => ...]].
     */
    public function getStates(): array
    {
        $provider = $this->provider();
        $ttlHours = $this->cacheHours();
        $cacheKey = $this->cacheKey('states');

        $resolver = function () use ($provider): array {
            $states = match ($provider) {
                'countrystatecity' => $this->fetchCountryStateCityStates(),
                'countriesnow' => $this->fetchCountriesNowStates(),
                'custom' => $this->fetchCustomStates(),
                default => [],
            };

            if ($states === []) {
                $states = $this->builtinStates();
            }

            return $this->normalizeStates($states);
        };

        if ($provider === 'builtin' || $ttlHours <= 0) {
            return $resolver();
        }

        return Cache::remember($cacheKey, now()->addHours($ttlHours), $resolver);
    }

    /**
     * Return sorted cities as [['name' => ...]] for a given state (or all states when empty/'all').
     */
    public function getCities(?string $stateInput = null): array
    {
        $cleanState = trim((string) $stateInput);
        if ($cleanState === '' || strtolower($cleanState) === 'all') {
            return collect($this->allBuiltinCities())
                ->map(fn (string $name): array => ['name' => $name])
                ->values()
                ->all();
        }

        $matchedState = $this->resolveState($cleanState);
        $stateName = $matchedState['name'] ?? $cleanState;
        $stateCode = $matchedState['code'] ?? strtoupper(substr($cleanState, 0, 4));
        $provider = $this->provider();
        $ttlHours = $this->cacheHours();
        $cacheKey = $this->cacheKey('cities.' . md5(strtolower($stateName . '|' . $stateCode)));

        $resolver = function () use ($provider, $stateName, $stateCode): array {
            $cities = match ($provider) {
                'countrystatecity' => $this->fetchCountryStateCityCities($stateCode),
                'countriesnow' => $this->fetchCountriesNowCities($stateName),
                'custom' => $this->fetchCustomCities($stateName, $stateCode),
                default => [],
            };

            if ($cities === []) {
                $cities = $this->builtinCitiesForState($stateName, $stateCode);
            }

            return $this->normalizeCities($cities);
        };

        if ($provider === 'builtin' || $ttlHours <= 0) {
            return $resolver();
        }

        return Cache::remember($cacheKey, now()->addHours($ttlHours), $resolver);
    }

    /**
     * Flat sorted list of all state names.
     */
    public function stateNames(): array
    {
        return collect($this->getStates())->pluck('name')->values()->all();
    }

    /**
     * Flat sorted list of city names (optionally filtered to one state).
     */
    public function cityNames(?string $stateInput = null): array
    {
        return collect($this->getCities($stateInput))->pluck('name')->values()->all();
    }

    /**
     * Resolve state input (either state name like "Gujarat" or ISO2 code like "GJ").
     */
    protected function resolveState(string $input): ?array
    {
        $needle = strtolower(trim($input));

        foreach ($this->getStates() as $state) {
            if (
                strtolower($state['name']) === $needle
                || ($state['code'] !== '' && strtolower($state['code']) === $needle)
            ) {
                return $state;
            }
        }

        return null;
    }

    protected function fetchCountryStateCityStates(): array
    {
        $apiKey = (string) config('services.location.api_key', '');
        if ($apiKey === '') {
            return [];
        }

        $countryCode = strtoupper((string) config('services.location.country_code', 'IN'));
        $headerName = (string) config('services.location.api_header', 'X-CSCAPI-KEY');

        try {
            $response = Http::timeout(8)
                ->withHeaders([$headerName => $apiKey])
                ->get("https://api.countrystatecity.in/v1/countries/{$countryCode}/states");

            if (! $response->successful()) {
                Log::warning('CountryStateCity states request failed', ['status' => $response->status()]);

                return [];
            }

            return collect($response->json() ?? [])
                ->map(fn ($item) => [
                    'name' => (string) ($item['name'] ?? ''),
                    'code' => (string) ($item['iso2'] ?? $item['code'] ?? ''),
                ])
                ->filter(fn ($item) => $item['name'] !== '')
                ->values()
                ->all();
        } catch (Throwable $e) {
            Log::warning('CountryStateCity states exception', ['message' => $e->getMessage()]);

            return [];
        }
    }

    protected function fetchCountryStateCityCities(string $stateCode): array
    {
        $apiKey = (string) config('services.location.api_key', '');
        if ($apiKey === '' || $stateCode === '') {
            return [];
        }

        $countryCode = strtoupper((string) config('services.location.country_code', 'IN'));
        $headerName = (string) config('services.location.api_header', 'X-CSCAPI-KEY');

        try {
            $response = Http::timeout(8)
                ->withHeaders([$headerName => $apiKey])
                ->get("https://api.countrystatecity.in/v1/countries/{$countryCode}/states/{$stateCode}/cities");

            if (! $response->successful()) {
                Log::warning('CountryStateCity cities request failed', [
                    'status' => $response->status(),
                    'state_code' => $stateCode,
                ]);

                return [];
            }

            return collect($response->json() ?? [])
                ->map(fn ($item) => is_array($item) ? (string) ($item['name'] ?? '') : (string) $item)
                ->filter(fn (string $name) => $name !== '')
                ->values()
                ->all();
        } catch (Throwable $e) {
            Log::warning('CountryStateCity cities exception', ['message' => $e->getMessage()]);

            return [];
        }
    }

    protected function fetchCountriesNowStates(): array
    {
        $countryName = (string) config('services.location.country_name', 'India');

        try {
            $response = Http::timeout(8)
                ->post('https://countriesnow.space/api/v0.1/countries/states', [
                    'country' => $countryName,
                ]);

            if (! $response->successful() || ($response->json('error') === true)) {
                Log::warning('CountriesNow states request failed', ['status' => $response->status()]);

                return [];
            }

            return collect($response->json('data.states') ?? [])
                ->map(fn ($item) => [
                    'name' => (string) ($item['name'] ?? ''),
                    'code' => (string) ($item['state_code'] ?? ''),
                ])
                ->filter(fn ($item) => $item['name'] !== '')
                ->values()
                ->all();
        } catch (Throwable $e) {
            Log::warning('CountriesNow states exception', ['message' => $e->getMessage()]);

            return [];
        }
    }

    protected function fetchCountriesNowCities(string $stateName): array
    {
        $countryName = (string) config('services.location.country_name', 'India');

        try {
            $response = Http::timeout(8)
                ->post('https://countriesnow.space/api/v0.1/countries/state/cities', [
                    'country' => $countryName,
                    'state' => $stateName,
                ]);

            if (! $response->successful() || ($response->json('error') === true)) {
                Log::warning('CountriesNow cities request failed', [
                    'status' => $response->status(),
                    'state' => $stateName,
                ]);

                return [];
            }

            return collect($response->json('data') ?? [])
                ->map(fn ($item) => is_array($item) ? (string) ($item['name'] ?? '') : (string) $item)
                ->filter(fn (string $name) => $name !== '')
                ->values()
                ->all();
        } catch (Throwable $e) {
            Log::warning('CountriesNow cities exception', ['message' => $e->getMessage()]);

            return [];
        }
    }

    protected function fetchCustomStates(): array
    {
        $url = trim((string) config('services.location.states_url', ''));
        if ($url === '') {
            return [];
        }

        try {
            $response = Http::timeout(8)
                ->withHeaders($this->customHeaders())
                ->get($url);

            if (! $response->successful()) {
                Log::warning('Custom location states request failed', ['status' => $response->status()]);

                return [];
            }

            $payload = $response->json('data') ?? $response->json() ?? [];

            return collect(is_array($payload) ? $payload : [])
                ->map(function ($item) {
                    if (is_string($item)) {
                        return ['name' => $item, 'code' => ''];
                    }

                    return [
                        'name' => (string) ($item['name'] ?? $item['state'] ?? $item['label'] ?? ''),
                        'code' => (string) ($item['code'] ?? $item['iso2'] ?? $item['state_code'] ?? ''),
                    ];
                })
                ->filter(fn ($item) => $item['name'] !== '')
                ->values()
                ->all();
        } catch (Throwable $e) {
            Log::warning('Custom location states exception', ['message' => $e->getMessage()]);

            return [];
        }
    }

    protected function fetchCustomCities(string $stateName, string $stateCode): array
    {
        $template = trim((string) config('services.location.cities_url', ''));
        if ($template === '') {
            return [];
        }

        $url = str_replace(
            ['{state}', '{code}'],
            [rawurlencode($stateName), rawurlencode($stateCode)],
            $template
        );

        $query = [];
        if (! str_contains($template, '{state}') && ! str_contains($template, '{code}')) {
            $query['state'] = $stateName;
            if ($stateCode !== '') {
                $query['code'] = $stateCode;
            }
        }

        try {
            $response = Http::timeout(8)
                ->withHeaders($this->customHeaders())
                ->get($url, $query);

            if (! $response->successful()) {
                Log::warning('Custom location cities request failed', [
                    'status' => $response->status(),
                    'state' => $stateName,
                ]);

                return [];
            }

            $payload = $response->json('data') ?? $response->json('cities') ?? $response->json() ?? [];

            return collect(is_array($payload) ? $payload : [])
                ->map(fn ($item) => is_array($item)
                    ? (string) ($item['name'] ?? $item['city'] ?? $item['label'] ?? '')
                    : (string) $item)
                ->filter(fn (string $name) => $name !== '')
                ->values()
                ->all();
        } catch (Throwable $e) {
            Log::warning('Custom location cities exception', ['message' => $e->getMessage()]);

            return [];
        }
    }

    protected function customHeaders(): array
    {
        $apiKey = trim((string) config('services.location.api_key', ''));
        $headerName = trim((string) config('services.location.api_header', 'X-API-KEY'));

        if ($apiKey === '' || $headerName === '') {
            return [];
        }

        if (strtolower($headerName) === 'authorization' && ! str_starts_with(strtolower($apiKey), 'bearer ')) {
            $apiKey = 'Bearer ' . $apiKey;
        }

        return [$headerName => $apiKey];
    }

    protected function builtinStates(): array
    {
        return collect(config('locations.india_states', []))
            ->map(fn (array $item) => [
                'name' => (string) ($item['name'] ?? ''),
                'code' => (string) ($item['code'] ?? ''),
            ])
            ->filter(fn ($item) => $item['name'] !== '')
            ->values()
            ->all();
    }

    protected function builtinCitiesForState(string $stateName, string $stateCode): array
    {
        $needleName = strtolower(trim($stateName));
        $needleCode = strtolower(trim($stateCode));

        foreach (config('locations.india_states', []) as $item) {
            $itemName = strtolower((string) ($item['name'] ?? ''));
            $itemCode = strtolower((string) ($item['code'] ?? ''));

            if ($itemName === $needleName || ($needleCode !== '' && $itemCode === $needleCode)) {
                return $item['cities'] ?? [];
            }
        }

        return [];
    }

    protected function allBuiltinCities(): array
    {
        return collect(config('locations.india_states', []))
            ->flatMap(fn (array $item) => $item['cities'] ?? [])
            ->map(fn ($city) => trim((string) $city))
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    protected function normalizeStates(array $states): array
    {
        return collect($states)
            ->map(fn (array $item) => [
                'name' => trim((string) ($item['name'] ?? '')),
                'code' => strtoupper(trim((string) ($item['code'] ?? ''))),
            ])
            ->filter(fn (array $item) => $item['name'] !== '')
            ->unique('name')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    protected function normalizeCities(array $cities): array
    {
        return collect($cities)
            ->map(function ($item): array {
                $name = is_array($item) ? (string) ($item['name'] ?? '') : (string) $item;

                return ['name' => trim($name)];
            })
            ->filter(fn (array $item) => $item['name'] !== '')
            ->unique('name')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    protected function provider(): string
    {
        return strtolower(trim((string) config('services.location.provider', 'builtin')));
    }

    protected function cacheHours(): int
    {
        return max(0, (int) config('services.location.cache_hours', 24));
    }

    protected function cacheKey(string $suffix): string
    {
        $fingerprint = md5(implode('|', [
            $this->provider(),
            (string) config('services.location.country_code', 'IN'),
            (string) config('services.location.country_name', 'India'),
            (string) config('services.location.states_url', ''),
            (string) config('services.location.cities_url', ''),
            (string) config('services.location.api_key', ''),
        ]));

        return "yourturf.locations.{$fingerprint}.{$suffix}";
    }
}
