<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\InstructorReport;
use Inertia\Inertia;
use Inertia\Response;

class ProgressController extends Controller
{
    public function index(InstructorReport $report): Response
    {
        return Inertia::render('Instructor/Index', $report->overview());
    }

    public function show(User $student, InstructorReport $report): Response
    {
        abort_unless($student->role === UserRole::Student, 404);

        return Inertia::render('Instructor/Student', $report->student($student));
    }
}
