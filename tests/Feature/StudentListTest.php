<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCatalog;
use Tests\TestCase;

/** A tutor explores the students of one of their classes, with search. */
class StudentListTest extends TestCase
{
    use BuildsCatalog, RefreshDatabase;

    public function test_lists_and_searches_the_students_of_my_class_only(): void
    {
        $tutor = User::factory()->create();
        $class = $this->classFor($tutor, students: 3);
        $rahaf = Student::create(['university_id' => 'rahaf_100200', 'name_ar' => 'رهف الحداد', 'name_en' => 'Rahaf Haddad', 'email' => 'rahaf_100200@svuonline.org']);
        $class->students()->attach($rahaf->id);
        Student::create(['university_id' => 'rahaf_999999', 'name_ar' => 'رهف أخرى', 'name_en' => 'Rahaf Other', 'email' => 'rahaf_999999@svuonline.org']); // not enrolled

        $this->actingAs($tutor)->getJson("/api/v1/classes/{$class->id}/students")
            ->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('meta.total', 4);

        foreach (['رهف', 'haddad', '100200', 'rahaf_100200@'] as $q) {
            $this->actingAs($tutor)->getJson("/api/v1/classes/{$class->id}/students?q=".urlencode($q))
                ->assertJsonCount(1, 'data')->assertJsonPath('data.0.universityId', 'rahaf_100200')
                ->assertJsonPath('data.0.name.ar', 'رهف الحداد');
        }
        // "%" is searched as text, not as a wildcard.
        $this->actingAs($tutor)->getJson("/api/v1/classes/{$class->id}/students?q=%25")->assertJsonCount(0, 'data');

        // Another tutor's class is refused.
        $this->actingAs(User::factory()->create())->getJson("/api/v1/classes/{$class->id}/students")->assertForbidden();
    }
}
