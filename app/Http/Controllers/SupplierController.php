<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\Supplier;
use App\Models\SupplierCategory;
use App\Rules\AllowedAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeProcurement();

        $suppliers = Supplier::with(['category', 'bank', 'bankBranch'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->string('search')->toString());
                $query->where(function ($filtered) use ($search) {
                    $filtered->where('supplier_name', 'like', "%{$search}%")
                        ->orWhere('tpin', 'like', "%{$search}%")
                        ->orWhere('pacra_number', 'like', "%{$search}%")
                        ->orWhere(
                            'zppa_registration_number',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere('contact_person', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('category_id'), fn ($query) =>
                $query->where(
                    'supplier_category_id',
                    $request->integer('category_id')
                ))
            ->when($request->filled('status'), fn ($query) =>
                $query->where(
                    'status',
                    $request->string('status')->toString()
                ))
            ->orderBy('supplier_name')
            ->paginate(25)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'categories' => $this->categories(),
            'banks' => $this->banks(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeProcurement();
        Supplier::create($this->validateSupplier($request->all()));

        return back()->with('success', 'Supplier added successfully.');
    }

    public function show(Supplier $supplier): View
    {
        $this->authorizeProcurement();
        $supplier->load([
            'category',
            'bank',
            'bankBranch',
            'complianceDocuments',
        ]);

        return view('suppliers.show', [
            'supplier' => $supplier,
            'categories' => $this->categories(),
            'banks' => $this->banks(),
        ]);
    }

    public function update(
        Request $request,
        Supplier $supplier
    ): RedirectResponse {
        $this->authorizeProcurement();
        $supplier->update(
            $this->validateSupplier($request->all(), $supplier)
        );

        return back()->with('success', 'Supplier details updated.');
    }

    public function storeDocument(
        Request $request,
        Supplier $supplier
    ): RedirectResponse {
        $this->authorizeProcurement();

        $validated = $request->validate([
            'document_category' => [
                'required',
                Rule::in([
                    'zra_tax_clearance',
                    'pacra_registration',
                    'pacra_annual_returns',
                    'ncc_certificate',
                    'zppa_registration',
                    'bank_confirmation',
                    'other_supplier_compliance',
                ]),
            ],
            'attachment' => [
                'required',
                'file',
                'max:10240',
                new AllowedAttachment(),
            ],
        ]);

        $file = $request->file('attachment');
        $path = $file->store('attachments/suppliers', 'public');

        Attachment::create([
            'module_type' => 'supplier',
            'module_id' => $supplier->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $file->getClientMimeType(),
            'document_category' => $validated['document_category'],
            'file_size' => $file->getSize(),
            'uploaded_by' => Auth::id(),
            'is_mandatory' => false,
        ]);

        return back()->with('success', 'Compliance document uploaded.');
    }

    public function template(): StreamedResponse
    {
        $this->authorizeProcurement();

        return response()->streamDownload(function () {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, $this->csvHeaders());
            fputcsv($stream, [
                'Example Office Supplies Ltd',
                '1000000000',
                'PACRA-12345',
                'ZPPA-12345',
                'Office Supplies',
                'Stationery',
                'Jane Banda',
                '0977000000',
                'sales@example.test',
                'Plot 1, Zimba',
                'Active',
                '2027-12-31',
                'AB BANK ZAMBIA LIMITED',
                'Zimba',
                'Example Office Supplies Ltd',
                '010000000000',
                '010946',
            ]);
            fclose($stream);
        }, 'ewams-supplier-import-template.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $this->authorizeProcurement();
        $request->validate([
            'suppliers_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $stream = fopen($request->file('suppliers_file')->getRealPath(), 'r');
        $headers = fgetcsv($stream);
        if (! $headers) {
            return back()->withErrors([
                'suppliers_file' => 'The CSV file is empty.',
            ]);
        }

        $headers = array_map(
            fn ($header) => strtolower(trim((string) $header)),
            $headers
        );
        if (array_diff($this->csvHeaders(), $headers)) {
            fclose($stream);

            return back()->withErrors([
                'suppliers_file' =>
                    'Use the EWAMS supplier CSV template without changing its headings.',
            ]);
        }

        $imported = 0;
        $rowNumber = 1;
        $errors = [];

        DB::beginTransaction();
        while (($row = fgetcsv($stream)) !== false) {
            $rowNumber++;
            if (! array_filter($row, fn ($value) =>
                trim((string) $value) !== '')) {
                continue;
            }

            $row = array_pad($row, count($headers), null);
            $data = array_combine(
                $headers,
                array_slice($row, 0, count($headers))
            );
            $category = SupplierCategory::where(
                'name',
                trim((string) ($data['category'] ?? ''))
            )->first();
            $bank = Bank::where(
                'name',
                trim((string) ($data['bank_name'] ?? ''))
            )->first();
            $branch = $bank
                ? BankBranch::where('bank_id', $bank->id)
                    ->where(
                        'name',
                        trim((string) ($data['bank_branch_name'] ?? ''))
                    )->first()
                : null;

            $supplierData = [
                'supplier_name' => trim((string) $data['supplier_name']),
                'tpin' => trim((string) $data['tpin']) ?: null,
                'pacra_number' =>
                    trim((string) $data['pacra_number']) ?: null,
                'zppa_registration_number' =>
                    trim((string) $data['zppa_registration_number']) ?: null,
                'supplier_category_id' => $category?->id,
                'subcategory' =>
                    trim((string) $data['subcategory']) ?: null,
                'contact_person' =>
                    trim((string) $data['contact_person']) ?: null,
                'phone' => trim((string) $data['phone']) ?: null,
                'email' => trim((string) $data['email']) ?: null,
                'physical_address' =>
                    trim((string) $data['physical_address']) ?: null,
                'address' =>
                    trim((string) $data['physical_address']) ?: null,
                'status' => trim((string) $data['status']) ?: 'Active',
                'expiry_date' =>
                    trim((string) $data['expiry_date']) ?: null,
                'bank_id' => $bank?->id,
                'bank_branch_id' => $branch?->id,
                'bank_name' => $bank?->name
                    ?? trim((string) $data['bank_name']),
                'bank_branch_name' => $branch?->name
                    ?? trim((string) $data['bank_branch_name']),
                'bank_account_name' =>
                    trim((string) $data['bank_account_name']) ?: null,
                'bank_account_number' =>
                    trim((string) $data['bank_account_number']) ?: null,
                'bank_sort_code' =>
                    trim((string) $data['bank_sort_code']) ?: null,
                'is_active' =>
                    trim((string) $data['status']) !== 'Blacklisted',
            ];

            $validator = Validator::make(
                $supplierData,
                $this->supplierRules()
            );
            if (! $category) {
                $validator->errors()->add(
                    'supplier_category_id',
                    'Supplier category was not found.'
                );
            }
            if ($validator->errors()->isNotEmpty()) {
                $errors[] = "Row {$rowNumber}: "
                    . $validator->errors()->all()[0];
                continue;
            }

            Supplier::create($supplierData);
            $imported++;
        }
        fclose($stream);
        DB::commit();

        return back()
            ->with('success', "{$imported} suppliers imported successfully.")
            ->with('import_errors', $errors);
    }

    private function validateSupplier(
        array $data,
        ?Supplier $supplier = null
    ): array {
        $validated = Validator::make(
            $data,
            $this->supplierRules($supplier)
        )->validate();

        $bank = ! empty($validated['bank_id'])
            ? Bank::find($validated['bank_id'])
            : null;
        $branch = ! empty($validated['bank_branch_id'])
            ? BankBranch::where('bank_id', $bank?->id)
                ->find($validated['bank_branch_id'])
            : null;

        abort_if(
            ! empty($validated['bank_branch_id']) && ! $branch,
            422,
            'The selected bank branch does not belong to the selected bank.'
        );

        $validated['bank_name'] = $bank?->name;
        $validated['bank_branch_name'] = $branch?->name;
        $validated['address'] = $validated['physical_address'] ?? null;
        $validated['is_active'] = $validated['status'] === 'Active';

        return $validated;
    }

    private function supplierRules(?Supplier $supplier = null): array
    {
        return [
            'supplier_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('suppliers', 'supplier_name')
                    ->ignore($supplier?->id),
            ],
            'tpin' => ['nullable', 'string', 'max:100'],
            'pacra_number' => ['nullable', 'string', 'max:100'],
            'zppa_registration_number' => ['nullable', 'string', 'max:100'],
            'supplier_category_id' => [
                'required',
                'exists:supplier_categories,id',
            ],
            'subcategory' => ['nullable', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'physical_address' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['Active', 'Blacklisted'])],
            'expiry_date' => ['nullable', 'date'],
            'bank_id' => ['nullable', 'exists:banks,id'],
            'bank_branch_id' => ['nullable', 'exists:bank_branches,id'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'bank_sort_code' => ['nullable', 'string', 'max:50'],
        ];
    }

    private function csvHeaders(): array
    {
        return [
            'supplier_name',
            'tpin',
            'pacra_number',
            'zppa_registration_number',
            'category',
            'subcategory',
            'contact_person',
            'phone',
            'email',
            'physical_address',
            'status',
            'expiry_date',
            'bank_name',
            'bank_branch_name',
            'bank_account_name',
            'bank_account_number',
            'bank_sort_code',
        ];
    }

    private function categories()
    {
        return SupplierCategory::where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    private function banks()
    {
        return Bank::with([
            'branches' => fn ($query) =>
                $query->where('is_active', true)->orderBy('name'),
        ])->where('is_active', true)->orderBy('name')->get();
    }

    private function authorizeProcurement(): void
    {
        $user = Auth::user();
        abort_unless(
            $user->isSystemAdmin()
            || $user->hasEffectiveRole('Chief Procurement Officer')
            || $user->hasEffectiveRole('Procurement Officer'),
            403
        );
    }
}
