<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/EmailService.php';
require_once __DIR__ . '/../lib/EmailValidator.php';
require_once __DIR__ . '/../models/Institution.php';
require_once __DIR__ . '/../models/Program.php';
require_once __DIR__ . '/../models/Course.php';
require_once __DIR__ . '/../models/CourseCatalogExtractor.php';
require_once __DIR__ . '/../models/SmeAssignment.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/TransferRequest.php';
require_once __DIR__ . '/../models/Department.php';
require_once __DIR__ . '/../models/CommitteeAssignment.php';

class AdminController
{
    /**
     * List + create institutions
     */
    public function institutions(): void
    {
        requireRole(['admin', 'committee']);
        $message = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);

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
     * Edit a single existing institution
     */
    public function editInstitution(): void
    {
        requireRole(['admin', 'committee']);
        $institutionId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $country = trim($_POST['country'] ?? 'Malaysia');
            $status = $_POST['mqa_accreditation_status'] ?? 'pending';
            $reference = trim($_POST['mqa_reference'] ?? '');

            if ($name === '') {
                $message = ['type' => 'error', 'text' => 'Institution name is required.'];
            } else {
                Institution::update($institutionId, $name, $country, $status, $reference);
                $message = ['type' => 'success', 'text' => 'Institution updated.'];
            }
        }

        $institution = Institution::findById($institutionId);
        if ($institution === null) {
            http_response_code(404);
            echo 'Institution not found.';
            return;
        }

