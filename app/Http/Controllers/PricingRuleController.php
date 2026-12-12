<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use App\Services\FormulaPricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class PricingRuleController extends Controller
{
    public function __construct(
        private readonly FormulaPricingService $formulaService
    ) {}

    public function index(): View
    {
        $suppliers = Supplier::where('is_active', true)->withCount('products')->orderBy('name')->get();
        $totalProducts = Product::count();
        $productsWithSalePrice = Product::whereNotNull('precio_venta_usd')
            ->orWhereNotNull('precio_venta_bs')
            ->count();

        $sampleCosts = $this->buildSampleCostsMap();

        return view('pricing.index', compact(
            'suppliers',
            'totalProducts',
            'productsWithSalePrice',
            'sampleCosts'
        ));
    }

    public function apply(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->where('is_active', true)],
            'base_price' => ['required', 'in:divisa,bs'],
            'formula' => ['required', 'string', 'max:255'],
            'target_price' => ['required', 'in:precio_venta_usd,precio_venta_bs'],
            'round_cents' => ['nullable', 'boolean'],
        ]);

        try {
            $normalizedFormula = $this->formulaService->validate($validated['formula']);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'formula' => $e->getMessage(),
            ]);
        }

        $query = Product::where('supplier_id', $validated['supplier_id']);

        $baseCol = $validated['base_price'] === 'divisa' ? 'precio_divisa' : 'precio_bs';
        $targetCol = $validated['target_price'];
        $roundUp = $request->boolean('round_cents');

        $query->whereNotNull($baseCol)->where($baseCol, '>', 0);

        $updatedCount = 0;

        try {
            DB::transaction(function () use ($query, $baseCol, $targetCol, $normalizedFormula, $roundUp, &$updatedCount): void {
                $query->chunkById(500, function ($products) use ($baseCol, $targetCol, $normalizedFormula, $roundUp, &$updatedCount): void {
                    foreach ($products as $product) {
                        $base = (float) $product->{$baseCol};
                        $calculated = $this->formulaService->calculate($normalizedFormula, $base, $roundUp);

                        $product->{$targetCol} = $calculated;
                        $product->save();
                        $updatedCount++;
                    }
                });
            });
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'formula' => $e->getMessage(),
            ]);
        }

        $msg = "Se actualizaron correctamente {$updatedCount} precios de venta ({$targetCol}).";

        return redirect()->route('pricing.index')->with('status', $msg);
    }

    /**
     * Obtiene un costo de ejemplo por proveedor y columna base para la vista previa en vivo.
     *
     * @return array<string, array{divisa: float, bs: float}>
     */
    private function buildSampleCostsMap(): array
    {
        $divisaBySupplier = Product::query()
            ->whereNotNull('precio_divisa')
            ->where('precio_divisa', '>', 0)
            ->groupBy('supplier_id')
            ->selectRaw('supplier_id, MIN(precio_divisa) as sample_cost')
            ->pluck('sample_cost', 'supplier_id');

        $bsBySupplier = Product::query()
            ->whereNotNull('precio_bs')
            ->where('precio_bs', '>', 0)
            ->groupBy('supplier_id')
            ->selectRaw('supplier_id, MIN(precio_bs) as sample_cost')
            ->pluck('sample_cost', 'supplier_id');

        $defaultDivisa = (float) ($divisaBySupplier->first() ?? 100.0);
        $defaultBs = (float) ($bsBySupplier->first() ?? 100.0);

        $map = [
            'all' => [
                'divisa' => $defaultDivisa,
                'bs' => $defaultBs,
            ],
        ];

        $supplierIds = $divisaBySupplier->keys()->merge($bsBySupplier->keys())->unique();

        foreach ($supplierIds as $supplierId) {
            $key = (string) $supplierId;
            $map[$key] = [
                'divisa' => (float) ($divisaBySupplier[$supplierId] ?? 100.0),
                'bs' => (float) ($bsBySupplier[$supplierId] ?? 100.0),
            ];
        }

        return $map;
    }
}
