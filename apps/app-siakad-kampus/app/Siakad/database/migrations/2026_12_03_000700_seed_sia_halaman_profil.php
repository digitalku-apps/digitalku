<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** A "Profil" page as an unpublished draft, so campuses start from a filled-in example. */
    public function up(): void
    {
        if (DB::table('sia_halaman')->exists()) {
            return;
        }
        DB::table('sia_halaman')->insert([
            'slug' => 'profil',
            'judul' => json_encode(['id' => 'Profil', 'en' => 'Profile', 'ar' => 'نبذة عنا'], JSON_UNESCAPED_UNICODE),
            'isi' => json_encode([
                'id' => '<h2>Sejarah</h2><p>Tuliskan sejarah singkat kampus di sini.</p><h2>Visi</h2><p>…</p><h2>Misi</h2><ul><li>…</li></ul>',
                'en' => '<h2>History</h2><p>Write a short history of the campus here.</p><h2>Vision</h2><p>…</p><h2>Mission</h2><ul><li>…</li></ul>',
                'ar' => '<h2>التاريخ</h2><p>اكتب هنا نبذة مختصرة عن تاريخ الجامعة.</p><h2>الرؤية</h2><p>…</p><h2>الرسالة</h2><ul><li>…</li></ul>',
            ], JSON_UNESCAPED_UNICODE),
            'tampil_di_menu' => true,
            'urutan' => 10,
            'terbit' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('sia_halaman')->where('slug', 'profil')->where('terbit', false)->delete();
    }
};
