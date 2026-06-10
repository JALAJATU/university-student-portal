<?php
$message = "";
$registrationSuccess = false;

$courses = [
    "Information Technology" => [
        "subjects" => [
            ["code" => "IT101", "name" => "Web Development", "score" => 82],
            ["code" => "IT102", "name" => "Database Systems", "score" => null],
            ["code" => "IT103", "name" => "Computer Networks", "score" => 71],
            ["code" => "IT104", "name" => "Programming Fundamentals", "score" => null],
            ["code" => "IT105", "name" => "Cyber Security Basics", "score" => 79],
        ],
        "fee" => 1450000,
    ],
    "Business Administration" => [
        "subjects" => [
            ["code" => "BA101", "name" => "Principles of Management", "score" => 74],
            ["code" => "BA102", "name" => "Business Accounting", "score" => null],
            ["code" => "BA103", "name" => "Marketing Management", "score" => 81],
            ["code" => "BA104", "name" => "Business Law", "score" => null],
            ["code" => "BA105", "name" => "Entrepreneurship", "score" => 85],
        ],
        "fee" => 1250000,
    ],
    "Education" => [
        "subjects" => [
            ["code" => "ED101", "name" => "Educational Psychology", "score" => 78],
            ["code" => "ED102", "name" => "Curriculum Development", "score" => null],
            ["code" => "ED103", "name" => "Teaching Methods", "score" => 86],
            ["code" => "ED104", "name" => "Assessment and Evaluation", "score" => null],
            ["code" => "ED105", "name" => "Classroom Management", "score" => 80],
        ],
        "fee" => 1150000,
    ],
    "Health Sciences" => [
        "subjects" => [
            ["code" => "HS101", "name" => "Human Anatomy", "score" => 77],
            ["code" => "HS102", "name" => "Physiology", "score" => null],
            ["code" => "HS103", "name" => "Public Health", "score" => 84],
            ["code" => "HS104", "name" => "Medical Ethics", "score" => null],
            ["code" => "HS105", "name" => "First Aid Practice", "score" => 90],
        ],
        "fee" => 1650000,
    ],
];

