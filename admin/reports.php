<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin', 'finance_officer');
$pageTitle = 'Reports';

// --- Report registry: key => [label, headers, query] ---
$reports = [
    'students' => ['Student registration report',
        ['ID','First Name','Last Name','Email','School','Level','Plan Points','Status','Registered'],
        "SELECT s.id, u.first_name, u.last_name, u.email, COALESCE(sc.name,''), s.academy_level, s.points_total, s.status, s.created_at
         FROM students s JOIN users u ON u.id=s.user_id LEFT JOIN schools sc ON sc.id=s.school_id ORDER BY s.created_at DESC"],
    'memberships' => ['Active membership report',
        ['Student','Plan','Status','Starts','Ends'],
        "SELECT CONCAT(u.first_name,' ',u.last_name), p.name, m.status, m.starts_at, m.ends_at
         FROM memberships m JOIN students s ON s.id=m.student_id JOIN users u ON u.id=s.user_id
         JOIN membership_plans p ON p.id=m.plan_id WHERE m.status='active'"],
    'payments' => ['Payment report',
        ['Reference','Student','Amount','Currency','Method','Status','Receipt','Date'],
        "SELECT mp.payment_ref, CONCAT(u.first_name,' ',u.last_name), mp.amount, mp.currency, mp.payment_method, mp.status, mp.receipt_number, mp.created_at
         FROM membership_payments mp JOIN students s ON s.id=mp.student_id JOIN users u ON u.id=s.user_id ORDER BY mp.created_at DESC"],
    'revenue' => ['Revenue report (verified only)',
        ['Month','Category','Payments','Total (UGX)'],
        "SELECT DATE_FORMAT(verified_at,'%Y-%m'), category, COUNT(*), SUM(amount) FROM membership_payments
         WHERE status='verified' GROUP BY DATE_FORMAT(verified_at,'%Y-%m'), category ORDER BY 1 DESC"],
    'schools' => ['School participation report',
        ['School','District','Students','Ambassadors','Partnership'],
        "SELECT sc.name, sc.district,
          (SELECT COUNT(*) FROM students s WHERE s.school_id=sc.id),
          (SELECT COUNT(*) FROM school_ambassadors sa WHERE sa.school_id=sc.id AND sa.status='active'),
          sc.partnership_status FROM schools sc ORDER BY sc.name"],
    'mentors' => ['Mentor report',
        ['Mentor','Profession','Status','Mentees','Sessions'],
        "SELECT CONCAT(u.first_name,' ',u.last_name), m.profession, m.verification_status,
          (SELECT COUNT(*) FROM mentorship_members mm WHERE mm.mentor_id=m.id),
          (SELECT COUNT(*) FROM mentor_sessions ms WHERE ms.mentor_id=m.id)
         FROM mentors m JOIN users u ON u.id=m.user_id"],
    'lessons' => ['Lesson completion report',
        ['Lesson','Level','Completions'],
        "SELECT l.title, l.level, (SELECT COUNT(*) FROM lesson_progress lp WHERE lp.lesson_id=l.id AND lp.completed_at IS NOT NULL)
         FROM lessons l WHERE l.status='published' ORDER BY 3 DESC"],
    'assessments' => ['Assessment report',
        ['Student','Completed','Top interests'],
        "SELECT CONCAT(u.first_name,' ',u.last_name), ar.created_at,
          JSON_UNQUOTE(JSON_EXTRACT(ar.recommendations, '$.interest_areas'))
         FROM assessment_results ar JOIN students s ON s.id=ar.student_id JOIN users u ON u.id=s.user_id ORDER BY ar.created_at DESC"],
    'certificates' => ['Certificate report',
        ['Number','Student','Type','Issued','Status'],
        "SELECT c.certificate_number, CONCAT(u.first_name,' ',u.last_name), c.title, c.issued_at, c.status
         FROM certificates c JOIN students s ON s.id=c.student_id JOIN users u ON u.id=s.user_id ORDER BY c.issued_at DESC"],
    'challenges' => ['Challenge report',
        ['Challenge','Status','Submissions','Approved'],
        "SELECT lc.title, lc.status,
          (SELECT COUNT(*) FROM challenge_submissions cs WHERE cs.challenge_id=lc.id),
          (SELECT COUNT(*) FROM challenge_submissions cs WHERE cs.challenge_id=lc.id AND cs.status='approved')
         FROM leadership_challenges lc"],
    'events' => ['Event attendance report',
        ['Event','Date','Registered','Attended'],
        "SELECT e.title, e.event_date,
          (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id=e.id AND r.status='registered'),
          (SELECT COUNT(*) FROM event_registrations r JOIN event_attendance a ON a.registration_id=r.id WHERE r.event_id=e.id AND a.attended=1)
         FROM events e ORDER BY e.event_date DESC"],
    'alumni' => ['Alumni report',
        ['Alumnus','Graduation year','Programme','Current status'],
        "SELECT CONCAT(u.first_name,' ',u.last_name), a.graduation_year, a.programme_completed, a.current_status
         FROM alumni a JOIN students s ON s.id=a.student_id JOIN users u ON u.id=s.user_id"],
];

$key = $_GET['report'] ?? '';
if ($key && isset($reports[$key])) {
    [$label, $headers, $sql] = $reports[$key];
    $rows = db()->query($sql)->fetchAll(PDO::FETCH_NUM);

    if (($_GET['format'] ?? '') === 'csv') {
        export_csv('ycbn-' . $key . '-' . date('Y-m-d') . '.csv', $headers, $rows);
    }
    include dirname(__DIR__) . '/includes/app_header.php';
    ?>
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5 no-print">
      <a href="<?= url('admin/reports.php') ?>" class="text-sm text-brand-700 font-semibold">← All reports</a>
      <div class="flex gap-2">
        <button class="btn-outline text-sm" data-print>🖨 Print / PDF</button>
        <a class="btn-primary text-sm" href="<?= url('admin/reports.php?report=' . $key . '&format=csv') ?>">⬇ CSV</a>
      </div>
    </div>
    <div class="card p-6">
      <h2 class="font-bold text-lg"><?= e($label) ?></h2>
      <p class="text-xs text-gray-400">Generated <?= e(date('d M Y, H:i')) ?> · <?= count($rows) ?> rows</p>
      <div class="overflow-x-auto mt-4">
        <table class="table-app">
          <thead><tr><?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr><?php foreach ($r as $cell): ?><td><?= e((string)$cell) ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="<?= count($headers) ?>" class="text-center text-gray-400 py-6">No data.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php
    include dirname(__DIR__) . '/includes/app_footer.php';
    exit;
}

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
  <?php foreach ($reports as $k => [$label]): ?>
  <a href="<?= url('admin/reports.php?report=' . $k) ?>" class="card p-5 hover:shadow-md transition flex items-center gap-3">
    <span class="text-2xl">📑</span>
    <div><div class="font-semibold text-sm"><?= e($label) ?></div><div class="text-xs text-gray-400">View · Print · CSV</div></div>
  </a>
  <?php endforeach; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
