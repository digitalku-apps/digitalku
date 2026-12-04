<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Keuangan\Akses;
use App\Siakad\Keuangan\Kasir;
use App\Siakad\Keuangan\KeuanganException;
use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Keuangan\Online\TagihanPayable;
use App\Siakad\Keuangan\Penagihan;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * One bill: items, payments; the student uploads a transfer proof, finance
 * accepts / rejects (reason), records cash, or cancels the bill (reason).
 */
class TagihanDetail extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $tagihanId;

    public string $jumlah = '';

    public string $tanggal = '';

    public string $catatan = '';

    /** @var TemporaryUploadedFile|null */
    public $bukti = null;

    public string $alasan = '';

    public ?int $tolakId = null;

    public string $alasanBatal = '';

    public ?string $error = null;

    public function mount(int $tagihanId): void
    {
        $this->tagihanId = $tagihanId;
        abort_unless($this->akses()->canViewTagihan(auth()->user(), $this->tagihan()), 403);
        $this->resetForm();
    }

    public function sendProof(): void
    {
        $this->validate(['bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'], 'tanggal' => ['required', 'date']],
            [], ['bukti' => __('siakad::siakad.keuangan.proof')]);
        $this->act(fn (Tagihan $t) => app(Kasir::class)->unggah($t, auth()->user(), $this->number(), $this->bukti, Carbon::parse($this->tanggal), $this->catatan),
            __('siakad::siakad.keuangan.uploaded'));
    }

    public function recordCash(): void
    {
        $this->validate(['tanggal' => ['required', 'date']]);
        $this->act(fn (Tagihan $t) => app(Kasir::class)->catatTunai($t, auth()->user(), $this->number(), Carbon::parse($this->tanggal), $this->catatan),
            __('siakad::siakad.keuangan.recorded'));
    }

    public function accept(int $id): void
    {
        $this->act(fn () => app(Kasir::class)->terima($this->pembayaran($id), auth()->user()), __('siakad::siakad.keuangan.accepted'));
    }

    public function startReject(int $id): void
    {
        $this->tolakId = $id;
        $this->alasan = '';
    }

    public function reject(): void
    {
        $this->act(fn () => app(Kasir::class)->tolak($this->pembayaran((int) $this->tolakId), auth()->user(), $this->alasan), __('siakad::siakad.keuangan.rejected'));
    }

    public function cancelBill(): void
    {
        $this->act(fn (Tagihan $t) => app(Penagihan::class)->batal($t, $this->alasanBatal, auth()->user()), __('siakad::siakad.keuangan.cancelled'));
    }

    /** @param  Closure(Tagihan): mixed  $action */
    private function act(Closure $action, string $done): void
    {
        $this->error = null;
        try {
            $action($this->tagihan());
        } catch (KeuanganException $e) {
            $this->error = $e->getMessage();

            return;
        }
        $this->resetForm();
        $this->dispatch('dk-toast', message: $done, type: 'success');
    }

    private function resetForm(): void
    {
        $t = $this->tagihan();
        $this->jumlah = $t->terbuka() ? rtrim(rtrim(number_format(max(0, $t->sisa() - (float) $t->pembayaran()->where('status', Pembayaran::MENUNGGU)->sum('jumlah')), 2, '.', ''), '0'), '.') : '';
        $this->tanggal = now()->toDateString();
        $this->catatan = '';
        $this->bukti = null;
        $this->tolakId = null;
        $this->alasan = '';
        $this->alasanBatal = '';
    }

    private function number(): string
    {
        return str_replace(['.', ','], ['', '.'], trim($this->jumlah));
    }

    private function tagihan(): Tagihan
    {
        return Tagihan::withoutDataScope()->with(['mahasiswa.prodi', 'semester', 'items'])->findOrFail($this->tagihanId);
    }

    private function pembayaran(int $id): Pembayaran
    {
        return Pembayaran::withoutDataScope()->where('tagihan_id', $this->tagihanId)->findOrFail($id);
    }

    private function akses(): Akses
    {
        return app(Akses::class);
    }

    public function render(): View
    {
        $t = $this->tagihan();
        $user = auth()->user();

        return view('siakad::livewire.tagihan-detail', [
            'tagihan' => $t,
            'payments' => $t->pembayaran()->latest('id')->get(),
            'canUpload' => $this->akses()->canUpload($user, $t),
            'online' => TagihanPayable::jumlah($t),
            'canRecord' => $this->akses()->canRecord($user, $t),
            'canManage' => $this->akses()->canManageTagihan($user, $t) && $t->status !== Tagihan::BATAL,
            'canVerify' => fn (Pembayaran $p) => $this->akses()->canVerify($user, $p),
            'rekening' => (string) setting('akademik.keuangan.rekening', ''),
        ]);
    }
}
