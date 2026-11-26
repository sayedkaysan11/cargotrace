<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Shipment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    use AuthorizesRequests;

    public function store(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('view', $shipment);
        $data = $request->validate([
            'description' => ['required', 'string', 'min:4', 'max:160'],
        ]);

        if ($shipment->invoice()->exists()) {
            return back()->withErrors(['invoice' => 'Invoice untuk shipment ini sudah pernah dibuat.']);
        }

        $shipment->invoice()->create([
            'invoice_number' => 'CT-INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'issued_by' => $request->user()->id,
            'amount' => $shipment->estimatedInvoiceAmountIdr(),
            'currency' => 'IDR',
            'description' => $data['description'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Invoice simulasi berhasil diterbitkan. Tidak ada transaksi uang sungguhan.');
    }

    public function simulatePayment(Request $request, Invoice $invoice): RedirectResponse
    {
        if (! $request->user()->isCustomer()) {
            abort(403);
        }
        $this->authorize('view', $invoice->shipment);

        $data = $request->validate([
            'payment_method' => ['required', Rule::in(['qris', 'bank_transfer', 'card'])],
        ]);

        $paid = DB::transaction(function () use ($invoice, $data): bool {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($locked->status !== 'pending') {
                return false;
            }

            $locked->forceFill([
                'status' => 'paid',
                'payment_method' => $data['payment_method'],
                'transaction_reference' => 'DEMO-'.Str::upper(Str::random(12)),
                'paid_at' => now(),
            ])->save();

            return true;
        });

        return back()->with(
            $paid ? 'success' : 'info',
            $paid
                ? 'Pembayaran simulasi berhasil. Tidak ada uang yang ditransfer.'
                : 'Invoice ini sudah dibayar pada simulasi sebelumnya.',
        );
    }

    public function show(Invoice $invoice): View
    {
        $this->authorize('view', $invoice->shipment);
        $invoice->load(['shipment.customer', 'shipment.origin', 'shipment.destination', 'issuer']);

        return view('portal.invoice', [
            'invoice' => $invoice,
            'issuerName' => config('billing.issuer_name'),
        ]);
    }
}
