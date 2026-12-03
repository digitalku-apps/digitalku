<?php

use Digitalku\Core\Support\UploadLimit;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('reads PHP size values', function () {
    expect(UploadLimit::iniBytes('2M'))->toBe(2097152)
        ->and(UploadLimit::iniBytes('512K'))->toBe(524288)
        ->and(UploadLimit::iniBytes('1G'))->toBe(1073741824)
        ->and(UploadLimit::iniBytes('-1'))->toBe(0)
        ->and(UploadLimit::iniBytes('0'))->toBe(0);
});

it('uses the smallest of the PHP and Livewire limits', function () {
    config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:1024']]);
    expect(UploadLimit::bytes())->toBe(min(1048576, ...array_filter([UploadLimit::iniBytes((string) ini_get('upload_max_filesize')), UploadLimit::iniBytes((string) ini_get('post_max_size'))])));
});

it('tells the browser the upload limit and the messages', function () {
    config(['livewire.temporary_file_upload.rules' => 'required|file|max:512']);
    $this->actingAs(makeUser())->get(route('dk.admin.dashboard'))
        ->assertSee('<meta name="dk-upload" content="524288"', false)
        ->assertSee(__('dk::ui.upload.too_big', ['max' => '512 KB']), false);
});
