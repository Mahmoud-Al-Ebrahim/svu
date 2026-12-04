<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseClass;
use App\Models\CourseOffering;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCatalog;
use Tests\TestCase;

/** The data migration that offers Advanced Databases (ADB) in every program, not only BIT. */
class DatabasesCourseInAllProgramsTest extends TestCase
{
    use BuildsCatalog, RefreshDatabase;

    private function migrate(): void
    {
        (require database_path('migrations/2026_12_05_120000_offer_databases_course_in_all_programs.php'))->up();
    }

    public function test_adds_adb_to_the_other_programs_with_a_class_for_the_same_tutor(): void
    {
        $tutor = User::factory()->create();
        $this->catalog(); // term F26 and program BIT
        $adb = Course::create(['program_code' => 'BIT', 'code' => 'ADB', 'name_ar' => 'قواعد المعطيات المتقدمة', 'name_en' => 'Advanced Databases']);
        $this->classFor($tutor, CourseOffering::create(['course_id' => $adb->id, 'term_code' => 'F26', 'hue' => 205]), 'C1', 5);
        Program::create(['code' => 'ITE', 'name_ar' => 'هندسة نظم المعلومات', 'name_en' => 'ISE']);
        Program::create(['code' => 'MWS', 'name_ar' => 'ماجستير علوم الويب', 'name_en' => 'Web Sciences']);

        $this->migrate();
        $this->migrate(); // a second run changes nothing

        $courses = Course::where('code', 'ADB')->orderBy('program_code')->get();
        $this->assertSame(['BIT', 'ITE', 'MWS'], $courses->pluck('program_code')->all());
        $this->assertSame(['Advanced Databases'], $courses->pluck('name_en')->unique()->values()->all());
        foreach ($courses->where('program_code', '!=', 'BIT') as $course) {
            $offering = CourseOffering::where('course_id', $course->id)->sole();
            $this->assertSame('F26', $offering->term_code);
            $class = CourseClass::where('offering_id', $offering->id)->sole();
            $this->assertSame(['C1', $tutor->id], [$class->code, $class->tutor_id]);
            $this->assertGreaterThan(0, $class->students()->count());
        }
    }

    public function test_does_nothing_without_adb(): void
    {
        $this->catalog();
        Program::create(['code' => 'ITE', 'name_ar' => 'هندسة', 'name_en' => 'ISE']);

        $this->migrate();

        $this->assertSame(0, Course::where('code', 'ADB')->count());
    }
}
