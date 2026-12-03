<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lecturer evaluation by students (EDOM): questions on a 1–5 scale.
        Schema::create('sia_edom_pertanyaan', function (Blueprint $table) {
            $table->id();
            $table->json('teks');
            $table->string('kelompok', 50)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Who has filled in (prevents a second answer); kept apart from the answers so results stay anonymous.
        Schema::create('sia_edom_isi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('sia_semester')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('sia_kelas')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('sia_dosen')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('sia_mahasiswa')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unique(['kelas_id', 'dosen_id', 'mahasiswa_id']);
        });

        // The answers, without the student.
        Schema::create('sia_edom_respon', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('sia_semester')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('sia_kelas')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('sia_dosen')->cascadeOnDelete();
            $table->foreignId('prodi_id')->constrained('sia_prodi')->cascadeOnDelete();
            $table->json('jawaban'); // {pertanyaan_id: 1..5}
            $table->text('saran')->nullable();
            $table->index(['semester_id', 'dosen_id']);
        });

        $now = now();
        $rows = [
            ['Pedagogik', 'Dosen menjelaskan tujuan dan rencana perkuliahan di awal semester.', 'The lecturer explained the course goals and plan at the start of the term.', 'وضّح المحاضر أهداف المقرر وخطته في بداية الفصل.'],
            ['Pedagogik', 'Materi disampaikan dengan jelas dan mudah dipahami.', 'The material was presented clearly and was easy to understand.', 'قُدّمت المادة بوضوح وسهولة في الفهم.'],
            ['Pedagogik', 'Dosen memberi kesempatan bertanya dan menanggapi dengan baik.', 'The lecturer gave room for questions and answered them well.', 'أتاح المحاضر فرصة للأسئلة وأجاب عنها جيدًا.'],
            ['Profesional', 'Dosen menguasai materi kuliah.', 'The lecturer mastered the course material.', 'يُتقن المحاضر مادة المقرر.'],
            ['Profesional', 'Contoh dan tugas relevan dengan materi dan dunia kerja.', 'Examples and assignments were relevant to the material and to work.', 'الأمثلة والواجبات مرتبطة بالمادة وبسوق العمل.'],
            ['Kepribadian', 'Dosen hadir dan memulai kuliah tepat waktu.', 'The lecturer attended and started classes on time.', 'يحضر المحاضر ويبدأ المحاضرات في موعدها.'],
            ['Sosial', 'Dosen bersikap adil dan menghargai mahasiswa.', 'The lecturer was fair and respectful to students.', 'يتعامل المحاضر بعدل واحترام مع الطلاب.'],
            ['Penilaian', 'Penilaian dilakukan secara objektif dan hasilnya diumumkan.', 'Assessment was objective and the results were shared.', 'التقييم موضوعي وتُعلن نتائجه.'],
        ];
        foreach ($rows as $i => [$kelompok, $id, $en, $ar]) {
            DB::table('sia_edom_pertanyaan')->insert([
                'teks' => json_encode(['id' => $id, 'en' => $en, 'ar' => $ar], JSON_UNESCAPED_UNICODE),
                'kelompok' => $kelompok, 'urutan' => ($i + 1) * 10, 'aktif' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_edom_respon');
        Schema::dropIfExists('sia_edom_isi');
        Schema::dropIfExists('sia_edom_pertanyaan');
    }
};
