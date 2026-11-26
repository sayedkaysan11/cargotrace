const panel = document.getElementById('country-intelligence');

if (panel) {
    const countrySelect = document.getElementById('intelligence-country');
    const compareSelect = document.getElementById('intelligence-compare');
    const results = document.getElementById('intelligence-results');
    const comparison = document.getElementById('intelligence-comparison');
    const favorites = document.getElementById('intelligence-favorites');
    const sources = document.getElementById('intelligence-sources');
    const locale = document.documentElement.lang || navigator.language || 'en';
    const countryData = new Map();
    const fallbackNames = new Map([['ID', 'Indonesia'], ['DE', 'Germany'], ['CN', 'China'], ['AU', 'Australia']]);
    const formatNumber = (value, options = {}) => value === null || value === undefined || !Number.isFinite(Number(value))
        ? 'Not available'
        : new Intl.NumberFormat(locale, options).format(value);

    const requestJson = async (url) => {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 12000);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store', signal: controller.signal });
            if (!response.ok) throw new Error(`Provider returned ${response.status}.`);
            return await response.json();
        } finally {
            window.clearTimeout(timeout);
        }
    };

    const getCountryData = (code) => {
        if (countryData.has(code)) return countryData.get(code);

        const pending = (async () => {
            const country = await requestJson(`https://countries.dev/alpha/${encodeURIComponent(code)}`);
            const [latitude, longitude] = country.latlng || [];
            const getIndicator = async (indicator) => {
                const url = new URL(`https://api.worldbank.org/v2/country/${country.alpha3Code}/indicator/${indicator}`);
                url.searchParams.set('format', 'json');
                url.searchParams.set('per_page', '8');
                const payload = await requestJson(url);
                const latest = (payload[1] || []).find((entry) => entry.value !== null && Number.isFinite(Number(entry.value)));
                return latest ? { value: Number(latest.value), year: latest.date } : null;
            };
            const getCurrencySeries = async () => {
                const url = new URL(`https://api.worldbank.org/v2/country/${country.alpha3Code}/indicator/PA.NUS.FCRF`);
                url.searchParams.set('format', 'json');
                url.searchParams.set('per_page', '8');
                const payload = await requestJson(url);
                return (payload[1] || []).filter((entry) => entry.value !== null && Number.isFinite(Number(entry.value)))
                    .slice(0, 2).map((entry) => ({ value: Number(entry.value), year: entry.date }));
            };
            const newsUrl = new URL(panel.dataset.newsEndpoint, window.location.origin);
            newsUrl.searchParams.set('country', country.name);
            const weatherUrl = new URL('https://api.open-meteo.com/v1/forecast');
            weatherUrl.search = new URLSearchParams({
                latitude: String(latitude),
                longitude: String(longitude),
                current: 'temperature_2m,precipitation,wind_speed_10m,weather_code',
                timezone: 'auto',
            }).toString();
            const [gdp, inflation, currencySeries, weather, news] = await Promise.allSettled([
                getIndicator('NY.GDP.MKTP.CD'),
                getIndicator('FP.CPI.TOTL.ZG'),
                getCurrencySeries(),
                requestJson(weatherUrl),
                requestJson(newsUrl),
            ]);
            const fxSeries = currencySeries.status === 'fulfilled' ? currencySeries.value : [];
            const currencyChange = fxSeries.length > 1 && fxSeries[1].value > 0
                ? { percent: (fxSeries[0].value - fxSeries[1].value) / fxSeries[1].value * 100, from: fxSeries[1].year, to: fxSeries[0].year }
                : null;

            return {
                country,
                economy: {
                    gdp: gdp.status === 'fulfilled' ? gdp.value : null,
                    inflation: inflation.status === 'fulfilled' ? inflation.value : null,
                    currencyChange,
                },
                weather: weather.status === 'fulfilled' ? weather.value.current : null,
                news: news.status === 'fulfilled' ? news.value.data : [],
            };
        })();

        countryData.set(code, pending);
        pending.catch(() => countryData.delete(code));
        return pending;
    };

    const getRiskBreakdown = (data) => {
        const signals = [];
        if (data.weather) {
            const code = Number(data.weather.weather_code);
            let score = code === 0 ? 0 : code <= 3 ? 5
                : code === 45 || code === 48 ? 15
                    : code >= 95 ? 85
                        : code >= 80 ? 55
                            : code >= 71 ? 50
                                : code >= 51 ? 35 : 10;
            const wind = Number(data.weather.wind_speed_10m);
            const rain = Number(data.weather.precipitation);
            if (wind >= 60) score += 35;
            else if (wind >= 40) score += 20;
            if (rain >= 25) score += 25;
            else if (rain >= 10) score += 12;
            signals.push({ name: 'Weather', score: Math.min(100, score), weight: 30 });
        }
        if (data.economy.inflation) {
            signals.push({ name: 'Inflation', score: Math.min(100, Math.max(0, (data.economy.inflation.value - 2) * 5)), weight: 20 });
        }
        if (data.news.length) {
            const negativeWords = /\b(war|conflict|attack|sanction|coup|crisis|strike|blockade|disaster|flood|storm|earthquake|shortage|default|unrest)\b/g;
            const positiveWords = /\b(agreement|recovery|growth|investment|invest|deal|ceasefire|resolved|stable|surplus|reopen)\b/g;
            const text = data.news.map((article) => `${article.title || ''} ${article.summary || ''}`).join(' ').toLowerCase();
            const negative = (text.match(negativeWords) || []).length;
            const positive = (text.match(positiveWords) || []).length;
            signals.push({ name: 'News sentiment', score: negative + positive ? negative / (negative + positive) * 100 : 50, weight: 40 });
        }
        if (data.economy.currencyChange) {
            signals.push({ name: 'Currency', score: Math.min(100, Math.max(0, data.economy.currencyChange.percent * 3)), weight: 10 });
        }
        const availableWeight = signals.reduce((sum, signal) => sum + signal.weight, 0);
        return availableWeight
            ? { score: signals.reduce((sum, signal) => sum + signal.score * signal.weight, 0) / availableWeight, signals }
            : null;
    };

    const riskLabel = (score) => score < 34 ? 'Low' : score < 67 ? 'Moderate' : 'High';

    const createMetric = (label, value, detail = '') => {
        const item = document.createElement('div');
        item.className = 'intelligence-metric';
        const heading = document.createElement('span');
        heading.textContent = label;
        const content = document.createElement('strong');
        content.textContent = value;
        item.append(heading, content);
        if (detail) {
            const caption = document.createElement('small');
            caption.textContent = detail;
            item.append(caption);
        }
        return item;
    };

    const renderFavorites = () => {
        let saved = [];
        try {
            const stored = JSON.parse(localStorage.getItem('cargotrace.country-watchlist') || '[]');
            saved = Array.isArray(stored) ? stored.filter((code) => typeof code === 'string') : [];
        } catch { /* Ignore invalid local data. */ }
        favorites.replaceChildren();
        const saveButton = document.createElement('button');
        saveButton.type = 'button';
        saveButton.className = 'btn subtle';
        saveButton.textContent = saved.includes(countrySelect.value) ? 'Remove from watchlist' : 'Save to watchlist';
        saveButton.addEventListener('click', () => {
            const next = saved.includes(countrySelect.value)
                ? saved.filter((code) => code !== countrySelect.value)
                : [...saved, countrySelect.value];
            localStorage.setItem('cargotrace.country-watchlist', JSON.stringify(next));
            renderFavorites();
        });
        const label = document.createElement('span');
        label.textContent = 'Watchlist · saved on this device';
        favorites.append(label, saveButton);
        saved.forEach((code) => {
            const option = [...countrySelect.options].find((item) => item.value === code);
            const shortcut = document.createElement('button');
            shortcut.type = 'button';
            shortcut.className = 'btn';
            shortcut.textContent = option?.textContent || fallbackNames.get(code) || code;
            shortcut.addEventListener('click', () => {
                countrySelect.value = code;
                loadCountry();
            });
            favorites.append(shortcut);
        });
    };

    const renderCountry = (data) => {
        const { country, economy, weather } = data;
        const currency = country.currencies?.[0];
        const metrics = document.createElement('div');
        metrics.className = 'intelligence-metrics';
        metrics.append(
            (() => {
                const risk = getRiskBreakdown(data);
                if (!risk) return createMetric('Supply chain exposure', 'Not available', 'Waiting for indicator data');
                const parts = risk.signals.map((signal) => `${signal.name} ${Math.round(signal.score)}`).join(' · ');
                return createMetric('Supply chain exposure', `${Math.round(risk.score)} / 100 · ${riskLabel(risk.score)}`, `${risk.signals.length}/4 signals · ${parts}`);
            })(),
            createMetric('Capital · region', [country.capital, country.region].filter(Boolean).join(' · ') || 'Not available'),
            createMetric('Population', formatNumber(country.population), 'countries.dev'),
            createMetric('GDP (current US$)', economy.gdp ? formatNumber(economy.gdp.value, { notation: 'compact', maximumFractionDigits: 2 }) : 'Not available', economy.gdp ? `World Bank · ${economy.gdp.year}` : 'World Bank data unavailable'),
            createMetric('Inflation', economy.inflation ? `${formatNumber(economy.inflation.value, { maximumFractionDigits: 2 })}%` : 'Not available', economy.inflation ? `World Bank · ${economy.inflation.year}` : 'World Bank data unavailable'),
            createMetric('Currency', currency ? `${currency.code} · ${currency.name}` : 'Not available'),
            createMetric('Current temperature', weather ? `${formatNumber(weather.temperature_2m, { maximumFractionDigits: 1 })} °C` : 'Not available', weather?.time ? `Open-Meteo · ${weather.time}` : 'Weather unavailable'),
            createMetric('Rain · wind', weather ? `${formatNumber(weather.precipitation, { maximumFractionDigits: 1 })} mm · ${formatNumber(weather.wind_speed_10m, { maximumFractionDigits: 1 })} km/h` : 'Not available', 'Open-Meteo current conditions'),
        );
        results.replaceChildren(metrics);
    };

    const loadCountry = async () => {
        panel.setAttribute('aria-busy', 'true');
        results.textContent = 'Loading country indicators…';
        try {
            const data = await getCountryData(countrySelect.value);
            renderCountry(data);
            sources.textContent = `Sources: countries.dev · World Bank Open Data · Open-Meteo · synced news. Exposure is a heuristic, not an official forecast; available signals are weighted and missing signals are omitted. Updated ${new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date())}.`;
            renderFavorites();
            await loadComparison();
        } catch {
            results.replaceChildren(Object.assign(document.createElement('span'), { className: 'intelligence-error', textContent: 'Country data is temporarily unavailable.' }));
            sources.textContent = 'Allow browser access to countries.dev, api.worldbank.org, and api.open-meteo.com, then try again.';
        } finally {
            panel.setAttribute('aria-busy', 'false');
        }
    };

    const loadComparison = async () => {
        if (!compareSelect.value) return;
        comparison.textContent = 'Loading comparison…';
        try {
            const [first, second] = await Promise.all([getCountryData(countrySelect.value), getCountryData(compareSelect.value)]);
            const rows = [
                ['Population', formatNumber(first.country.population), formatNumber(second.country.population)],
                ['GDP (current US$)', first.economy.gdp ? formatNumber(first.economy.gdp.value, { notation: 'compact', maximumFractionDigits: 2 }) : 'Not available', second.economy.gdp ? formatNumber(second.economy.gdp.value, { notation: 'compact', maximumFractionDigits: 2 }) : 'Not available'],
                ['Inflation', first.economy.inflation ? `${formatNumber(first.economy.inflation.value, { maximumFractionDigits: 2 })}%` : 'Not available', second.economy.inflation ? `${formatNumber(second.economy.inflation.value, { maximumFractionDigits: 2 })}%` : 'Not available'],
                ['Supply chain exposure', getRiskBreakdown(first) ? `${Math.round(getRiskBreakdown(first).score)} / 100 · ${riskLabel(getRiskBreakdown(first).score)}` : 'Not available', getRiskBreakdown(second) ? `${Math.round(getRiskBreakdown(second).score)} / 100 · ${riskLabel(getRiskBreakdown(second).score)}` : 'Not available'],
                ['Currency', first.country.currencies?.[0]?.code || 'Not available', second.country.currencies?.[0]?.code || 'Not available'],
                ['Temperature', first.weather ? `${formatNumber(first.weather.temperature_2m, { maximumFractionDigits: 1 })} °C` : 'Not available', second.weather ? `${formatNumber(second.weather.temperature_2m, { maximumFractionDigits: 1 })} °C` : 'Not available'],
            ];
            const table = document.createElement('table');
            const head = document.createElement('thead');
            const headerRow = document.createElement('tr');
            [ 'Indicator', first.country.name, second.country.name ].forEach((text) => {
                const cell = document.createElement('th');
                cell.textContent = text;
                headerRow.append(cell);
            });
            head.append(headerRow);
            const body = document.createElement('tbody');
            rows.forEach((row) => {
                const tr = document.createElement('tr');
                row.forEach((text) => {
                    const cell = document.createElement('td');
                    cell.textContent = text;
                    tr.append(cell);
                });
                body.append(tr);
            });
            table.append(head, body);
            comparison.replaceChildren(table);
        } catch {
            comparison.textContent = 'Comparison data is temporarily unavailable.';
        }
    };

    const useCountries = (list) => {
        const options = list.map((country) => {
            const option = document.createElement('option');
            option.value = country.alpha2Code;
            option.textContent = `${country.name}${country.region ? ` · ${country.region}` : ''}`;
            return option;
        });
        countrySelect.replaceChildren(...options);
        compareSelect.replaceChildren(...options.map((option) => option.cloneNode(true)));
        countrySelect.value = 'ID';
        compareSelect.value = 'DE';
        if (!countrySelect.value) countrySelect.selectedIndex = 0;
        if (!compareSelect.value) compareSelect.selectedIndex = Math.min(1, options.length - 1);
        compareSelect.disabled = options.length < 2;
    };

    requestJson('https://countries.dev/countries?fields=name,alpha2Code,region&sort=name')
        .then((list) => useCountries(list))
        .catch(() => {
            useCountries([...fallbackNames].map(([alpha2Code, name]) => ({ alpha2Code, name, region: '' })));
            sources.textContent = 'Country directory is offline; showing common countries while providers reconnect.';
        })
        .finally(loadCountry);

    countrySelect.addEventListener('change', loadCountry);
    compareSelect.addEventListener('change', loadComparison);
}
