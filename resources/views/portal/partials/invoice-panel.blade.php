<section class="panel invoice-panel" style="margin-top:13px">
    <div class="panel-head invoice-panel-heading">
        <div><span class="invoice-kicker">BILLING</span><h2>Invoice shipment</h2></div>
        <span class="invoice-demo-badge">PEMBAYARAN SIMULASI</span>
    </div>
    @if ($shipment->invoice)
        @php $invoice = $shipment->invoice; @endphp
        <div class="invoice-summary">
            <div class="invoice-amount-block">
                <span>Total invoice</span>
                <strong>Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</strong>
                <small>{{ $invoice->description }}</small>
            </div>
            <dl class="invoice-metadata">
                <div><dt>Nomor invoice</dt><dd>{{ $invoice->invoice_number }}</dd></div>
                <div><dt>Penerbit</dt><dd>{{ config('billing.issuer_name') }}</dd></div>
                <div><dt>Status</dt><dd><span class="invoice-status {{ $invoice->status === 'paid' ? 'is-paid' : 'is-pending' }}">{{ $invoice->status === 'paid' ? 'Lunas · simulasi' : 'Menunggu pembayaran' }}</span></dd></div>
                @if ($invoice->status === 'paid')
                    <div><dt>Metode simulasi</dt><dd>{{ ['qris' => 'QRIS demo', 'bank_transfer' => 'Transfer bank demo', 'card' => 'Kartu demo'][$invoice->payment_method] ?? 'Demo' }}</dd></div>
                    <div><dt>Referensi transaksi</dt><dd>{{ $invoice->transaction_reference }}</dd></div>
                    <div><dt>Waktu dibayar</dt><dd>{{ $invoice->paid_at?->format('d M Y, H:i') }}</dd></div>
                @endif
            </dl>
            <div class="invoice-actions">
                <a class="btn" href="{{ route('invoices.show', $invoice) }}">Lihat / cetak invoice</a>
                @if (auth()->user()->isCustomer() && $invoice->status === 'pending')
                    <form method="POST" action="{{ route('invoices.simulate-payment', $invoice) }}" class="invoice-pay-form">
                        @csrf
                        <label class="form-group"><span>Metode pembayaran demo</span><select class="form-control" name="payment_method" required><option value="qris">QRIS demo</option><option value="bank_transfer">Transfer bank demo</option><option value="card">Kartu demo</option></select></label>
                        <button class="btn primary" type="submit">Bayar simulasi</button>
                    </form>
                @endif
            </div>
        </div>
        <p class="invoice-disclaimer">Ini hanya simulasi untuk demo akademik. Tidak ada payment gateway, rekening, kartu, atau uang sungguhan yang digunakan.</p>
    @elseif (auth()->user()->isAdmin() || auth()->user()->isOperator())
        <form class="invoice-create-form" method="POST" action="{{ route('invoices.store', $shipment) }}">
            @csrf
            <div class="invoice-create-copy"><strong>Terbitkan invoice</strong><span>Nominal diambil otomatis dari estimasi biaya saat shipment dibuat.</span></div>
            <label class="form-group" for="invoice-amount"><span>Estimasi biaya (IDR)</span><input class="form-control" id="invoice-amount" type="text" value="Rp {{ number_format($shipment->estimatedInvoiceAmountIdr(), 0, ',', '.') }}" readonly></label>
            <label class="form-group invoice-description" for="invoice-description"><span>Keterangan</span><input class="form-control" id="invoice-description" name="description" maxlength="160" value="{{ old('description', 'Biaya pengiriman '.$shipment->shipment_number) }}" required></label>
            <button class="btn primary" type="submit">Terbitkan invoice</button>
        </form>
    @else
        <div class="invoice-empty">Belum ada invoice untuk shipment ini. Minta operator CargoTrace menerbitkan invoice.</div>
    @endif
</section>
