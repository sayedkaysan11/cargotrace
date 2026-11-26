<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class InvoicePaymentTest extends TestCase
{
    use CreatesCargoData, RefreshDatabase;

    public function test_operator_can_issue_one_simulated_invoice_for_a_shipment(): void
    {
        $shipment = $this->makeShipment($this->makeUser(UserRole::Customer));

        $this->actingAs($this->makeUser(UserRole::Operator))
            ->post(route('invoices.store', $shipment), [
                'amount' => 250000,
                'description' => 'Ocean freight charge',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('invoices', [
            'shipment_id' => $shipment->id,
            'amount' => 250000,
            'currency' => 'IDR',
            'status' => 'pending',
        ]);

        $this->actingAs($this->makeUser(UserRole::Admin))
            ->post(route('invoices.store', $shipment), ['amount' => 100000, 'description' => 'Duplicate invoice'])
            ->assertSessionHasErrors('invoice');

        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_shipment_owner_can_simulate_payment_and_print_invoice(): void
    {
        $customer = $this->makeUser(UserRole::Customer);
        $shipment = $this->makeShipment($customer);
        $invoice = Invoice::create([
            'invoice_number' => 'CT-INV-TEST-0001',
            'shipment_id' => $shipment->id,
            'issued_by' => $this->makeUser(UserRole::Operator)->id,
            'amount' => 125000,
            'currency' => 'IDR',
            'description' => 'Demo freight charge',
            'status' => 'pending',
        ]);

        $this->actingAs($customer)
            ->post(route('invoices.simulate-payment', $invoice), ['payment_method' => 'qris'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'paid',
            'payment_method' => 'qris',
        ]);
        $this->assertStringStartsWith('DEMO-', $invoice->fresh()->transaction_reference);

        $this->actingAs($customer)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Sayed Kaysan')
            ->assertSee('SIMULASI');
    }

    public function test_customer_cannot_pay_another_customers_invoice(): void
    {
        $owner = $this->makeUser(UserRole::Customer);
        $shipment = $this->makeShipment($owner);
        $invoice = Invoice::create([
            'invoice_number' => 'CT-INV-TEST-0002',
            'shipment_id' => $shipment->id,
            'amount' => 50000,
            'currency' => 'IDR',
            'description' => 'Demo freight charge',
            'status' => 'pending',
        ]);

        $this->actingAs($this->makeUser(UserRole::Customer))
            ->post(route('invoices.simulate-payment', $invoice), ['payment_method' => 'card'])
            ->assertForbidden();

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => 'pending']);
    }
}