        require __DIR__ . '/../views/admin/edit_institution.php';
    }

    /**
     * List + create programs. Creating a program can optionally include
     * an uploaded syllabus PDF: if present, every course it contains is
     * auto-extracted and the admin is redirected to a review/edit screen
     * instead of the courses being silently inserted (extraction is
     * heuristic and must be confirmed by a human before hitting the DB).
     */
    public function programs(): void
    {
        requireRole(['admin', 'committee']);
        $message = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);
        $institutions = Institution::getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $institutionId = (int) ($_POST['institution_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $variant = $_POST['variant'] ?? '';
            $mqfLevel = (int) ($_POST['mqf_level'] ?? 0);
            $creditsRequired = (int) ($_POST['credits_required'] ?? 0);

            if ($institutionId <= 0 || $name === '' || !in_array($variant, ['local', 'international'], true) || $mqfLevel <= 0 || $creditsRequired <= 0) {
                $message = ['type' => 'error', 'text' => 'Please fill in all fields correctly.'];
            } else {
                try {
                    $programId = Program::create($institutionId, $name, $variant, $mqfLevel, $creditsRequired);
                } catch (PDOException $e) {
                    if ((int) $e->getCode() === 23000) {
                        $message = [
                            'type' => 'error',
                            'text' => "A program named \"$name\" ($variant) already exists for this institution. Edit the existing one instead, or choose a different name/variant.",
                        ];
                    } else {
                        $message = ['type' => 'error', 'text' => 'Could not create the program due to a database error.'];
                    }
                    $programs = Program::getAllWithInstitution();
                    require __DIR__ . '/../views/admin/programs.php';
                    return;
                }

                $extractedCourses = $this->extractCoursesFromUpload($_FILES['syllabus_pdf'] ?? null);

                if (!empty($extractedCourses)) {
                    $_SESSION['pending_course_import'] = [
                        'program_id' => $programId,
                        'program_name' => $name,
                        'courses' => $extractedCourses,
                    ];
                    header('Location: index.php?action=admin-course-import-review');
                    exit;
                }

                if (!empty($_FILES['syllabus_pdf']['name'])) {
                    // A file was uploaded but nothing could be parsed from it.
                    $message = [
                        'type' => 'error',
                        'text' => "Program \"$name\" created, but no courses could be automatically detected in the uploaded PDF. Add them manually below, or try uploading again.",
                    ];
                } else {
                    $message = ['type' => 'success', 'text' => "Program \"$name\" created."];
                }
            }
        }

        $programs = Program::getAllWithInstitution();
        require __DIR__ . '/../views/admin/programs.php';
    }

    /**
     * Review/edit screen for courses auto-extracted from an uploaded
     * syllabus PDF, shown right after creating a program. The admin can
     * correct any field, uncheck rows that were mis-detected, then
     * confirm to actually insert them via Course::createMany().
     */
    public function courseImportReview(): void
    {
        requireRole(['admin', 'committee']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $programId = (int) ($_POST['program_id'] ?? 0);
            $include = $_POST['include'] ?? [];
            $codes = $_POST['course_code'] ?? [];
            $names = $_POST['name'] ?? [];
            $credits = $_POST['credits'] ?? [];
            $hours = $_POST['hours'] ?? [];
            $syllabi = $_POST['syllabus'] ?? [];

            $rowsToImport = [];
            foreach ($include as $i => $checked) {
                if (!$checked) {
                    continue;
                }
                $rowsToImport[] = [
                    'course_code' => $codes[$i] ?? '',
                    'name' => $names[$i] ?? '',
                    'credits' => $credits[$i] ?? 0,
                    'hours' => $hours[$i] ?? 0,
                    'syllabus' => $syllabi[$i] ?? '',
                ];
            }

            $created = $programId > 0 ? Course::createMany($programId, $rowsToImport) : 0;

            unset($_SESSION['pending_course_import']);

            $_SESSION['flash_message'] = [
                'type' => $created > 0 ? 'success' : 'error',
                'text' => $created > 0
                    ? "$created course(s) imported successfully."
                    : 'No courses were imported — check that at least one row was checked and complete.',
            ];
            header('Location: index.php?action=admin-courses');
            exit;
        }

        $pending = $_SESSION['pending_course_import'] ?? null;
        if ($pending === null) {
            http_response_code(404);
            echo 'No pending course import found. Please upload a syllabus PDF again from the Add Program form.';
            return;
        }

        $programId = $pending['program_id'];
        $programName = $pending['program_name'];
        $extractedCourses = $pending['courses'];

        require __DIR__ . '/../views/admin/review_course_import.php';
    }

    /**
     * Edit a single existing program
     */
    public function editProgram(): void
    {
        requireRole(['admin', 'committee']);
        $programId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $message = null;
        $institutions = Institution::getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $institutionId = (int) ($_POST['institution_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $variant = $_POST['variant'] ?? '';
            $mqfLevel = (int) ($_POST['mqf_level'] ?? 0);
            $creditsRequired = (int) ($_POST['credits_required'] ?? 0);

            if ($institutionId <= 0 || $name === '' || !in_array($variant, ['local', 'international'], true) || $mqfLevel <= 0 || $creditsRequired <= 0) {
                $message = ['type' => 'error', 'text' => 'Please fill in all fields correctly.'];
            } else {
                try {
                    Program::update($programId, $institutionId, $name, $variant, $mqfLevel, $creditsRequired);
                    $message = ['type' => 'success', 'text' => 'Program updated.'];
                } catch (PDOException $e) {
                    if ((int) $e->getCode() === 23000) {
                        $message = [
                            'type' => 'error',
                            'text' => "Another program named \"$name\" ($variant) already exists for this institution.",
                        ];
                    } else {
                        $message = ['type' => 'error', 'text' => 'Could not update the program due to a database error.'];
                    }
                }
            }
        }

        $program = Program::findById($programId);
        if ($program === null) {
            http_response_code(404);
            echo 'Program not found.';
            return;
        }

        require __DIR__ . '/../views/admin/edit_program.php';
    }

    /**
     * List + create courses (with syllabus text used later for comparison)
     */
    public function courses(): void
    {
        requireRole(['admin', 'committee']);
        $message = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);

        $programs = Program::getAllWithInstitution();
        // Distinct institutions for the institution filter dropdown.
        $institutionsForFilter = Institution::getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $programId = (int) ($_POST['program_id'] ?? 0);
            $courseCode = trim($_POST['course_code'] ?? '');
            $name = trim($_POST['name'] ?? '');
            $credits = (int) ($_POST['credits'] ?? 0);
            $hours = (int) ($_POST['hours'] ?? 0);
            $syllabus = trim($_POST['syllabus'] ?? '');

            if ($programId <= 0 || $name === '' || $credits <= 0 || $hours <= 0 || $syllabus === '') {
                $message = ['type' => 'error', 'text' => 'Please fill in all fields, including the syllabus.'];
            } else {
                Course::create($programId, $name, $credits, $hours, $syllabus, $courseCode !== '' ? $courseCode : null);
                $message = ['type' => 'success', 'text' => "Course \"$name\" created."];
            }
        }

        $courses = Course::getAllWithDetails();
        require __DIR__ . '/../views/admin/courses.php';
    }

    /**
     * Edit a single existing course's syllabus text (used to fill in
     * syllabus content for courses that were bulk-imported without it).
     */
    public function editCourseSyllabus(): void
    {
        requireRole(['admin', 'committee']);
        $courseId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $syllabus = trim($_POST['syllabus'] ?? '');
            if ($syllabus === '') {
                $message = ['type' => 'error', 'text' => 'Syllabus cannot be empty.'];
            } else {
                Course::updateSyllabus($courseId, $syllabus);
                $message = ['type' => 'success', 'text' => 'Syllabus updated.'];
            }
        }

        $course = Course::findById($courseId);
        if ($course === null) {
            http_response_code(404);
            echo 'Course not found.';
            return;
        }

        require __DIR__ . '/../views/admin/edit_course_syllabus.php';
    }

    /**
     * List + create SME <-> course assignments. The "SME" dropdown lists
     * every SME Directory entry (registered or not), not just users who
     * already have a login account — mirrors the SME Directory screen.
     * Assigning always goes through SmeDirectory::assignCourse(), which
     * transparently handles both cases: if the entry already has an
     * account, the assignment is also mirrored live into
     * sme_course_assignments immediately; if not, it's stored as a
     * pending pre-assignment and copied over automatically once that
     * person registers and claims their name.
     */
    /**
     * List + create SME accounts, and assign courses directly to those
     * accounts — mirrors committeeAssignments() exactly. Replaces the
     * old SME Directory-based flow (pre-register a name, assign a
     * course to the name, then link it to an account later): the
     * account now comes first, same as every other role in the system,
     * so there's no separate directory-vs-account state to reconcile.
     */
    public function smeAssignments(): void
    {
        requireRole(['admin', 'committee']);
        $message = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $formType = $_POST['form_type'] ?? '';

            if ($formType === 'add_sme_account') {
                $firstName = trim($_POST['first_name'] ?? '');
                $lastName = trim($_POST['last_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $password = (string) ($_POST['password'] ?? '');

                if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
                    $message = ['type' => 'error', 'text' => 'Please fill in all fields.'];
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $message = ['type' => 'error', 'text' => 'Please enter a valid email address.'];
                } elseif (strlen($password) < 6) {
                    $message = ['type' => 'error', 'text' => 'Password must be at least 6 characters.'];
                } elseif (!EmailValidator::hasMxRecord($email)) {
                    $message = ['type' => 'error', 'text' => 'This email address does not exist. Please check for typos.'];
                } elseif (EmailValidator::checkMailboxExists($email) === false) {
                    $message = ['type' => 'error', 'text' => 'This email address does not exist. Please check for typos.'];
                } else {
                    $userId = User::create($firstName, $lastName, $email, $password, 'sme');

                    if ($userId === false) {
                        $message = ['type' => 'error', 'text' => "An account with email \"$email\" already exists."];
                    } else {
                        $newUser = User::findById($userId);
                        $sent = EmailService::sendVerificationEmail(
                            $email,
                            $firstName . ' ' . $lastName,
                            $newUser['email_verification_token']
                        );

                        $message = $sent
                            ? ['type' => 'success', 'text' => "SME account for \"$firstName $lastName\" created. A confirmation email was sent — they must click the link before they can log in."]
                            : ['type' => 'error', 'text' => "SME account for \"$firstName $lastName\" was created, but the confirmation email could not be sent. Ask them to use \"Resend confirmation email\" on the login page."];
                    }
                }
            } elseif ($formType === 'assign_course') {
                $userId = (int) ($_POST['user_id'] ?? 0);
                $courseId = (int) ($_POST['course_id'] ?? 0);

                if ($userId <= 0 || $courseId <= 0) {
                    $message = ['type' => 'error', 'text' => 'Please select both an SME and a course.'];
                } else {
                    SmeAssignment::createForCourseGroup($userId, $courseId);
                    $message = ['type' => 'success', 'text' => 'Assignment created — this SME can now map requests from every programme that includes this course.'];
                }
            }
        }

        $smeUsers = SmeAssignment::getAllSmeUsers();
        $courses = SmeAssignment::getDistinctCourseOptions();
        $assignments = SmeAssignment::getAll();
        require __DIR__ . '/../views/admin/sme_assignments.php';
    }

    /**
     * Manage departments: create a new department, and assign an
     * existing programme to a department. Programmes with no department
     * assigned stay visible to every committee member until organized
     * here — see CommitteeAssignment::getAccessibleProgramIds().
     */
    public function departments(): void
    {
        requireRole('admin');
        $message = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $formType = $_POST['form_type'] ?? '';

            if ($formType === 'add_department') {
                $name = trim($_POST['name'] ?? '');
                if ($name === '') {
                    $message = ['type' => 'error', 'text' => 'Department name is required.'];
                } else {
                    Department::create($name);
                    $message = ['type' => 'success', 'text' => "Department \"$name\" created."];
                }
            } elseif ($formType === 'assign_program') {
                $departmentId = (int) ($_POST['department_id'] ?? 0);
                $programId = (int) ($_POST['program_id'] ?? 0);
                if ($departmentId <= 0 || $programId <= 0) {
                    $message = ['type' => 'error', 'text' => 'Please select both a department and a programme.'];
                } else {
                    Department::assignProgram($departmentId, $programId);
                    $message = ['type' => 'success', 'text' => 'Programme assigned to department.'];
                }
            }
        }

        $departments = Department::getAll();
        $programs = Department::getAllProgramsWithDepartment();
        require __DIR__ . '/../views/admin/departments.php';
    }

    /**
     * Removes a programme from its department (back to "Unassigned").
     */
    public function unassignProgramDepartment(): void
    {
        requireRole('admin');
        $programId = (int) ($_POST['program_id'] ?? 0);

        if ($programId > 0) {
            Department::unassignProgram($programId);
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Programme unassigned from its department.'];
        } else {
            $_SESSION['flash_message'] = ['type' => 'error', 'text' => 'Invalid programme.'];
        }

        header('Location: index.php?action=admin-departments');
        exit;
    }

    /**
     * Assigns committee members to the department(s) whose programmes
     * they're responsible for reviewing/validating.
     */
    public function committeeAssignments(): void
    {
        requireRole('admin');
        $message = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $formType = $_POST['form_type'] ?? '';

            if ($formType === 'add_committee_account') {
                $firstName = trim($_POST['first_name'] ?? '');
                $lastName = trim($_POST['last_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $password = (string) ($_POST['password'] ?? '');

                if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
                    $message = ['type' => 'error', 'text' => 'Please fill in all fields.'];
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $message = ['type' => 'error', 'text' => 'Please enter a valid email address.'];
                } elseif (strlen($password) < 6) {
                    $message = ['type' => 'error', 'text' => 'Password must be at least 6 characters.'];
                } elseif (!EmailValidator::hasMxRecord($email)) {
                    $message = ['type' => 'error', 'text' => 'This email address does not exist. Please check for typos.'];
                } elseif (EmailValidator::checkMailboxExists($email) === false) {
                    $message = ['type' => 'error', 'text' => 'This email address does not exist. Please check for typos.'];
                } else {
                    $userId = User::create($firstName, $lastName, $email, $password, 'committee');

                    if ($userId === false) {
                        $message = ['type' => 'error', 'text' => "An account with email \"$email\" already exists."];
                    } else {
                        $newUser = User::findById($userId);
                        $sent = EmailService::sendVerificationEmail(
                            $email,
                            $firstName . ' ' . $lastName,
                            $newUser['email_verification_token']
                        );

                        $message = $sent
                            ? ['type' => 'success', 'text' => "Committee account for \"$firstName $lastName\" created. A confirmation email was sent — they must click the link before they can log in."]
                            : ['type' => 'error', 'text' => "Committee account for \"$firstName $lastName\" was created, but the confirmation email could not be sent. Ask them to use \"Resend confirmation email\" on the login page."];
                    }
                }
            } elseif ($formType === 'assign_department') {
                $userId = (int) ($_POST['user_id'] ?? 0);
                $departmentId = (int) ($_POST['department_id'] ?? 0);

                if ($userId <= 0 || $departmentId <= 0) {
                    $message = ['type' => 'error', 'text' => 'Please select both a committee member and a department.'];
                } else {
                    CommitteeAssignment::create($userId, $departmentId);
                    $message = ['type' => 'success', 'text' => 'Assignment created.'];
                }
            }
        }

        $committeeUsers = CommitteeAssignment::getAllCommitteeUsers();
        $departments = Department::getAll();
        $assignments = CommitteeAssignment::getAll();
        require __DIR__ . '/../views/admin/committee_assignments.php';
    }

    /**
     * Removes one committee <-> department assignment.
     */
    public function deleteCommitteeAssignment(): void
    {
        requireRole('admin');
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            CommitteeAssignment::delete($id);
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Assignment removed.'];
        } else {
            $_SESSION['flash_message'] = ['type' => 'error', 'text' => 'Invalid assignment.'];
        }

        header('Location: index.php?action=admin-committee-assignments');
        exit;
    }

    /**
     * Deletes an institution and cascades to its programs/courses.
     * Blocked (nothing changed) if any program has real student
     * transfer requests against it.
     */
    public function deleteInstitution(): void
    {
        requireRole(['admin', 'committee']);
        $id = (int) ($_POST['id'] ?? 0);
        $result = $id > 0 ? Institution::delete($id) : ['deleted' => false, 'reason' => 'Invalid institution.'];

        $_SESSION['flash_message'] = $result['deleted']
            ? ['type' => 'success', 'text' => 'Institution deleted.']
            : ['type' => 'error', 'text' => $result['reason']];

        header('Location: index.php?action=admin-institutions');
        exit;
    }

    /**
     * Deletes a program and cascades to its courses. Blocked (nothing
     * changed) if the program has real student transfer requests
     * against it.
     */
    public function deleteProgram(): void
    {
        requireRole(['admin', 'committee']);
        $id = (int) ($_POST['id'] ?? 0);
        $result = $id > 0 ? Program::delete($id) : ['deleted' => false, 'reason' => 'Invalid program.'];

        $_SESSION['flash_message'] = $result['deleted']
            ? ['type' => 'success', 'text' => 'Program deleted.']
            : ['type' => 'error', 'text' => $result['reason']];

        header('Location: index.php?action=admin-programs');
        exit;
    }

    /**
     * Deletes a course: removes its SME assignments and unlinks (never
     * deletes) any transfer-subject mapping that pointed to it.
     */
    public function deleteCourse(): void
    {
        requireRole(['admin', 'committee']);
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $unlinkedCount = Course::delete($id);
            $_SESSION['flash_message'] = [
                'type' => 'success',
                'text' => 'Course deleted.' . ($unlinkedCount > 0
                    ? " $unlinkedCount existing subject mapping(s) were reset to pending."
                    : ''),
            ];
        } else {
            $_SESSION['flash_message'] = ['type' => 'error', 'text' => 'Invalid course.'];
        }

        header('Location: index.php?action=admin-courses');
        exit;
    }

    /**
     * Removes one or more underlying SME <-> course assignment rows —
     * the admin screen groups duplicates into a single display row, so
     * "id" here can be a comma-separated list of every row behind it.
     */
    public function deleteSmeAssignment(): void
    {
        requireRole(['admin', 'committee']);
        $raw = (string) ($_POST['id'] ?? '');
        $ids = array_filter(array_map('intval', explode(',', $raw)));

        if (!empty($ids)) {
            SmeAssignment::deleteMany($ids);
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Assignment removed.'];
        } else {
            $_SESSION['flash_message'] = ['type' => 'error', 'text' => 'Invalid assignment.'];
        }

        header('Location: index.php?action=admin-sme-assignments');
        exit;
    }
        /**
     * Deletes an SME account entirely. Course assignments cascade
     * automatically (sme_course_assignments.user_id has ON DELETE
     * CASCADE); any subject they previously mapped keeps its history —
     * mapped_by has ON DELETE SET NULL, so past mappings stay visible
     * with a blank "mapped by" instead of erroring or disappearing.
     */
    public function deleteSmeAccount(): void
    {
        requireRole(['admin', 'committee']);
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            User::delete($id);
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'SME account deleted.'];
        } else {
            $_SESSION['flash_message'] = ['type' => 'error', 'text' => 'Invalid account.'];
        }

        header('Location: index.php?action=admin-sme-accounts');
        exit;
    }

    /**
     * Deletes a committee account entirely. Department assignments are
     * cleaned up explicitly first via CommitteeAssignment::deleteByUser()
     * — see that method's docblock for why.
     */
    public function deleteCommitteeAccount(): void
    {
        requireRole('admin');
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            CommitteeAssignment::deleteByUser($id);
            User::delete($id);
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Committee account deleted.'];
        } else {
            $_SESSION['flash_message'] = ['type' => 'error', 'text' => 'Invalid account.'];
        }

        header('Location: index.php?action=admin-committee-accounts');
        exit;
    }

    /**
     * Read-only, flat list of every request that is fully "done" (both
     * committee signatures on every subject) — the destination for the
     * dashboard's "Completed" / "Completed Requests" stat card.
     * Admins see every programme sitewide. Committee members only see
     * completed requests within their assigned department's programmes
     * (or programmes with no department assigned yet) — same
     * restriction used everywhere else in the committee area, so the
     * dashboard count and this list always match exactly.
     */
    public function completedRequests(): void
    {
        requireRole(['admin', 'committee']);

        $allowedProgramIds = currentUser()['role'] === 'committee'
            ? CommitteeAssignment::getAccessibleProgramIds(currentUser()['id'])
            : null;

        $requests = TransferRequest::getAllCompleted($allowedProgramIds);
        require __DIR__ . '/../views/admin/completed_requests.php';
    }
