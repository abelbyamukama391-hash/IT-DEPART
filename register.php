<?php
$success = false;
$error = "";

$host = "localhost";
$dbname = "curtin_ict";
$username = "root";
$password = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed. Make sure MySQL is running and the database 'curtin_ict' has been imported.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first = trim($_POST["first_name"] ?? "");
    $surname = trim($_POST["surname"] ?? "");
    $age = (int)($_POST["age"] ?? 0);
    $course = trim($_POST["course"] ?? "");
    $year = trim($_POST["year"] ?? "");
    $telephone = trim($_POST["telephone"] ?? "");
    $date = $_POST["date"] ?? "";
    $comment = trim($_POST["comment"] ?? "");
    $photoName = null;

    if ($first === "" || $surname === "" || $age < 1 || $course === "" ||
        $year === "" || $telephone === "" || $date === "") {
        $error = "Please fill in all required fields.";
    } else {
        // Upload passport photo if one was selected.
        if (!empty($_FILES["photo"]["name"]) && $_FILES["photo"]["error"] === UPLOAD_ERR_OK) {
            $allowed = ["jpg", "jpeg", "png", "gif", "webp"];
            $extension = strtolower(pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION));

            if (!in_array($extension, $allowed, true)) {
                $error = "Only JPG, JPEG, PNG, GIF or WEBP passport photos are allowed.";
            } elseif ($_FILES["photo"]["size"] > 5 * 1024 * 1024) {
                $error = "The passport photo must not exceed 5 MB.";
            } else {
                $uploadDir = __DIR__ . "/uploads/";
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $photoName = uniqid("student_", true) . "." . $extension;
                if (!move_uploaded_file($_FILES["photo"]["tmp_name"], $uploadDir . $photoName)) {
                    $photoName = null;
                    $error = "The passport photo could not be uploaded.";
                }
            }
        }

        if ($error === "") {
            $stmt = $pdo->prepare(
                "INSERT INTO students
                (first_name, surname, age, course, year_of_course, telephone, registration_date, photo, comment)
                VALUES (:first_name, :surname, :age, :course, :year_of_course, :telephone, :registration_date, :photo, :comment)"
            );

            $stmt->execute([
                ":first_name" => $first,
                ":surname" => $surname,
                ":age" => $age,
                ":course" => $course,
                ":year_of_course" => $year,
                ":telephone" => $telephone,
                ":registration_date" => $date,
                ":photo" => $photoName,
                ":comment" => $comment
            ]);

            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>IT Association Registration</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1>CURTIN UNIVERSITY OF TECHNOLOGY</h1>
    <p>ICT Department</p>
</header>

<nav>
    <a href="index.html">HOME</a>
    <a href="courses.html">COURSES</a>
    <a href="units.html">UNITS</a>
    <a href="staff.html">STAFF</a>
    <a href="register.php">REGISTRATION</a>
    <a href="Group Names.html">GROUP MEMBWERS</a>
</nav>

<main>
<?php if ($success): ?>
<section class="success card">
    <h2>Registration Submitted Successfully</h2>
    <p>Thank you, <strong><?= htmlspecialchars($first . " " . $surname) ?></strong>.
       Your registration has been saved in the database.</p>
    <p><strong>Course:</strong> <?= htmlspecialchars($course) ?> |
       <strong>Year:</strong> <?= htmlspecialchars($year) ?></p>
    <p><strong>Telephone:</strong> <?= htmlspecialchars($telephone) ?> |
       <strong>Date:</strong> <?= htmlspecialchars($date) ?></p>
    <p><strong>Comment:</strong> <?= nl2br(htmlspecialchars($comment)) ?></p>
    <?php if ($photoName): ?>
        <p><strong>Passport photo:</strong> <?= htmlspecialchars($photoName) ?></p>
    <?php endif; ?>
    <a class="button" href="register.php">Register another student</a>
</section>
<?php else: ?>

<section class="card">
    <h2>CURTIN UNIVERSITY OF TECHNOLOGY INFORMATION TECHNOLOGY ASSOCIATION</h2>

    <?php if ($error): ?>
        <p style="color:#b00020;font-weight:bold;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <div class="form-layout">
        <form method="POST" action="register.php" enctype="multipart/form-data">
            <label>First Name
                <input type="text" name="first_name" required>
            </label>

            <label>Surname
                <input type="text" name="surname" required>
            </label>

            <label>Age
                <input type="number" name="age" min="1" max="100" required>
            </label>

            <label>Course
                <select name="course" required>
                    <option value="">-- Select Course --</option>
                    <option>Bachelor of Science in Information Technology</option>
                    <option>Diploma in Information Technology</option>
                    <option>Certificate in Information Technology</option>
                </select>
            </label>

            <label>Year of Course
                <select name="year" required>
                    <option value="">-- Select Year --</option>
                    <option>Year 1</option>
                    <option>Year 2</option>
                    <option>Year 3</option>
                </select>
            </label>

            <label>Telephone No.
                <input type="tel" name="telephone" required>
            </label>

            <label>Date
                <input type="date" name="date" required>
            </label>

            <label>Passport Photo
                <input type="file" name="photo" accept="image/*">
            </label>

            <label>Comment
                <textarea name="comment" rows="5" placeholder="Write your comment here..."></textarea>
            </label>

            <button type="submit">Submit Registration</button>
        </form>

        <div class="photo-box">
            <div>Student Passport Photo</div>
        </div>
    </div>
</section>

<?php endif; ?>
</main>

<footer>ICT Department &copy; 2026</footer>
</body>
</html>
