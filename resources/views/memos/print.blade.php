<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $memo->memo_number }} - Stamped Memo</title>
    <style>
        @page { size: A4 portrait; margin: 28px 48px; }
        body { font-family: Arial, sans-serif; color: #111; font-size: 13px; }
        .header { text-align: center; border-bottom: 2px solid #111; padding-bottom: 10px; }
        .logo { width: 95px; height: 95px; object-fit: contain; }
        .logo-placeholder {
            display: inline-block;
            width: 82px;
            height: 82px;
            border: 3px double #166534;
            border-radius: 50%;
            color: #166534;
            line-height: 82px;
            font-size: 25px;
            font-weight: bold;
        }
        .council { margin: 4px 0; font-size: 20px; font-weight: bold; }
        .title { margin: 8px 0 18px; text-align: center; font-size: 18px; font-weight: bold; }
        .detail { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .detail td { padding: 5px 2px; vertical-align: top; }
        .detail .label { width: 90px; font-weight: bold; }
        .subject { font-weight: bold; text-transform: uppercase; }
        .budget { width: 100%; border-collapse: collapse; margin: 12px 0 22px; }
        .budget th, .budget td { border: 1px solid #555; padding: 6px; }
        .budget th { background: #eee; text-align: left; }
        .number { text-align: right; white-space: nowrap; }
        .fuel-details { width: 100%; border-collapse: collapse; margin: 18px 0; }
        .fuel-details th, .fuel-details td { border: 1px solid #555; padding: 7px; }
        .fuel-details th { width: 28%; background: #f5f5f5; text-align: left; }
        .body-text { line-height: 1.65; white-space: pre-line; }
        .signature-grid { width: 100%; margin-top: 38px; }
        .signature-grid td { width: 50%; vertical-align: top; }
        .signed { border-top: 1px solid #111; padding-top: 5px; width: 260px; }
        .stamp {
            display: inline-block;
            width: 190px;
            height: 190px;
            border: 8px double #14283b;
            border-radius: 50%;
            color: #14283b;
            text-align: center;
            transform: rotate(-7deg);
            font-weight: bold;
        }
        .stamp-date { margin-top: 30px; font-size: 15px; }
        .stamp-word { margin-top: 24px; font-size: 31px; letter-spacing: 2px; }
        .stamp-role { margin-top: 22px; font-size: 14px; }
        .remarks { margin-top: 18px; border: 1px solid #777; padding: 10px; }
        .finance { margin-top: 18px; background: #f1f1f1; padding: 10px; }
        .approval-signature { max-width: 210px; max-height: 70px; object-fit: contain; }
        .public-stamp-wrap { position: relative; display: inline-block; width: 210px; }
        .public-stamp { width: 210px; height: 210px; object-fit: contain; }
        .public-stamp-date {
            position: absolute;
            left: 43px;
            top: 126px;
            width: 126px;
            padding: 4px 0;
            background: #fff;
            color: #d71920;
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .public-stamp-css {
            display: inline-block;
            width: 205px;
            height: 175px;
            border: 7px double #173f9e;
            border-radius: 50%;
            color: #173f9e;
            text-align: center;
            font-weight: bold;
            padding-top: 25px;
        }
        .public-stamp-council { font-size: 18px; line-height: 1.25; }
        .public-stamp-date-css {
            margin: 20px 12px 12px;
            padding: 6px;
            border: 4px double #c81e1e;
            color: #c81e1e;
            font-size: 17px;
        }
        .public-stamp-office { font-size: 12px; }
        .signature-text {
            display: inline-block;
            color: #172554;
            font-family: cursive;
            font-size: 24px;
            font-style: italic;
            border-bottom: 2px solid #172554;
            padding: 0 12px 3px;
        }
        .preview-banner {
            margin-bottom: 14px;
            border: 2px solid #1d4ed8;
            padding: 8px;
            color: #1d4ed8;
            text-align: center;
            font-weight: bold;
        }
        button { margin-bottom: 12px; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
@php
    $hodApproval = $memo->approvalActions
        ->where('role_required', 'HOD')
        ->where('decision', 'Approved')
        ->sortByDesc('step_order')
        ->first();
    $secretaryApproval = $memo->approvalActions
        ->where('role_required', 'Council Secretary')
        ->where('decision', 'Approved')
        ->sortByDesc('step_order')
        ->first();
    $financeApproval = $memo->approvalActions
        ->where('role_required', 'Director Finance')
        ->where('decision', 'Approved')
        ->sortByDesc('step_order')
        ->first();
    $isFuelDrawing = $memo->memo_type === 'Fuel Drawing';
    $isNonPayment = in_array(
        $memo->path_type,
        ['NON_PAYMENT_ADMINISTRATIVE', 'FUEL_DRAWING'],
        true
    );
    $isPublicNotice = $memo->memo_type === 'Public Notice';
    $fuelItem = $memo->fuelRequisition?->items?->first();
    $pdfMode = $pdfMode ?? false;
    $previewMode = $previewMode ?? false;
@endphp

<button onclick="window.print()">Print</button>

@if($previewMode)
    <div class="preview-banner">
        DRAFT PREVIEW - NOT YET SUBMITTED OR APPROVED
    </div>
@endif

<div class="header">
    @if($pdfMode)
        <div class="logo-placeholder">ZTC</div>
    @else
        <img class="logo"
             src="data:image/jpeg;base64,{{ base64_encode(file_get_contents(public_path('images/ewams/zimba-council-logo.jpeg'))) }}"
             alt="Zimba Town Council Logo">
    @endif
    <div class="council">ZIMBA TOWN COUNCIL</div>
    <div class="title">{{ $isPublicNotice ? 'PUBLIC NOTICE' : 'INTERNAL MEMORANDUM' }}</div>
</div>

<table class="detail">
    <tr><td class="label">TO:</td><td>THE COUNCIL SECRETARY</td></tr>
    <tr>
        <td class="label">FROM:</td>
        <td>{{ strtoupper($memo->requestingOfficer?->designation ?: $memo->department?->name ?: 'REQUESTING OFFICER') }}</td>
    </tr>
    <tr><td class="label">DATE:</td><td>{{ $memo->created_at?->format('d F Y') }}</td></tr>
    <tr><td class="label">SUBJECT:</td><td class="subject">{{ $memo->subject ?: $memo->memo_type }}</td></tr>
</table>

@unless($isNonPayment)
<table class="budget">
    <thead>
        <tr>
            <th>Budget Allocation / Activity</th>
            <th>Programme</th>
            <th class="number">Approved Budget</th>
            <th class="number">Requested</th>
        </tr>
    </thead>
    <tbody>
        @forelse($memo->budgetAllocations as $row)
            <tr>
                <td>
                    {{ $row->budgetAllocation?->item_description }}
                    <br><small>{{ $row->budgetAllocation?->department_name }}</small>
                </td>
                <td>
                    {{ $row->budgetAllocation?->programme_name }}
                    <br><small>{{ $row->budgetAllocation?->sub_programme_name }}</small>
                </td>
                <td class="number">K {{ number_format($row->budgetAllocation?->allocated_amount ?? 0, 2) }}</td>
                <td class="number">K {{ number_format($row->requested_amount, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="4">No budget allocation recorded.</td></tr>
        @endforelse
    </tbody>
</table>
@endunless

<div class="body-text">{{ $memo->description }}</div>

@if($memo->fuelRequisition)
    <table class="fuel-details">
        <tr>
            <th>Fuel Request No.</th>
            <td>{{ $memo->fuelRequisition->fuel_req_number }}</td>
        </tr>
        <tr>
            <th>Activity / Purpose</th>
            <td>{{ $memo->fuelRequisition->purpose }}</td>
        </tr>
        <tr>
            <th>Fuel Held At</th>
            <td>{{ $memo->fuelRequisition->source_location }}</td>
        </tr>
        <tr>
            <th>Drawing Date</th>
            <td>{{ $memo->fuelRequisition->request_date?->format('d F Y') }}</td>
        </tr>
        <tr>
            <th>Driver / Responsible Officer</th>
            <td>{{ $memo->fuelRequisition->driver_name }}</td>
        </tr>
        <tr>
            <th>Vehicle / Equipment</th>
            <td>{{ $memo->fuelRequisition->vehicle_registration }}</td>
        </tr>
        <tr>
            <th>Fuel Requested</th>
            <td>
                {{ number_format($fuelItem?->liters ?? 0, 2) }}
                litres {{ $fuelItem?->fuel_type }}
            </td>
        </tr>
    </table>
@endif

@unless($previewMode)
<table class="signature-grid">
    <tr>
        <td>
            <div class="signed">
                @if($isFuelDrawing)
                    {{ $memo->requestingOfficer?->name ?? 'Requesting Officer' }}<br>
                    {{ strtoupper($memo->requestingOfficer?->designation ?: 'REQUESTING OFFICER') }}<br>
                    {{ $memo->created_at?->format('d F Y') }}
                @elseif($pdfMode)
                    <span class="signature-text">
                        {{ $hodApproval?->actionUser?->name ?? 'HOD' }}
                    </span><br>
                @elseif($hodApproval?->signature_type === 'drawn')
                    <img class="approval-signature"
                         src="{{ $hodApproval->signature_data }}"
                         alt="HOD signature"><br>
                @else
                    @if(str_starts_with((string) $hodApproval?->signature_data, 'data:image/'))
                        <img class="approval-signature"
                             src="{{ $hodApproval->signature_data }}"
                             alt="HOD signature"><br>
                    @else
                        <span style="font-family: cursive; font-size: 20px; font-style: italic">
                            {{ $hodApproval?->actionUser?->name }}
                        </span><br>
                    @endif
                @endif
                @unless($isFuelDrawing)
                    {{ $hodApproval?->actionUser?->name ?? 'HOD' }}<br>
                    HEAD OF DEPARTMENT<br>
                    {{ $hodApproval?->action_time?->format('d F Y H:i') }}
                @endunless
            </div>
        </td>
        <td style="text-align: center">
            @if($isPublicNotice)
                @if($pdfMode)
                    <div class="public-stamp-css">
                        <div class="public-stamp-council">ZIMBA TOWN COUNCIL</div>
                        <div class="public-stamp-date-css">
                            {{ $secretaryApproval?->stamp_applied_at?->format('d M Y') }}
                        </div>
                        <div class="public-stamp-office">OFFICE OF THE COUNCIL SECRETARY</div>
                    </div>
                @else
                    <div class="public-stamp-wrap">
                        <img class="public-stamp"
                             src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/ewams/public-notice-date-stamp.png'))) }}"
                             alt="Council Secretary public notice stamp">
                        <div class="public-stamp-date">
                            {{ $secretaryApproval?->stamp_applied_at?->format('d M Y') }}
                        </div>
                    </div>
                @endif
            @else
                <div class="stamp">
                    <div class="stamp-date">
                        DATE: {{ $secretaryApproval?->stamp_applied_at?->format('d F Y') }}
                    </div>
                    <div class="stamp-word">APPROVED</div>
                    <div class="stamp-role">COUNCIL SECRETARY</div>
                </div>
            @endif
        </td>
    </tr>
</table>
@endunless

@if($secretaryApproval?->comment && $secretaryApproval->comment !== 'Approved')
    <div class="remarks">
        <strong>Council Secretary Comment:</strong><br>
        {{ $secretaryApproval->comment }}
    </div>
@endif

@if(! $isNonPayment && ($memo->funds_status || $memo->finance_comment))
    <div class="finance">
        <strong>Director Finance Decision:</strong>
        {{ $memo->funds_status ?: 'Pending' }}<br>
        <strong>Account:</strong>
        {{ $memo->selectedCouncilBankAccount?->account_name ?: 'Not selected' }}<br>
        <strong>Instruction to Accounts:</strong>
        {{ $memo->finance_comment ?: $financeApproval?->comment }}
    </div>
@endif
</body>
</html>