/**
     * Read-only, full history of every transfer request sitewide (any
     * status), for admin oversight — the destination for the admin
     * "History" menu tile. No programme restriction: admins see every
     * department.
     */
    public function history(): void
    {
        requireRole('admin');
        $requests = TransferRequest::getAll();
        require __DIR__ . '/../views/admin/history.php';
    }
    /**
     * Read-only, flat list of every subject sitewide still waiting for
     * an SME to propose an equivalence (mapping_status = 'pending') —
     * the destination for the dashboard's "Pending Sitewide" stat card.
     * No programme restriction: this is an admin-only, sitewide view.
     */
    public function pendingSitewide(): void
    {
        requireRole('admin');
        $subjects = TransferSubject::getPendingForSme();
        require __DIR__ . '/../views/admin/pending_sitewide.php';
    }
    /**
     * Read-only list of every student account, with a summary of their
     * transfer requests.
     */
    public function students(): void
    {
        requireRole('admin');
        $students = Student::getAllWithDetails();
        require __DIR__ . '/../views/admin/students.php';
    }

    /**
     * Read-only list of every SME account (registered, live), with
     * their assignment count.
     */
    public function smeAccounts(): void
    {
        requireRole(['admin', 'committee']);
        $smeAccounts = User::getSmeAccountsWithDetails();
        require __DIR__ . '/../views/admin/sme_accounts.php';
    }
/**
     * Read-only list of every committee account, with the department(s)
     * they're assigned to review — the destination for the admin
     * dashboard's "Committee Accounts" stat card.
     */
    public function committeeAccounts(): void
    {
        requireRole('admin');
        $committeeAccounts = User::getCommitteeAccountsWithDetails();
        require __DIR__ . '/../views/admin/committee_accounts.php';
    }
    
    /**
     * Saves an uploaded syllabus PDF to a temp file, extracts its text,
     * parses out every course it contains, then deletes the temp file.
     * Returns an empty array if no file was uploaded, the upload failed,
     * it isn't a PDF, or nothing could be parsed.
     */
    private function extractCoursesFromUpload(?array $file): array
    {
        if ($file === null || empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
            return [];
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            return [];
        }

        $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'course_catalog_' . uniqid() . '.pdf';
        if (!move_uploaded_file($file['tmp_name'], $tempPath)) {
            return [];
        }

        $text = CourseCatalogExtractor::extractText($tempPath);
        @unlink($tempPath);

        return CourseCatalogExtractor::parseCourses($text);
    }
}