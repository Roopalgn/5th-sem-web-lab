<?php
declare(strict_types=1);
require __DIR__ . '/includes/db.php';

$errors = [];
$submitted = null;
$clubs = ['ChessMates Minds', 'Coding Club', 'AI & Robotics', 'Photography'];
$recent = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $usn = strtoupper(trim((string)($_POST['usn'] ?? '')));
    $year = trim((string)($_POST['study_year'] ?? ''));
    $interests = array_values(array_intersect($clubs, (array)($_POST['clubs'] ?? [])));
    $about = trim((string)($_POST['about'] ?? ''));

    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Enter your name (up to 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Enter a valid email address.';
    if ($usn === '' || mb_strlen($usn) > 30) $errors[] = 'Enter your student USN.';
    if (!in_array($year, ['1', '2', '3', '4'], true)) $errors[] = 'Choose your current year.';
    if (!$interests) $errors[] = 'Choose at least one club.';
    if (mb_strlen($about) > 1000) $errors[] = 'The introduction must be 1000 characters or fewer.';

    $fileName = null;
    if (isset($_FILES['student_file']) && $_FILES['student_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['student_file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The file could not be uploaded.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'The optional image must be 2 MB or smaller.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($allowed[$mime])) {
                $errors[] = 'Upload a JPG, PNG, or WebP image.';
            } else {
                $fileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                $uploadDir = __DIR__ . '/storage/uploads';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) $errors[] = 'Uploads are not available.';
                if (!$errors && !move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $fileName)) $errors[] = 'The file could not be saved.';
            }
        }
    }

    if (!$errors) {
        try {
            $pdo = club_db();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO members (full_name, email, usn, study_year, about, file_name) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$name, $email, $usn, (int)$year, $about ?: null, $fileName]);
            $memberId = (int)$pdo->lastInsertId();
            $clubStmt = $pdo->prepare('INSERT INTO member_clubs (member_id, club_name) VALUES (?, ?)');
            foreach ($interests as $club) $clubStmt->execute([$memberId, $club]);
            $pdo->commit();
            $submitted = ['name' => $name, 'email' => $email, 'usn' => $usn, 'year' => $year, 'clubs' => $interests, 'about' => $about, 'file' => $fileName];
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            error_log('Club registration failed: ' . $e->getMessage());
            $errors[] = 'Registration could not be saved. Check the database setup and try again.';
        }
    }
}

