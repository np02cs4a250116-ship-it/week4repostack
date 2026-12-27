<?php

require __DIR__ . '/connect.php';

session_start();

$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT CourseID, CourseTitle
     FROM Course
     WHERE CourseID = :id"
);

$stmt->execute(['id' => $id]);
$course = $stmt->fetch();

if (!$course) {
    exit('Course not found.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $error = 'Invalid request.';

    } else {

        try {

            $stmt = $pdo->prepare(
                "DELETE FROM Course WHERE CourseID = :id"
            );

            $stmt->execute(['id' => $id]);

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Could not delete the course.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Course - LearnHub</title>
    <link rel="stylesheet" href="style1.css">
</head>

<body>

<header>
    <h1>LearnHub</h1>
    <p>Delete Course</p>
</header>

<nav>
    <a href="index.php">Home</a>
</nav>

<main>

<section>

<h2>Delete Confirmation</h2>

<?php if ($error): ?>
    <p><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<p>
    Are you sure you want to delete
    <strong>
        <?= htmlspecialchars($course['CourseTitle']) ?>
    </strong>?
</p>

<br>

<form method="POST">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
    >

    <button type="submit">Yes, Delete</button>

    <a href="index.php">Cancel</a>

</form>

</section>

</main>

</body>
</html>