<?php
require_once __DIR__ . '/../models/Institution.php';
require_once __DIR__ . '/../models/Program.php';
require_once __DIR__ . '/../models/Course.php';

class AdminController
{
    /**
     * List + create institutions
     */
    public function institutions(): void
    {
        requireRole('admin');
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $country = trim($_POST['country'] ?? 'Malaysia');
            $status = $_POST['mqa_accreditation_status'] ?? 'pending';
            $reference = trim($_POST['mqa_reference'] ?? '');

            if ($name === '') {
                $message = ['type' => 'error', 'text' => 'Institution name is required.'];
            } else {
                Institution::create($name, $country, $status, $reference);
                $message = ['type' => 'success', 'text' => "Institution \"$name\" created."];
            }
        }

        $institutions = Institution::getAll();
        require __DIR__ . '/../views/admin/institutions.php';
    }

    /**
     * List + create programs
     */
    public function programs(): void
    {
        requireRole('admin');
        $message = null;
        $institutions = Institution::getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $institutionId = (int) ($_POST['institution_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $mqfLevel = (int) ($_POST['mqf_level'] ?? 0);
            $creditsRequired = (int) ($_POST['credits_required'] ?? 0);

            if ($institutionId <= 0 || $name === '' || $mqfLevel <= 0 || $creditsRequired <= 0) {
                $message = ['type' => 'error', 'text' => 'Please fill in all fields correctly.'];
            } else {
                Program::create($institutionId, $name, $mqfLevel, $creditsRequired);
                $message = ['type' => 'success', 'text' => "Program \"$name\" created."];
            }
        }

        $programs = Program::getAllWithInstitution();
        require __DIR__ . '/../views/admin/programs.php';
    }

    /**
     * List + create courses (with syllabus text used later for comparison)
     */
    public function courses(): void
    {
        requireRole('admin');
        $message = null;
        $programs = Program::getAllWithInstitution();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $programId = (int) ($_POST['program_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $credits = (int) ($_POST['credits'] ?? 0);
            $hours = (int) ($_POST['hours'] ?? 0);
            $syllabus = trim($_POST['syllabus'] ?? '');

            if ($programId <= 0 || $name === '' || $credits <= 0 || $hours <= 0 || $syllabus === '') {
                $message = ['type' => 'error', 'text' => 'Please fill in all fields, including the syllabus.'];
            } else {
                Course::create($programId, $name, $credits, $hours, $syllabus);
                $message = ['type' => 'success', 'text' => "Course \"$name\" created."];
            }
        }

        $courses = Course::getAllWithDetails();
        require __DIR__ . '/../views/admin/courses.php';
    }
}
