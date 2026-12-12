<dialog
    id="app-confirmation-dialog"
    class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-stone-200 bg-white p-0 text-stone-800 shadow-2xl backdrop:bg-stone-950/50"
    aria-labelledby="app-confirmation-title"
    aria-describedby="app-confirmation-message"
>
    <div class="p-6 sm:p-7">
        <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-full bg-amber-50 text-amber-700">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3m0 4h.01M10.3 3.9 1.9 18.2A1.8 1.8 0 0 0 3.5 21h17a1.8 1.8 0 0 0 1.6-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z" />
            </svg>
        </div>
        <h2 id="app-confirmation-title" class="text-lg font-bold text-stone-900">Confirmar acción</h2>
        <p id="app-confirmation-message" class="mt-2 text-sm leading-6 text-stone-600"></p>
        <div class="mt-6 flex justify-end gap-3">
            <button id="app-confirmation-cancel" type="button" class="rounded-lg bg-stone-100 px-4 py-2.5 text-sm font-semibold text-stone-700 transition hover:bg-stone-200">
                Cancelar
            </button>
            <button id="app-confirmation-accept" type="button" class="rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-700">
                Confirmar
            </button>
        </div>
    </div>
</dialog>

@vite('resources/js/app.js')
