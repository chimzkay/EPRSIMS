@extends('layouts.app')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="rounded-lg bg-green-100 px-4 py-3 text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-lg bg-red-100 px-4 py-3 text-red-800">
            <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="rounded-xl bg-gray-100 p-6 shadow">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase text-blue-700">Zimba Town Council</p>
                <h1 class="text-2xl font-bold">Officer Allowance Claim Schedule</h1>
                <p class="text-sm text-gray-600">{{ $schedule->schedule_number }} · {{ $memo->memo_number }}</p>
                <p class="mt-2"><strong>Purpose:</strong> {{ $schedule->purpose }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('memos.show', $memo) }}" class="rounded-lg bg-gray-600 px-4 py-2 text-white">Memo Workspace</a>
                @if($schedule->items->isNotEmpty())
                    <a href="{{ route('memos.claims.print', $memo) }}"
                       target="_blank"
                       class="rounded-lg bg-blue-700 px-4 py-2 text-white">
                        View Claim Forms
                    </a>
                    <a href="{{ route('memos.claims.download', $memo) }}"
                       class="rounded-lg bg-indigo-700 px-4 py-2 text-white">
                        Download PDF
                    </a>
                @endif
                @if($canExport)
                    <a href="{{ route('memos.claims.export', $memo) }}"
                       class="rounded-lg px-4 py-2 text-white {{ $voucherAttached ? 'bg-green-700' : 'bg-gray-400' }}">
                        Download Banking CSV
                    </a>
                @endif
            </div>
        </div>
    </section>

    @if($canEdit)
        <form method="POST" action="{{ route('memos.claims.items.store', $memo) }}"
              class="rounded-xl bg-gray-100 p-6 shadow"
              x-data="claimForm(@js($employees), @js($beneficiaries), @js($districts), @js($vehicles), @js($banks), @js($departments), @js($divisions))"
              @submit="captureSignature()">
            @csrf
            <h2 class="mb-4 text-lg font-bold">Add Officer Claim</h2>

            <div class="grid gap-4 md:grid-cols-3">
                <label><span class="text-sm font-medium">Officer Source</span>
                    <select name="officer_source" x-model="source" class="mt-1 w-full rounded border-gray-300" required>
                        <option value="employee">Employee Database</option>
                        <option value="beneficiary">Other Beneficiary</option>
                        <option value="external">Add New External Beneficiary</option>
                    </select>
                </label>
                <div x-show="source === 'employee'">
                    <span class="text-sm font-medium">Employee</span>
                    <select name="employee_id" x-model="employeeId" @change="selectEmployee()"
                            class="mt-1 w-full rounded border-gray-300"
                            :required="source === 'employee'">
                        <option value="">Select employee</option>
                        <template x-for="employee in employees" :key="employee.id">
                            <option :value="employee.id"
                                    x-text="`${employee.first_name} ${employee.last_name}`"></option>
                        </template>
                    </select>
                    <button type="button" @click="employeeModal = true; inlineError = ''"
                            class="mt-2 text-sm font-semibold text-blue-700 hover:underline">
                        + Add Employee
                    </button>
                </div>
                <div x-show="source === 'beneficiary'">
                    <span class="text-sm font-medium">Beneficiary</span>
                    <select name="beneficiary_id" x-model="beneficiaryId" @change="selectBeneficiary()"
                            class="mt-1 w-full rounded border-gray-300"
                            :required="source === 'beneficiary'">
                        <option value="">Select beneficiary</option>
                        <template x-for="beneficiary in beneficiaries" :key="beneficiary.id">
                            <option :value="beneficiary.id"
                                    x-text="`${beneficiary.first_name} ${beneficiary.last_name}`"></option>
                        </template>
                    </select>
                    <button type="button" @click="beneficiaryModal = true; inlineError = ''"
                            class="mt-2 text-sm font-semibold text-blue-700 hover:underline">
                        + Add External Beneficiary
                    </button>
                </div>
            </div>

            <div x-show="employeeModal" x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-gray-100 p-6 shadow-2xl"
                     @click.outside="employeeModal = false">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold">Add Employee</h3>
                            <p class="text-sm text-gray-600">The employee will be selected on this claim immediately.</p>
                        </div>
                        <button type="button" @click="employeeModal = false"
                                class="text-2xl text-gray-600">&times;</button>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <label><span class="text-sm font-medium">First Name</span>
                            <input x-model="newEmployee.first_name" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label><span class="text-sm font-medium">Last Name</span>
                            <input x-model="newEmployee.last_name" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label><span class="text-sm font-medium">Position</span>
                            <input x-model="newEmployee.position" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label><span class="text-sm font-medium">Employee Type</span>
                            <select x-model="newEmployee.employee_type" class="mt-1 w-full rounded border-gray-300">
                                <option value="staff">Staff</option>
                                <option value="councillor">Councillor</option>
                                <option value="committee">Committee Member</option>
                            </select>
                        </label>
                        <label><span class="text-sm font-medium">Department</span>
                            <select x-model="newEmployee.department_id" class="mt-1 w-full rounded border-gray-300">
                                <option value="">Select department</option>
                                <template x-for="item in departments" :key="item.id">
                                    <option :value="item.id" x-text="item.name"></option>
                                </template>
                            </select>
                        </label>
                        <label><span class="text-sm font-medium">Division</span>
                            <select x-model="newEmployee.division_id" class="mt-1 w-full rounded border-gray-300">
                                <option value="">No division</option>
                                <template x-for="item in divisions" :key="item.id">
                                    <option :value="item.id" x-text="item.name"></option>
                                </template>
                            </select>
                        </label>
                    </div>
                    <p x-show="inlineError" class="mt-4 rounded bg-red-100 p-3 text-sm text-red-800"
                       x-text="inlineError"></p>
                    <div class="mt-6 flex justify-end gap-2">
                        <button type="button" @click="employeeModal = false"
                                class="rounded border border-gray-400 bg-white px-4 py-2 font-semibold">Cancel</button>
                        <button type="button" @click="saveEmployee()" :disabled="inlineSaving"
                                class="rounded bg-blue-700 px-4 py-2 font-semibold text-white disabled:opacity-50">
                            <span x-text="inlineSaving ? 'Adding...' : 'Add and Select Employee'"></span>
                        </button>
                    </div>
                </div>
            </div>

            <div x-show="beneficiaryModal" x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-gray-100 p-6 shadow-2xl"
                     @click.outside="beneficiaryModal = false">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold">Add External Beneficiary</h3>
                            <p class="text-sm text-gray-600">Add identity and banking details once, then reuse the beneficiary.</p>
                        </div>
                        <button type="button" @click="beneficiaryModal = false"
                                class="text-2xl text-gray-600">&times;</button>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <label><span class="text-sm font-medium">First Name</span>
                            <input x-model="newBeneficiary.first_name" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label><span class="text-sm font-medium">Last Name</span>
                            <input x-model="newBeneficiary.last_name" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label><span class="text-sm font-medium">Institution</span>
                            <input x-model="newBeneficiary.institution_name" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label><span class="text-sm font-medium">Designation</span>
                            <input x-model="newBeneficiary.designation" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label><span class="text-sm font-medium">NRC Number</span>
                            <input x-model="newBeneficiary.nrc_number" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label><span class="text-sm font-medium">Phone</span>
                            <input x-model="newBeneficiary.phone" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label><span class="text-sm font-medium">Bank</span>
                            <select x-model="newBeneficiary.bank_id" @change="resetNewBeneficiaryBranch()"
                                    class="mt-1 w-full rounded border-gray-300">
                                <option value="">Select bank</option>
                                <template x-for="bank in banks" :key="bank.id">
                                    <option :value="bank.id" x-text="bank.name"></option>
                                </template>
                            </select>
                        </label>
                        <label><span class="text-sm font-medium">Branch</span>
                            <select x-model="newBeneficiary.bank_branch_id" @change="selectNewBeneficiaryBranch()"
                                    class="mt-1 w-full rounded border-gray-300">
                                <option value="">Select branch</option>
                                <template x-for="branch in newBeneficiaryBranches" :key="branch.id">
                                    <option :value="branch.id" x-text="branch.name"></option>
                                </template>
                            </select>
                        </label>
                        <label x-show="newBeneficiaryBranch?.is_other">
                            <span class="text-sm font-medium">Unlisted Branch Name</span>
                            <input x-model="newBeneficiary.bank_branch_name" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label><span class="text-sm font-medium">Account Number</span>
                            <input x-model="newBeneficiary.bank_account_number" class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label><span class="text-sm font-medium">Sort Code</span>
                            <input x-model="newBeneficiary.bank_sort_code" class="mt-1 w-full rounded border-gray-300">
                            <span class="mt-1 block text-xs text-gray-600">Generated from branch and editable.</span>
                        </label>
                    </div>
                    <p x-show="inlineError" class="mt-4 rounded bg-red-100 p-3 text-sm text-red-800"
                       x-text="inlineError"></p>
                    <div class="mt-6 flex justify-end gap-2">
                        <button type="button" @click="beneficiaryModal = false"
                                class="rounded border border-gray-400 bg-white px-4 py-2 font-semibold">Cancel</button>
                        <button type="button" @click="saveBeneficiary()" :disabled="inlineSaving"
                                class="rounded bg-blue-700 px-4 py-2 font-semibold text-white disabled:opacity-50">
                            <span x-text="inlineSaving ? 'Adding...' : 'Add and Select Beneficiary'"></span>
                        </button>
                    </div>
                </div>
            </div>

            <div x-show="source === 'external'" class="mt-4 grid gap-4 md:grid-cols-2">
                <label><span class="text-sm font-medium">First Name</span>
                    <input name="external_first_name" class="mt-1 w-full rounded border-gray-300">
                </label>
                <label><span class="text-sm font-medium">Last Name</span>
                    <input name="external_last_name" class="mt-1 w-full rounded border-gray-300">
                </label>
            </div>

            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <label><span class="text-sm font-medium">Position</span>
                    <input name="position" x-model="position" class="mt-1 w-full rounded border-gray-300">
                </label>
                <label><span class="text-sm font-medium">Department (editable)</span>
                    <input name="department" x-model="department" class="mt-1 w-full rounded border-gray-300">
                    <span class="mt-1 block text-xs text-gray-600">
                        Loaded from the employee database. Correct it here if necessary.
                    </span>
                </label>
                <label><span class="text-sm font-medium">Claim Date</span>
                    <input type="date" name="claim_date" class="mt-1 w-full rounded border-gray-300">
                </label>
            </div>

            @if($schedule->items->isEmpty())
                <label class="mt-4 block">
                    <span class="text-sm font-medium">Purpose of Claim</span>
                    <textarea name="purpose" rows="2" maxlength="300" required
                              class="mt-1 w-full rounded border-gray-300">{{ old('purpose', $schedule->purpose) }}</textarea>
                    <span class="mt-1 block text-xs text-gray-600">
                        This purpose will apply automatically to every officer added to this claim schedule.
                    </span>
                </label>
            @else
                <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3">
                    <p class="text-sm font-medium text-blue-900">Purpose of Claim</p>
                    <p class="mt-1 text-sm text-blue-800">{{ $schedule->purpose }}</p>
                    <p class="mt-1 text-xs text-blue-700">
                        The same purpose will be used automatically for this officer.
                    </p>
                </div>
            @endif

            <h3 class="mb-2 mt-6 font-semibold">Travel Route</h3>
            <div class="grid gap-4 md:grid-cols-2">
                <label><span class="text-sm font-medium">From Station / District</span>
                    <select name="from_district_id" x-model="fromDistrict" @change="lookupDistance()"
                            class="mt-1 w-full rounded border-gray-300" required>
                        <option value="">Select district</option>
                        @foreach($districts as $district)
                            <option value="{{ $district->id }}">
                                {{ $district->name }}{{ $district->province ? ' - '.$district->province : '' }}{{ $district->is_other ? '' : ' ('.$district->council_type.')' }}
                            </option>
                        @endforeach
                    </select>
                    <input x-show="isOtherDistrict(fromDistrict)" name="other_from_district"
                           class="mt-2 w-full rounded border-gray-300" placeholder="Enter departure district">
                </label>
                <label><span class="text-sm font-medium">To District</span>
                    <select name="to_district_id" x-model="toDistrict" @change="lookupDistance()"
                            class="mt-1 w-full rounded border-gray-300" required>
                        <option value="">Select district</option>
                        @foreach($districts as $district)
                            <option value="{{ $district->id }}">
                                {{ $district->name }}{{ $district->province ? ' - '.$district->province : '' }}{{ $district->is_other ? '' : ' ('.$district->council_type.')' }}
                            </option>
                        @endforeach
                    </select>
                    <input x-show="isOtherDistrict(toDistrict)" name="other_to_district"
                           class="mt-2 w-full rounded border-gray-300" placeholder="Enter destination district">
                </label>
            </div>
            <div x-show="routeStatus || routeError" x-cloak
                 class="mt-3 rounded-lg border border-gray-300 bg-gray-100 px-4 py-3 text-sm">
                <p x-show="routeStatus" class="font-medium text-gray-800" x-text="routeStatus"></p>
                <p x-show="routeError" class="text-amber-800" x-text="routeError"></p>
            </div>

            <h3 class="mb-2 mt-6 font-semibold">Type of Claim</h3>
            <p class="mb-3 text-sm text-gray-600">
                Select the allowance claim being made for this officer.
            </p>
            <div class="grid gap-4 md:grid-cols-3">
                <label><span class="text-sm font-medium">Claim Type</span>
                    <select name="primary_allowance_type" x-model="primaryType"
                            class="mt-1 w-full rounded border-gray-300" required>
                        <option value="">Select claim type</option>
                        <option value="subsistence">Subsistence</option>
                        <option value="councillors_allowance">Councillors Allowances</option>
                        <option value="sitting_allowance">Sitting Allowance</option>
                        <option value="transport_refund">Transport Refund</option>
                        <option value="out_of_pocket">Out of Pocket</option>
                        <option value="lunch">Lunch Allowance</option>
                        <option value="other">Other Allowance</option>
                    </select>
                </label>
                <label><span class="text-sm font-medium">Daily Rate (ZMW)</span>
                    <input type="number" step="0.01" min="0.01" name="primary_allowance_amount"
                           x-model.number="primaryAmount" class="mt-1 w-full rounded border-gray-300" required>
                    <span class="mt-1 block text-xs text-gray-600">
                        The officer's entitlement for one day.
                    </span>
                </label>
                <label x-show="primaryType === 'other'"><span class="text-sm font-medium">Specify Other Allowance for Audit</span>
                    <input name="other_allowance_type" class="mt-1 w-full rounded border-gray-300">
                </label>
                <label><span class="text-sm font-medium">Transport Allowance (Optional)</span>
                    <input type="number" step="0.01" min="0" name="transport_amount"
                           x-model.number="transportAmount" class="mt-1 w-full rounded border-gray-300">
                </label>
                <label><span class="text-sm font-medium">Days</span>
                    <input type="number" step="0.5" min="0.5" name="days_hours"
                           x-model.number="days" value="1"
                           class="mt-1 w-full rounded border-gray-300" required>
                </label>
                <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3">
                    <span class="text-sm font-medium text-blue-900">Allowance Amount</span>
                    <p class="mt-1 font-bold text-blue-900">
                        ZMW <span x-text="allowanceAmount.toFixed(2)"></span>
                    </p>
                    <span class="text-xs text-blue-700">Daily rate × days</span>
                </div>
            </div>

            <div class="mt-6 rounded-lg border border-amber-300 bg-amber-100 p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-semibold">GRZ Vehicle Fuel</h3>
                        <p class="text-sm">Add one row for every GRZ vehicle used. Fuel is not available without a GRZ vehicle.</p>
                    </div>
                    <button type="button" @click="addFuel()" class="rounded bg-amber-700 px-3 py-2 text-white">Add Vehicle</button>
                </div>
                <template x-for="(fuel, index) in fuels" :key="fuel.key">
                    <div class="mt-4 grid gap-3 rounded bg-gray-100 p-3 md:grid-cols-5">
                        <label><span class="text-xs font-medium">GRZ Vehicle</span>
                            <select :name="`fuels[${index}][vehicle_id]`" x-model="fuel.vehicle_id"
                                    @change="selectVehicle(fuel)" class="mt-1 w-full rounded border-gray-300">
                                <option value="">Manual registration</option>
                                <template x-for="vehicle in vehicles" :key="vehicle.id">
                                    <option :value="vehicle.id" x-text="vehicle.registration_number"></option>
                                </template>
                            </select>
                        </label>
                        <label><span class="text-xs font-medium">Registration</span>
                            <input :name="`fuels[${index}][vehicle_registration]`" x-model="fuel.vehicle_registration"
                                   class="mt-1 w-full rounded border-gray-300" required>
                        </label>
                        <label><span class="text-xs font-medium">Distance (km)</span>
                            <input type="hidden" :name="`fuels[${index}][distance_source]`"
                                   :value="manualDistance ? 'manual_override' : 'route_lookup'">
                            <input x-show="!manualDistance" type="number" step="0.01"
                                   :name="manualDistance ? null : `fuels[${index}][distance_km]`"
                                   x-model.number="fuel.distance_km" readonly
                                   class="mt-1 w-full rounded border-gray-300 bg-gray-200">
                            <input x-show="manualDistance" type="number" step="0.01" min="0.01"
                                   :name="manualDistance ? `fuels[${index}][distance_km]` : null"
                                   x-model.number="fuel.distance_km" :required="manualDistance"
                                   class="mt-1 w-full rounded border-gray-300">
                            <span x-show="manualDistance" class="mt-1 block text-xs text-amber-700">
                                Enter a verified route or vehicle-log distance.
                            </span>
                        </label>
                        <label><span class="text-xs font-medium">Pump Price</span>
                            <input type="number" step="0.01" min="0.01" :name="`fuels[${index}][pump_price]`"
                                   x-model.number="fuel.pump_price" class="mt-1 w-full rounded border-gray-300" required>
                        </label>
                        <div class="flex items-end justify-between">
                            <strong class="pb-2">ZMW <span x-text="fuelAmount(fuel).toFixed(2)"></span></strong>
                            <button type="button" @click="removeFuel(index)" class="mb-1 rounded bg-red-600 px-2 py-1 text-white">Remove</button>
                        </div>
                    </div>
                </template>
            </div>

            <h3 class="mb-2 mt-6 font-semibold">Banking Details</h3>
            <div class="grid gap-4 md:grid-cols-4">
                <label><span class="text-sm font-medium">Bank</span>
                    <select name="bank_id" x-model="bankId" @change="branchId=''; sortCode=''; branchName=''"
                            class="mt-1 w-full rounded border-gray-300" required>
                        <option value="">Select bank</option>
                        <template x-for="bank in banks" :key="bank.id">
                            <option :value="bank.id" x-text="bank.name"></option>
                        </template>
                    </select>
                </label>
                <label><span class="text-sm font-medium">Branch</span>
                    <select name="bank_branch_id" x-model="branchId" @change="selectBranch()"
                            class="mt-1 w-full rounded border-gray-300" required>
                        <option value="">Select branch</option>
                        <template x-for="branch in availableBranches" :key="branch.id">
                            <option :value="branch.id" x-text="branch.name"></option>
                        </template>
                    </select>
                </label>
                <label><span class="text-sm font-medium">Account Number</span>
                    <input name="bank_account_number" x-model="accountNumber" class="mt-1 w-full rounded border-gray-300" required>
                </label>
                <label><span class="text-sm font-medium">Sort Code</span>
                    <input name="bank_sort_code" x-model="sortCode" class="mt-1 w-full rounded border-gray-300" required>
                    <span class="mt-1 block text-xs text-gray-600">
                        Generated from the selected branch. The requesting officer may correct it before submission.
                    </span>
                </label>
            </div>
            <label x-show="selectedBranch?.is_other" class="mt-4 block max-w-md">
                <span class="text-sm font-medium">Unlisted Branch Name</span>
                <input name="bank_branch_name" x-model="branchName"
                       :required="selectedBranch?.is_other"
                       class="mt-1 w-full rounded border-gray-300">
            </label>
            <p x-show="selectedBranch && !selectedBranch.is_other"
               class="mt-2 text-sm text-green-800">
                Branch sort code generated automatically. Review and edit it if a correction is required.
            </p>

            <h3 class="mb-2 mt-6 font-semibold">Officer Signature</h3>
            <div class="flex gap-4">
                <label><input type="radio" name="signature_type" value="system" x-model="signatureType"> System-generated</label>
                <label><input type="radio" name="signature_type" value="drawn" x-model="signatureType"> Signature pad</label>
            </div>
            <div x-show="signatureType === 'drawn'" class="mt-3">
                <canvas x-ref="pad" width="520" height="150" class="max-w-full touch-none rounded border bg-white"
                        @pointerdown="startSignature($event)" @pointermove="drawSignature($event)"
                        @pointerup="drawing=false" @pointerleave="drawing=false"></canvas>
                <input type="hidden" name="signature_data" x-model="signatureData">
            </div>

            <p class="mt-5 text-right text-lg font-bold">Officer Total: ZMW <span x-text="grandTotal.toFixed(2)"></span></p>
            <div class="mt-4 flex flex-wrap justify-end gap-3">
                <button name="after_save" value="stay"
                        class="rounded-lg bg-blue-700 px-6 py-3 font-semibold text-white">
                    Add Officer Claim
                </button>
                <button name="after_save" value="print"
                        class="rounded-lg bg-green-700 px-6 py-3 font-semibold text-white">
                    Add and Print
                </button>
            </div>
        </form>
    @elseif($schedule->status === 'submitted')
        <div class="rounded-xl border border-green-300 bg-green-100 p-5 text-green-900 shadow">
            <strong>Claim forms submitted.</strong>
            The officer claims are locked and are now attached to the memo approval workflow.
        </div>
    @endif

    <div class="overflow-x-auto rounded-xl bg-gray-100 shadow">
        <table class="min-w-[1800px] w-full text-sm">
            <thead class="bg-blue-950 text-white">
                <tr>
                    <th class="p-3">Officer</th><th class="p-3">Route</th><th class="p-3">Primary Allowance</th>
                    <th class="p-3">Transport</th><th class="p-3">GRZ Vehicle Fuel</th><th class="p-3">Bank / Branch</th>
                    <th class="p-3">Account</th><th class="p-3">Sort Code</th><th class="p-3">Total</th>
                    <th class="p-3">Signature</th>@if($canEdit)<th class="p-3">Action</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($schedule->items as $item)
                    <tr class="border-b">
                        <td class="p-3"><strong>{{ $item->officer_name }}</strong><br>{{ $item->position }}</td>
                        <td class="p-3">{{ $item->other_from_district ?: $item->fromDistrict?->name }} to {{ $item->other_to_district ?: $item->toDistrict?->name }}</td>
                        <td class="p-3">{{ ucwords(str_replace('_', ' ', $item->primary_allowance_type)) }}
                            @if($item->other_allowance_type)<br><small>{{ $item->other_allowance_type }}</small>@endif
                            <br><small>Rate: ZMW {{ number_format($item->primary_allowance_amount, 2) }}
                                × {{ number_format($item->days_hours, 2) }} days</small>
                            <br><strong>ZMW {{ number_format($item->allowance_amount, 2) }}</strong></td>
                        <td class="p-3 text-right">{{ number_format($item->transport_amount, 2) }}</td>
                        <td class="p-3">
                            @foreach($item->fuels as $fuel)
                                <div>{{ $fuel->vehicle_registration }}: ZMW {{ number_format($fuel->amount, 2) }}</div>
                            @endforeach
                        </td>
                        <td class="p-3">{{ $item->bank_name }}<br><small>{{ $item->bank_branch_name }}</small></td><td class="p-3">{{ $item->bank_account_number }}</td>
                        <td class="p-3">{{ $item->bank_sort_code }}</td>
                        <td class="p-3 text-right font-bold">{{ number_format($item->total_amount, 2) }}</td>
                        <td class="p-3">
                            @if($item->signature_type === 'drawn')
                                <img src="{{ $item->signature_data }}" class="h-12 w-32 object-contain" alt="Signature">
                            @else
                                <small class="italic">Digitally signed<br>{{ $item->officer_name }}</small>
                            @endif
                        </td>
                        @if($canEdit)<td class="p-3">
                            <form method="POST" action="{{ route('memos.claims.items.destroy', [$memo, $item]) }}">
                                @csrf @method('DELETE')
                                <button class="rounded bg-red-600 px-3 py-1 text-white">Remove</button>
                            </form>
                        </td>@endif
                    </tr>
                @empty
                    <tr><td colspan="11" class="p-8 text-center">No officer claims added.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr class="font-bold"><td colspan="8" class="p-3 text-right">Grand Total</td>
                <td class="p-3 text-right">ZMW {{ number_format($schedule->total_amount, 2) }}</td><td colspan="2"></td></tr></tfoot>
        </table>
    </div>

    @if($schedule->items->isNotEmpty())
        <section class="rounded-xl bg-gray-100 p-6 shadow">
            <h2 class="text-lg font-bold">Completed Officer Claims</h2>
            <p class="mt-1 text-sm text-gray-600">
                Each officer prints on an individual A4 claim form. Multiple claims can be viewed by scrolling.
            </p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('memos.claims.print', $memo) }}"
                   target="_blank"
                   class="rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white">
                    View Claim Forms
                </a>
                <a href="{{ route('memos.claims.print', ['memo' => $memo, 'print' => 1]) }}"
                   target="_blank"
                   class="rounded-lg bg-gray-700 px-5 py-3 font-semibold text-white">
                    Print Claim Forms
                </a>
                <a href="{{ route('memos.claims.download', $memo) }}"
                   class="rounded-lg bg-indigo-700 px-5 py-3 font-semibold text-white">
                    Download Claim Forms
                </a>
                @if($canEdit)
                    <form method="POST" action="{{ route('memos.claims.submit', $memo) }}">
                        @csrf
                        <button class="rounded-lg bg-green-700 px-5 py-3 font-semibold text-white">
                            Submit Memo for Approval
                        </button>
                    </form>
                @else
                    <a href="{{ route('memos.show', $memo) }}"
                       class="rounded-lg bg-green-700 px-5 py-3 font-semibold text-white">
                        Open Memo Approval
                    </a>
                @endif
            </div>
        </section>
    @endif
