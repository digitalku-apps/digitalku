<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup\Http\Controllers;

use Digitalku\Core\Auth\PasswordConfirmation;
use Digitalku\Modules\Backup\BackupFailed;
use Digitalku\Modules\Backup\BackupManager;
use Digitalku\Modules\Backup\BackupRecord;
use Digitalku\Modules\Backup\Disks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Backup, download, upload and restore are plain requests (not Livewire):
 * they can take minutes, and a restore replaces the session table.
 */
class BackupController
{
    public function __construct(private readonly BackupManager $backups) {}

    public function run(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(BackupRecord::TYPES)],
            'disks' => ['required', 'array', 'min:1'],
            'disks.*' => [Rule::in(array_keys(Disks::options()))],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $record = $this->backups->run($data['type'], array_values($data['disks']), 'manual', $data['note'] ?? null, $this->userId());
        } catch (BackupFailed $e) {
            return $this->back(__('backup::backup.errors.failed', ['reason' => $e->getMessage()]), 'danger');
        }

        return $this->back(__('backup::backup.messages.created', ['name' => (string) $record->path]));
    }

    public function download(BackupRecord $backup): Response
    {
        if (! PasswordConfirmation::isRecent()) {
            return redirect(PasswordConfirmation::redirectUrl(route('dk.backup.admin.download', $backup)));
        }

        try {
            return $this->backups->download($backup);
        } catch (BackupFailed $e) {
            return $this->back($e->getMessage(), 'danger');
        }
    }

    public function upload(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'extensions:zip']]);

        try {
            $this->backups->storeUpload($request->file('file'), $this->userId());
        } catch (BackupFailed $e) {
            return $this->back($e->getMessage(), 'danger');
        }

        return $this->back(__('backup::backup.messages.uploaded'));
    }

    public function restore(Request $request, BackupRecord $backup): RedirectResponse
    {
        if (! PasswordConfirmation::isRecent()) {
            return redirect(PasswordConfirmation::redirectUrl(route('dk.backup.admin.index')));
        }
        $request->validate([
            'parts' => ['required', 'array', 'min:1'],
            'parts.*' => [Rule::in(['database', 'files'])],
            'confirm_name' => ['required', 'string'],
            'password' => ['nullable', 'string'],
        ]);
        if (! hash_equals((string) setting('general.identity.name'), (string) $request->input('confirm_name'))) {
            return $this->back(__('backup::backup.errors.name'), 'danger');
        }
        $parts = (array) $request->input('parts');

        try {
            $this->backups->restore($backup, in_array('database', $parts, true), in_array('files', $parts, true), $request->input('password'), userId: $this->userId());
        } catch (BackupFailed $e) {
            return $this->back($e->getMessage(), 'danger');
        }

        // The sessions table may have been replaced: the admin may need to log in again.
        return $this->back(__('backup::backup.messages.restored'));
    }

    private function userId(): ?int
    {
        $id = auth()->id();

        return $id !== null ? (int) $id : null;
    }

    private function back(string $message, string $type = 'success'): RedirectResponse
    {
        $redirect = redirect()->route('dk.backup.admin.index')->with('dk.toast', ['message' => $message, 'type' => $type]);

        return $type === 'danger' ? $redirect->with('dk-backup.error', $message) : $redirect;
    }
}
