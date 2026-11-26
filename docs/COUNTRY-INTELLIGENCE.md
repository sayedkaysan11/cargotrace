# Country intelligence add-ons

The dashboard adds country comparison, a browser-local watchlist, and an
indicative supply-chain exposure score. It is a decision-support heuristic,
not an official country-risk rating or a machine-learning prediction.

## Inputs

- **Weather (30%)** uses the Open-Meteo current weather code, precipitation,
  and wind speed at the country's representative coordinates.
- **Inflation (20%)** uses the latest World Bank `FP.CPI.TOTL.ZG` value. Its
  0–100 score is `clamp((annual inflation - 2) * 5, 0, 100)`.
- **News sentiment (40%)** searches synced headlines and summaries from the
  last 30 days for the selected country name. English positive and negative
  word lists produce `negative matches / all sentiment matches * 100`. If
  articles exist but no words match, the signal is neutral (50). No matching
  articles means the signal is unavailable.
- **Currency (10%)** uses the latest two non-null annual World Bank
  `PA.NUS.FCRF` values. Positive local-currency depreciation is multiplied by
  three and clamped to 0–100. Fewer than two values makes the signal
  unavailable.

Weather severity bands are intentionally simple and combine WMO weather-code
bands with additional wind and precipitation points. The final score is the
weighted mean of available inputs; weights are renormalized when a provider or
country has missing data. Scores 0–33 are Low, 34–66 Moderate, and 67–100 High.
The English news lexicon, country-name matching, representative coordinates,
and annual currency data can miss local context or recent events. Use the
component breakdown to understand what contributed to each score.

The country directory and details use countries.dev because the legacy
REST Countries v3.1 endpoint is retired and its replacement requires a key.
Watchlist entries are saved in the current browser's local storage; they are
not shared across accounts or devices.
