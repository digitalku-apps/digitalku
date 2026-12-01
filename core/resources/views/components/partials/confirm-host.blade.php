{{-- Centered confirmation dialog. Used through dk.confirm() or data-confirm attributes. --}}
<div x-data x-cloak x-show="$store.dkConfirm.visible" class="fixed inset-0 z-[200] flex items-center justify-center p-4"
     role="alertdialog" aria-modal="true" @keydown.escape.window="$store.dkConfirm.visible && $store.dkConfirm.answer(false)">
    <div x-show="$store.dkConfirm.visible" x-transition.opacity class="absolute inset-0 bg-gray-950/50" @click="$store.dkConfirm.answer(false)"></div>
    <div x-show="$store.dkConfirm.visible" x-transition.scale.95
         x-effect="$store.dkConfirm.visible && $nextTick(() => $refs.confirmButton.focus())"
         class="relative w-full max-w-md rounded-lg bg-white p-6 shadow-2xl dark:bg-gray-900">
        <div class="flex gap-4">
            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full"
                  :class="$store.dkConfirm.danger ? 'bg-danger-50 text-danger-600 dark:bg-danger-950' : 'bg-primary-50 text-primary-600 dark:bg-primary-950'">
                <x-dk::icon name="circle-alert" class="size-5" />
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100" x-text="$store.dkConfirm.title"></h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400" x-show="$store.dkConfirm.message" x-text="$store.dkConfirm.message"></p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <x-dk::button variant="outline" @click="$store.dkConfirm.answer(false)"><span x-text="$store.dkConfirm.cancelText"></span></x-dk::button>
            <button type="button" x-ref="confirmButton" @click="$store.dkConfirm.answer(true)"
                    class="inline-flex h-9 items-center justify-center rounded-md px-4 text-sm font-medium shadow-xs"
                    :class="$store.dkConfirm.danger ? 'bg-danger-600 text-danger-fg hover:bg-danger-700' : 'bg-primary-600 text-primary-fg hover:bg-primary-700'"
                    x-text="$store.dkConfirm.confirmText"></button>
        </div>
    </div>
</div>
