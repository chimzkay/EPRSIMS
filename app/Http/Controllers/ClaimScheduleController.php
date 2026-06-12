<?php

namespace App\Http\Controllers;

use App\Models\ClaimSchedule;
use App\Models\ClaimScheduleItem;
use App\Models\Beneficiary;
use App\Models\BeneficiaryCategory;
use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\District;
use App\Models\Department;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Memo;
use App\Models\Vehicle;
use App\Services\DistrictRouteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\Rule;

class ClaimScheduleController extends Controller
{
    public function show(Memo $memo)
    {
        $this->authorizeView($memo);
        abort_unless($this->supportsClaimSchedule($memo), 404);

        $schedule = ClaimSchedule::firstOrCreate(
            ['memo_id' => $memo->id],
            [
                'schedule_number' => $this->nextNumber(),
                'activity_date' => $memo->created_at?->toDateString(),
                'purpose' => $memo->description ?: $memo->memo_type,
                'created_by' => $memo->requesting_officer_id,
            ]
        );

        $schedule->load([
            'items.fuels',
            'items.fromDistrict',
            'items.toDistrict',
        ]);

        $firstItemPurpose = $schedule->items->first()?->purpose;
        if ($firstItemPurpose && $schedule->purpose !== $firstItemPurpose) {
            $schedule->update(['purpose' => $firstItemPurpose]);
        }

        return view('claim-schedules.show', [
            'memo' => $memo,
            'schedule' => $schedule,
            'canEdit' => $this->canEdit($memo),
            'canExport' => $this->canExport($memo),
            'voucherAttached' => $this->voucherAttached($memo),
            'districts' => District::where('is_active', true)
                ->orderBy('province')
                ->orderBy('name')
                ->get(),
            'employees' => Employee::with('department')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(),
            'departments' => Department::where('is_active', true)
                ->orderBy('name')
                ->get(),
            'divisions' => Division::where('is_active', true)
                ->orderBy('name')
                ->get(),
            'beneficiaries' => Beneficiary::orderBy('first_name')
                ->orderBy('last_name')
                ->get(),
            'vehicles' => Vehicle::where('is_active', true)
                ->orderBy('registration_number')
                ->get(),
            'banks' => Bank::with([
                'branches' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('name'),
            ])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeEmployee(Request $request, Memo $memo)
    {
        abort_unless($this->supportsClaimSchedule($memo), 404);
        abort_unless($this->canEdit($memo), 403);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:150'],
            'employee_type' => [
                'required',
                Rule::in(['staff', 'councillor', 'committee']),
            ],
            'department_id' => ['required', 'exists:departments,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
        ]);

        $employee = Employee::create($validated)->load('department');

        return response()->json([
            'message' => 'Employee added and selected.',
            'employee' => $employee,
        ], 201);
    }

    public function storeBeneficiary(Request $request, Memo $memo)
    {
        abort_unless($this->supportsClaimSchedule($memo), 404);
        abort_unless($this->canEdit($memo), 403);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'institution_name' => ['nullable', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:150'],
            'nrc_number' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'bank_id' => ['required', 'exists:banks,id'],
            'bank_branch_id' => ['required', 'exists:bank_branches,id'],
            'bank_branch_name' => ['nullable', 'string', 'max:150'],
            'bank_account_number' => ['required', 'string', 'max:100'],
            'bank_sort_code' => ['required', 'string', 'max:50'],
        ]);

        $this->resolveBankBranch($validated);
        $category = BeneficiaryCategory::firstOrCreate(
            ['category_name' => 'External'],
            ['is_internal' => false]
        );

        $beneficiary = Beneficiary::create([
            'category_id' => $category->id,
            ...$validated,
        ]);

        return response()->json([
            'message' => 'External beneficiary added and selected.',
            'beneficiary' => $beneficiary,
        ], 201);
    }

    public function storeItem(Request $request, Memo $memo)
    {
        abort_unless($this->supportsClaimSchedule($memo), 404);
        abort_unless($this->canEdit($memo), 403);

        $validated = $request->validate([
            'officer_source' => [
                'required',
                Rule::in(['employee', 'beneficiary', 'external']),
            ],
            'employee_id' => [
                'nullable',
                'required_if:officer_source,employee',
                'exists:employees,id',
            ],
            'beneficiary_id' => [
                'nullable',
                'required_if:officer_source,beneficiary',
                'exists:beneficiaries,id',
            ],
            'officer_name' => ['nullable', 'string', 'max:150'],
            'external_first_name' => [
                'nullable',
                'required_if:officer_source,external',
                'string',
                'max:100',
            ],
            'external_last_name' => [
                'nullable',
                'required_if:officer_source,external',
                'string',
                'max:100',
            ],
            'position' => ['nullable', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:150'],
            'purpose' => ['nullable', 'string', 'max:300'],
            'from_district_id' => ['required', 'exists:districts,id'],
            'to_district_id' => ['required', 'exists:districts,id'],
            'other_from_district' => ['nullable', 'string', 'max:150'],
            'other_to_district' => ['nullable', 'string', 'max:150'],
            'claim_date' => ['nullable', 'date'],
            'days_hours' => ['required', 'numeric', 'min:0.5'],
            'primary_allowance_type' => [
                'required',
                Rule::in([
                    'subsistence',
                    'councillors_allowance',
                    'sitting_allowance',
                    'transport_refund',
                    'out_of_pocket',
                    'lunch',
                    'other',
                ]),
            ],
            'primary_allowance_amount' => ['required', 'numeric', 'min:0.01'],
            'transport_amount' => ['nullable', 'numeric', 'min:0'],
            'other_allowance_type' => [
                'nullable',
                'string',
                'max:150',
                Rule::requiredIf(
                    $request->input('primary_allowance_type') === 'other'
                ),
            ],
            'bank_id' => ['required', 'exists:banks,id'],
            'bank_branch_id' => ['required', 'exists:bank_branches,id'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'bank_branch_name' => ['nullable', 'string', 'max:150'],
            'bank_account_number' => ['required', 'string', 'max:100'],
            'bank_sort_code' => ['required', 'string', 'max:50'],
            'signature_type' => [
                'required',
                Rule::in(['system', 'drawn']),
            ],
            'signature_data' => ['nullable', 'string', 'max:2000000'],
            'fuels' => ['nullable', 'array'],
            'fuels.*.vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'fuels.*.vehicle_registration' => ['required_with:fuels', 'string', 'max:50'],
            'fuels.*.distance_km' => ['nullable', 'numeric', 'min:0.01'],
            'fuels.*.distance_source' => [
                'nullable',
                Rule::in(['route_lookup', 'manual_override']),
            ],
            'fuels.*.pump_price' => ['required_with:fuels', 'numeric', 'min:0.01'],
            'after_save' => [
                'nullable',
                Rule::in(['stay', 'print']),
            ],
        ]);

        if ($validated['primary_allowance_type'] !== 'other') {
            $validated['other_allowance_type'] = null;
        }

        $validated['transport_amount'] = $validated['transport_amount'] ?? 0;

        $this->resolveBankBranch($validated);
        $this->resolveOfficer($validated);
        $this->resolveOtherDistricts($validated);

        if ($validated['signature_type'] === 'drawn') {
            abort_unless(
                str_starts_with(
                    $validated['signature_data'] ?? '',
                    'data:image/png;base64,'
                ),
                422,
                'Drawn signature data is missing.'
            );
        } else {
            $validated['signature_data'] =
                'Digitally signed for ' . $validated['officer_name'];
        }

        $schedule = ClaimSchedule::firstOrCreate(
            ['memo_id' => $memo->id],
            [
                'schedule_number' => $this->nextNumber(),
                'activity_date' => $memo->created_at?->toDateString(),
                'purpose' => $memo->description ?: $memo->memo_type,
                'created_by' => $memo->requesting_officer_id,
            ]
        );

        if ($schedule->items()->exists()) {
            $validated['purpose'] = $schedule->items()
                ->oldest('id')
                ->value('purpose') ?: $schedule->purpose;
            if ($schedule->purpose !== $validated['purpose']) {
                $schedule->update(['purpose' => $validated['purpose']]);
            }
        } else {
            $validated['purpose'] = $validated['purpose']
                ?: $schedule->purpose;
            $schedule->update(['purpose' => $validated['purpose']]);
        }

        $validated['claim_schedule_id'] = $schedule->id;
        $validated['signed_at'] = now();

        $fuelRows = $validated['fuels'] ?? [];
        unset(
            $validated['fuels'],
            $validated['external_first_name'],
            $validated['external_last_name'],
            $validated['after_save']
        );

        $item = ClaimScheduleItem::create($validated);

        $fromDistrict = District::findOrFail($validated['from_district_id']);
        $toDistrict = District::findOrFail($validated['to_district_id']);

        foreach ($fuelRows as $fuel) {
            $distance = $this->resolveFuelDistance(
                $fuel,
                $fromDistrict,
                $toDistrict
            );

            $item->fuels()->create([
                'vehicle_id' => $fuel['vehicle_id'] ?? null,
                'vehicle_registration' => $fuel['vehicle_registration'],
                'distance_km' => $distance['distance_km'],
                'distance_source' => $distance['source'],
                'pump_price' => $fuel['pump_price'],
                'amount' => round(
                    (
                        $distance['distance_km']
                        * 1.1
                        * $fuel['pump_price']
                        * 2
                    ) / 2,
                    2
                ),
            ]);
        }

        $item->update([
            'total_amount' => ClaimScheduleItem::calculateTotal([
                $item->allowance_amount,
                $item->transport_amount,
                $item->fuels()->sum('amount'),
            ]),
        ]);
        $this->syncTotals($memo, $schedule);

        if ($request->input('after_save') === 'print') {
            return redirect()
                ->route('memos.claims.print', [
                    'memo' => $memo,
                    'print' => 1,
                ])
                ->with('success', 'Officer claim added.');
        }

        return back()->with('success', 'Officer claim added to the payment schedule.');
    }

    public function print(Memo $memo)
    {
        [$memo, $schedule] = $this->printData($memo);

        return view('claim-schedules.print', [
            'memo' => $memo,
            'schedule' => $schedule,
            'pdfMode' => false,
            'autoPrint' => request()->boolean('print'),
        ]);
    }

    public function download(Memo $memo)
    {
        [$memo, $schedule] = $this->printData($memo);

        return Pdf::loadView('claim-schedules.print', [
            'memo' => $memo,
            'schedule' => $schedule,
            'pdfMode' => true,
            'autoPrint' => false,
        ])->setPaper('a4', 'portrait')->download(
            $schedule->schedule_number . '-claim-forms.pdf'
        );
    }

    public function submit(Memo $memo)
    {
        abort_unless($this->supportsClaimSchedule($memo), 404);
        abort_unless($this->canEdit($memo), 403);

        $schedule = $memo->claimSchedule()->firstOrFail();
        abort_unless(
            $schedule->items()->exists(),
            422,
            'Add at least one officer claim before submitting the memo.'
        );

        $schedule->update(['status' => 'submitted']);

        return redirect()
            ->route('memos.show', $memo)
            ->with(
                'success',
                'Claim forms completed and submitted with the memo for HOD approval.'
            );
    }

    public function destroyItem(Memo $memo, ClaimScheduleItem $item)
    {
        abort_unless($this->supportsClaimSchedule($memo), 404);
        abort_unless($this->canEdit($memo), 403);
        abort_unless($item->schedule?->memo_id === $memo->id, 404);

        $schedule = $item->schedule;
        $item->delete();
        $this->syncTotals($memo, $schedule);

        return back()->with('success', 'Officer removed from the claim schedule.');
    }

    public function exportCsv(Memo $memo)
    {
        abort_unless($this->supportsClaimSchedule($memo), 404);
        abort_unless($this->canExport($memo), 403);
        abort_unless(
            $this->voucherAttached($memo),
            422,
            'Accounts must attach the payment voucher before banking CSV export.'
        );

        $schedule = $memo->claimSchedule()
            ->with(['items.fuels', 'items.fromDistrict', 'items.toDistrict'])
            ->firstOrFail();
        $filename = $schedule->schedule_number . '-banking.csv';

        return $this->streamScheduleCsv($schedule, $filename);
    }

    public function downloadPaymentScheduleCsv(Memo $memo)
    {
        abort_unless($this->supportsClaimSchedule($memo), 404);
        abort_unless($this->canExport($memo), 403);

        $schedule = $memo->claimSchedule()
            ->with(['items.fuels', 'items.fromDistrict', 'items.toDistrict'])
            ->firstOrFail();

        abort_unless(
            $schedule->items->isNotEmpty(),
            422,
            'Add at least one officer before downloading the payment schedule.'
        );

        return $this->streamPaymentScheduleCsv(
            $schedule,
            $schedule->schedule_number . '-payment-schedule.csv'
        );
    }

    private function streamPaymentScheduleCsv(
        ClaimSchedule $schedule,
        string $filename
    ) {
        return Response::streamDownload(function () use ($schedule) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, [
                'Payee',
                'Account Number',
                'Sort Code',
                'Amount',
                'Reference',
            ]);

            foreach ($schedule->items as $item) {
                fputcsv($stream, [
                    $item->officer_name,
                    $item->bank_account_number,
                    $item->bank_sort_code,
                    $item->total_amount,
                    $item->purpose ?: $schedule->purpose,
                ]);
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function streamScheduleCsv(
        ClaimSchedule $schedule,
        string $filename
    ) {
        return Response::streamDownload(function () use ($schedule) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, [
                'Officer Name',
                'Bank',
                'Branch',
                'Account Number',
                'Sort Code',
                'Primary Allowance Type',
                'Daily Rate',
                'Number of Days',
                'Allowance Amount',
                'Transport Allowance',
                'Fuel Amount',
                'GRZ Vehicles',
                'From District',
                'To District',
                'Other Allowance Type',
                'Total Amount',
                'Purpose',
            ]);

            foreach ($schedule->items as $item) {
                fputcsv($stream, [
                    $item->officer_name,
                    $item->bank_name,
                    $item->bank_branch_name,
                    $item->bank_account_number,
                    $item->bank_sort_code,
                    str_replace('_', ' ', $item->primary_allowance_type),
                    $item->primary_allowance_amount,
                    $item->days_hours,
                    $item->allowance_amount,
                    $item->transport_amount,
                    $item->fuels->sum('amount'),
                    $item->fuels->pluck('vehicle_registration')->implode('; '),
                    $item->other_from_district
                        ?: $item->fromDistrict?->name,
                    $item->other_to_district
                        ?: $item->toDistrict?->name,
                    $item->other_allowance_type,
                    $item->total_amount,
                    $item->purpose ?: $schedule->purpose,
                ]);
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function canEdit(Memo $memo): bool
    {
        $user = auth()->user();
        $atHod = $memo->currentPendingApproval()
            ->where('role_required', 'HOD')
            ->exists();
        $claimSubmitted = $memo->claimSchedule()
            ->where('status', 'submitted')
            ->exists();

        return $atHod && ! $claimSubmitted && (
            $memo->requesting_officer_id === $user->id
            || $user->hasEffectiveRole('HOD')
            || $user->isSystemAdmin()
        );
    }

    private function printData(Memo $memo): array
    {
        $this->authorizeView($memo);
        abort_unless($this->supportsClaimSchedule($memo), 404);

        $memo->load([
            'department',
            'requestingOfficer',
            'approvalActions.actionUser',
        ]);
        $schedule = $memo->claimSchedule()
            ->with([
                'items.fuels',
                'items.fromDistrict',
                'items.toDistrict',
            ])
            ->firstOrFail();

        abort_unless(
            $schedule->items->isNotEmpty(),
            422,
            'Add at least one officer claim before viewing claim forms.'
        );

        return [$memo, $schedule];
    }

    private function canExport(Memo $memo): bool
    {
        return auth()->user()->hasEffectiveRole('Director Finance')
            || auth()->user()->isSystemAdmin();
    }

    private function voucherAttached(Memo $memo): bool
    {
        return $memo->attachments()
            ->where('document_category', 'payment_voucher')
            ->exists();
    }

    private function authorizeView(Memo $memo): void
    {
        $user = auth()->user();

        abort_unless(
            $user->canViewAllTransactions()
            || $memo->requesting_officer_id === $user->id
            || (
                $user->canViewDepartmentTransactions()
                && $memo->department_id === $user->department_id
            ),
            403
        );
    }

    private function syncTotals(Memo $memo, ClaimSchedule $schedule): void
    {
        $total = (float) $schedule->items()->sum('total_amount');
        $memo->update(['estimated_amount' => $total]);
        $memo->paymentSchedule()->update(['total_amount' => $total]);
    }

    private function resolveOfficer(array &$validated): void
    {
        if ($validated['officer_source'] === 'employee') {
            $employee = Employee::with('department')->findOrFail(
                $validated['employee_id']
            );
            $validated['officer_name'] =
                $employee->first_name . ' ' . $employee->last_name;
            if (blank($validated['position'] ?? null)) {
                $validated['position'] = $employee->position;
            }
            if (blank($validated['department'] ?? null)) {
                $validated['department'] = $employee->department?->name;
            }

            $beneficiary = Beneficiary::where(
                'employee_id',
                $employee->id
            )->first();
            $validated['beneficiary_id'] = $beneficiary?->id;
        } elseif ($validated['officer_source'] === 'beneficiary') {
            $beneficiary = Beneficiary::findOrFail(
                $validated['beneficiary_id']
            );
            $validated['officer_name'] = trim(
                $beneficiary->first_name . ' ' . $beneficiary->last_name
            );
            $validated['position'] = $beneficiary->designation;
        } else {
            abort_if(
                empty($validated['external_first_name'])
                    || empty($validated['external_last_name']),
                422,
                'Enter the external beneficiary first and last name.'
            );

            $category = BeneficiaryCategory::firstOrCreate(
                ['category_name' => 'External'],
                ['is_internal' => false]
            );
            $beneficiary = Beneficiary::create([
                'category_id' => $category->id,
                'first_name' => $validated['external_first_name'],
                'last_name' => $validated['external_last_name'],
                'designation' => $validated['position'] ?? null,
                'bank_id' => $validated['bank_id'],
                'bank_branch_id' => $validated['bank_branch_id'],
                'bank_name' => $validated['bank_name'],
                'bank_branch_name' => $validated['bank_branch_name'],
                'bank_account_number' => $validated['bank_account_number'],
                'bank_sort_code' => $validated['bank_sort_code'],
            ]);
            $validated['beneficiary_id'] = $beneficiary->id;
            $validated['officer_name'] = trim(
                $beneficiary->first_name . ' ' . $beneficiary->last_name
            );
        }
    }

    private function resolveOtherDistricts(array &$validated): void
    {
        $from = District::findOrFail($validated['from_district_id']);
        $to = District::findOrFail($validated['to_district_id']);

        if ($from->is_other) {
            abort_if(
                empty($validated['other_from_district']),
                422,
                'Enter the other departure district.'
            );
        } else {
            $validated['other_from_district'] = null;
        }

        if ($to->is_other) {
            abort_if(
                empty($validated['other_to_district']),
                422,
                'Enter the other destination district.'
            );
        } else {
            $validated['other_to_district'] = null;
        }
    }

    private function resolveBankBranch(array &$validated): void
    {
        $bank = Bank::findOrFail($validated['bank_id']);
        $branch = BankBranch::where('bank_id', $bank->id)
            ->findOrFail($validated['bank_branch_id']);

        $validated['bank_name'] = $bank->name;

        if ($branch->is_other) {
            abort_if(
                empty($validated['bank_branch_name'])
                    || empty($validated['bank_sort_code']),
                422,
                'Enter the unlisted branch name and its confirmed sort code.'
            );
        } else {
            $validated['bank_branch_name'] = $branch->name;
            $validated['bank_sort_code'] = trim(
                $validated['bank_sort_code'] ?: ($branch->sort_code ?? '')
            );

            abort_if(
                $validated['bank_sort_code'] === '',
                422,
                'The selected branch has no generated sort code. Enter the confirmed sort code.'
            );
        }
    }

    public function routeDistance(
        Request $request,
        DistrictRouteService $routes
    ) {
        $validated = $request->validate([
            'from_district_id' => ['required', 'exists:districts,id'],
            'to_district_id' => ['required', 'exists:districts,id'],
        ]);

        try {
            return response()->json(
                $routes->distance(
                    District::findOrFail($validated['from_district_id']),
                    District::findOrFail($validated['to_district_id'])
                )
            );
        } catch (\RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'manual_override_required' => true,
            ], 422);
        }
    }

    private function resolveFuelDistance(
        array $fuel,
        District $from,
        District $to
    ): array {
        if (($fuel['distance_source'] ?? null) === 'manual_override') {
            abort_unless(
                isset($fuel['distance_km'])
                    && (float) $fuel['distance_km'] > 0,
                422,
                'Enter the manually confirmed road distance.'
            );

            return [
                'distance_km' => (float) $fuel['distance_km'],
                'source' => 'manual_override',
            ];
        }

        try {
            $result = app(DistrictRouteService::class)->distance($from, $to);

            return [
                'distance_km' => $result['distance_km'],
                'source' => 'route_lookup',
            ];
        } catch (\RuntimeException $exception) {
            abort(422, $exception->getMessage()
                . ' Enable manual override and enter the confirmed distance.');
        }
    }

    private function supportsClaimSchedule(Memo $memo): bool
    {
        return in_array(
            $memo->memo_type,
            config(
                'ewams.modules.administrative_payments.claim_schedule_types',
                []
            ),
            true
        );
    }

    private function nextNumber(): string
    {
        return sprintf(
            'CLM-%s-%06d',
            now()->format('Y'),
            random_int(1, 999999)
        );
    }
}
