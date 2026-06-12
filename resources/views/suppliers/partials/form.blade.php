@php
    $record = $supplier;
@endphp
<div class="grid gap-3 md:grid-cols-2">
    <label class="md:col-span-2"><span class="text-sm font-medium">Supplier Name</span>
        <input name="supplier_name" value="{{ old('supplier_name', $record?->supplier_name) }}" class="mt-1 w-full rounded border-gray-300" required>
    </label>
    <label><span class="text-sm font-medium">TPIN</span>
        <input name="tpin" value="{{ old('tpin', $record?->tpin) }}" class="mt-1 w-full rounded border-gray-300">
    </label>
    <label><span class="text-sm font-medium">PACRA Number</span>
        <input name="pacra_number" value="{{ old('pacra_number', $record?->pacra_number) }}" class="mt-1 w-full rounded border-gray-300">
    </label>
    <label><span class="text-sm font-medium">ZPPA Registration Number</span>
        <input name="zppa_registration_number" value="{{ old('zppa_registration_number', $record?->zppa_registration_number) }}" class="mt-1 w-full rounded border-gray-300">
    </label>
    <label><span class="text-sm font-medium">Category</span>
        <select name="supplier_category_id" class="mt-1 w-full rounded border-gray-300" required>
            <option value="">Select category</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('supplier_category_id', $record?->supplier_category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </label>
    <label><span class="text-sm font-medium">Subcategory</span>
        <input name="subcategory" value="{{ old('subcategory', $record?->subcategory) }}" class="mt-1 w-full rounded border-gray-300">
    </label>
    <label><span class="text-sm font-medium">Contact Person</span>
        <input name="contact_person" value="{{ old('contact_person', $record?->contact_person) }}" class="mt-1 w-full rounded border-gray-300">
    </label>
    <label><span class="text-sm font-medium">Phone</span>
        <input name="phone" value="{{ old('phone', $record?->phone) }}" class="mt-1 w-full rounded border-gray-300">
    </label>
    <label><span class="text-sm font-medium">Email</span>
        <input type="email" name="email" value="{{ old('email', $record?->email) }}" class="mt-1 w-full rounded border-gray-300">
    </label>
    <label class="md:col-span-2"><span class="text-sm font-medium">Physical Address</span>
        <textarea name="physical_address" class="mt-1 w-full rounded border-gray-300">{{ old('physical_address', $record?->physical_address) }}</textarea>
    </label>
    <label><span class="text-sm font-medium">Status</span>
        <select name="status" class="mt-1 w-full rounded border-gray-300" required>
            <option value="Active" @selected(old('status', $record?->status ?: 'Active') === 'Active')>Active</option>
            <option value="Blacklisted" @selected(old('status', $record?->status) === 'Blacklisted')>Blacklisted</option>
        </select>
    </label>
    <label><span class="text-sm font-medium">Expiry Date</span>
        <input type="date" name="expiry_date" value="{{ old('expiry_date', $record?->expiry_date?->format('Y-m-d')) }}" class="mt-1 w-full rounded border-gray-300">
    </label>
    <label><span class="text-sm font-medium">Bank</span>
        <select name="bank_id" x-model="bankId" class="mt-1 w-full rounded border-gray-300">
            <option value="">Select bank</option>
            @foreach($banks as $bank)
                <option value="{{ $bank->id }}" @selected((string) old('bank_id', $record?->bank_id) === (string) $bank->id)>{{ $bank->name }}</option>
            @endforeach
        </select>
    </label>
    <label><span class="text-sm font-medium">Bank Branch</span>
        <select name="bank_branch_id" x-model="branchId" class="mt-1 w-full rounded border-gray-300">
            <option value="">Select branch</option>
            <template x-for="branch in branches" :key="branch.id">
                <option :value="branch.id" x-text="branch.name"></option>
            </template>
        </select>
    </label>
    <label><span class="text-sm font-medium">Account Name</span>
        <input name="bank_account_name" value="{{ old('bank_account_name', $record?->bank_account_name) }}" class="mt-1 w-full rounded border-gray-300">
    </label>
    <label><span class="text-sm font-medium">Account Number</span>
        <input name="bank_account_number" value="{{ old('bank_account_number', $record?->bank_account_number) }}" class="mt-1 w-full rounded border-gray-300">
    </label>
    <label><span class="text-sm font-medium">Sort Code</span>
        <input name="bank_sort_code" value="{{ old('bank_sort_code', $record?->bank_sort_code) }}" class="mt-1 w-full rounded border-gray-300">
    </label>
</div>
