<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $purchaseRequisition->pr_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 8mm 9mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #000; font-family: Arial, sans-serif; font-size: 9px; }
        .toolbar { margin-bottom: 8px; text-align: right; }
        .toolbar button { border: 0; border-radius: 4px; background: #1d4ed8; color: #fff; padding: 8px 13px; }
        .letterhead { position: relative; min-height: 98px; border-bottom: 1.5px solid #000; }
        .logo { display: block; width: 58px; height: 58px; margin: 0 auto 1px; object-fit: contain; }
        .council { text-align: center; font-size: 25px; font-weight: 700; letter-spacing: 1px; }
        .address { position: absolute; bottom: 5px; left: 0; line-height: 1.25; font-size: 8.5px; }
        .contact { position: absolute; right: 0; bottom: 5px; text-align: right; line-height: 1.25; font-size: 8.5px; }
        .form-title { position: relative; padding: 8px 0 5px; text-align: center; }
        .form-title h1 { margin: 0; font-size: 17px; text-transform: uppercase; }
        .form-title p { margin: 2px 0 0; font-size: 10px; font-style: italic; }
        .form-number { position: absolute; right: 8px; top: 12px; font-size: 15px; font-weight: 700; }
        table { width: 100%; border-collapse: collapse; }
        .details th, .details td, .items th, .items td, .budget th, .budget td {
            border: 1px solid #000;
            padding: 4px;
        }
        .details th { width: 25%; text-align: left; }
        .details td { height: 22px; }
        .items { margin-top: -1px; table-layout: fixed; }
        .items th { font-size: 9px; text-align: center; vertical-align: middle; }
        .items td { min-height: 24px; vertical-align: top; }
        .items .description { width: 38%; }
        .items .number { text-align: right; white-space: nowrap; }
        .items .blank td { height: 22px; }
        .budget { margin-top: -1px; table-layout: fixed; }
        .budget th { font-size: 8px; text-align: center; vertical-align: middle; }
        .budget td { height: 24px; text-align: center; vertical-align: middle; }
        .approvals { margin-top: 10px; table-layout: fixed; }
        .approvals td { width: 33.33%; padding: 0 9px 0 0; vertical-align: top; }
        .approval-title { min-height: 30px; font-size: 9px; font-weight: 700; }
        .approval-role { margin: 3px 0 8px; font-size: 9px; font-weight: 700; }
        .field { margin-top: 8px; white-space: nowrap; }
        .line { display: inline-block; min-width: 125px; border-bottom: 1px solid #000; }
        .signature { max-width: 115px; max-height: 32px; vertical-align: bottom; }
        .signature-name { font-family: cursive; font-size: 12px; font-style: italic; }
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>
@php
    $memo = $purchaseRequisition->memo;
    $budgetRows = $memo?->budgetAllocations ?? collect();
    $firstBudget = $budgetRows->first()?->budgetAllocation;
    $requestedBudget = (float) $budgetRows->sum('requested_amount');
    $hodApproval = $memo?->approvalActions
        ?->where('role_required', 'HOD')
        ->where('decision', 'Approved')
        ->sortByDesc('step_order')
        ->first();
    $secretaryApproval = $memo?->approvalActions
        ?->where('role_required', 'Council Secretary')
        ->where('decision', 'Approved')
        ->sortByDesc('step_order')
        ->first();
    $financeApproval = $memo?->approvalActions
        ?->where('role_required', 'Director Finance')
        ->where('decision', 'Approved')
        ->sortByDesc('step_order')
        ->first();
    $logoPath = public_path('images/ewams/zimba-council-logo.jpeg');
    $logo = is_file($logoPath)
        ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath))
        : null;
    $minimumRows = 13;
    $blankRows = max(0, $minimumRows - $purchaseRequisition->items->count());
@endphp

    @unless($pdfMode)
        <div class="toolbar">
            <button onclick="window.print()">Print A4</button>
        </div>
    @endunless

    <header class="letterhead">
        @if($logo)<img class="logo" src="{{ $logo }}" alt="Zimba Town Council Logo">@endif
        <div class="council">ZIMBA TOWN COUNCIL</div>
        <div class="address">
            Plot No. 26, Great North Road, Civic Centre<br>
            P.O. Box 610100, Zimba, Southern Province, Zambia
        </div>
        <div class="contact">
            Tel: +260 213 3444027<br>
            Email: zimbadistrictcouncil@gmail.com
        </div>
    </header>

    <section class="form-title">
        <h1>Procurement Requisition Form</h1>
        <p>The Public Procurement Act, 2020<br>Act No. 8 of 2020</p>
        <div class="form-number">No. {{ $purchaseRequisition->id ?: '' }}</div>
    </section>

    <table class="details">
        <tr>
            <th>Procurement Reference Number:</th>
            <td>{{ $purchaseRequisition->pr_number }}</td>
        </tr>
        <tr>
            <th>Subject of Procurement:</th>
            <td>{{ $memo?->subject ?: $purchaseRequisition->justification }}</td>
        </tr>
        <tr>
            <th>Procurement Category / Method:</th>
            <td>
                {{ $purchaseRequisition->procurement_category ?: 'Pending Procurement Classification' }}
                /
                {{ $purchaseRequisition->procurement_method ?: 'Pending Procurement Classification' }}
            </td>
        </tr>
        <tr>
            <th>Consignee and Location for Delivery:</th>
            <td>
                {{ $purchaseRequisition->department?->name ?: 'User Department' }},
                Zimba Town Council Civic Centre
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 7%">Item No.</th>
                <th class="description">Description</th>
                <th style="width: 10%">Quantity</th>
                <th style="width: 12%">Unit of Measure</th>
                <th style="width: 15%">Estimated Unit Cost</th>
                <th style="width: 18%">Estimated Total Cost</th>
            </tr>
        </thead>
        <tbody>
            @foreach($purchaseRequisition->items as $item)
                <tr>
                    <td style="text-align:center">{{ $loop->iteration }}</td>
                    <td>
                        <strong>{{ $item->item_description }}</strong>
                        @if($item->specification)<br>{{ $item->specification }}@endif
                        @if($item->remarks)<br><em>{{ $item->remarks }}</em>@endif
                    </td>
                    <td class="number">{{ number_format($item->quantity, 2) }}</td>
                    <td style="text-align:center">{{ $item->unit_of_measure }}</td>
                    <td class="number">{{ number_format($item->estimated_unit_price, 2) }}</td>
                    <td class="number">{{ number_format($item->estimated_total, 2) }}</td>
                </tr>
            @endforeach
            @for($row = 0; $row < $blankRows; $row++)
                <tr class="blank">
                    <td></td><td></td><td></td><td></td><td></td><td></td>
                </tr>
            @endfor
        </tbody>
    </table>

    <table class="budget">
        <thead>
            <tr>
                <th>Funds Availability</th>
                <th>Allocation / Vote No.</th>
                <th>Programme</th>
                <th>Sub-Programme</th>
                <th>Item</th>
                <th>Balance Remaining</th>
                <th>Currency / Estimated Total Cost</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $memo?->funds_status ?: 'Pending confirmation' }}</td>
                <td>{{ $memo?->budget_line ?: '-' }}</td>
                <td>{{ $firstBudget?->programme_name ?: '-' }}</td>
                <td>{{ $firstBudget?->sub_programme_name ?: '-' }}</td>
                <td>{{ $firstBudget?->item_description ?: '-' }}</td>
                <td>
                    @if($firstBudget)
                        ZMW {{ number_format($firstBudget->available_amount, 2) }}
                    @else
                        -
                    @endif
                </td>
                <td>
                    ZMW {{ number_format(
                        $requestedBudget > 0
                            ? $requestedBudget
                            : $purchaseRequisition->total_estimated_amount,
                        2
                    ) }}
                </td>
            </tr>
        </tbody>
    </table>

    <table class="approvals">
        <tr>
            <td>
                <div class="approval-title">Approval to Procure:</div>
                <div class="approval-role">
                    Town Clerk / Council Secretary /<br>Acting Council Secretary
                </div>
                <div class="field">
                    Name <span class="line">{{ $secretaryApproval?->actionUser?->name }}</span>
                </div>
                <div class="field">
                    Signature
                    <span class="line">
                        @if(str_starts_with((string) $secretaryApproval?->signature_data, 'data:image/'))
                            <img class="signature" src="{{ $secretaryApproval->signature_data }}" alt="Council Secretary signature">
                        @elseif($secretaryApproval)
                            <span class="signature-name">{{ $secretaryApproval->actionUser?->name }}</span>
                        @endif
                    </span>
                </div>
                <div class="field">
                    Position <span class="line">{{ $secretaryApproval?->role_required }}</span>
                </div>
                <div class="field">
                    Date <span class="line">{{ $secretaryApproval?->action_time?->format('d/m/Y') }}</span>
                </div>

                <div class="approval-role" style="margin-top:12px">Head of Department</div>
                <div class="field">Name <span class="line">{{ $hodApproval?->actionUser?->name }}</span></div>
                <div class="field">
                    Signature
                    <span class="line">
                        @if(str_starts_with((string) $hodApproval?->signature_data, 'data:image/'))
                            <img class="signature" src="{{ $hodApproval->signature_data }}" alt="HOD signature">
                        @elseif($hodApproval)
                            <span class="signature-name">{{ $hodApproval->actionUser?->name }}</span>
                        @endif
                    </span>
                </div>
                <div class="field">Position <span class="line">{{ $hodApproval?->role_required }}</span></div>
                <div class="field">Date <span class="line">{{ $hodApproval?->action_time?->format('d/m/Y') }}</span></div>
            </td>
            <td>
                <div class="approval-title">Confirmation of Funding:</div>
                <div class="approval-role">Director Finance</div>
                <div class="field">Name <span class="line">{{ $financeApproval?->actionUser?->name }}</span></div>
                <div class="field">
                    Signature
                    <span class="line">
                        @if(str_starts_with((string) $financeApproval?->signature_data, 'data:image/'))
                            <img class="signature" src="{{ $financeApproval->signature_data }}" alt="Director Finance signature">
                        @elseif($financeApproval)
                            <span class="signature-name">{{ $financeApproval?->actionUser?->name }}</span>
                        @endif
                    </span>
                </div>
                <div class="field">Position <span class="line">{{ $financeApproval?->role_required }}</span></div>
                <div class="field">Date <span class="line">{{ $financeApproval?->action_time?->format('d/m/Y') }}</span></div>
            </td>
            <td>
                <div class="approval-title">Confirmation of Need:</div>
                <div class="approval-role">Originating Officer - User Department</div>
                <div class="field">Name <span class="line">{{ $purchaseRequisition->user?->name }}</span></div>
                <div class="field">
                    Signature
                    <span class="line">
                        @if(str_starts_with((string) $purchaseRequisition->user?->signature_data, 'data:image/'))
                            <img class="signature" src="{{ $purchaseRequisition->user->signature_data }}" alt="Originating officer signature">
                        @else
                            <span class="signature-name">{{ $purchaseRequisition->user?->name }}</span>
                        @endif
                    </span>
                </div>
                <div class="field">Position <span class="line">{{ $purchaseRequisition->user?->role?->name }}</span></div>
                <div class="field">Date <span class="line">{{ $purchaseRequisition->created_at?->format('d/m/Y') }}</span></div>
            </td>
        </tr>
    </table>

    @if($autoPrint)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
