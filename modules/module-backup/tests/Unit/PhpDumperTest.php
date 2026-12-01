<?php

use Digitalku\Modules\Backup\Database\PhpDumper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

it('dumps and restores tables, indexes and tricky values', function () {
    Schema::create('notes', function (Blueprint $t) {
        $t->id();
        $t->string('title')->unique();
        $t->text('body')->nullable();
        $t->boolean('pinned')->default(false);
    });
    $tricky = "baris 1\nbaris 2 'kutip' \"dobel\" ; -- bukan komentar\n-- dk:fake\nعربي ✓";
    DB::table('notes')->insert([
        ['title' => 'a', 'body' => $tricky, 'pinned' => true],
        ['title' => 'b', 'body' => null, 'pinned' => false],
    ]);
    $file = sys_get_temp_dir().'/dk-dump-'.getmypid().'.sql';
    (new PhpDumper(DB::connection()))->dump($file);

    DB::table('notes')->delete();
    Schema::create('created_later', fn (Blueprint $t) => $t->id());

    PhpDumper::restore(DB::connection(), $file);

    expect(DB::table('notes')->orderBy('id')->pluck('body')->all())->toBe([$tricky, null])
        ->and((bool) DB::table('notes')->where('title', 'a')->value('pinned'))->toBeTrue()
        ->and(Schema::hasTable('created_later'))->toBeFalse()
        ->and(Schema::hasTable('users'))->toBeTrue()
        ->and(collect(Schema::getIndexes('notes'))->contains(fn ($i) => $i['unique'] && $i['columns'] === ['title']))->toBeTrue();
    expect(fn () => DB::table('notes')->insert(['title' => 'a']))->toThrow(Exception::class);
    File::delete($file);
});
