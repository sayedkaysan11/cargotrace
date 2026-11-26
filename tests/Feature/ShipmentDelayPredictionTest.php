<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class ShipmentDelayPredictionTest extends TestCase
{
    use CreatesCargoData, RefreshDatabase;

    public function test_guest_cannot_read_delay_prediction(): void
    {
        $shipment = $this->makeShipment($this->makeUser(UserRole::Customer));

        $this->getJson(route('shipments.delay-prediction', $shipment))
            ->assertUnauthorized();
    }

    public function test_prediction_model_trains_on_completed_delivery_outcomes(): void
    {
        Cache::flush();
        $customer = $this->makeUser(UserRole::Customer);
        $carrier = $this->makeCarrier();
        $origin = $this->makeLocation('Origin');
        $destination = $this->makeLocation('Destination');
        $baseDate = now()->subMonths(4);

        for ($index = 0; $index < 24; $index++) {
            $departure = $baseDate->copy()->addDays($index * 3);
            $expectedArrival = $departure->copy()->addDays(12 + ($index % 18));
            $late = $index % 3 === 0;
            Shipment::create([
                'shipment_number' => sprintf('CT-ML-%05d', $index),
                'scenario' => ['A', 'B', 'C'][$index % 3],
                'customer_id' => $customer->id,
                'carrier_id' => $carrier->id,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'cargo_type' => 'Test cargo',
                'total_weight_kg' => 100 + ($index * 20),
                'total_volume_cbm' => 2,
                'current_status' => ShipmentStatus::Delivered,
                'expected_departure_at' => $departure,
                'expected_arrival_at' => $expectedArrival,
                'estimated_arrival_at' => $expectedArrival,
                'actual_departure_at' => $departure,
                'actual_arrival_at' => $late ? $expectedArrival->copy()->addDay() : $expectedArrival,
                'is_delayed' => $late,
                'delay_minutes' => $late ? 1440 : 0,
            ]);
        }

        $activeShipment = $this->makeShipment($customer, [
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'scenario' => 'B',
            'current_status' => ShipmentStatus::InTransit,
            'expected_departure_at' => now()->subDays(5),
            'expected_arrival_at' => now()->addDays(9),
            'total_weight_kg' => 800,
        ]);

        $this->actingAs($this->makeUser(UserRole::Admin))
            ->getJson(route('shipments.delay-prediction', $activeShipment))
            ->assertOk()
            ->assertJsonPath('status', 'ready')
            ->assertJsonPath('model', 'logistic_regression_v1')
            ->assertJsonPath('training_samples', 24)
            ->assertJsonPath('scenario_samples', 8)
            ->assertJsonStructure(['probability_percent', 'historical_late_rate', 'average_late_days']);
    }
}
