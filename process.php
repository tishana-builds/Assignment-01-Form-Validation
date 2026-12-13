<?php
// Read submitted values safely.
$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$dob = trim($_POST['dob'] ?? '');
$position = trim($_POST['position'] ?? '');
$coverLetter = trim($_POST['cover_letter'] ?? '');
$linkedin = trim($_POST['linkedin'] ?? '');
$experience = trim($_POST['experience'] ?? '');
$skills = $_POST['skills'] ?? [];
$errors = [];

// Check all required text and selection fields.
$requiredFields = [
    'Full Name' => $fullName,
    'Email Address' => $email,
    'Contact Number' => $contact,
    'Date of Birth' => $dob,
    'Position Applied For' => $position,
    'Cover Letter' => $coverLetter,
    'LinkedIn Profile' => $linkedin,
    'Work Experience' => $experience
];
foreach ($requiredFields as $label => $value) {
    if ($value === '') {
        $errors[] = $label . ' is required.';
    }
}

// Validate date of birth once, and prevent future dates.
if ($dob !== '') {
    $dateOfBirth = DateTime::createFromFormat('!Y-m-d', $dob);
    if (!$dateOfBirth || $dateOfBirth->format('Y-m-d') !== $dob) {
        $errors[] = 'Please enter a valid date of birth.';
    } elseif ($dateOfBirth > new DateTime('today')) {
        $errors[] = 'Date of Birth cannot be in the future.';
    }
}

// Validate email address.
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}

// Accept common Sri Lankan contact number formats.
if ($contact !== '' &&
    !preg_match('/^(?:0\d{9}|\+94\d{9}|94\d{9})$/', $contact)) {
    $errors[] = 'Enter a valid contact number (e.g. 0771234567 or +94771234567).';
}

// Validate selected position.
$allowedPositions = ['Software Developer', 'Web Designer', 'Project Manager'];
if ($position !== '' && !in_array($position, $allowedPositions, true)) {
    $errors[] = 'Please select a valid position.';
}

// Validate LinkedIn URL and its domain.
if ($linkedin !== '') {
    $urlParts = parse_url($linkedin);
    $host = strtolower($urlParts['host'] ?? '');
    if (!filter_var($linkedin, FILTER_VALIDATE_URL) ||
        !in_array($host, ['linkedin.com', 'www.linkedin.com'], true) ||
        strtolower($urlParts['scheme'] ?? '') !== 'https') {
        $errors[] = 'Please enter a valid HTTPS LinkedIn profile URL.';
    }
}

// Validate work experience.
if ($experience !== '' &&
    (!filter_var($experience, FILTER_VALIDATE_INT) ||
     (int)$experience < 0 || (int)$experience > 60)) {
    $errors[] = 'Work experience must be a whole number between 0 and 60.';
}

// At least one listed skill must be selected.
$allowedSkills = ['HTML', 'CSS', 'JavaScript', 'PHP', 'Java'];
if (!is_array($skills)) {
    $skills = [];
}
$skills = array_values(array_intersect($skills, $allowedSkills));
if (count($skills) === 0) {
    $errors[] = 'Please select at least one skill.';
}

// Validate the uploaded resume as a PDF.
if (!isset($_FILES['resume']) || $_FILES['resume']['error'] === UPLOAD_ERR_NO_FILE) {
    $errors[] = 'Please upload your resume in PDF format.';
} elseif ($_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
    $errors[] = 'There was a problem uploading the resume.';
} else {
    $resumeName = $_FILES['resume']['name'];
    $resumeTmp = $_FILES['resume']['tmp_name'];
    $extension = strtolower(pathinfo($resumeName, PATHINFO_EXTENSION));
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($resumeTmp);
    if ($extension !== 'pdf' || $mimeType !== 'application/pdf') {
        $errors[] = 'The uploaded resume must be a PDF file.';
    }
}

function escapeOutput($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Application Result</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="form-container">
    <?php if (!empty($errors)): ?>
      <h1>Form Validation Errors</h1>
      <p>Please correct the following issues and submit the form again:</p>
      <ul class="error-list">
        <?php foreach ($errors as $error): ?>
          <li><?php echo escapeOutput($error); ?></li>
        <?php endforeach; ?>
      </ul>
      <p><a href="index.html">Go back to the application form</a></p>
    <?php else: ?>
      <h1>Application Submitted Successfully</h1>
      <p>Thank you. Your form passed the validation checks.</p>
      <h2>Application Details</h2>
      <p><strong>Full Name:</strong> <?php echo escapeOutput($fullName); ?></p>
      <p><strong>Email:</strong> <?php echo escapeOutput($email); ?></p>
      <p><strong>Contact Number:</strong> <?php echo escapeOutput($contact); ?></p>
      <p><strong>Date of Birth:</strong> <?php echo escapeOutput($dob); ?></p>
      <p><strong>Position:</strong> <?php echo escapeOutput($position); ?></p>
      <p><strong>Cover Letter:</strong><br><?php echo nl2br(escapeOutput($coverLetter)); ?></p>
      <p><strong>LinkedIn Profile:</strong> <?php echo escapeOutput($linkedin); ?></p>
      <p><strong>Work Experience:</strong> <?php echo escapeOutput($experience); ?> years</p>
      <p><strong>Skills:</strong> <?php echo escapeOutput(implode(', ', $skills)); ?></p>
      <p><strong>Resume:</strong> PDF file validated successfully.</p>
    <?php endif; ?>
  </main>
</body>
</html>
