<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Courses & Lessons';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_course') {
        $id = (int)($_POST['course_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $cat = in_array($_POST['category'] ?? '', ['career','leadership','skills','bootcamp'], true) ? $_POST['category'] : 'leadership';
        $level = in_array($_POST['level'] ?? '', ['discover','develop','lead','all'], true) ? $_POST['level'] : 'all';
        if ($title) {
            if ($id) {
                db()->prepare('UPDATE courses SET title=?, description=?, category=?, level=?, status=? WHERE id=?')
                   ->execute([$title, trim($_POST['description'] ?? ''), $cat, $level, $_POST['status'] === 'published' ? 'published' : 'draft', $id]);
            } else {
                $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title));
                db()->prepare('INSERT INTO courses (title, slug, description, category, level, status) VALUES (?,?,?,?,?,?)')
                   ->execute([$title, $slug, trim($_POST['description'] ?? ''), $cat, $level, $_POST['status'] === 'published' ? 'published' : 'draft']);
            }
            flash('Course saved.');
        }
    }
    if ($action === 'save_module') {
        $cid = (int)$_POST['course_id'];
        $title = trim($_POST['title'] ?? '');
        if ($cid && $title) {
            db()->prepare('INSERT INTO modules (course_id, title, description, sort_order) VALUES (?,?,?,?)')
               ->execute([$cid, $title, trim($_POST['description'] ?? ''), (int)($_POST['sort_order'] ?? 0)]);
            flash('Module added.');
        }
    }
    if ($action === 'save_lesson') {
        $id = (int)($_POST['lesson_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        if (!$title) { flash('Lesson title is required.', 'error'); redirect('admin/lessons.php'); }
        $level = in_array($_POST['level'] ?? '', ['discover','develop','lead','all'], true) ? $_POST['level'] : 'all';
        $minPlan = in_array($_POST['min_plan_slug'] ?? '', array_keys(PLAN_RANK), true) ? $_POST['min_plan_slug'] : 'explorer';
        $data = [
            'module_id' => (int)($_POST['module_id'] ?? 0) ?: null,
            'course_id' => (int)($_POST['course_id'] ?? 0) ?: null,
            'title' => $title,
            'description' => trim($_POST['description'] ?? '') ?: null,
            'video_url' => trim($_POST['video_url'] ?? '') ?: null,
            'content' => trim($_POST['content'] ?? '') ?: null,
            'resource_url' => trim($_POST['resource_url'] ?? '') ?: null,
            'estimated_minutes' => max(1, (int)($_POST['estimated_minutes'] ?? 20)),
            'level' => $level, 'category' => trim($_POST['category'] ?? '') ?: null,
            'min_plan_slug' => $minPlan,
            'status' => ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft',
        ];
        if ($id) {
            db()->prepare('UPDATE lessons SET module_id=?, course_id=?, title=?, description=?, video_url=?, content=?, resource_url=?, estimated_minutes=?, level=?, category=?, min_plan_slug=?, status=? WHERE id=?')
               ->execute([...array_values($data), $id]);
            flash('Lesson updated.');
        } else {
            db()->prepare('INSERT INTO lessons (module_id, course_id, title, description, video_url, content, resource_url, estimated_minutes, level, category, min_plan_slug, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
               ->execute(array_values($data));
            $newId = (int)db()->lastInsertId();
            // notify students of new lesson
            if ($data['status'] === 'published') {
                $students = db()->query("SELECT user_id FROM students WHERE status='active'")->fetchAll();
                foreach ($students as $s) create_notification((int)$s['user_id'], 'New lesson: ' . $title, 'A new lesson is available in your learning library.', 'lesson', url('student/lessons.php?id=' . $newId));
            }
            flash('Lesson created.');
        }
        log_audit('lesson_saved', 'lessons', $id ?: 'new');
    }
    if ($action === 'toggle_lesson') {
        db()->prepare("UPDATE lessons SET status = IF(status='published','draft','published') WHERE id=?")->execute([(int)$_POST['lesson_id']]);
        flash('Lesson status changed.');
    }
    redirect('admin/lessons.php');
}

$courses = db()->query('SELECT * FROM courses ORDER BY title')->fetchAll();
$modules = db()->query('SELECT * FROM modules ORDER BY course_id, sort_order')->fetchAll();
$lessons = db()->query("SELECT l.*, c.title AS course_title, m.title AS module_title,
    (SELECT COUNT(*) FROM lesson_progress lp WHERE lp.lesson_id=l.id AND lp.completed_at IS NOT NULL) AS completions
    FROM lessons l LEFT JOIN courses c ON c.id=l.course_id LEFT JOIN modules m ON m.id=l.module_id
    ORDER BY l.created_at DESC LIMIT 200")->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="flex flex-wrap gap-2 mb-5">
  <button class="btn-primary" data-modal-open="newLessonModal">＋ New lesson</button>
  <button class="btn-outline" data-modal-open="newCourseModal">＋ New course</button>
  <button class="btn-outline" data-modal-open="newModuleModal">＋ New module</button>
</div>

<h3 class="font-bold text-sm mb-3">Courses</h3>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
  <?php foreach ($courses as $c): ?>
  <div class="card p-4">
    <div class="font-bold text-sm"><?= e($c['title']) ?></div>
    <div class="text-xs text-gray-400 mt-1"><?= e(ucfirst($c['category'])) ?> · <?= e(ucfirst($c['level'])) ?></div>
    <div class="mt-2"><?= status_badge($c['status']) ?></div>
  </div>
  <?php endforeach; ?>
  <?php if (!$courses): ?><p class="text-gray-400 text-sm col-span-full">No courses yet.</p><?php endif; ?>
</div>

<h3 class="font-bold text-sm mb-3">Lessons</h3>
<div class="card overflow-x-auto">
  <table class="table-app min-w-[860px]">
    <thead><tr><th>Lesson</th><th>Course / Module</th><th>Level</th><th>Min. plan</th><th>Duration</th><th>Completions</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($lessons as $l): ?>
      <tr>
        <td class="font-semibold"><?= e($l['title']) ?></td>
        <td class="text-xs"><?= e($l['course_title'] ?? '—') ?><?= $l['module_title'] ? ' / ' . e($l['module_title']) : '' ?></td>
        <td class="text-xs"><?= e(ucfirst($l['level'])) ?></td>
        <td class="text-xs"><?= e(ucwords(str_replace('_', ' ', $l['min_plan_slug']))) ?></td>
        <td class="text-xs"><?= (int)$l['estimated_minutes'] ?> min</td>
        <td><?= (int)$l['completions'] ?></td>
        <td><?= status_badge($l['status']) ?></td>
        <td class="whitespace-nowrap">
          <button class="text-brand-700 text-xs font-semibold" data-modal-open="editLesson<?= (int)$l['id'] ?>">Edit</button>
          <form method="post" class="inline ml-2"><?= csrf_field() ?><input type="hidden" name="lesson_id" value="<?= (int)$l['id'] ?>">
            <button name="action" value="toggle_lesson" class="text-xs font-semibold text-gray-500"><?= $l['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button></form>
        </td>
      </tr>
      <div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="editLesson<?= (int)$l['id'] ?>">
        <div class="bg-white rounded-2xl p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
          <h3 class="font-bold">Edit lesson</h3>
          <form method="post" class="mt-4 space-y-3">
            <?= csrf_field() ?><input type="hidden" name="action" value="save_lesson"><input type="hidden" name="lesson_id" value="<?= (int)$l['id'] ?>">
            <div><label for="l_<?= (int)$l['id'] ?>_title" class="label">Title</label><input id="l_<?= (int)$l['id'] ?>_title" class="input" name="title" value="<?= e($l['title']) ?>" required></div>
            <div><label for="l_<?= (int)$l['id'] ?>_description" class="label">Description</label><input id="l_<?= (int)$l['id'] ?>_description" class="input" name="description" value="<?= e($l['description'] ?? '') ?>"></div>
            <div class="grid grid-cols-2 gap-3">
              <div><label for="l_<?= (int)$l['id'] ?>_course_id" class="label">Course</label>
                <select id="l_<?= (int)$l['id'] ?>_course_id" class="input" name="course_id"><option value="">—</option>
                  <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$l['course_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
              <div><label for="l_<?= (int)$l['id'] ?>_module_id" class="label">Module</label>
                <select id="l_<?= (int)$l['id'] ?>_module_id" class="input" name="module_id"><option value="">—</option>
                  <?php foreach ($modules as $m): ?><option value="<?= (int)$m['id'] ?>" <?= (int)$l['module_id'] === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['title']) ?></option><?php endforeach; ?></select></div>
              <div><label for="l_<?= (int)$l['id'] ?>_level" class="label">Level</label>
                <select id="l_<?= (int)$l['id'] ?>_level" class="input" name="level"><?php foreach (['discover','develop','lead','all'] as $lv): ?><option value="<?= $lv ?>" <?= $l['level'] === $lv ? 'selected' : '' ?>><?= ucfirst($lv) ?></option><?php endforeach; ?></select></div>
              <div><label for="l_<?= (int)$l['id'] ?>_min_plan_slug" class="label">Min. membership</label>
                <select id="l_<?= (int)$l['id'] ?>_min_plan_slug" class="input" name="min_plan_slug"><?php foreach (array_keys(PLAN_RANK) as $ps): ?><option value="<?= $ps ?>" <?= $l['min_plan_slug'] === $ps ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $ps)) ?></option><?php endforeach; ?></select></div>
              <div><label for="l_<?= (int)$l['id'] ?>_estimated_minutes" class="label">Duration (min)</label><input id="l_<?= (int)$l['id'] ?>_estimated_minutes" class="input" type="number" name="estimated_minutes" min="1" value="<?= (int)$l['estimated_minutes'] ?>"></div>
              <div><label for="l_<?= (int)$l['id'] ?>_category" class="label">Category</label><input id="l_<?= (int)$l['id'] ?>_category" class="input" name="category" value="<?= e($l['category'] ?? '') ?>"></div>
              <div><label for="l_<?= (int)$l['id'] ?>_status" class="label">Status</label>
                <select id="l_<?= (int)$l['id'] ?>_status" class="input" name="status"><option value="draft" <?= $l['status']==='draft'?'selected':'' ?>>Draft</option><option value="published" <?= $l['status']==='published'?'selected':'' ?>>Published</option></select></div>
            </div>
            <div><label for="l_<?= (int)$l['id'] ?>_video_url" class="label">Video URL (embed)</label><input id="l_<?= (int)$l['id'] ?>_video_url" class="input" name="video_url" value="<?= e($l['video_url'] ?? '') ?>"></div>
            <div><label for="l_<?= (int)$l['id'] ?>_resource_url" class="label">Resource URL (PDF etc.)</label><input id="l_<?= (int)$l['id'] ?>_resource_url" class="input" name="resource_url" value="<?= e($l['resource_url'] ?? '') ?>"></div>
            <div><label for="l_<?= (int)$l['id'] ?>_content" class="label">Lesson content (HTML allowed)</label><textarea id="l_<?= (int)$l['id'] ?>_content" class="input font-mono text-xs" name="content" rows="6"><?= e($l['content'] ?? '') ?></textarea></div>
            <div class="flex gap-2"><button class="btn-primary flex-1">Save lesson</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$lessons): ?><tr><td colspan="8" class="text-center text-gray-400 py-8">No lessons yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<!-- New lesson modal -->
<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newLessonModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
    <h3 class="font-bold">New lesson</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_lesson">
      <div><label for="nl_title" class="label">Title *</label><input id="nl_title" class="input" name="title" required maxlength="190"></div>
      <div><label for="nl_description" class="label">Description</label><input id="nl_description" class="input" name="description" maxlength="255"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label for="nl_course_id" class="label">Course</label>
          <select id="nl_course_id" class="input" name="course_id"><option value="">—</option>
            <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
        <div><label for="nl_module_id" class="label">Module</label>
          <select id="nl_module_id" class="input" name="module_id"><option value="">—</option>
            <?php foreach ($modules as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['title']) ?></option><?php endforeach; ?></select></div>
        <div><label for="nl_level" class="label">Level</label>
          <select id="nl_level" class="input" name="level"><option value="all">All</option><option value="discover">Discover</option><option value="develop">Develop</option><option value="lead">Lead</option></select></div>
        <div><label for="nl_min_plan_slug" class="label">Min. membership</label>
          <select id="nl_min_plan_slug" class="input" name="min_plan_slug"><?php foreach (array_keys(PLAN_RANK) as $ps): ?><option value="<?= $ps ?>"><?= ucwords(str_replace('_', ' ', $ps)) ?></option><?php endforeach; ?></select></div>
        <div><label for="nl_estimated_minutes" class="label">Duration (min)</label><input id="nl_estimated_minutes" class="input" type="number" name="estimated_minutes" min="1" value="20"></div>
        <div><label for="nl_category" class="label">Category</label><input id="nl_category" class="input" name="category" maxlength="80"></div>
        <div><label for="nl_status" class="label">Status</label>
          <select id="nl_status" class="input" name="status"><option value="draft">Draft</option><option value="published">Published</option></select></div>
      </div>
      <div><label for="nl_video_url" class="label">Video URL (embed)</label><input id="nl_video_url" class="input" name="video_url" maxlength="255"></div>
      <div><label for="nl_resource_url" class="label">Resource URL</label><input id="nl_resource_url" class="input" name="resource_url" maxlength="255"></div>
      <div><label for="nl_content" class="label">Lesson content (HTML allowed)</label><textarea id="nl_content" class="input font-mono text-xs" name="content" rows="6"></textarea></div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Create lesson</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>

<!-- New course modal -->
<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newCourseModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md">
    <h3 class="font-bold">New course</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_course">
      <div><label for="nc_title" class="label">Title *</label><input id="nc_title" class="input" name="title" required maxlength="190"></div>
      <div><label for="nc_description" class="label">Description</label><textarea id="nc_description" class="input" name="description" rows="3"></textarea></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label for="nc_category" class="label">Category</label>
          <select id="nc_category" class="input" name="category"><option value="leadership">Leadership</option><option value="career">Career</option><option value="skills">Skills</option><option value="bootcamp">Bootcamp</option></select></div>
        <div><label for="nc_level" class="label">Level</label>
          <select id="nc_level" class="input" name="level"><option value="all">All</option><option value="discover">Discover</option><option value="develop">Develop</option><option value="lead">Lead</option></select></div>
      </div>
      <div><label for="nc_status" class="label">Status</label>
        <select id="nc_status" class="input" name="status"><option value="draft">Draft</option><option value="published">Published</option></select></div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Create course</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>

<!-- New module modal -->
<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newModuleModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md">
    <h3 class="font-bold">New module</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_module">
      <div><label for="nm_course_id" class="label">Course *</label>
        <select id="nm_course_id" class="input" name="course_id" required><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
      <div><label for="nm_title" class="label">Title *</label><input id="nm_title" class="input" name="title" required maxlength="190"></div>
      <div><label for="nm_description" class="label">Description</label><input id="nm_description" class="input" name="description" maxlength="255"></div>
      <div><label for="sort_order" class="label">Sort order</label><input id="sort_order" class="input" type="number" name="sort_order" value="0"></div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Add module</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
