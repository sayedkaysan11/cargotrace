const predictionPanel = document.getElementById('delay-prediction');

if (predictionPanel) {
    const byId = (id) => document.getElementById(id);
    const probability = byId('prediction-probability');
    const badge = byId('prediction-badge');
    const confidence = byId('prediction-confidence');
    const meter = document.querySelector('.prediction-meter');
    const meterFill = byId('prediction-meter-fill');
    const weatherValue = byId('prediction-weather');
    const weatherDetail = byId('prediction-weather-detail');
    const historyValue = byId('prediction-history');
    const sampleCount = byId('prediction-sample-count');
    const delayDays = byId('prediction-delay-days');
    const action = byId('prediction-action');

    const getJson = async (url) => {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 12000);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: controller.signal });
            if (!response.ok) throw new Error(`Request failed (${response.status}).`);
            return await response.json();
        } finally {
            window.clearTimeout(timeout);
        }
    };

    const forecastUrl = new URL('https://api.open-meteo.com/v1/forecast');
    forecastUrl.search = new URLSearchParams({
        latitude: predictionPanel.dataset.destinationLat,
        longitude: predictionPanel.dataset.destinationLng,
        daily: 'weather_code,precipitation_sum,wind_speed_10m_max',
        forecast_days: '7',
        timezone: 'auto',
    }).toString();

    const assessWeather = async () => {
        try {
            const forecast = await getJson(forecastUrl);
            const dates = forecast.daily?.time || [];
            const targetDate = (predictionPanel.dataset.eta || '').slice(0, 10);
            const index = dates.indexOf(targetDate);
            if (index < 0) {
                return { score: null, label: 'ETA di luar jangkauan', detail: `Prakiraan Open-Meteo mencakup 7 hari di ${predictionPanel.dataset.city || 'tujuan'}.` };
            }

            const code = Number(forecast.daily.weather_code[index]);
            const rain = Number(forecast.daily.precipitation_sum[index] || 0);
            const wind = Number(forecast.daily.wind_speed_10m_max[index] || 0);
            let score = code === 0 ? 0 : code <= 3 ? 6
                : code === 45 || code === 48 ? 15
                    : code >= 95 ? 85
                        : code >= 80 ? 55
                            : code >= 71 ? 50
                                : code >= 51 ? 35 : 10;
            if (rain >= 25) score += 25;
            else if (rain >= 10) score += 15;
            if (wind >= 60) score += 30;
            else if (wind >= 40) score += 18;
            score = Math.min(100, score);

            const condition = code >= 95 ? 'Badai petir'
                : code >= 80 ? 'Hujan deras'
                    : code >= 71 ? 'Salju'
                        : code >= 51 ? 'Gerimis / hujan'
                            : code === 45 || code === 48 ? 'Berkabut'
                                : code <= 1 ? 'Cerah' : 'Berawan';
            return { score, label: condition, detail: `${new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(`${targetDate}T12:00:00`))} · hujan ${rain} mm · angin ${wind} km/jam · ${predictionPanel.dataset.city || 'tujuan'}` };
        } catch {
            return { score: null, label: 'Tidak tersedia', detail: 'Open-Meteo tidak dapat dimuat; model historis tetap ditampilkan jika tersedia.' };
        }
    };

    const setRiskStyle = (score, title) => {
        badge.className = `prediction-badge ${score >= 67 ? 'is-high' : score >= 34 ? 'is-moderate' : 'is-low'}`;
        badge.textContent = title;
        meter.setAttribute('aria-valuenow', String(score));
        meterFill.style.width = `${score}%`;
    };

    const runPrediction = async () => {
        predictionPanel.setAttribute('aria-busy', 'true');
        try {
            const [model, weather] = await Promise.all([
                getJson(predictionPanel.dataset.endpoint),
                assessWeather(),
            ]);
            weatherValue.textContent = weather.label;
            weatherDetail.textContent = weather.detail;

            if (model.scenario_late_rate !== null && model.scenario_late_rate !== undefined) {
                historyValue.textContent = `${Math.round(model.scenario_late_rate * 100)}% terlambat`;
                sampleCount.textContent = `${model.scenario_samples} shipment selesai · scenario ${model.scenario}`;
            } else {
                historyValue.textContent = 'Belum cukup data';
                sampleCount.textContent = `Minimal ${model.minimum_samples} shipment selesai`;
            }

            if (model.status !== 'ready') {
                probability.textContent = '—';
                confidence.textContent = `${model.training_samples}/${model.minimum_samples} shipment selesai untuk mulai melatih model.`;
                badge.className = 'prediction-badge';
                badge.textContent = 'MENGUMPULKAN DATA';
                meter.setAttribute('aria-valuenow', '0');
                meterFill.style.width = '0';
                delayDays.textContent = '—';
                action.textContent = 'Prediksi belum tersedia. Catat hasil pengiriman sampai jumlah data latih mencukupi.';
                return;
            }

            const historicalProbability = Number(model.probability_percent);
            const weatherAdjustment = weather.score === null
                ? 0
                : Math.round((100 - historicalProbability) * (weather.score / 100) * 0.35);
            const finalProbability = Math.min(99, historicalProbability + weatherAdjustment);
            const level = finalProbability >= 67 ? 'RISIKO TINGGI' : finalProbability >= 34 ? 'RISIKO SEDANG' : 'RISIKO RENDAH';
            probability.textContent = `${finalProbability}%`;
            confidence.textContent = `Model logistic regression · ${new Intl.NumberFormat('id-ID').format(model.training_samples)} shipment selesai · riwayat terlambat ${Math.round(model.historical_late_rate * 100)}%`;
            setRiskStyle(finalProbability, level);
            delayDays.textContent = model.average_late_days === null
                ? 'Belum ada keterlambatan tercatat'
                : `~${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(model.average_late_days)} hari`;
            action.textContent = finalProbability >= 67
                ? 'Prioritaskan pemantauan pembaruan carrier dan konfirmasi ETA dengan penerima.'
                : finalProbability >= 34
                    ? 'Pantau prakiraan tujuan dan pembaruan tracking berikutnya.'
                    : 'Lanjutkan pemantauan rutin; sinyal historis dan cuaca saat ini relatif rendah.';
        } catch {
            probability.textContent = '—';
            badge.className = 'prediction-badge';
            badge.textContent = 'TIDAK TERSEDIA';
            confidence.textContent = 'Model keterlambatan belum dapat dimuat.';
            historyValue.textContent = 'Tidak tersedia';
            sampleCount.textContent = 'Coba muat ulang halaman';
            action.textContent = 'Pastikan koneksi tersedia, lalu muat ulang detail shipment.';
            weatherValue.textContent = 'Tidak tersedia';
            weatherDetail.textContent = 'Sumber: Open-Meteo';
        } finally {
            predictionPanel.setAttribute('aria-busy', 'false');
        }
    };

    runPrediction();
}
