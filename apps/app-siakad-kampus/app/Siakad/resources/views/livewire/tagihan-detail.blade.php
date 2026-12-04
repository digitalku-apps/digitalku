@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.keuangan.'.$k, $r);
    $rp = fn ($n) => \App\Siakad\Keuangan\Kasir::rupiah($n);
    $badge = ['belum' => 'danger', 'sebagian' => 'warning', 'lunas' => 'success', 'batal' => 'gray'];
    $pbadge = ['menunggu' => 'warning', 'diterima' => 'success', 'ditolak' => 'danger'];
@endphp
<div class="space-y-6" data-siakad-tagihan="{{ $tagihan->status }}">
    @if ($error)<x-dk::alert variant="danger" data-siakad-keuangan-error>{{ $error }}</x-dk::alert>@endif

    <div class="grid gap-4 sm:grid-cols-3" data-help="{{ $t('help.summary') }}">
        <x-dk::card>
            <p class="text-sm text-gray-500">{{ __('siakad::siakad.status') }}</p>
            <p class="mt-1"><x-dk::badge :variant="$badge[$tagihan->status]" data-siakad-bill-status>{{ $t('status_list.'.$tagihan->status) }}</x-dk::badge></p>
            @if ($tagihan->jatuh_tempo)<p class="mt-2 text-xs text-gray-500">{{ $t('due') }}: {{ $tagihan->jatuh_tempo->translatedFormat('j M Y') }}</p>@endif
        </x-dk::card>
        <x-dk::card><p class="text-sm text-gray-500">{{ $t('total') }}</p><p class="mt-1 text-xl font-semibold tabular-nums">{{ $rp($tagihan->total) }}</p></x-dk::card>
        <x-dk::card><p class="text-sm text-gray-500">{{ $t('remaining') }}</p><p class="mt-1 text-xl font-semibold tabular-nums" data-siakad-bill-remaining>{{ $rp($tagihan->sisa()) }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $t('paid_total') }}: {{ $rp($tagihan->dibayar) }}</p></x-dk::card>
    </div>

    <x-dk::card :title="$t('items')">
        <dl class="mb-3 grid gap-1 text-sm sm:grid-cols-2">
            <div><dt class="inline text-gray-500">NIM:</dt> <dd class="inline">{{ $tagihan->mahasiswa?->nim }} — {{ $tagihan->mahasiswa?->nama }}</dd></div>
            <div><dt class="inline text-gray-500">{{ $t('jenis') }}:</dt> <dd class="inline">{{ $t('jenis_'.$tagihan->jenis) }}{{ $tagihan->semester ? ' · '.$tagihan->semester->name() : '' }}</dd></div>
            @if ($tagihan->keterangan)<div class="sm:col-span-2"><dt class="inline text-gray-500">{{ $t('note') }}:</dt> <dd class="inline">{{ $tagihan->keterangan }}</dd></div>@endif
            @if ($tagihan->alasan_batal)<div class="sm:col-span-2"><dt class="inline text-gray-500">{{ $t('cancel_reason') }}:</dt> <dd class="inline">{{ $tagihan->alasan_batal }}</dd></div>@endif
        </dl>
        <table class="w-full text-sm">
            <tbody>
                @foreach ($tagihan->items as $item)
                    <tr class="border-b border-gray-100 dark:border-gray-800"><td class="py-2">{{ $item->nama }}</td><td class="py-2 text-end tabular-nums">{{ $rp($item->nominal) }}</td></tr>
                @endforeach
                <tr><td class="py-2 font-semibold">{{ $t('total') }}</td><td class="py-2 text-end font-semibold tabular-nums">{{ $rp($tagihan->total) }}</td></tr>
            </tbody>
        </table>
    </x-dk::card>

    <x-dk::card :title="$t('payments')" data-help="{{ $t('help.payments') }}">
        @if ($payments->isEmpty())
            <p class="text-sm text-gray-500">{{ $t('no_payments') }}</p>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-gray-800" data-siakad-payments>
                @foreach ($payments as $p)
                    <li class="flex flex-wrap items-center gap-3 py-3" data-siakad-payment="{{ $p->id }}">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium tabular-nums">{{ $rp($p->jumlah) }} <span class="text-xs font-normal text-gray-500">· {{ $t('method_'.$p->metode) }} · {{ $p->tanggal->translatedFormat('j M Y') }}</span></p>
                            @if ($p->catatan)<p class="text-xs text-gray-500">{{ $p->catatan }}</p>@endif
                            @if ($p->alasan_tolak)<p class="text-xs text-danger-600">{{ $t('reject_reason') }}: {{ $p->alasan_tolak }}</p>@endif
                        </div>
                        <x-dk::badge :variant="$pbadge[$p->status]">{{ $t('payment_status.'.$p->status) }}</x-dk::badge>
                        @if ($p->bukti_path)<x-dk::button size="sm" variant="ghost" icon="paperclip" :href="route('dk.siakad.admin.keuangan.bukti', $p->id)" target="_blank">{{ $t('proof') }}</x-dk::button>@endif
                        @if ($p->status === 'diterima')<x-dk::button size="sm" variant="ghost" icon="printer" :href="route('dk.siakad.admin.keuangan.kuitansi', $p->id)" target="_blank" data-siakad-receipt>{{ $t('receipt') }} {{ $p->nomor }}</x-dk::button>@endif
                        @if ($canVerify($p))
                            <x-dk::button size="sm" icon="check" wire:click="accept({{ $p->id }})" data-siakad-accept>{{ $t('accept') }}</x-dk::button>
                            <x-dk::button size="sm" variant="outline" icon="x" wire:click="startReject({{ $p->id }})" data-siakad-reject>{{ $t('reject') }}</x-dk::button>
                        @endif
                    </li>
                    @if ($tolakId === $p->id)
                        <li class="py-3" data-siakad-reject-form>
                            <x-dk::field :label="$t('reject_reason')" for="sia-reject-reason">
                                <textarea id="sia-reject-reason" rows="2" wire:model="alasan" class="dk-input" maxlength="191"></textarea>
                            </x-dk::field>
                            <div class="mt-2 flex justify-end gap-2">
                                <x-dk::button size="sm" variant="ghost" wire:click="$set('tolakId', null)">{{ __('dk::ui.cancel') }}</x-dk::button>
                                <x-dk::button size="sm" variant="danger" wire:click="reject" data-siakad-reject-confirm>{{ $t('reject') }}</x-dk::button>
                            </div>
                        </li>
                    @endif
                @endforeach
            </ul>
        @endif
    </x-dk::card>

    @if ($canUpload && $online > 0)
        @if (app(\Digitalku\Modules\Payment\Payment::class)->enabled())
            <x-dk::card :title="$t('online_title')" data-siakad-pay-online data-help="{{ $t('help.online') }}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $t('online_help', ['jumlah' => $rp($online)]) }}</p>
                    <x-payment::pay-button type="siakad.tagihan" :id="$tagihan->id" :label="$t('pay_online')" />
                </div>
            </x-dk::card>
        @endif
    @endif

    @if ($canUpload)
        <x-dk::card :title="$t('upload_title')" data-siakad-upload data-help="{{ $t('help.upload') }}">
            @if ($rekening !== '')<x-dk::alert variant="info" class="mb-4" :title="$t('transfer_to')"><span class="whitespace-pre-line">{{ $rekening }}</span></x-dk::alert>@endif
            <div class="grid gap-4 sm:grid-cols-3">
                <x-dk::field :label="$t('amount')" for="sia-pay-amount" :help="$t('instalment_help')"><input id="sia-pay-amount" type="number" min="1" step="1" wire:model="jumlah" class="dk-input"></x-dk::field>
                <x-dk::field :label="$t('transfer_date')" for="sia-pay-date" :error="$errors->first('tanggal')"><input id="sia-pay-date" type="date" wire:model="tanggal" class="dk-input"></x-dk::field>
                <x-dk::field :label="$t('proof')" for="sia-pay-proof" :error="$errors->first('bukti')" :help="$t('proof_help')"><input id="sia-pay-proof" type="file" accept=".jpg,.jpeg,.png,.pdf" wire:model="bukti" class="dk-input"></x-dk::field>
            </div>
            <x-dk::field class="mt-4" :label="$t('note')" for="sia-pay-note"><input id="sia-pay-note" type="text" wire:model="catatan" class="dk-input" maxlength="191"></x-dk::field>
            <div class="mt-4 flex justify-end"><x-dk::button icon="upload" wire:click="sendProof" wire:loading.attr="disabled" wire:target="bukti,sendProof" data-siakad-upload-submit>{{ $t('upload') }}</x-dk::button></div>
        </x-dk::card>
    @endif

    @if ($canRecord)
        <x-dk::card :title="$t('record_cash')" data-siakad-cash data-help="{{ $t('help.cash') }}">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-dk::field :label="$t('amount')" for="sia-cash-amount" :help="$t('instalment_help')"><input id="sia-cash-amount" type="number" min="1" step="1" wire:model="jumlah" class="dk-input"></x-dk::field>
                <x-dk::field :label="$t('date')" for="sia-cash-date"><input id="sia-cash-date" type="date" wire:model="tanggal" class="dk-input"></x-dk::field>
                <x-dk::field :label="$t('note')" for="sia-cash-note"><input id="sia-cash-note" type="text" wire:model="catatan" class="dk-input" maxlength="191"></x-dk::field>
            </div>
            <div class="mt-4 flex justify-end"><x-dk::button icon="banknote" wire:click="recordCash" data-siakad-cash-submit>{{ $t('record') }}</x-dk::button></div>
        </x-dk::card>
    @endif

    @if ($canManage)
        <x-dk::card :title="$t('cancel_title')" data-help="{{ $t('help.cancel') }}">
            <x-dk::field :label="$t('cancel_reason')" for="sia-cancel-reason" :help="$t('cancel_help')">
                <input id="sia-cancel-reason" type="text" wire:model="alasanBatal" class="dk-input" maxlength="191">
            </x-dk::field>
            <div class="mt-3 flex justify-end"><x-dk::button variant="danger" icon="ban" wire:click="cancelBill">{{ $t('cancel_bill') }}</x-dk::button></div>
        </x-dk::card>
    @endif
</div>
