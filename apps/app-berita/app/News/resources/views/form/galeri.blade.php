{{-- Photo gallery editor: list of {url, keterangan}; images are chosen from the media library. --}}
<div x-data="{
        items: $wire.entangle({{ Js::from($path) }}),
        add() { if (! window.dk?.media?.available()) return; window.dk.media.pick((m) => { this.items = [...(this.items || []), { url: m.url, keterangan: m.alt || '' }] }, { kind: 'image' }) },
        remove(i) { this.items = this.items.filter((_, n) => n !== i) },
        move(i, d) { const a = [...this.items]; const j = i + d; if (j < 0 || j >= a.length) return; [a[i], a[j]] = [a[j], a[i]]; this.items = a },
     }" class="space-y-3" data-news-galeri>
    <label class="block text-sm font-medium">{{ $field->getLabel() }}</label>
    @if ($field->getHelp())<p class="text-xs text-gray-500">{{ $field->getHelp() }}</p>@endif
    @if ($error)<p class="text-xs text-danger-600">{{ $error }}</p>@endif
    <ul class="grid gap-3 sm:grid-cols-2">
        <template x-for="(item, i) in (items || [])" :key="i">
            <li class="flex gap-3 rounded-lg border border-gray-200 p-2 dark:border-gray-800">
                <img :src="item.url" alt="" class="size-20 shrink-0 rounded object-cover">
                <div class="min-w-0 flex-1 space-y-2">
                    <input type="text" x-model="item.keterangan" maxlength="300" placeholder="{{ __('news::news.artikel.galeri_keterangan') }}"
                           class="w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <div class="flex gap-1">
                        <button type="button" class="rounded p-1 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" @click="move(i, -1)" aria-label="{{ __('news::news.artikel.geser_naik') }}"><x-dk::icon name="arrow-up" class="size-4" /></button>
                        <button type="button" class="rounded p-1 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" @click="move(i, 1)" aria-label="{{ __('news::news.artikel.geser_turun') }}"><x-dk::icon name="arrow-down" class="size-4" /></button>
                        <button type="button" class="ms-auto rounded p-1 text-danger-600 hover:bg-danger-50" @click="remove(i)" aria-label="{{ __('news::news.delete') }}"><x-dk::icon name="trash-2" class="size-4" /></button>
                    </div>
                </div>
            </li>
        </template>
    </ul>
    <x-dk::button type="button" size="sm" variant="outline" icon="image-plus" @click="add()">{{ __('news::news.artikel.galeri_tambah') }}</x-dk::button>
</div>