function connectToDatabase()
{
    $conn = mysqli_connect("localhost", "root", "");

    if (!$conn) {
        return [null, "Database connection failed: " . mysqli_connect_error()];
    }

    if (!mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS school_management")) {
        return [null, "Database creation failed: " . mysqli_error($conn)];
    }

    if (!mysqli_select_db($conn, "school_management")) {
        return [null, "Database selection failed: " . mysqli_error($conn)];
    }

    $sql = "CREATE TABLE IF NOT EXISTS university_students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_index VARCHAR(30) NOT NULL,
        full_name VARCHAR(120) NOT NULL,
        email VARCHAR(120) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        gender VARCHAR(20) NOT NULL,
        region VARCHAR(80) NOT NULL,
        course VARCHAR(120) NOT NULL,
        academic_year VARCHAR(20) NOT NULL,
        school_fee INT NOT NULL,
        fee_paid INT NOT NULL,
        fee_balance INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    if (!mysqli_query($conn, $sql)) {
        return [null, "Table creation failed: " . mysqli_error($conn)];
    }

    $columnCheck = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = 'school_management'
        AND TABLE_NAME = 'university_students'
        AND COLUMN_NAME = 'fee_balance'"
    );

    if ($columnCheck) {
        $column = mysqli_fetch_assoc($columnCheck);

        if ((int) $column["total"] === 0) {
            mysqli_query($conn, "ALTER TABLE university_students ADD fee_balance INT NOT NULL DEFAULT 0");
        }
    }

    $subjectSql = "CREATE TABLE IF NOT EXISTS university_student_subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        subject_code VARCHAR(20) NOT NULL,
        subject_name VARCHAR(120) NOT NULL,
        score INT NULL,
        score_status VARCHAR(30) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES university_students(id) ON DELETE CASCADE
    )";

    if (!mysqli_query($conn, $subjectSql)) {
        return [null, "Subject table creation failed: " . mysqli_error($conn)];
    }

    return [$conn, ""];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $studentIndex = trim($_POST["student_index"] ?? "");
    $fullName = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $region = trim($_POST["region"] ?? "");
    $course = trim($_POST["course"] ?? "");
    $academicYear = trim($_POST["academic_year"] ?? "");
    $feePaid = (int) ($_POST["fee_paid"] ?? 0);

    if (!isset($courses[$course])) {
        $message = "Please select a valid course.";
    } else {
        $schoolFee = $courses[$course]["fee"];
        $feeBalance = $schoolFee - $feePaid;
        [$conn, $error] = connectToDatabase();

        if ($error !== "") {
            $message = $error;
        } else {
            $sql = "INSERT INTO university_students
                (student_index, full_name, email, phone, gender, region, course, academic_year, school_fee, fee_paid, fee_balance)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "ssssssssiii",
                    $studentIndex,
                    $fullName,
                    $email,
                    $phone,
                    $gender,
                    $region,
                    $course,
                    $academicYear,
                    $schoolFee,
                    $feePaid,
                    $feeBalance
                );

                if (mysqli_stmt_execute($stmt)) {
                    $studentId = mysqli_insert_id($conn);
                    $subjectSql = "INSERT INTO university_student_subjects
                        (student_id, subject_code, subject_name, score, score_status)
                        VALUES (?, ?, ?, ?, ?)";
                    $subjectStmt = mysqli_prepare($conn, $subjectSql);

                    if ($subjectStmt) {
                        foreach ($courses[$course]["subjects"] as $subject) {
                            $subjectCode = $subject["code"];
                            $subjectName = $subject["name"];
                            $score = $subject["score"];
                            $scoreStatus = $score === null ? "Not scored" : "Scored";

                            mysqli_stmt_bind_param(
                                $subjectStmt,
                                "issis",
                                $studentId,
                                $subjectCode,
                                $subjectName,
                                $score,
                                $scoreStatus
                            );
                            mysqli_stmt_execute($subjectStmt);
                        }

                        mysqli_stmt_close($subjectStmt);
                    }

                    $registrationSuccess = true;
                    $message = "Successful. You are qualified and registered for " . $course . ".";
                } else {
                    $message = "Registration failed: " . mysqli_stmt_error($stmt);
                }

                mysqli_stmt_close($stmt);
            } else {
                $message = "Query failed: " . mysqli_error($conn);
            }

            mysqli_close($conn);
        }
    }
}

