<?php
require __DIR__ . '/connect.php';

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');

$allowedLevels = ['Beginner', 'Intermediate', 'Advanced'];

if (!in_array($filter, $allowedLevels, true)) {
    $filter = '';
}

$page = filter_var(
    $_GET['page'] ?? 1,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($page === false) {
    $page = 1;
}

$perPage = 10;
$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'c.CourseTitle LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'c.CourseLevel = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where
    ? ' WHERE ' . implode(' AND ', $where)
    : '';

$fromSql = ' FROM Course c';

$count = $pdo->prepare(
    'SELECT COUNT(*)' . $fromSql . $whereSql
);

$count->execute($params);

$totalRecords = (int) $count->fetchColumn();

$totalPages = max(1, (int) ceil($totalRecords / $perPage));

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

$sql = '
    SELECT
        c.CourseID,
        c.CourseTitle,
        c.CourseDescription,
        c.CourseLevel,
        c.CourseWeeks,
        c.CourseImage
    ' . $fromSql . $whereSql . '
    ORDER BY c.CourseID DESC
    LIMIT :limit OFFSET :offset
';

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$courses = $stmt->fetchAll();

$beginnerCourses = array_filter(
    $courses,
    fn($course) => $course['CourseLevel'] === 'Beginner'
);

$totalWeeks = array_sum(
    array_map(
        fn($course) => (int) $course['CourseWeeks'],
        $courses
    )
);

function escape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>LearnHub - Student Learning Platform</title>

    <link rel="stylesheet" href="style1.css">
</head>

<body>

<header id="home">
    <h1>LearnHub</h1>
    <p>Your Online Student Learning Platform</p>
    <p>Learn Today, Succeed Tomorrow!</p>
</header>

<nav>
    <a href="#home">Home</a>
    <a href="#courses">Courses</a>
    <a href="add.php">Add Course</a>
    <a href="#beginner">Beginner Courses</a>
    <a href="#glance">Course Summary</a>
    <a href="#resources">Resources</a>
    <a href="#videos">Videos</a>
    <a href="#audio">Audio</a>
    <a href="#announcements">Announcements</a>
    <a href="#contact">Contact</a>
</nav>

<main>

<section>
    <h2>Welcome to LearnWorld</h2>

    <p>
        Welcome to LearnHub Student Learning Resource Platform.
        This platform provides students with educational materials,
        online courses, tutorials, videos and other useful resources.
    </p>

    <figure>
        <img
            src="https://placehold.co/600x300?text=Online+Learning"
            alt="Online learning illustration"
        >

        <figcaption>
            Online Learning for Every Student
        </figcaption>
    </figure>
</section>

<section id="courses">

    <h2>Our Courses</h2>

    <form method="get" action="index.php#courses">

        <label for="q">Search Courses</label>

        <input
            type="search"
            id="q"
            name="q"
            placeholder="Search courses"
            value="<?= escape($search) ?>"
        >

        <label for="filter">Course Level</label>

        <select name="filter" id="filter">

            <option value="">All Levels</option>

            <?php foreach ($allowedLevels as $option): ?>

                <option
                    value="<?= escape($option) ?>"
                    <?= $filter === $option ? 'selected' : '' ?>
                >
                    <?= escape($option) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">Search</button>

        <a href="index.php#courses">Reset</a>

    </form>

    <p>
        Total matching courses: <?= $totalRecords ?>
    </p>

    <?php if (!$courses): ?>

        <p>No records found.</p>

    <?php endif; ?>

    <?php foreach ($courses as $course): ?>

        <article>

            <h3>
                <?= escape($course['CourseTitle']) ?>
            </h3>

            <?php if (!empty($course['CourseImage'])): ?>

                <img
                    src="uploads/<?= rawurlencode($course['CourseImage']) ?>"
                    alt="<?= escape($course['CourseTitle']) ?>"
                    width="300"
                >

            <?php endif; ?>

            <p>
                <?= escape($course['CourseDescription'] ?? '') ?>
            </p>

            <p>
                Level:
                <?= escape($course['CourseLevel']) ?>
            </p>

            <p>
                Duration:
                <?= (int) $course['CourseWeeks'] ?> weeks
            </p>

            <a href="edit.php?id=<?= (int) $course['CourseID'] ?>">
                Edit
            </a>

            <a href="delete.php?id=<?= (int) $course['CourseID'] ?>">
                Delete
            </a>

        </article>

    <?php endforeach; ?>

    <?php if ($totalPages > 1): ?>

        <div class="pagination">

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                <?php
                $linkParams = [
                    'page' => $i
                ];

                if ($search !== '') {
                    $linkParams['q'] = $search;
                }

                if ($filter !== '') {
                    $linkParams['filter'] = $filter;
                }

                $url = 'index.php?'
                    . http_build_query($linkParams)
                    . '#courses';
                ?>

                <a
                    href="<?= escape($url) ?>"
                    <?= $i === $page ? 'aria-current="page"' : '' ?>
                >
                    <?= $i ?>
                </a>

            <?php endfor; ?>

        </div>

    <?php endif; ?>

</section>

<section id="beginner">

    <h2>Beginner Courses</h2>

    <p>Beginner courses on the current page:</p>

    <?php if (!$beginnerCourses): ?>

        <p>No beginner courses found on this page.</p>

    <?php endif; ?>

    <?php foreach ($beginnerCourses as $course): ?>

        <article>

            <h3>
                <?= escape($course['CourseTitle']) ?>
            </h3>

            <?php if (!empty($course['CourseImage'])): ?>

                <img
                    src="uploads/<?= rawurlencode($course['CourseImage']) ?>"
                    alt="<?= escape($course['CourseTitle']) ?>"
                    width="300"
                >

            <?php endif; ?>

            <p>
                <?= escape($course['CourseDescription'] ?? '') ?>
            </p>

            <p>
                <?= escape($course['CourseLevel']) ?>
            </p>

        </article>

    <?php endforeach; ?>

</section>

<section id="glance">

    <h2>Course at a Glance</h2>

    <ul>

        <?php foreach ($courses as $course): ?>

            <li>
                <?= escape($course['CourseTitle']) ?>
                -
                <?= escape($course['CourseLevel']) ?>
                -
                <?= (int) $course['CourseWeeks'] ?> weeks
            </li>

        <?php endforeach; ?>

    </ul>

    <h3>Total Study Time</h3>

    <p>
        Total study time for courses on this page:
        <?= $totalWeeks ?> weeks
    </p>

</section>

<section id="resources">

    <h2>Study Resources</h2>

    <p>Find useful educational resources below:</p>

    <ul>
        <li>
            <a href="https://www.w3schools.com/">
                W3Schools Tutorials
            </a>
        </li>

        <li>
            <a href="https://www.geeksforgeeks.org/">
                GeeksforGeeks
            </a>
        </li>

        <li>
            <a href="https://www.khanacademy.org/">
                Khan Academy
            </a>
        </li>

        <li>
            <a href="https://www.coursera.org/">
                Coursera
            </a>
        </li>
    </ul>

</section>

<section id="videos">

    <h2>Learning Videos</h2>

    <p>
        Watch educational videos to improve your knowledge.
    </p>

    <video width="400" controls>
        <source
            src="https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4"
            type="video/mp4"
        >

        Your browser does not support video.
    </video>

</section>

<section id="audio">

    <h2>Learning Audio</h2>

    <p>Listen to educational audio materials.</p>

    <audio controls>
        <source
            src="https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3"
            type="audio/mpeg"
        >

        Your browser does not support audio.
    </audio>

</section>

<section id="announcements">

    <h2>Latest Announcements</h2>

    <article>
        <h3>New Courses Available</h3>

        <p>
            New programming and web development courses
            are now available for students.
        </p>
    </article>

    <article>
        <h3>Assignment Submission</h3>

        <p>
            Students are requested to submit their
            assignments on time.
        </p>
    </article>

</section>

<aside>

    <h2>Important Information</h2>

    <h3>Study Tips</h3>

    <ol>
        <li>Make a daily study schedule.</li>
        <li>Practice coding regularly.</li>
        <li>Take short breaks.</li>
        <li>Complete assignments on time.</li>
        <li>Revise your lessons daily.</li>
    </ol>

    <h3>Useful Websites</h3>

    <ul>
        <li>
            <a href="https://www.google.com/">
                Google
            </a>
        </li>

        <li>
            <a href="https://www.youtube.com/">
                YouTube
            </a>
        </li>

        <li>
            <a href="https://www.wikipedia.org/">
                Wikipedia
            </a>
        </li>
    </ul>

</aside>

</main>

<footer id="contact">

    <h2>Contact Us</h2>

    <p>Email: learnhub@example.com</p>

    <p>Phone: +977-9800000000</p>

    <p>
        <a href="#home">Back to Top</a>
    </p>

    <p>
        Copyright &copy; 2026 LearnHub.
        All Rights Reserved.
    </p>

</footer>

</body>
</html>