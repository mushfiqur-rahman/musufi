<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The list of suppliers on the Purchases page. */
class SupplierController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Supplier);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        return $this->save($request, $supplier);
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $supplier->delete();
        ActivityLog::record('supplier.delete', $supplier->name);

        return back()->with('success', 'Supplier removed. Earlier purchases are kept.')->with('suppliers_open', true);
    }

    private function save(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validateWithBag('supplier', [
            'supplier_name' => ['required', 'string', 'max:80', Rule::unique('suppliers', 'name')->ignore($supplier)],
            'supplier_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+ -]+$/'],
        ]);
        $supplier->fill(['name' => $data['supplier_name'], 'phone' => $data['supplier_phone'] ?? null])->save();
        ActivityLog::record('supplier.save', $supplier->name);

        return back()->with('success', 'Supplier saved.')->with('suppliers_open', true);
    }
}
