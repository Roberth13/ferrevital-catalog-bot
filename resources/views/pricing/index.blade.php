<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-stone-800 leading-tight">
            Fórmulas y Precios de Venta
        </h2>
        <p class="text-xs text-stone-500 mt-0.5">Calcula y actualiza masivamente los precios de venta en divisa y bolívares</p>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-lg text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Resumen de Catálogo -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white p-5 rounded-xl border border-stone-200 shadow-xs">
                    <span class="text-xs font-semibold uppercase tracking-wider text-stone-500">Total Productos en Catálogo</span>
                    <p class="text-2xl font-bold text-stone-800 mt-1">{{ number_format($totalProducts) }}</p>
                </div>
                <div class="bg-white p-5 rounded-xl border border-stone-200 shadow-xs">
                    <span class="text-xs font-semibold uppercase tracking-wider text-stone-500">Productos con Precio de Venta Calculado</span>
                    <p class="text-2xl font-bold text-amber-700 mt-1">{{ number_format($productsWithSalePrice) }}</p>
                </div>
            </div>

            <!-- Formulario de Regla de Precios -->
            <div class="bg-white p-6 sm:p-8 rounded-xl border border-stone-200 shadow-xs">
                <h3 class="text-base font-bold text-stone-900 mb-4 pb-2 border-b border-stone-100">
                    Aplicar Fórmula a Productos
                </h3>

                <form method="POST" action="{{ route('pricing.apply') }}" class="space-y-6" data-confirm-title="Actualizar precios" data-confirm-message="¿Confirmas que deseas calcular y actualizar los precios de venta seleccionados?">
                    @csrf

                    <!-- 1. Proveedor -->
                    <div>
                        <label for="supplier_id" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">
                            1. Selecciona un proveedor
                        </label>
                        <select name="supplier_id" id="supplier_id" required class="block w-full rounded-lg border-stone-300 shadow-2xs focus:border-amber-600 focus:ring-amber-600 sm:text-sm px-3 py-2.5 border text-stone-900 bg-white">
                            <option value="" disabled {{ old('supplier_id') ? '' : 'selected' }}>Selecciona un proveedor</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" data-formula-usd="{{ $supplier->formula_usd }}" data-formula-bs="{{ $supplier->formula_bs }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->name }} ({{ $supplier->products_count }} productos)
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-stone-500 mt-1">La fórmula solo actualizará los precios de los productos del proveedor seleccionado.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- 2. Precio Base -->
                        <div>
                            <label for="base_price" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">
                                2. Tomar como Costo Base:
                            </label>
                            <select name="base_price" id="base_price" required class="block w-full rounded-lg border-stone-300 shadow-2xs focus:border-amber-600 focus:ring-amber-600 sm:text-sm px-3 py-2.5 border text-stone-900 bg-white">
                                <option value="divisa" {{ old('base_price') == 'divisa' ? 'selected' : '' }}>Costo en Divisa (USD / Ref)</option>
                                <option value="bs" {{ old('base_price') == 'bs' ? 'selected' : '' }}>Costo en Bolívares (Bs)</option>
                            </select>
                        </div>

                        <!-- 3. Destino del Cálculo -->
                        <div>
                            <label for="target_price" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">
                                3. Actualizar en columna:
                            </label>
                            <select name="target_price" id="target_price" required class="block w-full rounded-lg border-stone-300 shadow-2xs focus:border-amber-600 focus:ring-amber-600 sm:text-sm px-3 py-2.5 border text-stone-900 bg-white">
                                <option value="precio_venta_usd" {{ old('target_price') == 'precio_venta_usd' ? 'selected' : '' }}>Precio de Venta USD (PVP $)</option>
                                <option value="precio_venta_bs" {{ old('target_price') == 'precio_venta_bs' ? 'selected' : '' }}>Precio de Venta en Bolívares (PVP Bs)</option>
                            </select>
                        </div>
                    </div>

                    <!-- 4. Fórmula de Cálculo -->
                    <div>
                        <label for="formula" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">
                            4. FÓRMULA DE CÁLCULO:
                        </label>
                        <input
                            type="text"
                            name="formula"
                            id="formula"
                            required
                            value="{{ old('formula') }}"
                            placeholder="Ej: ((costo * 0.8) * 1.25) * 1.16"
                            autocomplete="off"
                            class="block w-full rounded-lg border-stone-300 shadow-2xs focus:border-amber-600 focus:ring-amber-600 sm:text-sm px-3 py-2.5 border text-stone-900 font-mono"
                        >
                        <p class="text-xs text-stone-500 mt-1.5">
                            La variable base es <code class="px-1 py-0.5 bg-stone-100 rounded text-stone-800 font-semibold">costo</code> (correspondiente a la columna elegida en el paso 2). Admite operadores <code class="font-semibold">+</code>, <code class="font-semibold">-</code>, <code class="font-semibold">*</code>, <code class="font-semibold">/</code>, paréntesis <code class="font-semibold">()</code>, decimales con punto o coma, y la letra <code class="font-semibold">x</code> o <code class="font-semibold">X</code> como multiplicación.
                        </p>

                        <!-- Previsualización en vivo -->
                        <div id="formulaPreviewBox" class="mt-3 p-3.5 rounded-lg border border-stone-200 bg-[#FAF8F5] text-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="text-stone-600">
                                <span class="font-semibold text-stone-700">Vista previa en vivo</span>
                                <span class="mx-1 text-stone-400">•</span>
                                <span>Costo de prueba: <strong id="previewSampleCost" class="text-stone-900 font-mono">$100.00</strong></span>
                                <span id="previewNormalizedWrap" class="hidden sm:inline text-stone-400 ml-2 font-mono">
                                    (<span id="previewNormalized"></span>)
                                </span>
                            </div>
                            <div id="previewResultWrap" class="font-semibold text-stone-500">
                                Escribe una fórmula para previsualizar
                            </div>
                        </div>
                    </div>

                    <!-- Redondeo -->
                    <div class="pt-1">
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="round_cents" id="round_cents" value="1" {{ old('round_cents') ? 'checked' : '' }} class="rounded border-stone-300 text-amber-600 shadow-2xs focus:ring-amber-500">
                            <span class="ms-2 text-sm text-stone-700">Redondear al entero superior más cercano (eliminar centavos, ej. 12.30 -> 13.00)</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-stone-100 flex justify-between items-center">
                        <span class="text-xs text-stone-500">Los cambios se reflejarán instantáneamente en el buscador.</span>
                        <button type="submit" class="px-5 py-2.5 bg-amber-600 text-white font-semibold text-xs uppercase tracking-wider rounded-lg hover:bg-amber-700 transition">
                            Calcular y Actualizar Precios
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>

    <script>
        (function () {
            const sampleCosts = @json($sampleCosts);
            const supplierEl = document.getElementById('supplier_id');
            const basePriceEl = document.getElementById('base_price');
            const targetPriceEl = document.getElementById('target_price');
            const formulaEl = document.getElementById('formula');
            const roundCentsEl = document.getElementById('round_cents');

            const sampleCostEl = document.getElementById('previewSampleCost');
            const normalizedWrapEl = document.getElementById('previewNormalizedWrap');
            const normalizedEl = document.getElementById('previewNormalized');
            const resultWrapEl = document.getElementById('previewResultWrap');
            let suggestedFormula = '';

            function normalizeFormula(raw) {
                let norm = raw.replace(/\s+/g, '');
                norm = norm.replace(/^=+/, '');
                norm = norm.toLowerCase();
                norm = norm.replace(/,/g, '.');
                norm = norm.replace(/(costo|[0-9)])x(?=[0-9.(]|costo)/g, '$1*');
                return norm;
            }

            function tokenize(expr) {
                const tokens = [];
                let i = 0;
                while (i < expr.length) {
                    const ch = expr[i];
                    if (/[0-9.]/.test(ch)) {
                        let num = '';
                        let dotCount = 0;
                        while (i < expr.length && /[0-9.]/.test(expr[i])) {
                            if (expr[i] === '.') dotCount++;
                            if (dotCount > 1) throw new Error('Número decimal inválido');
                            num += expr[i++];
                        }
                        if (num === '.') throw new Error('Número inválido');
                        tokens.push({ type: 'num', value: parseFloat(num) });
                        continue;
                    }
                    if (expr.startsWith('costo', i)) {
                        tokens.push({ type: 'var', value: 'costo' });
                        i += 5;
                        continue;
                    }
                    if ('+-*/()'.includes(ch)) {
                        tokens.push({ type: 'op', value: ch });
                        i++;
                        continue;
                    }
                    throw new Error('Carácter no permitido');
                }
                return tokens;
            }

            function evaluateFormula(expr, costo) {
                if (!/^(?:[0-9+\-*/().]|costo)+$/.test(expr)) {
                    throw new Error('Caracteres no permitidos');
                }

                const tokens = tokenize(expr);
                let pos = 0;

                function peek() {
                    return tokens[pos] || null;
                }

                function consume() {
                    return tokens[pos++] || null;
                }

                function parseExpression() {
                    let left = parseTerm();
                    while (peek() && peek().type === 'op' && (peek().value === '+' || peek().value === '-')) {
                        const op = consume().value;
                        const right = parseTerm();
                        left = op === '+' ? left + right : left - right;
                    }
                    return left;
                }

                function parseTerm() {
                    let left = parseFactor();
                    while (peek() && peek().type === 'op' && (peek().value === '*' || peek().value === '/')) {
                        const op = consume().value;
                        const right = parseFactor();
                        if (op === '/') {
                            if (right === 0) throw new Error('División por cero');
                            left = left / right;
                        } else {
                            left = left * right;
                        }
                    }
                    return left;
                }

                function parseFactor() {
                    const tok = peek();
                    if (!tok) throw new Error('Expresión incompleta');

                    if (tok.type === 'op' && (tok.value === '+' || tok.value === '-')) {
                        consume();
                        const val = parseFactor();
                        return tok.value === '-' ? -val : val;
                    }

                    if (tok.type === 'op' && tok.value === '(') {
                        consume();
                        const val = parseExpression();
                        const closing = consume();
                        if (!closing || closing.type !== 'op' || closing.value !== ')') {
                            throw new Error('Paréntesis sin cerrar');
                        }
                        return val;
                    }

                    if (tok.type === 'num') {
                        consume();
                        return tok.value;
                    }

                    if (tok.type === 'var') {
                        consume();
                        return costo;
                    }

                    throw new Error('Sintaxis inválida');
                }

                const result = parseExpression();
                if (pos < tokens.length) {
                    throw new Error('Sintaxis inválida');
                }
                if (!Number.isFinite(result)) {
                    throw new Error('Resultado inválido');
                }
                return result;
            }

            function getSampleCost() {
                const supplierKey = supplierEl.value ? String(supplierEl.value) : 'all';
                const baseCol = basePriceEl.value === 'bs' ? 'bs' : 'divisa';
                const entry = sampleCosts[supplierKey] || sampleCosts['all'];
                const val = entry && entry[baseCol] ? Number(entry[baseCol]) : 100;
                return val > 0 ? val : 100;
            }

            function applySupplierFormula() {
                const option = supplierEl.options[supplierEl.selectedIndex];
                const formulaKey = targetPriceEl.value === 'precio_venta_bs' ? 'formulaBs' : 'formulaUsd';
                const formula = option ? option.dataset[formulaKey] : '';

                if (formula) {
                    formulaEl.value = formula;
                    suggestedFormula = formula;
                } else if (formulaEl.value === suggestedFormula) {
                    formulaEl.value = '';
                    suggestedFormula = '';
                }

                updatePreview();
            }

            function updatePreview() {
                const sampleCost = getSampleCost();
                const basePrefix = basePriceEl.value === 'bs' ? 'Bs. ' : '$';
                const targetPrefix = targetPriceEl.value === 'precio_venta_bs' ? 'Bs. ' : '$';

                sampleCostEl.textContent = `${basePrefix}${sampleCost.toFixed(2)}`;

                const rawFormula = formulaEl.value.trim();
                if (!rawFormula) {
                    normalizedWrapEl.classList.add('hidden');
                    resultWrapEl.className = 'font-semibold text-stone-500';
                    resultWrapEl.textContent = 'Escribe una fórmula para previsualizar';
                    return;
                }

                const normalized = normalizeFormula(rawFormula);
                normalizedEl.textContent = normalized;
                normalizedWrapEl.classList.remove('hidden');

                try {
                    let result = evaluateFormula(normalized, sampleCost);
                    if (roundCentsEl.checked) {
                        result = Math.ceil(result);
                    } else {
                        result = Math.round(result * 100) / 100;
                    }

                    resultWrapEl.className = 'text-sm font-bold text-amber-800';
                    resultWrapEl.textContent = `Resultado: ${targetPrefix}${result.toFixed(2)}`;
                } catch (err) {
                    resultWrapEl.className = 'font-semibold text-rose-600';
                    resultWrapEl.textContent = err.message || 'Fórmula inválida';
                }
            }

            supplierEl.addEventListener('change', applySupplierFormula);
            basePriceEl.addEventListener('change', updatePreview);
            targetPriceEl.addEventListener('change', () => {
                if (!formulaEl.value.trim() || formulaEl.value === suggestedFormula) {
                    applySupplierFormula();
                } else {
                    updatePreview();
                }
            });
            roundCentsEl.addEventListener('change', updatePreview);
            formulaEl.addEventListener('input', updatePreview);

            if (!formulaEl.value.trim()) {
                applySupplierFormula();
            }
            updatePreview();
        })();
    </script>
</x-app-layout>
