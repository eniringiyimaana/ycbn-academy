<?php
// ambassador/index.php — Ambassador dashboard
require_once __DIR__ . '/../includes/auth.php';
require_role('school_ambassador', 'super_admin');

$user  = current_user();
$amb   = null;
if ($user['role_name'] === 'school_ambassador') {
    $amb = db()->prepare("SELECT a.*, s.name AS school_name, s.district, sc.admin_user_id
                          FROM school_ambassadors a
                          JOIN schools sc ON sc.id = a.school_id
                          LEFT JOIN students s ON s.id = a.student_id
                          WHERE a.user_id = ? AND a.status = 'active'");
    $amb->execute([$user['id']]);
    $amb = $amb->fetch();
} elseif (isset($_GET['school_id'])) {
    $amb = db()->prepare("SELECT a.*, sc.name AS school_name, sc.district FROM school_ambassadors a
                          JOIN schools sc ON sc.id = a.school_id WHERE a.school_id = ? AND a.status='active' LIMIT 1");
    $amb->execute([(int)$_GET['school_id']]);
    $amb = $amb->fetch();
}

$pageTitle = 'Ambassador Dashboard';
require_once __DIR__ . '/../includes/app_header.php';
?>
<?php if (!$amb): ?>
  <div class="card p-10 text-center text-gray-500">No active ambassador assignment linked to your account. Contact the programme admin.</div>
<?php else:
  $sid = (int)$amb['school_id'];
  $schoolStudents = db()->prepare("SELECT COUNT(*) FROM students WHERE school_id = ?");
  $schoolStudents->execute([$sid]); $studentCount = (int)$schoolStudents->fetchColumn();
  $myReports = db()->prepare("SELECT COUNT(*) FROM ambassador_reports WHERE ambassador_id = ?");
  $myReports->execute([$amb['id']]); $reportCount = (int)$myReports->fetchColumn();
?>
<div class="mb-6">
  <h1 class="text-2xl font-bold text-gray-900">School Ambassador Dashboard</h1>
  <p class="text-gray-500">Representing <strong><?= e($amb['school_name']) ?></strong><?= $amb['district'] ? ', ' . e($amb['district']) : '' ?> — since <?= e($amb['appointed_at']) ?></p>
</div>

<div class="card p-5 mb-6 bg-gradient-to-r from-brand-600 to-brand-700 text-white">
  <h2 class="font-semibold mb-1">Your mission</h2>
  <p class="text-sm text-brand-100">Mobilise students to register and participate, share opportunities, coordinate school activities and challenges, and report student needs to the programme team.</p>
</div>

<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-8">
  <div class="card p-4"><div class="text-2xl font-bold text-brand-600"><?= number_format($studentCount) ?></div><div class="text-sm text-gray-500">Students from your school</div></div>
  <div class="card p-4"><div class="text-2xl font-bold text-brand-600"><?= number_format($reportCount) ?></div><div class="text-sm text-gray-500">Reports submitted</div></div>
  <div class="card p-4"><div class="text-2xl font-bold text-brand-600"><?= e($amb['role_title']) ?></div><div class="text-sm text-gray-500">Your role</div></div>
</div>

<div class="grid md:grid-cols-2 lg:grid-cols-4 gap-4">
  <a href="<?= url('ambassador/reports.php') ?>" class="card p-6 hover:shadow-lg transition group">
    <div class="text-3xl mb-3">📝</div>
    <h3 class="font-semibold text-gray-900 group-hover:text-brand-600">Submit Report</h3>
    <p class="text-sm text-gray-500 mt-1">Monthly engagement report: activities, students reached, needs identified.</p>
  </a>
  <a href="<?= url('ambassador/opportunities.php') ?>" class="card p-6 hover:shadow-lg transition group">
    <div class="text-3xl mb-3">🎯</div>
    <h3 class="font-semibold text-gray-900 group-hover:text-brand-600">Opportunities</h3>
    <p class="text-sm text-gray-500 mt-1">Latest opportunities to share with students at your school.</p>
  </a>
  <a href="<?= url('ambassador/challenges.php') ?>" class="card p-6 hover:shadow-lg transition group">
    <div class="text-3xl mb-3">🏆</div>
    <h3 class="font-semibold text-gray-900 group-hover:text-brand-600">Challenges</h3>
    <p class="text-sm text-gray-500 mt-1">Active leadership challenges to coordinate at your school.</p>
  </a>
  <a href="<?= url('student/') ?>" class="card p-6 hover:shadow-lg transition group">
    <div class="text-3xl mb-3">🎓</div>
    <h3 class="font-semibold text-gray-900 group-hover:text-brand-600">My Student Portal</h3>
    <p class="text-sm text-gray-500 mt-1">Ambassadors are students too — continue your own learning.</p>
  </a>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/app_footer.php'; ?>