$coursePayload = [];
foreach ($courses as $courseName => $courseData) {
    $coursePayload[$courseName] = [
        "fee" => $courseData["fee"],
        "subjects" => $courseData["subjects"],
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>University Student Portal</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            color: #172033;
            background: #edf1f5;
            font-family: Arial, Helvetica, sans-serif;
        }

        .site-header {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 320px;
            gap: 28px;
            align-items: end;
            padding: 42px min(5vw, 64px) 30px;
            color: #ffffff;
            background:
                linear-gradient(rgba(17, 32, 52, 0.72), rgba(17, 32, 52, 0.82)),
                url("https://images.unsplash.com/photo-1562774053-701939374585?auto=format&fit=crop&w=1600&q=80");
            background-position: center;
            background-size: cover;
        }

        .site-header h1 {
            max-width: 820px;
            margin: 8px 0 12px;
            font-size: clamp(2rem, 5vw, 4rem);
            line-height: 1.05;
            letter-spacing: 0;
        }

        .intro {
            max-width: 720px;
            margin: 0;
            color: #dde7f1;
            font-size: 1.05rem;
            line-height: 1.6;
        }

        .eyebrow {
            margin: 0;
            color: #2d7f78;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0;
            text-transform: uppercase;
        }

        .site-header .eyebrow {
            color: #9ee8dc;
        }

        .location-box {
            display: grid;
            gap: 8px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.26);
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(8px);
        }

        .location-box span,
        .location-box small {
            color: #dce8f0;
        }

        .location-box strong {
            font-size: 1.3rem;
        }

        .page-shell {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(320px, 0.65fr);
            gap: 24px;
            padding: 28px min(5vw, 64px) 54px;
        }

        .panel {
            border: 1px solid #d8e0e8;
            border-radius: 8px;
            background: #ffffff;
            box-shadow: 0 14px 34px rgba(36, 48, 65, 0.08);
        }

        .registration-panel,
        .subjects-panel {
            padding: 24px;
        }

        .section-heading {
            margin-bottom: 18px;
        }

        .section-heading h2 {
            margin: 6px 0 0;
            font-size: 1.45rem;
            letter-spacing: 0;
        }

        .message {
            margin: 0 0 18px;
            padding: 12px 14px;
            border-radius: 8px;
            font-weight: 700;
        }

        .message.success {
            color: #166145;
            background: #dff5ea;
        }

        .message.error {
            color: #8a251c;
            background: #ffe2df;
        }

        .student-form {
            display: grid;
            gap: 18px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        label {
            display: grid;
            gap: 8px;
            color: #334155;
            font-size: 0.92rem;
            font-weight: 700;
        }

        input,
        select {
            width: 100%;
            min-height: 44px;
            padding: 10px 12px;
            border: 1px solid #c7d2de;
            border-radius: 8px;
            color: #172033;
            background: #fbfdff;
            font: inherit;
        }

        input:focus,
        select:focus {
            border-color: #2d7f78;
            outline: 3px solid rgba(45, 127, 120, 0.16);
        }

        button {
            min-height: 48px;
            padding: 12px 18px;
            border: 0;
            border-radius: 8px;
            color: #ffffff;
            background: #2d7f78;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        button:hover {
            background: #246b66;
        }

        .fee-preview {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            align-items: center;
            padding: 16px;
            border-radius: 8px;
            background: #f4f7fa;
        }

        .fee-preview span {
            color: #667085;
            font-weight: 700;
        }

        .fee-preview strong {
            color: #172033;
        }

        .subject-list {
            display: grid;
            gap: 12px;
        }

        .subject-item {
            display: grid;
            grid-template-columns: 70px minmax(0, 1fr) 102px;
            gap: 10px;
            align-items: center;
            padding: 12px;
            border: 1px solid #d8e0e8;
            border-radius: 8px;
            background: #f9fbfd;
        }

        .subject-code {
            color: #2d7f78;
            font-weight: 800;
        }

        .subject-name {
            min-width: 0;
            font-weight: 700;
        }

        .subject-score {
            justify-self: end;
            padding: 5px 8px;
            border-radius: 999px;
            color: #163d37;
            background: #cdeee6;
            font-size: 0.84rem;
            font-weight: 800;
        }

        .subject-score.not-scored {
            color: #7a3b16;
            background: #ffe0bf;
        }

        .empty-state {
            margin: 0;
            padding: 18px;
            border: 1px dashed #b9c6d2;
            border-radius: 8px;
            color: #667085;
            background: #f9fbfd;
            line-height: 1.5;
        }

        @media (max-width: 900px) {
            .site-header,
            .page-shell {
                grid-template-columns: 1fr;
            }

            .form-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .site-header {
                padding: 32px 18px 24px;
            }

            .page-shell {
                padding: 18px;
            }

            .registration-panel,
            .subjects-panel {
                padding: 18px;
            }

            .form-grid,
            .fee-preview {
                grid-template-columns: 1fr;
            }

            .subject-item {
                grid-template-columns: 62px minmax(0, 1fr);
            }

            .subject-score {
                grid-column: 1 / -1;
                justify-self: start;
            }
        }
    </style>
    <script>
        window.courseData = <?php echo json_encode($coursePayload); ?>;
    </script>
</head>
<body>
    <header class="site-header">
        <div>
            <p class="eyebrow">University Registration System</p>
            <h1>Student location, registration, subjects, results and school fees</h1>
            <p class="intro">
                Register a university student, assign a course, view five subjects, check whether scores are recorded,
                confirm academic year, and calculate the remaining fee for the year.
            </p>
        </div>
        <div class="location-box">
            <span>University Location</span>
            <strong>Dar es Salaam, Tanzania</strong>
            <small>Main Campus: Block A, Admission Office</small>
        </div>
    </header>

    <main class="page-shell">
        <section class="panel registration-panel">
            <div class="section-heading">
                <p class="eyebrow">Student Registration</p>
                <h2>Register Student</h2>
            </div>

            <?php if ($message !== ""): ?>
                <p class="message <?php echo $registrationSuccess ? "success" : "error"; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form class="student-form" method="POST" action="">
                <div class="form-grid">
                    <label>
                        Student Index
                        <input type="text" name="student_index" placeholder="UDSM/2026/001" required>
                    </label>

                    <label>
                        Full Name
                        <input type="text" name="full_name" placeholder="Enter student full name" required>
                    </label>

                    <label>
                        Email Address
                        <input type="email" name="email" placeholder="student@example.com" required>
                    </label>

                    <label>
                        Phone Number
                        <input type="tel" name="phone" placeholder="+255 700 000 000" required>
                    </label>

                    <label>
                        Gender
                        <select name="gender" required>
                            <option value="">Choose gender</option>
                            <option value="Female">Female</option>
                            <option value="Male">Male</option>
                        </select>
                    </label>

                    <label>
                        Student Region
                        <input type="text" name="region" placeholder="Example: Arusha" required>
                    </label>

                    <label>
                        Academic Year
                        <select name="academic_year" required>
                            <option value="">Choose academic year</option>
                            <option value="2025/2026">2025/2026</option>
                            <option value="2026/2027">2026/2027</option>
                            <option value="2027/2028">2027/2028</option>
                        </select>
                    </label>

                    <label>
                        Course
                        <select id="course" name="course" required>
                            <option value="">Choose course</option>
                            <?php foreach ($courses as $courseName => $courseData): ?>
                                <option value="<?php echo htmlspecialchars($courseName); ?>">
                                    <?php echo htmlspecialchars($courseName); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label>
                        Fee Paid
                        <input id="fee-paid" type="number" name="fee_paid" min="0" value="0" required>
                    </label>
                </div>

                <div class="fee-preview">
                    <span>Academic Year Fee</span>
                    <strong id="fee-total">Select a course</strong>
                    <span>Remain This Year</span>
                    <strong id="fee-balance">-</strong>
                </div>

                <button type="submit">Register Student</button>
            </form>
        </section>

        <aside class="panel subjects-panel">
            <div class="section-heading">
                <p class="eyebrow">Course Access</p>
                <h2>Five Subjects</h2>
            </div>
            <div id="subject-list" class="subject-list">
                <p class="empty-state">Choose a course to show five subjects and whether each one has a score.</p>
            </div>
        </aside>
    </main>

    <script>
        const courseSelect = document.querySelector("#course");
        const subjectList = document.querySelector("#subject-list");
        const feePaidInput = document.querySelector("#fee-paid");
        const feeTotal = document.querySelector("#fee-total");
        const feeBalance = document.querySelector("#fee-balance");

        const money = new Intl.NumberFormat("en-TZ", {
            style: "currency",
            currency: "TZS",
            maximumFractionDigits: 0,
        });

        function renderSubjects(courseName) {
            const course = window.courseData[courseName];

            if (!course) {
                subjectList.innerHTML = '<p class="empty-state">Choose a course to show five subjects and whether each one has a score.</p>';
                feeTotal.textContent = "Select a course";
                feeBalance.textContent = "-";
                return;
            }

            subjectList.innerHTML = course.subjects.map((subject) => `
                <div class="subject-item">
                    <span class="subject-code">${subject.code}</span>
                    <span class="subject-name">${subject.name}</span>
                    <span class="subject-score ${subject.score === null ? "not-scored" : "scored"}">
                        ${subject.score === null ? "Not scored" : "Scored"}
                    </span>
                </div>
            `).join("");

            feeTotal.textContent = money.format(course.fee);
            updateFeeBalance();
        }

        function updateFeeBalance() {
            const course = window.courseData[courseSelect.value];

            if (!course) {
                return;
            }

            const paid = Number(feePaidInput.value || 0);
            const balance = course.fee - paid;
            feeBalance.textContent = money.format(balance);
        }

        courseSelect.addEventListener("change", () => renderSubjects(courseSelect.value));
        feePaidInput.addEventListener("input", updateFeeBalance);
    </script>
</body>
</html>