try {
    $pdo = club_db();
    $recent = $pdo->query('SELECT m.id, m.full_name, m.study_year, m.created_at, GROUP_CONCAT(mc.club_name ORDER BY mc.club_name SEPARATOR ", ") AS clubs FROM members m LEFT JOIN member_clubs mc ON mc.member_id = m.id GROUP BY m.id ORDER BY m.created_at DESC LIMIT 8')->fetchAll();
} catch (Throwable $e) {
    if (!$errors) $errors[] = 'Database is not connected yet. Follow the setup steps in README.md.';
}
function h(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Student Club Registration | Roopal</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="assets/club.css"></head>
<body><header class="site-header"><nav class="navbar navbar-expand-lg container py-3" aria-label="Main navigation"><a class="navbar-brand" href="../index.html">Roopal Guha Neogi</a><div class="navbar-nav ms-auto"><a class="nav-link" href="../index.html">Portfolio</a><a class="nav-link" href="../resume.html">Resume</a></div></nav></header>
<main class="container page-wrap club-wrap"><p class="eyebrow">Programming Assignment 2 · Web application</p><h1>Student club<br>membership</h1><p class="lead-copy narrow-copy">A small registration form for CMRIT students. Pick the clubs you’d like to hear from and leave a short introduction.</p>
<?php if ($errors): ?><div class="alert alert-warning mt-4" role="alert"><strong>Please check the following:</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if ($submitted): ?><section class="confirmation" id="confirmation"><p class="eyebrow">Registration received</p><h2>Thanks, <?= h($submitted['name']) ?>.</h2><dl class="bio-grid"><dt>Email</dt><dd><?= h($submitted['email']) ?></dd><dt>USN</dt><dd><?= h($submitted['usn']) ?></dd><dt>Year</dt><dd><?= h($submitted['year']) ?></dd><dt>Clubs</dt><dd><?= h(implode(', ', $submitted['clubs'])) ?></dd><?php if ($submitted['about']): ?><dt>Introduction</dt><dd><?= nl2br(h($submitted['about'])) ?></dd><?php endif; ?><?php if ($submitted['file']): ?><dt>Uploaded image</dt><dd>Received</dd><?php endif; ?></dl></section><?php endif; ?>
<form class="club-form" id="registrationForm" method="post" enctype="multipart/form-data" novalidate>
<div class="form-section"><h2>About you</h2><div class="row g-3"><div class="col-md-6"><label for="full_name" class="form-label">Full name</label><input class="form-control" id="full_name" name="full_name" maxlength="100" required value="<?= h($_POST['full_name'] ?? '') ?>"></div><div class="col-md-6"><label for="email" class="form-label">College email</label><input class="form-control" id="email" type="email" name="email" maxlength="150" required value="<?= h($_POST['email'] ?? '') ?>"></div><div class="col-md-6"><label for="usn" class="form-label">USN</label><input class="form-control" id="usn" name="usn" maxlength="30" required value="<?= h($_POST['usn'] ?? '') ?>"></div><div class="col-md-6"><label for="study_year" class="form-label">Current year</label><select class="form-select" id="study_year" name="study_year" required><option value="">Choose year</option><?php for ($i=1;$i<=4;$i++): ?><option value="<?= $i ?>" <?= (($_POST['study_year'] ?? '') === (string)$i) ? 'selected' : '' ?>>Year <?= $i ?></option><?php endfor; ?></select></div></div></div>
<fieldset class="form-section"><legend>Clubs you’re interested in</legend><p class="form-hint">Select one or more.</p><div class="row g-2"><?php foreach ($clubs as $club): ?><div class="col-sm-6"><label class="check-row"><input type="checkbox" name="clubs[]" value="<?= h($club) ?>" <?= in_array($club, (array)($_POST['clubs'] ?? []), true) ? 'checked' : '' ?>><span><?= h($club) ?></span></label></div><?php endforeach; ?></div></fieldset>
<div class="form-section"><label for="about" class="form-label">A short introduction <span class="form-hint">(optional)</span></label><textarea class="form-control" id="about" name="about" rows="3" maxlength="1000" placeholder="What would you like to learn or contribute?"><?= h($_POST['about'] ?? '') ?></textarea><div class="form-hint text-end"><span id="charCount">0</span>/1000</div></div>
<div class="form-section"><label for="student_file" class="form-label">Profile image <span class="form-hint">(optional · JPG, PNG or WebP · up to 2 MB)</span></label><input class="form-control" id="student_file" name="student_file" type="file" accept="image/jpeg,image/png,image/webp"></div>
<button class="btn btn-ink mt-2" type="submit">Submit registration</button><p class="form-hint mt-3">Your details are used for this class project. A small list of recent registrations appears below.</p></form>
<section class="section-block records"><div class="section-heading"><div><p class="eyebrow">Database records</p><h2>Recent registrations</h2></div></div><?php if ($recent): ?><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Year</th><th>Club interests</th><th>Date</th></tr></thead><tbody><?php foreach ($recent as $row): ?><tr><td><?= h($row['full_name']) ?></td><td><?= h((string)$row['study_year']) ?></td><td><?= h($row['clubs'] ?? '') ?></td><td><?= h(date('M j, Y', strtotime($row['created_at']))) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="form-hint">No registrations yet.</p><?php endif; ?></section>
</main><footer class="site-footer"><div class="container"><a href="../index.html">← Back to portfolio</a></div></footer><script src="https://code.jquery.com/jquery-3.7.1.min.js"></script><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="assets/club.js"></script></body></html>
