{{-- Toast stack (bottom end). Flash from PHP: session()->flash('dk.toast', ['message' => '...', 'type' => 'success']) --}}
@php $flash = session('dk.toast'); @endphp
<div x-data x-init="@if ($flash) $nextTick(() => dk.toast(@js($flash['message'] ?? ''), @js($flash['type'] ?? 'success'))) @endif"
     class="pointer-events-none fixed bottom-4 end-4 z-[300] flex w-full max-w-sm flex-col gap-2" aria-live="polite">
    <template x-for="toast in $store.dkToast.items" :key="toast.id">
        <div x-transition class="pointer-events-auto flex items-start gap-3 rounded-lg border bg-white p-4 text-sm shadow-lg dark:bg-gray-900"
             :class="{
                'border-success-200 dark:border-success-800': toast.type === 'success',
                'border-danger-200 dark:border-danger-800': toast.type === 'danger' || toast.type === 'error',
                'border-warning-200 dark:border-warning-800': toast.type === 'warning',
                'border-info-200 dark:border-info-800': toast.type === 'info',
             }">
            <span class="mt-0.5 size-2 shrink-0 rounded-full"
                  :class="{ 'bg-success-500': toast.type === 'success', 'bg-danger-500': toast.type === 'danger' || toast.type === 'error', 'bg-warning-500': toast.type === 'warning', 'bg-info-500': toast.type === 'info' }"></span>
            <p class="min-w-0 flex-1 text-gray-800 dark:text-gray-200" x-text="toast.message"></p>
            <button type="button" class="text-gray-400 hover:text-gray-700" @click="$store.dkToast.dismiss(toast.id)" aria-label="{{ __('dk::ui.dismiss') }}">
                <x-dk::icon name="x" class="size-4" />
            </button>
        </div>
    </template>
</div>
