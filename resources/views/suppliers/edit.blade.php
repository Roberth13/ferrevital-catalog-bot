<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-stone-800 leading-tight">
            Condiciones de Proveedores: {{ $supplier->name }}
        </h2>
        <p class="text-xs text-stone-500 mt-0.5">Configura las fórmulas de precios y el tiempo de entrega predeterminados</p>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded-xl shadow-xs border border-stone-200">

                @if ($errors->any())
                    <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-lg text-sm">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('suppliers.update', $supplier) }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-stone-600">Nombre del Proveedor</label>
                        <input type="text" name="name" id="name" required maxlength="255" value="{{ old('name', $supplier->name) }}" class="mt-1 block w-full rounded-lg border-stone-300 shadow-2xs focus:border-amber-600 focus:ring-amber-600 sm:text-sm px-3 py-2 border text-stone-900">
                    </div>

                    <div>
                        <label for="formula_usd" class="block text-xs font-semibold uppercase tracking-wider text-stone-600">Fórmula de precio en dólares (USD)</label>
                        <textarea name="formula_usd" id="formula_usd" rows="2" maxlength="255" placeholder="Ej. costo * 1.25" class="mt-1 block w-full rounded-lg border-stone-300 shadow-2xs focus:border-amber-600 focus:ring-amber-600 sm:text-sm px-3 py-2 border text-stone-900 font-mono">{{ old('formula_usd', $supplier->formula_usd) }}</textarea>
                        <p class="text-xs text-stone-500 mt-1">Puedes pegar una fórmula. Usa <code>costo</code> como base.</p>
                    </div>

                    <div>
                        <label for="formula_bs" class="block text-xs font-semibold uppercase tracking-wider text-stone-600">Fórmula de precio en bolívares (Bs)</label>
                        <textarea name="formula_bs" id="formula_bs" rows="2" maxlength="255" placeholder="Ej. costo * 1.25" class="mt-1 block w-full rounded-lg border-stone-300 shadow-2xs focus:border-amber-600 focus:ring-amber-600 sm:text-sm px-3 py-2 border text-stone-900 font-mono">{{ old('formula_bs', $supplier->formula_bs) }}</textarea>
                        <p class="text-xs text-stone-500 mt-1">Puedes pegar una fórmula. Usa <code>costo</code> como base.</p>
                    </div>

                    <div>
                        <label for="tiempo_entrega" class="block text-xs font-semibold uppercase tracking-wider text-stone-600">Tiempo de Entrega</label>
                        <input type="text" name="tiempo_entrega" id="tiempo_entrega" value="{{ old('tiempo_entrega', $supplier->tiempo_entrega) }}" placeholder="Ej. 24 a 48 horas / Inmediato" class="mt-1 block w-full rounded-lg border-stone-300 shadow-2xs focus:border-amber-600 focus:ring-amber-600 sm:text-sm px-3 py-2 border text-stone-900">
                    </div>

                    <div>
                        <label for="garantia_default" class="block text-xs font-semibold uppercase tracking-wider text-stone-600">Garantía por Defecto</label>
                        <input type="text" name="garantia_default" id="garantia_default" value="{{ old('garantia_default', $supplier->garantia_default) }}" placeholder="Ej. 1 Año de garantía en centros autorizados" class="mt-1 block w-full rounded-lg border-stone-300 shadow-2xs focus:border-amber-600 focus:ring-amber-600 sm:text-sm px-3 py-2 border text-stone-900">
                    </div>

                    <div>
                        <label for="condiciones" class="block text-xs font-semibold uppercase tracking-wider text-stone-600">Condiciones de Venta / Pago / Mínimos</label>
                        <textarea name="condiciones" id="condiciones" rows="4" placeholder="Ej. Pago contra entrega, pedido mínimo $50..." class="mt-1 block w-full rounded-lg border-stone-300 shadow-2xs focus:border-amber-600 focus:ring-amber-600 sm:text-sm px-3 py-2 border text-stone-900">{{ old('condiciones', $supplier->condiciones) }}</textarea>
                    </div>

                    <div class="flex justify-end space-x-3 pt-2">
                        <a href="{{ route('suppliers.index') }}" class="px-4 py-2.5 bg-stone-100 text-stone-700 rounded-lg hover:bg-stone-200 font-semibold text-xs uppercase tracking-wider transition">
                            Cancelar
                        </a>
                        <button type="submit" class="px-5 py-2.5 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-semibold text-xs uppercase tracking-wider transition">
                            Guardar Cambios
                        </button>
                    </div>
                </form>

                <div class="flex justify-start pt-4 mt-4 border-t border-stone-100">
                    <form method="POST" action="{{ route($supplier->is_active ? 'suppliers.archive' : 'suppliers.restore', $supplier) }}" data-confirm-title="{{ $supplier->is_active ? 'Archivar proveedor' : 'Reactivar proveedor' }}" data-confirm-message="{{ $supplier->is_active ? '¿Archivar este proveedor? Sus productos, catálogos y PDF se conservarán, pero no se podrán cargar nuevos catálogos ni aplicar fórmulas de precios hasta reactivarlo.' : '¿Reactivar este proveedor?' }}">
                        @csrf
                        <button type="submit" class="px-4 py-2.5 {{ $supplier->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }} rounded-lg font-semibold text-xs uppercase tracking-wider transition">
                            {{ $supplier->is_active ? 'Archivar Proveedor' : 'Reactivar Proveedor' }}
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>

