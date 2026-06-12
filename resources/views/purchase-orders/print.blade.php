<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $purchaseOrder->po_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 11mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; font: 10px Arial, sans-serif; }
        .toolbar { margin-bottom: 10px; text-align: right; }
        .toolbar button { border: 0; border-radius: 4px; background: #1d4ed8; color: white; padding: 8px 14px; }
        .header { position: relative; min-height: 66px; text-align: center; }
        .logo { position: absolute; left: 0; top: 0; width: 52px; height: 52px; object-fit: contain; }
        .council { font-size: 16px; font-weight: bold; letter-spacing: 1px; }
        .council-address { margin-top: 3px; font-size: 8px; line-height: 1.35; }
        h1 { margin: 3px 0 8px; text-align: center; font-size: 20px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        .order-head { table-layout: fixed; }
        .order-head td { vertical-align: top; padding: 3px 0; }
        .supplier { padding-right: 12px; line-height: 1.45; }
        .supplier-name { font-size: 13px; font-weight: bold; text-transform: uppercase; }
        .order-meta { width: 34%; }
        .number-box { border: 1px solid #222; border-radius: 10px; padding: 8px; font-size: 12px; }
        .date-box { margin-top: 7px; padding: 4px 8px; }
        .reference { margin-top: 7px; border-top: 1px solid #999; padding-top: 5px; font-size: 8px; }
        .bank-details { margin-top: 7px; border: 1px solid #222; padding: 6px; line-height: 1.35; }
        .items { margin-top: 8px; table-layout: fixed; }
        .items th, .items td { border: 1px solid #222; padding: 4px; vertical-align: top; }
        .items th { text-align: center; }
        .number { text-align: right; white-space: nowrap; }
        .signatures { margin-top: 18px; table-layout: fixed; }
        .signatures td { padding: 5px 3px; vertical-align: bottom; white-space: nowrap; }
        .signature-role { width: 17%; font-weight: bold; }
        .signature-name-cell { width: 31%; }
        .signature-cell { width: 32%; }
        .signature-date { width: 20%; }
        .line { display: inline-block; min-width: 120px; min-height: 17px; border-bottom: 1px dotted #222; vertical-align: bottom; }
        .signature { max-width: 125px; max-height: 30px; vertical-align: bottom; }
        .signature-name { font: italic 13px cursive; }
        .processor { margin-top: 8px; font-size: 8px; color: #444; }
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>
@php
    $requisition = $purchaseOrder->purchaseRequisition;
    $memo = $requisition->memo;
    $supplier = $purchaseOrder->supplier;
    $financeApproval = $memo->approvalActions
        ->where('role_required', 'Director Finance')
        ->where('decision', 'Approved')
        ->sortBy('step_order')
        ->last();
    $cpoApproval = $memo->approvalActions
        ->where('role_required', 'Chief Procurement Officer')
        ->where('decision', 'Approved')
        ->sortBy('step_order')
        ->first();
    $secretaryApproval = $memo->approvalActions
        ->where('role_required', 'Council Secretary')
        ->where('decision', 'Approved')
        ->sortBy('step_order')
        ->last();
    $logoPath = public_path('images/ewams/zimba-council-logo.jpeg');
    $logo = is_file($logoPath)
        ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath))
        : null;
@endphp

@unless($pdfMode)
    <div class="toolbar"><button onclick="window.print()">Print A4</button></div>
@endunless

<header class="header">
    @if($logo)<img class="logo" src="{{ $logo }}" alt="Zimba Town Council Logo">@endif
    <div class="council">ZIMBA TOWN COUNCIL</div>
    <div class="council-address">
        Plot No. 26, Great North Road, Civic Centre, P.O. Box 610100, Zimba<br>
        Tel: +260 213 3444027 | Email: zimbadistrictcouncil@gmail.com
    </div>
</header>

<h1>Purchase Order</h1>

<table class="order-head">
    <tr>
        <td class="supplier">
            <div class="supplier-name">
                {{ $supplier?->supplier_name ?: $purchaseOrder->supplier_name }}
            </div>
            <div>{{ $supplier?->physical_address }}</div>
            <div>
                Contact: {{ $supplier?->contact_person ?: '-' }}
                {{ $supplier?->phone ? ' | '.$supplier->phone : '' }}
                {{ $supplier?->email ? ' | '.$supplier->email : '' }}
            </div>
            <div>
                TPIN: {{ $supplier?->tpin ?: '-' }} |
                PACRA: {{ $supplier?->pacra_number ?: '-' }} |
                ZPPA: {{ $supplier?->zppa_registration_number ?: '-' }}
            </div>
        </td>
        <td class="order-meta">
            <div class="number-box">
                <strong>Number</strong>
                <span style="float:right">{{ $purchaseOrder->po_number }}</span>
            </div>
            <div class="date-box">
                <strong>Date:</strong>
                <span style="float:right">{{ ($purchaseOrder->issued_at ?: $purchaseOrder->created_at)?->format('d/m/Y') }}</span>
            </div>
            <div class="reference">
                PR: {{ $requisition->pr_number }}<br>
                Method: {{ $requisition->procurement_method ?: '-' }}
            </div>
        </td>
    </tr>
</table>

<div class="bank-details">
    <strong>Payment Account:</strong>
    {{ $supplier?->bank_account_name ?: $supplier?->supplier_name }} |
    {{ $supplier?->bank_name ?: '-' }}
    {{ $supplier?->bank_branch_name ? '- '.$supplier->bank_branch_name : '' }} |
    Account No. {{ $supplier?->bank_account_number ?: '-' }} |
    Sort Code {{ $supplier?->bank_sort_code ?: '-' }}
</div>

<table class="items">
    <thead>
        <tr>
            <th style="width:7%">No.</th>
            <th style="width:48%">Item Description</th>
            <th style="width:13%">Qty</th>
            <th style="width:15%">Unit Price</th>
            <th style="width:17%">Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach($requisition->items as $item)
            <tr>
                <td style="text-align:center">{{ $loop->iteration }}</td>
                <td>
                    <strong>{{ $item->item_description }}</strong>
                    @if($item->specification)<br>{{ $item->specification }}@endif
                </td>
                <td class="number">
                    {{ number_format($item->quantity, 2) }}
                    {{ $item->unit_of_measure }}
                </td>
                <td class="number">{{ number_format($item->estimated_unit_price, 2) }}</td>
                <td class="number">{{ number_format($item->estimated_total, 2) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <th colspan="4" class="number">TOTAL</th>
            <th class="number">ZMW {{ number_format($purchaseOrder->po_amount, 2) }}</th>
        </tr>
    </tfoot>
</table>

<table class="signatures">
    <tr>
        <td class="signature-role">Prepared by:</td>
        <td class="signature-name-cell"><span class="line">{{ $cpoApproval?->actionUser?->name }}</span></td>
        <td class="signature-cell">
            Signature
            <span class="line">
                @if(str_starts_with((string) $cpoApproval?->signature_data, 'data:image/'))
                    <img class="signature" src="{{ $cpoApproval->signature_data }}" alt="Prepared by signature">
                @elseif($cpoApproval)
                    <span class="signature-name">{{ $cpoApproval?->actionUser?->name }}</span>
                @endif
            </span>
        </td>
        <td class="signature-date">Date <span class="line">{{ $cpoApproval?->action_time?->format('d/m/Y') }}</span></td>
    </tr>
    <tr>
        <td class="signature-role">Authorised by:</td>
        <td class="signature-name-cell"><span class="line">{{ $financeApproval?->actionUser?->name }}</span></td>
        <td class="signature-cell">
            Signature
            <span class="line">
                @if(str_starts_with((string) $financeApproval?->signature_data, 'data:image/'))
                    <img class="signature" src="{{ $financeApproval->signature_data }}" alt="Director Finance signature">
                @elseif($financeApproval)
                    <span class="signature-name">{{ $financeApproval?->actionUser?->name }}</span>
                @endif
            </span>
        </td>
        <td class="signature-date">Date <span class="line">{{ $financeApproval?->action_time?->format('d/m/Y') }}</span></td>
    </tr>
    <tr>
        <td class="signature-role">Approved by:</td>
        <td class="signature-name-cell"><span class="line">{{ $secretaryApproval?->actionUser?->name }}</span></td>
        <td class="signature-cell">
            Signature
            <span class="line">
                @if(str_starts_with((string) $secretaryApproval?->signature_data, 'data:image/'))
                    <img class="signature" src="{{ $secretaryApproval->signature_data }}" alt="Council Secretary signature">
                @elseif($secretaryApproval)
                    <span class="signature-name">{{ $secretaryApproval?->actionUser?->name }}</span>
                @endif
            </span>
        </td>
        <td class="signature-date">Date <span class="line">{{ $secretaryApproval?->action_time?->format('d/m/Y') }}</span></td>
    </tr>
</table>

<div class="processor">
    Processed by: {{ $purchaseOrder->preparedBy?->name ?: '-' }} |
    Prepared by Chief Procurement Officer / Acting Chief Procurement Officer |
    Authorised by Director Finance |
    Approved by Town Clerk / Council Secretary / Acting Council Secretary
</div>

@if($autoPrint)
    <script>window.addEventListener('load', () => window.print());</script>
@endif
</body>
</html>
