<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Services\FormulaPricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class SupplierController extends Controller
{
    public function __construct(
        private readonly FormulaPricingService $formulaService
    ) {}

    public function index(): View
    {
        $suppliers = Supplier::withCount('products', 'catalogs')->orderBy('name')->get();

        return view('suppliers.index', compact('suppliers'));
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('suppliers', 'name')->ignore($supplier->id)],
            'condiciones' => ['nullable', 'string'],
            'tiempo_entrega' => ['nullable', 'string', 'max:255'],
            'garantia_default' => ['nullable', 'string', 'max:255'],
            'formula_usd' => ['nullable', 'string', 'max:255'],
            'formula_bs' => ['nullable', 'string', 'max:255'],
        ]);

        foreach (['formula_usd', 'formula_bs'] as $field) {
            if (filled($validated[$field] ?? null)) {
                try {
                    $this->formulaService->validate($validated[$field]);
                } catch (InvalidArgumentException $e) {
                    throw ValidationException::withMessages([$field => $e->getMessage()]);
                }
            }
        }

        $supplier->update($validated);

        return redirect()->route('suppliers.index')->with('status', 'Proveedor actualizado correctamente.');
    }

    public function archive(Supplier $supplier): RedirectResponse
    {
        $supplier->update(['is_active' => false]);

        return redirect()->route('suppliers.index')->with(
            'status',
            'Proveedor archivado. Sus productos, catálogos y archivos PDF se conservaron.'
        );
    }

    public function restore(Supplier $supplier): RedirectResponse
    {
        $supplier->update(['is_active' => true]);

        return redirect()->route('suppliers.index')->with('status', 'Proveedor reactivado correctamente.');
    }
}
