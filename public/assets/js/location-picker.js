(function () {
    'use strict';

    function getMetaContent(name, fallback) {
        var meta = document.querySelector('meta[name="' + name + '"]');
        return meta && meta.getAttribute('content') ? meta.getAttribute('content') : fallback;
    }

    function buildUrl(base, params) {
        var url = new URL(base, window.location.origin);
        Object.keys(params).forEach(function (key) {
            if (params[key] !== undefined && params[key] !== null) {
                url.searchParams.set(key, params[key]);
            }
        });
        return url.toString();
    }

    function setOptions(select, items, options) {
        var emptyValue = options.emptyValue !== undefined ? options.emptyValue : '';
        var emptyLabel = options.emptyLabel || 'Select option';
        var selected = (options.selected || '').trim();
        var allowPreservingUnlisted = Boolean(options.preserveSelected);

        select.innerHTML = '';

        var defaultOption = document.createElement('option');
        defaultOption.value = emptyValue;
        defaultOption.textContent = emptyLabel;
        if (selected === '' || selected.toLowerCase() === emptyValue.toLowerCase()) {
            defaultOption.selected = true;
        }
        select.appendChild(defaultOption);

        var matched = false;
        items.forEach(function (item) {
            var name = typeof item === 'string' ? item : (item && item.name ? item.name : '');
            if (!name) {
                return;
            }
            var opt = document.createElement('option');
            opt.value = name;
            opt.textContent = name;
            if (item && item.code) {
                opt.dataset.code = item.code;
            }
            if (selected !== '' && name.toLowerCase() === selected.toLowerCase()) {
                opt.selected = true;
                matched = true;
            }
            select.appendChild(opt);
        });

        if (!matched && allowPreservingUnlisted && selected !== '' && selected.toLowerCase() !== emptyValue.toLowerCase()) {
            var preserved = document.createElement('option');
            preserved.value = selected;
            preserved.textContent = selected;
            preserved.selected = true;
            select.appendChild(preserved);
        }
    }

    function initLocationGroup(group) {
        if (group.dataset.locationBound === '1') {
            return;
        }
        group.dataset.locationBound = '1';

        var stateSelect = group.querySelector('[data-location-state]');
        var citySelect = group.querySelector('[data-location-city]');
        if (!stateSelect || !citySelect) {
            return;
        }

        var citiesUrl = group.dataset.citiesUrl || getMetaContent('yt-locations-cities-url', '/locations/cities');
        var statesUrl = group.dataset.statesUrl || getMetaContent('yt-locations-states-url', '/locations/states');
        var allCitiesWhenEmpty = citySelect.dataset.allCitiesWhenEmpty === 'true';

        var stateEmptyLabel = stateSelect.dataset.emptyLabel || 'Select State';
        var stateEmptyValue = stateSelect.dataset.emptyValue !== undefined ? stateSelect.dataset.emptyValue : '';
        var cityEmptyLabel = citySelect.dataset.emptyLabel || 'Select City';
        var cityEmptyValue = citySelect.dataset.emptyValue !== undefined ? citySelect.dataset.emptyValue : '';

        function loadCities(stateValue, preserveCityValue) {
            var cleanState = (stateValue || '').trim();
            var isEmptyState = cleanState === '' || cleanState.toLowerCase() === stateEmptyValue.toLowerCase() || cleanState.toLowerCase() === 'all';

            if (isEmptyState && !allCitiesWhenEmpty) {
                setOptions(citySelect, [], {
                    emptyValue: cityEmptyValue,
                    emptyLabel: preserveCityValue ? cityEmptyLabel : (citySelect.dataset.needStateLabel || 'Select state first'),
                    selected: preserveCityValue,
                    preserveSelected: Boolean(preserveCityValue)
                });
                citySelect.dispatchEvent(new Event('change', { bubbles: true }));
                return Promise.resolve();
            }

            var currentDisabled = citySelect.disabled;
            citySelect.disabled = true;
            citySelect.innerHTML = '<option value="' + cityEmptyValue + '">Loading cities...</option>';

            var requestUrl = buildUrl(citiesUrl, isEmptyState ? {} : { state: cleanState });

            return fetch(requestUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(function (res) {
                    if (!res.ok) {
                        throw new Error('Failed to load cities');
                    }
                    return res.json();
                })
                .then(function (data) {
                    var list = Array.isArray(data && data.cities) ? data.cities : [];
                    setOptions(citySelect, list, {
                        emptyValue: cityEmptyValue,
                        emptyLabel: cityEmptyLabel,
                        selected: preserveCityValue || '',
                        preserveSelected: Boolean(preserveCityValue)
                    });
                })
                .catch(function () {
                    setOptions(citySelect, [], {
                        emptyValue: cityEmptyValue,
                        emptyLabel: cityEmptyLabel,
                        selected: preserveCityValue || '',
                        preserveSelected: Boolean(preserveCityValue)
                    });
                })
                .finally(function () {
                    citySelect.disabled = currentDisabled;
                    citySelect.dispatchEvent(new Event('change', { bubbles: true }));
                });
        }

        if (stateSelect.options.length <= 1) {
            var initialState = stateSelect.dataset.selected || stateSelect.value || '';
            var initialCity = citySelect.dataset.selected || citySelect.value || '';

            fetch(buildUrl(statesUrl, {}), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(function (res) {
                    return res.ok ? res.json() : { states: [] };
                })
                .then(function (data) {
                    var list = Array.isArray(data && data.states) ? data.states : [];
                    setOptions(stateSelect, list, {
                        emptyValue: stateEmptyValue,
                        emptyLabel: stateEmptyLabel,
                        selected: initialState,
                        preserveSelected: Boolean(initialState)
                    });
                    return loadCities(stateSelect.value, initialCity);
                })
                .catch(function () {});
        } else if (
            citySelect.options.length <= 1 &&
            ((stateSelect.value && stateSelect.value !== stateEmptyValue) || allCitiesWhenEmpty)
        ) {
            loadCities(stateSelect.value, citySelect.dataset.selected || citySelect.value || '');
        }

        stateSelect.addEventListener('change', function () {
            citySelect.dataset.selected = '';
            loadCities(stateSelect.value, '');
        });
    }

    function initAllLocationPickers() {
        document.querySelectorAll('[data-location-group]').forEach(initLocationGroup);
    }

    window.YourTurfLocations = {
        initAll: initAllLocationPickers,
        initGroup: initLocationGroup
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAllLocationPickers);
    } else {
        initAllLocationPickers();
    }
})();
