<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $schedule->schedule_number }} Claim Forms</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #d1d5db;
            color: #111827;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            justify-content: center;
            gap: 8px;
            padding: 12px;
            background: #172554;
        }

        .toolbar a,
        .toolbar button {
            border: 0;
            border-radius: 5px;
            padding: 9px 16px;
            background: #fff;
            color: #172554;
            cursor: pointer;
            font-weight: 700;
            text-decoration: none;
        }

        .claim-page {
            width: auto;
            margin: 0;
            padding: 0;
            background: #fff;
        }

        .page-break {
            page-break-after: always;
        }

        .council {
            margin: 0;
            text-align: center;
            font-size: 21px;
            letter-spacing: 1.2px;
        }

        .form-title {
            margin: 6px 0 10px;
            text-align: center;
            font-size: 14px;
            text-transform: uppercase;
        }

        .meta,
        .claim-table,
        .summary,
        .approval-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta td {
            width: 50%;
            padding: 4px 7px;
            border-bottom: 1px dotted #6b7280;
        }

        .section-title {
            margin: 12px 0 5px;
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .claim-table th,
        .claim-table td {
            border: 1px solid #374151;
            padding: 5px 4px;
            vertical-align: middle;
        }

        .claim-table th {
            background: #f3f4f6;
            text-align: center;
        }

        .claim-table td {
            min-height: 42px;
        }

        .claim-purpose {
            overflow-wrap: anywhere;
            word-break: break-word;
            font-size: 9px;
            line-height: 1.2;
        }

        .number {
            text-align: right;
            white-space: nowrap;
        }

        .summary {
            margin-top: 12px;
        }

        .summary td {
            padding: 4px 7px;
            border-bottom: 1px dotted #6b7280;
        }

        .summary .label {
            width: 38%;
            font-weight: 700;
        }

        .bank-box {
            margin-top: 10px;
            border: 1px solid #9ca3af;
            padding: 7px;
            line-height: 1.4;
        }

        .approval-table {
            margin-top: 12px;
        }

        .approval-table td {
            width: 50%;
            height: 38px;
            padding: 4px 7px;
            border-bottom: 1px dotted #6b7280;
            vertical-align: bottom;
        }

        .signature {
            display: inline-block;
            min-width: 145px;
            min-height: 20px;
            font-family: cursive;
            font-size: 15px;
            font-style: italic;
            text-align: center;
        }

        .signature-image {
            display: inline-block;
            max-width: 145px;
            max-height: 36px;
            vertical-align: middle;
        }

        .footer {
            margin-top: 10px;
            color: #4b5563;
            font-size: 9px;
            text-align: right;
        }

        @media screen {
            .claim-page {
                width: 190mm;
                min-height: 277mm;
                margin: 12px auto;
                padding: 10mm;
                box-shadow: 0 3px 14px rgba(0, 0, 0, .18);
            }
        }

        .pdf-mode .claim-page {
            width: auto;
            min-height: 0;
            margin: 0;
            padding: 0;
            box-shadow: none;
        }

        @media print {
            body {
                background: #fff;
            }

            .toolbar {
                display: none;
            }

            .claim-page {
                width: auto;
                min-height: 0;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body class="{{ $pdfMode ? 'pdf-mode' : '' }}">
@php
    $hodApproval = $memo->approvalActions
        ->where('role_required', 'HOD')
        ->where('decision', 'Approved')
        ->first();
    $financeApproval = $memo->approvalActions
        ->where('role_required', 'Director Finance')
        ->where('decision', 'Approved')
        ->first();
    $secretaryApproval = $memo->approvalActions
        ->where('role_required', 'Council Secretary')
        ->where('decision', 'Approved')
        ->first();
    $auditApproval = $memo->approvalActions
        ->where('role_required', 'Internal Auditor')
        ->where('decision', 'Approved')
        ->first();
@endphp

@unless($pdfMode)
    <div class="toolbar">
        <a href="{{ route('memos.claims.show', $memo) }}">Back to Claims</a>
        <button type="button" onclick="window.print()">Print All Claim Forms</button>
        <a href="{{ route('memos.claims.download', $memo) }}">Download PDF</a>
    </div>
@endunless

@foreach($schedule->items as $item)
    @php
        $allowanceName = match ($item->primary_allowance_type) {
            'subsistence' => 'Subsistence Allowance',
            'councillors_allowance' => 'Councillors Allowances',
            'sitting_allowance' => 'Sitting Allowance',
            'transport_refund' => 'Transport Refund',
            'out_of_pocket' => 'Out of Pocket Allowance',
            'lunch' => 'Lunch Allowance',
            default => $item->other_allowance_type ?: 'Other Allowance',
        };
        $from = $item->other_from_district ?: $item->fromDistrict?->name;
        $to = $item->other_to_district ?: $item->toDistrict?->name;
        $fuelTotal = (float) $item->fuels->sum('amount');
        $days = (float) $item->days_hours;
        $rate = (float) $item->primary_allowance_amount;
        $allowanceAmount = $item->allowance_amount;
    @endphp

    <section class="claim-page{{ $loop->last ? '' : ' page-break' }}">
        <h1 class="council">ZIMBA TOWN COUNCIL</h1>
        <h2 class="form-title">{{ $allowanceName }} Claim Form</h2>

        <table class="meta">
            <tr>
                <td><strong>Name:</strong> {{ $item->officer_name }}</td>
                <td><strong>Position:</strong> {{ $item->position ?: 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>Department:</strong> {{ $item->department ?: $memo->department?->name }}</td>
                <td><strong>Date:</strong> {{ $item->claim_date?->format('d F Y') ?: $schedule->activity_date?->format('d F Y') }}</td>
            </tr>
        </table>

        <div class="section-title">Officer Claim Details</div>
        <table class="claim-table">
            <thead>
                <tr>
                    <th style="width: 12%">Date</th>
                    <th style="width: 13%">From</th>
                    <th style="width: 13%">To</th>
                    <th style="width: 28%">Purpose of Claim</th>
                    <th style="width: 11%">No. of Days</th>
                    <th style="width: 11%">Rate</th>
                    <th style="width: 12%">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $item->claim_date?->format('d/m/Y') ?: $schedule->activity_date?->format('d/m/Y') }}</td>
                    <td>{{ $from }}</td>
                    <td>{{ $to }}</td>
                    <td class="claim-purpose">{{ $item->purpose ?: $schedule->purpose }}</td>
                    <td class="number">{{ number_format($days, 2) }}</td>
                    <td class="number">K {{ number_format($rate, 2) }}</td>
                    <td class="number">K {{ number_format($allowanceAmount, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="section-title">Summary of Claim</div>
        <table class="summary">
            <tr>
                <td class="label">{{ $allowanceName }}</td>
                <td class="number">K {{ number_format($allowanceAmount, 2) }}</td>
            </tr>
            <tr>
                <td class="label">Transport Allowance</td>
                <td class="number">K {{ number_format($item->transport_amount, 2) }}</td>
            </tr>
            <tr>
                <td class="label">GRZ Vehicle Fuel</td>
                <td class="number">K {{ number_format($fuelTotal, 2) }}</td>
            </tr>
            <tr>
                <td class="label">Grand Total</td>
                <td class="number"><strong>K {{ number_format($item->total_amount, 2) }}</strong></td>
            </tr>
        </table>

        <div class="bank-box">
            <strong>Payment Details:</strong>
            {{ $item->bank_name }} - {{ $item->bank_branch_name }};
            Account: {{ $item->bank_account_number }};
            Sort Code: {{ $item->bank_sort_code }}
        </div>

        <table class="approval-table">
            <tr>
                <td>
                    <strong>Signature of Applicant:</strong>
                    @if($item->signature_type === 'drawn' && str_starts_with((string) $item->signature_data, 'data:image/'))
                        <img class="signature-image" src="{{ $item->signature_data }}" alt="Applicant signature">
                    @else
                        <span class="signature">{{ $item->officer_name }}</span>
                    @endif
                </td>
                <td><strong>Date:</strong> {{ $item->signed_at?->format('d F Y') }}</td>
            </tr>
            <tr>
                <td>
                    <strong>Head of Department:</strong>
                    {{ $hodApproval?->actionUser?->name }}
                </td>
                <td>
                    <strong>Signature:</strong>
                    @if(str_starts_with((string) $hodApproval?->signature_data, 'data:image/'))
                        <img class="signature-image" src="{{ $hodApproval->signature_data }}" alt="Head of Department signature">
                    @else
                        <span class="signature">{{ $hodApproval?->actionUser?->name }}</span>
                    @endif
                    <strong>Date:</strong>
                    {{ $hodApproval?->action_time?->format('d F Y') }}
                </td>
            </tr>
            <tr>
                <td>
                    <strong>Approved By (Council Secretary):</strong>
                    {{ $secretaryApproval?->actionUser?->name }}
                </td>
                <td>
                    <strong>Signature:</strong>
                    @if(str_starts_with((string) $secretaryApproval?->signature_data, 'data:image/'))
                        <img class="signature-image" src="{{ $secretaryApproval->signature_data }}" alt="Council Secretary signature">
                    @else
                        <span class="signature">{{ $secretaryApproval?->actionUser?->name }}</span>
                    @endif
                    <strong>Date:</strong>
                    {{ $secretaryApproval?->action_time?->format('d F Y') }}
                </td>
            </tr>
            <tr>
                <td>
                    <strong>Pre-Audited By (Internal Auditor):</strong>
                    {{ $auditApproval?->actionUser?->name }}
                </td>
                <td>
                    <strong>Signature:</strong>
                    @if(str_starts_with((string) $auditApproval?->signature_data, 'data:image/'))
                        <img class="signature-image" src="{{ $auditApproval->signature_data }}" alt="Internal Auditor signature">
                    @else
                        <span class="signature">{{ $auditApproval?->actionUser?->name }}</span>
                    @endif
                    <strong>Date:</strong>
                    {{ $auditApproval?->action_time?->format('d F Y') }}
                </td>
            </tr>
            <tr>
                <td>
                    <strong>Authorized By (Director Finance):</strong>
                    {{ $financeApproval?->actionUser?->name }}
                </td>
                <td>
                    <strong>Signature:</strong>
                    @if(str_starts_with((string) $financeApproval?->signature_data, 'data:image/'))
                        <img class="signature-image" src="{{ $financeApproval->signature_data }}" alt="Director Finance signature">
                    @else
                        <span class="signature">{{ $financeApproval?->actionUser?->name }}</span>
                    @endif
                    <strong>Date:</strong>
                    {{ $financeApproval?->action_time?->format('d F Y') }}
                </td>
            </tr>
        </table>

        <div class="footer">
            {{ $schedule->schedule_number }} | {{ $memo->memo_number }} |
            Officer Claim {{ $loop->iteration }} of {{ $loop->count }}
        </div>
    </section>
@endforeach

@unless($pdfMode)
    @if($autoPrint)
        <script>
            window.addEventListener('load', () => window.print());
        </script>
    @endif
@endunless
</body>
</html>
