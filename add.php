<?php
require __DIR__ . '/connect.php';

$errors = [];
$title = '';
$description = '';
$level = '';
$weeks = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $weeks = trim($_POST['weeks'] ?? '');

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required (maximum 150 characters).';
    }

    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $errors[] = 'Please select a valid level.';
    }

    $validWeeks = filter_var(
        $weeks,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($validWeeks === false) {
        $errors[] = 'Weeks must be a positive whole number.';
    }

    $maxSize = 2 * 1024 * 1024;

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $imageFile = null;
    $imagePath = null;
    $mime = null;

    $file = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {

        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

        $imagePath = __DIR__ . '/uploads/' . $imageFile;

        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO Course
                (CourseTitle, CourseDescription, CourseLevel, CourseWeeks, CourseImage)
                VALUES (:title, :description, :level, :weeks, :image)"
            );

            $stmt->execute([
                'title' => $title,
                'description' => $description,
                'level' => $level,
                'weeks' => $validWeeks,
                'image' => $imageFile
            ]);

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }

            error_log($e->getMessage());

            $errors[] = 'The course could not be saved. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course - LearnHub</title>
    <link rel="stylesheet" href="style1.css">
</head>

<body>

<header>
    <h1>LearnHub</h1>
    <p>Add a New Course</p>
</header>

<nav>
    <a href="index.php">Home</a>
    <a href="add.php">Add Course</a>
</nav>

<main>

<section>

<h2>Add New Course</h2>

<?php foreach ($errors as $error): ?>
    <p><?= htmlspecialchars($error) ?></p>
<?php endforeach; ?>

<form method="POST" enctype="multipart/form-data">

    <label>Course Title</label>
    <br>

    <input
        type="text"
        name="title"
        maxlength="150"
        value="<?= htmlspecialchars($title) ?>"
        required
    >

    <br><br>

    <label>Description</label>
    <br>

    <textarea name="description" rows="5"><?= htmlspecialchars($description) ?></textarea>

    <br><br>

    <label>Course Level</label>
    <br>

    <select name="level" required>
        <option value="">Select Level</option>

        <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $option): ?>
            <option value="<?= $option ?>" <?= $level === $option ? 'selected' : '' ?>>
                <?= $option ?>
            </option>
        <?php endforeach; ?>

    </select>

    <br><br>

    <label>Duration (Weeks)</label>
    <br>

    <input
        type="number"
        name="weeks"
        min="1"
        value="<?= htmlspecialchars($weeks) ?>"
        required
    >

    <br><br>

    <label for="file">Course Image (JPG, PNG or WEBP, maximum 2 MB)</label>
    <br>

    <input
        type="file"
        id="file"
        name="file"
        accept="image/jpeg,image/png,image/webp"
    >

    <br><br>

    <button type="submit">Add Course</button>

</form>

</section>

</main>

</body>
</html>