</div>

<script>
function claimForm(employees, beneficiaries, districts, vehicles, banks, departments, divisions) {
    return {
        employees, beneficiaries, districts, vehicles, banks, departments, divisions,
        source: 'employee',
        employeeId: '', beneficiaryId: '', position: '', department: '',
        bankId: '', branchId: '', branchName: '', accountNumber: '', sortCode: '',
        fromDistrict: '', toDistrict: '',
        primaryType: '', primaryAmount: 0, days: 1, transportAmount: 0, fuels: [],
        routeDistance: null, routeStatus: '', routeError: '', routeLoading: false,
        manualDistance: false,
        employeeModal: false, beneficiaryModal: false,
        inlineSaving: false, inlineError: '',
        newEmployee: {
            first_name: '', last_name: '', position: '',
            employee_type: 'staff', department_id: '', division_id: ''
        },
        newBeneficiary: {
            first_name: '', last_name: '', institution_name: '', designation: '',
            nrc_number: '', phone: '', bank_id: '', bank_branch_id: '',
            bank_branch_name: '', bank_account_number: '', bank_sort_code: ''
        },
        signatureType: 'system', signatureData: '', drawing: false,
        selectEmployee() {
            const item = this.employees.find(v => String(v.id) === String(this.employeeId));
            this.position = item?.position || ''; this.department = item?.department?.name || '';
        },
        selectBeneficiary() {
            const item = this.beneficiaries.find(v => String(v.id) === String(this.beneficiaryId));
            this.position = item?.designation || '';
            this.bankId = item?.bank_id ? String(item.bank_id) : '';
            this.branchId = item?.bank_branch_id ? String(item.bank_branch_id) : '';
            this.accountNumber = item?.bank_account_number || ''; this.sortCode = item?.bank_sort_code || '';
            this.branchName = item?.bank_branch_name || '';
        },
        get selectedBank() { return this.banks.find(v => String(v.id) === String(this.bankId)); },
        get availableBranches() { return this.selectedBank?.branches || []; },
        get selectedBranch() { return this.availableBranches.find(v => String(v.id) === String(this.branchId)); },
        get newBeneficiaryBank() {
            return this.banks.find(v => String(v.id) === String(this.newBeneficiary.bank_id));
        },
        get newBeneficiaryBranches() {
            return this.newBeneficiaryBank?.branches || [];
        },
        get newBeneficiaryBranch() {
            return this.newBeneficiaryBranches.find(
                v => String(v.id) === String(this.newBeneficiary.bank_branch_id)
            );
        },
        selectBranch() {
            const branch = this.selectedBranch;
            if (!branch) return;
            this.sortCode = branch.sort_code || '';
            this.branchName = branch.is_other ? '' : branch.name;
        },
        resetNewBeneficiaryBranch() {
            this.newBeneficiary.bank_branch_id = '';
            this.newBeneficiary.bank_branch_name = '';
            this.newBeneficiary.bank_sort_code = '';
        },
        selectNewBeneficiaryBranch() {
            const branch = this.newBeneficiaryBranch;
            if (!branch) return;
            this.newBeneficiary.bank_sort_code = branch.sort_code || '';
            this.newBeneficiary.bank_branch_name = branch.is_other ? '' : branch.name;
        },
        async saveEmployee() {
            this.inlineSaving = true;
            this.inlineError = '';
            try {
                const result = await this.postInline(
                    @js(route('memos.claims.employees.store', $memo)),
                    this.newEmployee
                );
                this.employees.push(result.employee);
                this.employees.sort((a, b) =>
                    `${a.first_name} ${a.last_name}`.localeCompare(
                        `${b.first_name} ${b.last_name}`
                    )
                );
                this.source = 'employee';
                this.employeeId = String(result.employee.id);
                this.selectEmployee();
                this.employeeModal = false;
                this.newEmployee = {
                    first_name: '', last_name: '', position: '',
                    employee_type: 'staff', department_id: '', division_id: ''
                };
            } catch (error) {
                this.inlineError = error.message;
            } finally {
                this.inlineSaving = false;
            }
        },
        async saveBeneficiary() {
            this.inlineSaving = true;
            this.inlineError = '';
            try {
                const result = await this.postInline(
                    @js(route('memos.claims.beneficiaries.store', $memo)),
                    this.newBeneficiary
                );
                this.beneficiaries.push(result.beneficiary);
                this.beneficiaries.sort((a, b) =>
                    `${a.first_name} ${a.last_name}`.localeCompare(
                        `${b.first_name} ${b.last_name}`
                    )
                );
                this.source = 'beneficiary';
                this.beneficiaryId = String(result.beneficiary.id);
                this.selectBeneficiary();
                this.beneficiaryModal = false;
                this.newBeneficiary = {
                    first_name: '', last_name: '', institution_name: '',
                    designation: '', nrc_number: '', phone: '', bank_id: '',
                    bank_branch_id: '', bank_branch_name: '',
                    bank_account_number: '', bank_sort_code: ''
                };
            } catch (error) {
                this.inlineError = error.message;
            } finally {
                this.inlineSaving = false;
            }
        },
        async postInline(url, payload) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': @js(csrf_token()),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });
            const result = await response.json();
            if (!response.ok) {
                const validationMessage = result.errors
                    ? Object.values(result.errors).flat()[0]
                    : null;
                throw new Error(validationMessage || result.message || 'The record could not be added.');
            }
            return result;
        },
        isOtherDistrict(id) {
            return this.districts.find(v => String(v.id) === String(id))?.is_other || false;
        },
        addFuel() {
            this.fuels.push({
                key: Date.now()+Math.random(),
                vehicle_id: '',
                vehicle_registration: '',
                distance_km: this.routeDistance ?? '',
                pump_price: 0
            });
        },
        async lookupDistance() {
            this.routeStatus = '';
            this.routeError = '';
            this.routeDistance = null;
            if (!this.fromDistrict || !this.toDistrict) return;

            if (this.isOtherDistrict(this.fromDistrict) || this.isOtherDistrict(this.toDistrict)) {
                this.enableManualDistance('Automatic routing is unavailable for Other District.');
                return;
            }

            this.routeLoading = true;
            this.manualDistance = false;
            try {
                const url = new URL(@js(route('memos.claims.route-distance')), window.location.origin);
                url.searchParams.set('from_district_id', this.fromDistrict);
                url.searchParams.set('to_district_id', this.toDistrict);
                const response = await fetch(url, {
                    headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Road distance could not be calculated.');

                this.routeDistance = Number(result.distance_km);
                this.fuels.forEach(fuel => fuel.distance_km = this.routeDistance);
                this.routeStatus = `Road distance: ${this.routeDistance.toFixed(2)} km (${result.cached ? 'saved route' : 'new route lookup'}).`;
            } catch (error) {
                this.enableManualDistance(error.message);
            } finally {
                this.routeLoading = false;
            }
        },
        enableManualDistance(message) {
            this.manualDistance = true;
            this.fuels.forEach(fuel => fuel.distance_km = '');
            this.routeError = `${message} Manual distance entry has been enabled.`;
        },
        removeFuel(index) { this.fuels.splice(index, 1); },
        selectVehicle(fuel) {
            const vehicle = this.vehicles.find(v => String(v.id) === String(fuel.vehicle_id));
            if (vehicle) fuel.vehicle_registration = vehicle.registration_number;
        },
        fuelAmount(fuel) { return ((Number(fuel.distance_km)||0) * 1.1 * (Number(fuel.pump_price)||0) * 2) / 2; },
        get fuelTotal() { return this.fuels.reduce((sum, fuel) => sum + this.fuelAmount(fuel), 0); },
        get allowanceAmount() { return (Number(this.primaryAmount)||0) * (Number(this.days)||0); },
        get grandTotal() { return this.allowanceAmount + (Number(this.transportAmount)||0) + this.fuelTotal; },
        point(event) { const r=this.$refs.pad.getBoundingClientRect(); return {x:(event.clientX-r.left)*(this.$refs.pad.width/r.width),y:(event.clientY-r.top)*(this.$refs.pad.height/r.height)}; },
        startSignature(event) { this.drawing=true; const c=this.$refs.pad.getContext('2d'),p=this.point(event); c.beginPath(); c.moveTo(p.x,p.y); },
        drawSignature(event) { if(!this.drawing)return; const c=this.$refs.pad.getContext('2d'),p=this.point(event); c.lineWidth=2;c.lineCap='round';c.lineTo(p.x,p.y);c.stroke(); },
        captureSignature() { if(this.signatureType==='drawn') this.signatureData=this.$refs.pad.toDataURL('image/png'); }
    };
}
</script>
@endsection
