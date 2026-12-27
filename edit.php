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

        $error = 'Invalid request. Please try again.';

    } else {

        try {

            $stmt = $pdo->prepare(
                "DELETE FROM Course
                 WHERE CourseID = :id"
            );

            $stmt->execute(['id' => $id]);

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error = 'This course could not be deleted.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Delete Course</title>
    <link rel="stylesheet" href="style1.css">
</head>

<body>

<h1>Delete Course</h1>

<?php if ($error): ?>

    <p><?= htmlspecialchars($error) ?></p>

<?php endif; ?>

<p>
    Are you sure you want to delete
    <strong>
        <?= htmlspecialchars($course['CourseTitle']) ?>
    </strong>?
</p>

<form method="POST">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
    >

    <button type="submit">
        Yes, Delete
    </button>

    <a href="index.php">Cancel</a>

</form>

</body>
</html>