<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Illuminate\Support\Facades\Cache;

class DelayPredictionService
{
    private const MIN_SAMPLES = 20;

    private const ITERATIONS = 450;

    private const LEARNING_RATE = 0.08;

    /** @return array<string, mixed> */
    public function predict(Shipment $shipment): array
    {
        $model = Cache::remember('delay-prediction.logistic-regression.v1', now()->addMinutes(10), fn (): array => $this->train());
        $scenarioStats = $model['scenario_stats'][$shipment->scenario] ?? ['count' => 0, 'late_rate' => null];

        if (! $model['ready']) {
            return [
                'status' => 'warming_up',
                'model' => 'logistic_regression_v1',
                'training_samples' => $model['samples'],
                'minimum_samples' => self::MIN_SAMPLES,
                'scenario_samples' => $scenarioStats['count'],
                'scenario_late_rate' => $scenarioStats['late_rate'],
            ];
        }

        $probability = $this->probability($model['coefficients'], $this->features($shipment, $model['normalization']));

        return [
            'status' => 'ready',
            'model' => 'logistic_regression_v1',
            'training_samples' => $model['samples'],
            'historical_late_rate' => $model['late_rate'],
            'probability_percent' => (int) round($probability * 100),
            'average_late_days' => $model['average_late_days'],
            'scenario_samples' => $scenarioStats['count'],
            'scenario_late_rate' => $scenarioStats['late_rate'],
            'scenario' => $shipment->scenario,
            'forecast_horizon_days' => 7,
            'trained_at' => now()->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function train(): array
    {
        $shipments = Shipment::query()
            ->where('current_status', ShipmentStatus::Delivered->value)
            ->whereNotNull('actual_arrival_at')
            ->whereNotNull('expected_arrival_at')
            ->whereNotNull('expected_departure_at')
            ->get(['scenario', 'total_weight_kg', 'expected_departure_at', 'expected_arrival_at', 'actual_arrival_at']);

        $examples = $shipments->map(function (Shipment $shipment): array {
            $duration = max(1, $shipment->expected_departure_at->diffInHours($shipment->expected_arrival_at) / 24);
            $weight = max(0, (float) $shipment->total_weight_kg);

            return [
                'scenario' => (string) $shipment->scenario,
                'duration' => $duration,
                'weight' => log1p($weight),
                'late' => $shipment->actual_arrival_at->greaterThan($shipment->expected_arrival_at) ? 1.0 : 0.0,
                'late_days' => max(0, $shipment->expected_arrival_at->diffInHours($shipment->actual_arrival_at) / 24),
            ];
        })->values()->all();

        $samples = count($examples);
        $lateCount = array_sum(array_column($examples, 'late'));
        $lateRate = $samples > 0 ? $lateCount / $samples : null;
        $scenarioStats = [];
        foreach ($examples as $example) {
            $scenario = $example['scenario'];
            $scenarioStats[$scenario] ??= ['count' => 0, 'late' => 0];
            $scenarioStats[$scenario]['count']++;
            $scenarioStats[$scenario]['late'] += $example['late'];
        }
        foreach ($scenarioStats as &$stats) {
            $stats = ['count' => $stats['count'], 'late_rate' => $stats['late'] / $stats['count']];
        }
        unset($stats);

        $lateDays = array_values(array_filter(array_column($examples, 'late_days'), fn (float $days): bool => $days > 0));
        $averageLateDays = $lateDays === [] ? null : array_sum($lateDays) / count($lateDays);
        $classCount = count(array_unique(array_column($examples, 'late')));
        if ($samples < self::MIN_SAMPLES || $classCount < 2) {
            return [
                'ready' => false,
                'samples' => $samples,
                'late_rate' => $lateRate,
                'average_late_days' => $averageLateDays,
                'scenario_stats' => $scenarioStats,
            ];
        }

        $durationMean = array_sum(array_column($examples, 'duration')) / $samples;
        $weightMean = array_sum(array_column($examples, 'weight')) / $samples;
        $durationStd = $this->standardDeviation(array_column($examples, 'duration'), $durationMean);
        $weightStd = $this->standardDeviation(array_column($examples, 'weight'), $weightMean);
        $normalization = [
            'duration_mean' => $durationMean,
            'duration_std' => max(0.001, $durationStd),
            'weight_mean' => $weightMean,
            'weight_std' => max(0.001, $weightStd),
        ];
        $vectors = array_map(fn (array $example): array => $this->features($example, $normalization), $examples);
        $coefficients = array_fill(0, count($vectors[0]), 0.0);
        $coefficients[0] = log(max(0.001, $lateRate) / max(0.001, 1 - $lateRate));

        for ($iteration = 0; $iteration < self::ITERATIONS; $iteration++) {
            $gradients = array_fill(0, count($coefficients), 0.0);
            foreach ($vectors as $index => $vector) {
                $error = $this->probability($coefficients, $vector) - $examples[$index]['late'];
                foreach ($vector as $feature => $value) {
                    $gradients[$feature] += $error * $value;
                }
            }
            foreach ($gradients as $feature => $gradient) {
                $regularization = $feature === 0 ? 0 : 0.02 * $coefficients[$feature];
                $coefficients[$feature] -= self::LEARNING_RATE * ($gradient / $samples + $regularization);
            }
        }

        return [
            'ready' => true,
            'samples' => $samples,
            'late_rate' => $lateRate,
            'average_late_days' => $averageLateDays,
            'scenario_stats' => $scenarioStats,
            'coefficients' => $coefficients,
            'normalization' => $normalization,
        ];
    }

    /** @param array{duration_mean: float, duration_std: float, weight_mean: float, weight_std: float} $normalization
     *  @return list<float>
     */
    private function features(array|Shipment $shipment, array $normalization): array
    {
        if ($shipment instanceof Shipment) {
            $scenario = (string) $shipment->scenario;
            $duration = max(1, $shipment->expected_departure_at->diffInHours($shipment->expected_arrival_at) / 24);
            $weight = log1p(max(0, (float) $shipment->total_weight_kg));
        } else {
            $scenario = (string) $shipment['scenario'];
            $duration = $shipment['duration'];
            $weight = $shipment['weight'];
        }

        return [
            1.0,
            $scenario === 'B' ? 1.0 : 0.0,
            $scenario === 'C' ? 1.0 : 0.0,
            ($duration - $normalization['duration_mean']) / $normalization['duration_std'],
            ($weight - $normalization['weight_mean']) / $normalization['weight_std'],
        ];
    }

    /** @param list<float> $values */
    private function standardDeviation(array $values, float $mean): float
    {
        if (count($values) < 2) {
            return 1.0;
        }

        return sqrt(array_sum(array_map(fn (float $value): float => ($value - $mean) ** 2, $values)) / count($values));
    }

    /** @param list<float> $coefficients
     *  @param list<float> $features
     */
    private function probability(array $coefficients, array $features): float
    {
        $logit = 0.0;
        foreach ($features as $index => $feature) {
            $logit += $coefficients[$index] * $feature;
        }

        $logit = max(-20, min(20, $logit));

        return 1 / (1 + exp(-$logit));
    }
}
