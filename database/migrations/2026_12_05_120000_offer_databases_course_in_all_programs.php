<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Advanced Databases (ADB) was only in the BIT program. It is now offered in every program (ITE, MWS…) too:
// for each program without it, the course is added with the same names, an offering in each term where BIT's ADB
// is offered, and a class C1 for the tutor of BIT's ADB C1 with students. A database that was not seeded with
// ADB (a new install) is left alone; the seeder adds the same. Safe to run more than once.
return new class extends Migration
{
    public function up(): void
    {
        $source = DB::table('courses')->where('code', 'ADB')->orderBy('id')->first();
        if (! $source) {
            return;
        }

        DB::transaction(function () use ($source) {
            $offerings = DB::table('course_offerings')->where('course_id', $source->id)->get();
            foreach (DB::table('programs')->pluck('code') as $program) {
                if ($program === $source->program_code) {
                    continue;
                }
                $courseId = DB::table('courses')->where(['program_code' => $program, 'code' => 'ADB'])->value('id')
                    ?? DB::table('courses')->insertGetId([
                        'program_code' => $program, 'code' => 'ADB',
                        'name_ar' => $source->name_ar, 'name_en' => $source->name_en,
                        'description_ar' => $source->description_ar, 'description_en' => $source->description_en,
                    ]);

                foreach ($offerings as $offering) {
                    if (DB::table('course_offerings')->where(['course_id' => $courseId, 'term_code' => $offering->term_code])->exists()) {
                        continue;
                    }
                    $offeringId = DB::table('course_offerings')->insertGetId([
                        'course_id' => $courseId, 'term_code' => $offering->term_code, 'hue' => $offering->hue,
                    ]);
                    $tutor = DB::table('course_classes')->where('offering_id', $offering->id)->orderBy('code')->value('tutor_id');
                    $classId = DB::table('course_classes')->insertGetId(['offering_id' => $offeringId, 'code' => 'C1', 'tutor_id' => $tutor]);
                    $students = DB::table('students')->inRandomOrder()->limit(30)->pluck('id');
                    DB::table('enrollments')->insert($students->map(fn ($id) => ['class_id' => $classId, 'student_id' => $id])->all());
                }
            }
        });
    }

    // Data only; rolling back would delete classes that may hold real sessions and files, so it is left in place.
    public function down(): void {}
};
