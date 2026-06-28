<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $order->order_number }} · {{ $company->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            font-size: 13px;
            color: #1e293b;
            background: #e2e8f0;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page {
            max-width: 820px;
            margin: 32px auto 100px;
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 40px rgba(0,0,0,.12);
        }

        /* ─────────── HEADER ─────────── */
        .header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);
            padding: 36px 40px 32px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 24px;
        }

        .header-left { display: flex; align-items: center; gap: 18px; }

        .logo {
            width: 64px;
            height: 64px;
            object-fit: contain;
            border-radius: 12px;
            background: #fff;
            padding: 4px;
        }

        .logo-placeholder {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 26px;
            font-weight: 800;
            flex-shrink: 0;
        }

        .company-name { font-size: 20px; font-weight: 700; color: #fff; letter-spacing: -0.3px; }
        .company-details { font-size: 11px; color: #94a3b8; margin-top: 5px; line-height: 1.7; }

        .header-right { text-align: right; flex-shrink: 0; }

        .invoice-badge {
            display: inline-block;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.15);
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 3px;
            text-transform: uppercase;
            padding: 4px 14px;
            border-radius: 50px;
            margin-bottom: 10px;
        }

        .invoice-title {
            font-size: 42px;
            font-weight: 800;
            color: #fff;
            letter-spacing: -1px;
            line-height: 1;
        }

        .invoice-number {
            font-size: 15px;
            font-weight: 600;
            color: #60a5fa;
            margin-top: 6px;
            letter-spacing: 0.3px;
        }

        .invoice-date {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 6px;
        }

        /* ─────────── INFO STRIP ─────────── */
        .info-strip {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .info-chips { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

        .chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
        }

        .chip-dot {
            width: 6px; height: 6px;
            border-radius: 50%;
        }

        .chip-blue   { background: #dbeafe; color: #1d4ed8; }
        .chip-blue   .chip-dot { background: #2563eb; }
        .chip-green  { background: #dcfce7; color: #15803d; }
        .chip-green  .chip-dot { background: #16a34a; }
        .chip-red    { background: #fee2e2; color: #b91c1c; }
        .chip-red    .chip-dot { background: #dc2626; }
        .chip-amber  { background: #fef3c7; color: #92400e; }
        .chip-amber  .chip-dot { background: #d97706; }
        .chip-slate  { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
        .chip-slate  .chip-dot { background: #94a3b8; }

        .info-meta { font-size: 11px; color: #64748b; display: flex; gap: 16px; flex-wrap: wrap; }
        .info-meta span strong { color: #334155; }

        /* ─────────── PARTIES ─────────── */
        .parties {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .party-box {
            padding: 24px 40px;
        }

        .party-box:first-child {
            border-right: 1px solid #e2e8f0;
        }

        .party-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #94a3b8;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .party-label::before {
            content: '';
            display: block;
            width: 18px;
            height: 2px;
            background: #3b82f6;
            border-radius: 1px;
        }

        .party-name { font-size: 15px; font-weight: 700; color: #0f172a; }
        .party-detail { font-size: 12px; color: #64748b; margin-top: 4px; line-height: 1.6; }

        /* ─────────── ITEMS TABLE ─────────── */
        .items-section { padding: 28px 40px 0; }

        .section-heading {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #94a3b8;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-heading::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }

        table { width: 100%; border-collapse: collapse; }

        table thead tr {
            border-bottom: 2px solid #0f172a;
        }

        table thead th {
            padding: 10px 12px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            text-align: left;
            color: #64748b;
        }

        table thead th:last-child { text-align: right; }
        table thead th.num { text-align: right; }

        table tbody tr { border-bottom: 1px solid #f1f5f9; }
        table tbody tr:last-child { border-bottom: none; }

        table tbody td {
            padding: 12px 12px;
            font-size: 12.5px;
            color: #374151;
            vertical-align: top;
        }

        table tbody td.num { text-align: right; font-variant-numeric: tabular-nums; }
        table tbody td.total { text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums; }

        .sl { font-size: 11px; color: #cbd5e1; font-weight: 600; text-align: center; }

        .product-name { font-weight: 600; color: #0f172a; }
        .product-variant {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 3px;
            display: inline-flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .variant-tag {
            background: #f1f5f9;
            border-radius: 4px;
            padding: 1px 7px;
            font-size: 10px;
            color: #64748b;
        }

        /* ─────────── TOTALS ─────────── */
        .bottom-section {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 24px;
            padding: 24px 40px 28px;
            border-top: 1px solid #e2e8f0;
        }

        .totals-block { width: 280px; flex-shrink: 0; }

        .totals-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 0;
            font-size: 13px;
            color: #475569;
            border-bottom: 1px dashed #f1f5f9;
        }

        .totals-row:last-child { border-bottom: none; }

        .totals-row.grand {
            background: linear-gradient(135deg, #0f172a, #1e3a5f);
            color: #fff;
            border-radius: 10px;
            padding: 12px 16px;
            margin-top: 8px;
            font-size: 16px;
            font-weight: 700;
            border-bottom: none;
        }

        .totals-row.discount-row { color: #dc2626; }
        .totals-row.collected-row { color: #15803d; font-weight: 600; }

        .totals-value { font-variant-numeric: tabular-nums; font-weight: 500; }

        .notes-block { flex: 1; }

        .notes-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
            margin-bottom: 8px;
        }

        .notes-text {
            font-size: 12px;
            color: #64748b;
            line-height: 1.7;
            background: #f8fafc;
            border-radius: 8px;
            padding: 10px 14px;
            border-left: 3px solid #e2e8f0;
        }

        /* ─────────── FOOTER ─────────── */
        .footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        .footer-left { }
        .footer-thanks { font-size: 15px; font-weight: 700; color: #0f172a; }
        .footer-sub { font-size: 11px; color: #94a3b8; margin-top: 3px; }

        .footer-right { text-align: right; }
        .footer-generated { font-size: 10px; color: #cbd5e1; line-height: 1.8; }

        .footer-brand {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 10px;
            font-weight: 600;
            color: #94a3b8;
            margin-top: 4px;
        }

        .footer-brand span {
            display: inline-block;
            width: 14px;
            height: 14px;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            border-radius: 3px;
            color: #fff;
            font-size: 8px;
            font-weight: 800;
            text-align: center;
            line-height: 14px;
        }

        /* ─────────── ACTION BAR ─────────── */
        .action-bar {
            position: fixed;
            bottom: 0; left: 0; right: 0;
            background: rgba(15,23,42,0.97);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 24px;
            z-index: 100;
            border-top: 1px solid rgba(255,255,255,0.06);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 22px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.15s ease;
            font-family: inherit;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: #fff;
            box-shadow: 0 2px 12px rgba(37,99,235,0.4);
        }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 16px rgba(37,99,235,0.5); }

        .btn-secondary { background: #1e293b; color: #e2e8f0; border: 1px solid #334155; }
        .btn-secondary:hover { background: #334155; }

        .btn-ghost { background: transparent; color: #64748b; }
        .btn-ghost:hover { color: #e2e8f0; }

        /* ─────────── PRINT ─────────── */
        @page { size: A4; margin: 10mm 12mm; }

        @media print {
            body { background: #fff; }
            .action-bar { display: none !important; }
            .page {
                max-width: 100%;
                margin: 0;
                border: none;
                border-radius: 0;
                box-shadow: none;
            }
        }

        @media (max-width: 640px) {
            .parties { grid-template-columns: 1fr; }
            .party-box:first-child { border-right: none; border-bottom: 1px solid #e2e8f0; }
            .header { flex-direction: column; gap: 20px; }
            .header-right { text-align: left; }
            .bottom-section { flex-direction: column; align-items: stretch; }
            .totals-block { width: 100%; }
        }
    </style>
</head>
<body>

<div class="page">

    {{-- ── HEADER ── --}}
    <div class="header">
        <div class="header-left">
            @if ($company->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($company->logo_path))
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($company->logo_path) }}" alt="{{ $company->name }}" class="logo">
            @else
                <div class="logo-placeholder">{{ strtoupper(substr($company->name, 0, 1)) }}</div>
            @endif
            <div>
                <div class="company-name">{{ $company->legal_name ?: $company->name }}</div>
                <div class="company-details">
                    @if($company->address){{ $company->address }}@if($company->city), {{ $company->city }}@endif<br>@endif
                    @if($company->phone){{ $company->phone }}@endif
                    @if($company->email) &nbsp;·&nbsp; {{ $company->email }}@endif
                </div>
            </div>
        </div>
        <div class="header-right">
            <div class="invoice-badge">{{ $company->setting('invoice_title') }}</div>
            <div class="invoice-title">INVOICE</div>
            <div class="invoice-number"># {{ $order->order_number }}</div>
            <div class="invoice-date">
                Issued: {{ $order->created_at->format('d M Y') }}
                @if($order->delivery_date) &nbsp;·&nbsp; Delivered: {{ $order->delivery_date->format('d M Y') }}@endif
            </div>
        </div>
    </div>

    {{-- ── INFO STRIP ── --}}
    <div class="info-strip">
        <div class="info-chips">
            @php
                $chipClass = match($order->status->value ?? $order->status) {
                    'pending', 'processing' => 'chip-blue',
                    'shipped', 'delivered'  => 'chip-green',
                    'cancelled', 'returned' => 'chip-red',
                    'on_hold'               => 'chip-amber',
                    default                 => 'chip-slate',
                };
            @endphp
            <span class="chip {{ $chipClass }}">
                <span class="chip-dot"></span>
                {{ $order->status->label() }}
            </span>
        </div>
        <div class="info-meta">
            @if($order->payment_method)
                <span>Payment &nbsp;<strong>{{ $order->payment_method->label() }}</strong></span>
            @endif
            @if($order->courier_name)
                <span>Courier &nbsp;<strong>{{ $order->courier_name }}</strong></span>
            @endif
            @if($order->tracking_number)
                <span>Tracking &nbsp;<strong>{{ $order->tracking_number }}</strong></span>
            @endif
        </div>
    </div>

    {{-- ── BILL TO / SHIP TO ── --}}
    <div class="parties">
        <div class="party-box">
            <div class="party-label">Bill To</div>
            <div class="party-name">
                {{ $order->customer?->name ?? $order->b2bClient?->company_name ?? $order->shipping_name ?? '—' }}
            </div>
            @if($order->customer?->phone ?? $order->shipping_phone)
                <div class="party-detail">{{ $order->customer?->phone ?? $order->shipping_phone }}</div>
            @endif
            @if($order->customer?->email)
                <div class="party-detail">{{ $order->customer->email }}</div>
            @endif
        </div>
        <div class="party-box">
            <div class="party-label">Ship To</div>
            <div class="party-name">{{ $order->shipping_name ?? $order->customer?->name ?? '—' }}</div>
            @if($order->shipping_address)
                <div class="party-detail">{{ $order->shipping_address }}@if($order->shipping_city), {{ $order->shipping_city }}@endif</div>
            @endif
            @if($order->shipping_phone && $order->shipping_phone !== ($order->customer?->phone))
                <div class="party-detail">{{ $order->shipping_phone }}</div>
            @endif
        </div>
    </div>

    {{-- ── ITEMS ── --}}
    <div class="items-section">
        <div class="section-heading">Order Items</div>
        <table>
            <thead>
                <tr>
                    <th style="width:36px; text-align:center">#</th>
                    <th>Product</th>
                    <th class="num" style="width:60px">Qty</th>
                    <th class="num" style="width:120px">Unit Price</th>
                    <th class="num" style="width:120px">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $i => $item)
                    <tr>
                        <td class="sl">{{ $i + 1 }}</td>
                        <td>
                            <div class="product-name">{{ $item->product_name }}</div>
                            @php
                                $variant = collect([$item->color, $item->size])->filter()->values();
                            @endphp
                            @if($variant->isNotEmpty() || $item->sku)
                                <div class="product-variant">
                                    @foreach($variant as $v)
                                        <span class="variant-tag">{{ $v }}</span>
                                    @endforeach
                                    @if($item->sku)<span class="variant-tag">{{ $item->sku }}</span>@endif
                                </div>
                            @endif
                        </td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ $currency }}{{ number_format((float)$item->unit_price, 2) }}</td>
                        <td class="total">{{ $currency }}{{ number_format((float)$item->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- ── BOTTOM: NOTES + TOTALS ── --}}
    <div class="bottom-section">

        {{-- Notes --}}
        @if($order->notes || $order->hold_note)
            <div class="notes-block">
                <div class="notes-label">Notes</div>
                <div class="notes-text">{{ $order->notes ?? $order->hold_note }}</div>
            </div>
        @else
            <div></div>
        @endif

        {{-- Totals --}}
        <div class="totals-block">
            <div class="totals-row">
                <span>Subtotal</span>
                <span class="totals-value">{{ $currency }}{{ number_format((float)$order->subtotal, 2) }}</span>
            </div>
            @if((float)$order->discount > 0)
                <div class="totals-row discount-row">
                    <span>Discount</span>
                    <span class="totals-value">− {{ $currency }}{{ number_format((float)$order->discount, 2) }}</span>
                </div>
            @endif
            @if((float)$order->shipping_charge > 0)
                <div class="totals-row">
                    <span>Shipping</span>
                    <span class="totals-value">{{ $currency }}{{ number_format((float)$order->shipping_charge, 2) }}</span>
                </div>
            @endif
            <div class="totals-row grand">
                <span>Grand Total</span>
                <span>{{ $currency }}{{ number_format((float)$order->total, 2) }}</span>
            </div>
            @if($order->advance_paid && (float)$order->advance_paid > 0)
                <div class="totals-row" style="color:#64748b; font-size:12px; margin-top:4px">
                    <span>Advance Paid</span>
                    <span class="totals-value">{{ $currency }}{{ number_format((float)$order->advance_paid, 2) }}</span>
                </div>
            @endif
            @if($order->final_collected_amount !== null)
                <div class="totals-row collected-row">
                    <span>Collected</span>
                    <span class="totals-value">{{ $currency }}{{ number_format((float)$order->final_collected_amount, 2) }}</span>
                </div>
            @endif
        </div>
    </div>

    {{-- ── FOOTER NOTE (terms / custom text) ── --}}
    @if(trim((string) $company->setting('invoice_footer_note')) !== '')
        <div style="padding: 0 40px 4px;">
            <div class="notes-text" style="border-left-color:#cbd5e1">{{ $company->setting('invoice_footer_note') }}</div>
        </div>
    @endif

    {{-- ── FOOTER ── --}}
    <div class="footer">
        <div class="footer-left">
            <div class="footer-thanks">{{ $company->setting('invoice_thanks') }}</div>
            <div class="footer-sub">{{ $company->name }}@if($company->website ?? $company->email) &nbsp;·&nbsp; {{ $company->website ?? $company->email }}@endif</div>
        </div>
        <div class="footer-right">
            <div class="footer-generated">
                Generated {{ now()->format('d M Y, h:i A') }}
            </div>
            @if($company->setting('invoice_show_branding'))
                <div class="footer-brand">
                    <span>D</span>
                    DTEX Commerce &nbsp;·&nbsp; Turn360 Ltd.
                </div>
            @endif
        </div>
    </div>
</div>

{{-- ── ACTION BAR (hidden on print) ── --}}
<div class="action-bar" id="actionBar">
    <a href="{{ url()->previous() }}" class="btn btn-ghost">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Back
    </a>
    <button onclick="window.print()" class="btn btn-primary">
        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a1 1 0 001-1v-4a1 1 0 00-1-1H9a1 1 0 00-1 1v4a1 1 0 001 1zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
        Print Invoice
    </button>
    <button onclick="downloadPdf()" class="btn btn-secondary">
        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        Download PDF
    </button>
</div>

<script>
    function downloadPdf() {
        const bar = document.getElementById('actionBar');
        bar.style.display = 'none';
        window.print();
        setTimeout(() => bar.style.display = 'flex', 500);
    }

    if (new URLSearchParams(window.location.search).get('print') === '1') {
        window.addEventListener('load', () => setTimeout(() => window.print(), 300));
    }
</script>
</body>
</html>
