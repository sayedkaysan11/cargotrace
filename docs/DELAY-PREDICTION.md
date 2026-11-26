# Shipment delay prediction

CargoTrace provides an experimental, shipment-level delay estimate on active
shipment details. It combines a small logistic regression model trained from
completed shipment outcomes with a separate live weather adjustment from
Open-Meteo. It is a planning signal, not a guaranteed ETA or an automated
operational decision.

## Training data and model

- Training rows are delivered shipments with both expected and actual arrival
  timestamps.
- The target is whether `actual_arrival_at` is later than `expected_arrival_at`.
- The logistic regression features are route scenario (A/B/C), planned transit
  duration, and log-transformed cargo weight. Continuous features are
  standardized before training.
- The model is trained in-process with regularized batch gradient descent and
  cached for ten minutes. It is not ready until it has at least 20 completed
  examples containing both late and on-time outcomes.
- The UI also reports the historical late rate and average delay duration from
  completed shipments. These are descriptive statistics, separate from the
  model's probability.

## Open-Meteo adjustment

For an ETA within Open-Meteo's seven-day forecast, CargoTrace reads the
destination day's weather code, precipitation sum, and maximum wind speed. A
0–100 weather hazard score is built from WMO weather-code bands, with additional
points for precipitation at 10/25 mm and wind at 40/60 km/h. The final
probability is adjusted upward only:

`final = base + (100 - base) * (weather_score / 100) * 0.35`

If the ETA is outside the forecast window or the weather provider is
unavailable, the display uses the historical model probability without a
weather adjustment. Historical weather snapshots are not stored, so weather is
not yet a learned model feature; it is an explicit live adjustment.

No prediction is shown until the minimum training sample is available. The
model currently uses completed records across the application and returns only
aggregate model results; it does not expose other customers' shipments.
