<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** The students of one of the tutor's classes, with search (name in either language, university ID or e-mail). */
class StudentController extends Controller
{
    public function index(Request $request, CourseClass $class)
    {
        Gate::authorize('teach', $class);
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = trim($data['q'] ?? '');
        // "%" and "_" typed by the user are searched as text: escape them with "!" (works in MySQL and SQLite alike).
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
        $match = fn ($w) => $w
            ->whereRaw("students.name_ar LIKE ? ESCAPE '!'", [$like])
            ->orWhereRaw("students.name_en LIKE ? ESCAPE '!'", [$like])
            ->orWhereRaw("students.university_id LIKE ? ESCAPE '!'", [$like])
            ->orWhereRaw("students.email LIKE ? ESCAPE '!'", [$like]);

        $students = $class->students()->getQuery()
            ->select('students.*')
            ->when($q !== '', fn ($query) => $query->where($match))
            ->orderBy('students.name_en');

        $page = $this->paginate($students, $request);

        // Same {data, meta} shape as the other lists.
        return response()->json([
            'data' => $page->getCollection()->map(fn (Student $s) => [
                'id' => (string) $s->id,
                'universityId' => $s->university_id,
                'name' => ['ar' => $s->name_ar, 'en' => $s->name_en],
                'email' => $s->email,
            ])->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }
}
