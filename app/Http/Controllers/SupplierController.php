<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Services\FormulaPricingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class SupplierController extends Controller
{
    public function __construct(
        private readonly FormulaPricingService $formulaService
    ) {
    }

    public function index()
    {
        $suppliers = Supplier::withCount('products', 'catalogs')->orderBy('name')->get();
        return view('suppliers.index', compact('suppliers'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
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
}
