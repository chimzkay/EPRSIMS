@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl"
     x-data="memoCreator(@js($modules))">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Create Memo</h1>
            <p class="text-sm text-gray-600">Select a type and EWAMS will prepare the required supporting record.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="text-blue-700 hover:underline">Back to Dashboard</a>
    </div>

    @if($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-red-800">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('memos.store') }}"
          enctype="multipart/form-data"
          autocomplete="off"
          class="space-y-6 rounded-xl bg-white p-6 shadow">
        @csrf

        <div class="grid gap-5 md:grid-cols-2">
            <label>
                <span class="mb-1 block font-medium">Module</span>
                <select name="module_key"
                        x-ref="moduleSelect"
                        x-model="moduleKey"
                        @change="changeModule"
                        autocomplete="off"
                        class="w-full rounded-lg border-gray-300"
                        required>
                    <option value="">Select module</option>
                    @foreach($modules as $module)
                        <option value="{{ $module['key'] }}">{{ $module['name'] }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                <span class="mb-1 block font-medium">Memo Type</span>
                <select name="memo_type"
                        x-ref="memoTypeSelect"
                        x-model="memoType"
                        :disabled="!selectedModule"
                        autocomplete="off"
                        class="w-full rounded-lg border-gray-300 disabled:bg-gray-100"
                        required>
                    <option value="">Select memo type</option>
                    <template x-for="type in memoTypes" :key="type">
                        <option :value="type" x-text="type"></option>
                    </template>
                </select>
            </label>
        </div>

        <div x-show="selectedModule" class="rounded-lg border border-blue-200 bg-blue-50 p-4">
            <p class="font-semibold text-blue-900">EWAMS will create</p>
            <p class="text-sm text-blue-800" x-text="artifactLabel"></p>
            <p class="mt-1 text-xs text-blue-700" x-show="inputMethod" x-text="'Input method: ' + inputMethod"></p>
        </div>

        <div x-show="isProcurement" x-cloak
             class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-blue-900">
            <p class="font-semibold">Procurement Office Classification</p>
            <p class="mt-1 text-sm">
                Describe the requirement without selecting a procurement
                category or method. Procurement Office will classify it and
                determine whether e-GP is mandatory.
            </p>
        </div>

        <div x-show="isFuelDrawing" x-cloak
             class="rounded-xl border border-amber-300 bg-amber-50 p-5">
            <h2 class="text-lg font-semibold text-amber-950">
                Fuel Drawing Details
            </h2>
            <p class="mt-1 text-sm text-amber-800">
                Use this only for fuel already purchased and held by Stores or a fueling station. The request goes directly to the Council Secretary.
            </p>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <label class="md:col-span-2">
                    <span class="mb-1 block font-medium">Activity / Purpose</span>
                    <input name="fuel_activity"
                           value="{{ old('fuel_activity') }}"
                           :required="isFuelDrawing"
                           class="w-full rounded-lg border-gray-300"
                           placeholder="Activity for which the fuel will be drawn">
                </label>
                <label>
                    <span class="mb-1 block font-medium">Fuel Held At</span>
                    <select name="fuel_source"
                            :required="isFuelDrawing"
                            class="w-full rounded-lg border-gray-300">
                        <option value="">Select location</option>
                        <option @selected(old('fuel_source') === 'Stores Office')>Stores Office</option>
                        <option @selected(old('fuel_source') === 'Fueling Station')>Fueling Station</option>
                    </select>
                </label>
                <label>
                    <span class="mb-1 block font-medium">Drawing Date</span>
                    <input type="date"
                           name="fuel_request_date"
                           value="{{ old('fuel_request_date', now()->toDateString()) }}"
                           :required="isFuelDrawing"
                           class="w-full rounded-lg border-gray-300">
                </label>
                <label>
                    <span class="mb-1 block font-medium">Driver / Responsible Officer</span>
                    <input name="fuel_driver"
                           value="{{ old('fuel_driver') }}"
                           :required="isFuelDrawing"
                           class="w-full rounded-lg border-gray-300">
                </label>
                <label>
                    <span class="mb-1 block font-medium">Vehicle / Equipment Registration</span>
                    <input name="fuel_vehicle_registration"
                           value="{{ old('fuel_vehicle_registration') }}"
                           :required="isFuelDrawing"
                           class="w-full rounded-lg border-gray-300">
                </label>
                <label>
                    <span class="mb-1 block font-medium">Fuel Type</span>
                    <select name="fuel_type"
                            :required="isFuelDrawing"
                            class="w-full rounded-lg border-gray-300">
                        <option value="">Select fuel type</option>
                        @foreach(['Diesel', 'Petrol', 'Lubricant', 'Other'] as $fuelType)
                            <option value="{{ $fuelType }}" @selected(old('fuel_type') === $fuelType)>
                                {{ $fuelType }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="mb-1 block font-medium">Quantity (Litres)</span>
                    <input type="number"
                           step="0.01"
                           min="0.01"
                           name="fuel_litres"
                           value="{{ old('fuel_litres') }}"
                           :required="isFuelDrawing"
                           class="w-full rounded-lg border-gray-300">
                </label>
            </div>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            <label class="md:col-span-2">
                <span class="mb-1 block font-medium">Subject</span>
                <input name="subject" value="{{ old('subject') }}"
                       class="w-full rounded-lg border-gray-300"
                       placeholder="REQUEST FOR FUNDS TO..." required>
            </label>
            <label class="md:col-span-2">
                <span class="mb-1 block font-medium">Purpose / Description</span>
                <textarea name="description" rows="4" class="w-full rounded-lg border-gray-300" required>{{ old('description') }}</textarea>
            </label>
        </div>

        <div x-show="isAdministrativePayments" x-cloak
             class="rounded-xl border border-blue-200 bg-blue-50 p-4">
            <h2 class="font-semibold text-blue-950">
                Administrative Payment Documents
            </h2>
            <p class="mt-1 text-sm text-blue-800">
                Upload the invitation and any supporting planning documents.
            </p>

            <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-lg border border-blue-200 bg-white p-3">
                    <span class="block text-sm font-medium">
                        Invitation Letter (Optional)
                    </span>
                    <p class="mt-1 text-xs text-gray-600">
                        PDF, Word, JPG or PNG.
                    </p>
                    <input id="invitation-letter-upload"
                           type="file" name="invitation_letter"
                           accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                           @change="selectUpload('invitation_letter', $event)"
                           class="sr-only">
                    <p class="mt-2 truncate text-xs text-gray-600"
                       x-text="uploadName('invitation_letter')"></p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <label for="invitation-letter-upload"
                               class="cursor-pointer rounded bg-blue-700 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-800">
                            Upload Invitation
                        </label>
                        <button type="button"
                                @click="viewUpload('invitation_letter')"
                                :disabled="!hasUpload('invitation_letter')"
                                class="rounded bg-emerald-700 px-2.5 py-1.5 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-300">
                            View Upload
                        </button>
                    </div>
                </div>

                <div class="rounded-lg border border-blue-200 bg-white p-3">
                    <span class="block text-sm font-medium">Memo (Optional)</span>
                    <p class="mt-1 text-xs text-gray-600">
                        PDF, Word, JPG or PNG.
                    </p>
                    <input id="administrative-memo-upload"
                           type="file" name="administrative_memo"
                           accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                           @change="selectUpload('administrative_memo', $event)"
                           class="sr-only">
                    <p class="mt-2 truncate text-xs text-gray-600"
                       x-text="uploadName('administrative_memo')"></p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <label for="administrative-memo-upload"
                               class="cursor-pointer rounded bg-blue-700 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-800">
                            Upload Memo
                        </label>
                        <button type="button"
                                @click="viewUpload('administrative_memo')"
                                :disabled="!hasUpload('administrative_memo')"
                                class="rounded bg-emerald-700 px-2.5 py-1.5 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-300">
                            View Upload
                        </button>
                    </div>
                </div>

                <div class="rounded-lg border border-blue-200 bg-white p-3">
                    <span class="block text-sm font-medium">
                        Implementation Plan (Optional)
                    </span>
                    <p class="mt-1 text-xs text-gray-600">
                        PDF, Word, Excel, JPG or PNG.
                    </p>
                    <input id="implementation-plan-upload"
                           type="file" name="implementation_plan"
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                           @change="selectUpload('implementation_plan', $event)"
                           class="sr-only">
                    <p class="mt-2 truncate text-xs text-gray-600"
                       x-text="uploadName('implementation_plan')"></p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <label for="implementation-plan-upload"
                               class="cursor-pointer rounded bg-blue-700 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-800">
                            Upload Plan
                        </label>
                        <button type="button"
                                @click="viewUpload('implementation_plan')"
                                :disabled="!hasUpload('implementation_plan')"
                                class="rounded bg-emerald-700 px-2.5 py-1.5 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-300">
                            View Upload
                        </button>
                    </div>
                </div>

                @foreach([
                    [
                        'field' => 'invoice',
                        'id' => 'invoice-upload',
                        'title' => 'Invoice (Optional)',
                        'button' => 'Upload Invoice',
                        'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png',
                        'formats' => 'PDF, Word, Excel, JPG or PNG.',
                    ],
                    [
                        'field' => 'salary_schedule',
                        'id' => 'salary-schedule-upload',
                        'title' => 'Salary Schedule (Optional)',
                        'button' => 'Upload Salary Schedule',
                        'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png',
                        'formats' => 'PDF, Word, Excel, JPG or PNG.',
                    ],
                    [
                        'field' => 'nhima_schedule',
                        'id' => 'nhima-schedule-upload',
                        'title' => 'NHIMA Schedule (Optional)',
                        'button' => 'Upload NHIMA Schedule',
                        'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png',
                        'formats' => 'PDF, Word, Excel, JPG or PNG.',
                    ],
                    [
                        'field' => 'zra_schedule',
                        'id' => 'zra-schedule-upload',
                        'title' => 'ZRA Schedule (Optional)',
                        'button' => 'Upload ZRA Schedule',
                        'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png',
                        'formats' => 'PDF, Word, Excel, JPG or PNG.',
                    ],
                    [
                        'field' => 'madison_funeral_schedule',
                        'id' => 'madison-funeral-schedule-upload',
                        'title' => 'Madison Funeral Schedule (Optional)',
                        'button' => 'Upload Madison Schedule',
                        'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png',
                        'formats' => 'PDF, Word, Excel, JPG or PNG.',
                    ],
                    [
                        'field' => 'napsa_schedule',
                        'id' => 'napsa-schedule-upload',
                        'title' => 'NAPSA Schedule (Optional)',
                        'button' => 'Upload NAPSA Schedule',
                        'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png',
                        'formats' => 'PDF, Word, Excel, JPG or PNG.',
                    ],
                    [
                        'field' => 'payment_schedule_document',
                        'id' => 'payment-schedule-document-upload',
                        'title' => 'Payment Schedule (Optional)',
                        'button' => 'Upload Payment Schedule',
                        'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png',
                        'formats' => 'PDF, Word, Excel, JPG or PNG.',
                    ],
                    [
                        'field' => 'service_level_agreement',
                        'id' => 'service-level-agreement-upload',
                        'title' => 'Service Level Agreement (Optional)',
                        'button' => 'Upload SLA',
                        'accept' => '.pdf,.doc,.docx,.jpg,.jpeg,.png',
                        'formats' => 'PDF, Word, JPG or PNG.',
                    ],
                    [
                        'field' => 'administrative_contract',
                        'id' => 'administrative-contract-upload',
                        'title' => 'Contract (Optional)',
                        'button' => 'Upload Contract',
                        'accept' => '.pdf,.doc,.docx,.jpg,.jpeg,.png',
                        'formats' => 'PDF, Word, JPG or PNG.',
                    ],
                ] as $upload)
                    <div class="rounded-lg border border-blue-200 bg-white p-3">
                        <span class="block text-sm font-medium">{{ $upload['title'] }}</span>
                        <p class="mt-1 text-xs text-gray-600">
                            {{ $upload['formats'] }}
                        </p>
                        <input id="{{ $upload['id'] }}"
                               type="file"
                               name="{{ $upload['field'] }}"
                               accept="{{ $upload['accept'] }}"
                               @change="selectUpload('{{ $upload['field'] }}', $event)"
                               class="sr-only">
                        <p class="mt-2 truncate text-xs text-gray-600"
                           x-text="uploadName('{{ $upload['field'] }}')"></p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <label for="{{ $upload['id'] }}"
                                   class="cursor-pointer rounded bg-blue-700 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-800">
                                {{ $upload['button'] }}
                            </label>
                            <button type="button"
                                    @click="viewUpload('{{ $upload['field'] }}')"
                                    :disabled="!hasUpload('{{ $upload['field'] }}')"
                                    class="rounded bg-emerald-700 px-2.5 py-1.5 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-300">
                                View Upload
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-blue-700">
                Maximum 10MB per file.
            </p>
        </div>

        <div x-show="!isAdministrativePayments"
             class="rounded-xl border border-gray-300 bg-gray-100 p-5">
            <h2 class="text-lg font-semibold">Supporting Attachments</h2>
            <p class="mt-1 text-sm text-gray-600">
                Upload up to 10 files now. Approvers can only view or download them.
            </p>
            <input type="file" name="attachments[]" multiple
                   accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                   class="mt-4 w-full rounded-lg border border-gray-300 bg-white p-3">
            <p class="mt-2 text-xs text-gray-500">
                PDF, Word, Excel, JPG or PNG. Maximum 10MB per file.
            </p>
        </div>

        {{-- Subsistence and allowance details are completed in the claim form.
        <div x-show="isAllowance" x-cloak class="rounded-lg border p-5">
            <h2 class="mb-4 text-lg font-semibold">Subsistence / Allowance Details</h2>
            <div class="mb-5">
                <span class="mb-2 block text-sm font-medium">Recipient Source</span>
                <div class="flex flex-wrap gap-4 text-sm">
                    <label class="flex items-center gap-2">
                        <input type="radio" name="party_source" value="employee"
                               x-model="partySource">
                        Employee
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="radio" name="party_source" value="beneficiary"
                               x-model="partySource">
                        Existing Beneficiary
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="radio" name="party_source" value="new_beneficiary"
                               x-model="partySource">
                        New Beneficiary
                    </label>
                </div>
            </div>

            <div class="grid gap-5 md:grid-cols-3">
                <label x-show="partySource === 'employee'" class="md:col-span-2">
                    <span class="mb-1 block text-sm font-medium">Employee</span>
                    <select name="employee_id" x-model="employeeId"
                            @change="selectEmployee()"
                            :required="isAllowance && partySource === 'employee'"
                            class="w-full rounded-lg border-gray-300">
                        <option value="">Select employee</option>
                        <template x-for="employee in employees" :key="employee.id">
                            <option :value="employee.id"
                                    x-text="employeeLabel(employee)"></option>
                        </template>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">
                        Loaded from the employee database.
                    </p>
                </label>
                <label x-show="partySource === 'beneficiary'" class="md:col-span-2">
                    <span class="mb-1 block text-sm font-medium">Beneficiary</span>
                    <select name="beneficiary_id"
                            :required="isAllowance && partySource === 'beneficiary'"
                            class="w-full rounded-lg border-gray-300">
                        <option value="">Select beneficiary</option>
                        @foreach($beneficiaries as $beneficiary)
                            <option value="{{ $beneficiary->id }}">
                                {{ trim($beneficiary->first_name . ' ' . $beneficiary->last_name) ?: $beneficiary->institution_name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label x-show="partySource === 'new_beneficiary'">
                    <span class="mb-1 block text-sm font-medium">New Beneficiary First Name</span>
                    <input name="beneficiary_first_name"
                           :required="isAllowance && partySource === 'new_beneficiary'"
                           class="w-full rounded-lg border-gray-300">
                </label>
                <label x-show="partySource === 'new_beneficiary'">
                    <span class="mb-1 block text-sm font-medium">New Beneficiary Last Name</span>
                    <input name="beneficiary_last_name"
                           :required="isAllowance && partySource === 'new_beneficiary'"
                           class="w-full rounded-lg border-gray-300">
                </label>
                <label>
                    <span class="mb-1 block text-sm font-medium">Allowance Type</span>
                    <select name="allowance_type" x-model="allowanceType"
                            class="w-full rounded-lg border-gray-300">
                        <option value="">Select allowance type</option>
                        @foreach($allowanceTypes as $allowanceType)
                            <option value="{{ $allowanceType->code }}"
                                @selected(old('allowance_type') === $allowanceType->code)>
                                {{ $allowanceType->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="mb-1 block text-sm font-medium">Council Type</span>
                    <select name="council_type" class="w-full rounded-lg border-gray-300">
                        <option value="">Select council type</option>
                        <option>Town Council</option>
                        <option>Municipal Council</option>
                        <option>City Council</option>
                    </select>
                </label>
                <label>
                    <span class="mb-1 block text-sm font-medium">Employee Division</span>
                    <select name="division_id" x-model="divisionId"
                            class="w-full rounded-lg border-gray-300">
                        <option value="">Select division</option>
                        @foreach($divisions as $division)
                            <option value="{{ $division->id }}">{{ $division->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="mb-1 block text-sm font-medium">Days</span>
                    <input type="number" min="1" name="days" value="1" class="w-full rounded-lg border-gray-300">
                </label>
            </div>

            <div x-show="isOutOfDistrictFuel" class="mt-5 rounded-lg bg-amber-50 p-4">
                <label class="flex items-center gap-2 font-medium">
                    <input type="checkbox" name="uses_grz_vehicle" value="1"
                           x-model="usesGrzVehicle" class="rounded border-gray-300">
                    Officer is using a GRZ vehicle
                </label>
                <p x-show="!usesGrzVehicle" class="mt-2 text-sm text-amber-800">
                    A manual transport allowance will be issued and must be retired with receipts after the activity.
                </p>
                <div x-show="usesGrzVehicle" class="mt-4">
                    <label>
                        <span class="mb-1 block text-sm font-medium">Distance (km)</span>
                        <input type="number" step="0.01" min="0.01" name="distance_km"
                               x-model.number="distanceKm"
                               class="w-full rounded-lg border-gray-300">
                    </label>
                </div>
                <p x-show="usesGrzVehicle" class="mt-3 text-xs text-gray-600">
                    Formula: (Distance x 1.1 x Pump Price x 2) / 2
                </p>
            </div>

            <div x-show="isLocalFuel" class="mt-5 rounded-lg bg-blue-50 p-4">
                <p class="mb-3 text-sm text-blue-900">
                    Enter the litres determined by the driver and the current pump price.
                </p>
                <div>
                    <label>
                        <span class="mb-1 block text-sm font-medium">Fuel Litres</span>
                        <input type="number" step="0.01" min="0.01" name="fuel_litres"
                               x-model.number="fuelLitres"
                               class="w-full rounded-lg border-gray-300">
                    </label>
                </div>
            </div>

            <div x-show="isFuel && (usesGrzVehicle || isLocalFuel)"
                 class="mt-4 rounded-lg border border-blue-200 p-4">
                <label>
                    <span class="mb-1 block text-sm font-medium">Pump Price (ZMW/litre)</span>
                    <input type="number" step="0.01" min="0.01" name="pump_price"
                           x-model.number="pumpPrice"
                           class="w-full rounded-lg border-gray-300">
                </label>
                <p class="mt-3 font-semibold text-blue-900">
                    Calculated Fuel Amount:
                    ZMW <span x-text="calculatedFuelAmount.toFixed(2)"></span>
                </p>
            </div>
        </div>

        --}}
        <div class="flex flex-wrap justify-end gap-3">
            <button type="submit"
                    name="submission_intent"
                    value="draft"
                    class="rounded-lg border border-gray-400 bg-white px-6 py-3 font-semibold text-gray-700 hover:bg-gray-50">
                Save Draft
            </button>
            <button type="submit"
                    name="submission_intent"
                    value="submit"
                    class="rounded-lg bg-blue-700 px-6 py-3 font-semibold text-white hover:bg-blue-800">
                Create and Submit Memo
            </button>
        </div>
    </form>
</div>

<script>
function memoCreator(modules) {
    return {
        modules,
        moduleKey: @js(old('module_key', '')),
        memoType: @js(old('memo_type', '')),
        uploads: {
            invitation_letter: null,
            administrative_memo: null,
            implementation_plan: null,
            invoice: null,
            salary_schedule: null,
            nhima_schedule: null,
            zra_schedule: null,
            madison_funeral_schedule: null,
            napsa_schedule: null,
            payment_schedule_document: null,
            service_level_agreement: null,
            administrative_contract: null
        },
        changeModule() {
            this.memoType = '';

            this.$nextTick(() => {
                this.$refs.memoTypeSelect.selectedIndex = 0;
            });
        },
        get selectedModule() {
            return this.modules.find(module => module.key === this.moduleKey);
        },
        get memoTypes() {
            return this.selectedModule?.memo_types || [];
        },
        get typeDetails() {
            return this.selectedModule?.type_details || {};
        },
        get isProcurement() {
            return this.selectedModule?.artifact === 'purchase_requisition';
        },
        get isAdministrativePayments() {
            return this.moduleKey === 'administrative_payments';
        },
        get isFuelDrawing() {
            return this.moduleKey === 'fuel_drawing';
        },
        selectUpload(type, event) {
            const file = event.target.files?.[0] || null;
            const previous = this.uploads[type];

            if (previous?.url) {
                URL.revokeObjectURL(previous.url);
            }

            this.uploads[type] = file
                ? {
                    name: file.name,
                    url: URL.createObjectURL(file)
                }
                : null;
        },
        hasUpload(type) {
            return Boolean(this.uploads[type]?.url);
        },
        uploadName(type) {
            return this.uploads[type]?.name || 'No file selected';
        },
        viewUpload(type) {
            const upload = this.uploads[type];

            if (upload?.url) {
                window.open(upload.url, '_blank', 'noopener');
            }
        },
        employeeLabel(employee) {
            const name = `${employee.first_name || ''} ${employee.last_name || ''}`.trim();
            const number = employee.employee_number
                ? ` · ${employee.employee_number}`
                : '';
            const position = employee.position
                ? ` · ${employee.position}`
                : '';
            return `${name}${number}${position}`;
        },
        get artifactLabel() {
            const labels = {
                memo: 'the memo and approval workflow.',
                payment_schedule: 'the memo, payment schedule, and approval workflow.',
                purchase_requisition: 'the memo and a purchase requisition workspace for adding items before approval.'
            };
            return labels[this.selectedModule?.artifact] || 'the memo and approval workflow.';
        },
        get inputMethod() {
            const methods = this.selectedModule?.input_methods || {};
            for (const [method, types] of Object.entries(methods)) {
                if (types.some(type => this.memoType.toLowerCase().includes(type.toLowerCase().replace(/s$/, '')))) {
                    return method.replaceAll('_', ' ');
                }
            }
            return this.selectedModule?.artifact === 'payment_schedule' ? 'manual entry' : '';
        }
    };
}
</script>
@endsection
