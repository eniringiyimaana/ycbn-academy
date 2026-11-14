<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin');
$pageTitle = 'System Settings';

$editable = [
    'Organisation' => ['org_name','org_short_name','programme_name','slogan','strapline','website','founding_year'],
    'Contact' => ['contact_email','contact_phone','whatsapp_number','address','safeguarding_contact'],
    'About' => ['org_description','mission','vision'],
    'Payments' => ['currency','merchant_reference','payment_instructions'],
    'Certificates' => ['certificate_prefix'],
    'Programme rules' => ['assessment_retake_days','points_lesson','points_quiz','points_event','points_assignment','points_mentorship','level2_threshold','level3_threshold','session_timeout_minutes','scenario_avg_spend'],
    'Social links' => ['social_facebook','social_twitter','social_instagram','social_linkedin','social_youtube','social_tiktok'],
    'Legal' => ['terms','privacy_policy'],
];
$labels = [
    'org_name'=>'Organisation name','org_short_name'=>'Short name / acronym','programme_name'=>'Programme name','slogan'=>'Slogan','strapline'=>'Top bar strapline','website'=>'Official website','founding_year'=>'Year founded',
    'contact_email'=>'Contact email','contact_phone'=>'Contact phone','whatsapp_number'=>'WhatsApp number','address'=>'Address','safeguarding_contact'=>'Safeguarding contact',
    'org_description'=>'Organisation description','mission'=>'Mission statement','vision'=>'Vision statement',
    'currency'=>'Currency code','merchant_reference'=>'Official merchant/payment reference','payment_instructions'=>'Payment instructions shown to students',
    'certificate_prefix'=>'Certificate number prefix',
    'assessment_retake_days'=>'Assessment retake period (days)','points_lesson'=>'Points per lesson','points_quiz'=>'Points per quiz pass',
    'points_event'=>'Points per event','points_assignment'=>'Points per assignment','points_mentorship'=>'Points per mentorship session',
    'level2_threshold'=>'Points to reach DEVELOP','level3_threshold'=>'Points to reach LEAD',
    'session_timeout_minutes'=>'Idle session timeout (minutes)','scenario_avg_spend'=>'Planning scenario: average spend per member (UGX)',
    'social_facebook'=>'Facebook URL','social_twitter'=>'X/Twitter URL','social_instagram'=>'Instagram URL','social_linkedin'=>'LinkedIn URL','social_youtube'=>'YouTube URL','social_tiktok'=>'TikTok URL',
    'terms'=>'Terms of participation','privacy_policy'=>'Privacy policy',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $allowed = array_merge(...array_values($editable));
    $count = 0;
    foreach ($allowed as $key) {
        if (array_key_exists($key, $_POST)) {
            update_setting($key, trim((string)$_POST[$key]));
            $count++;
        }
    }
    log_audit('settings_updated', 'system_settings', $count . ' keys');
    flash($count . ' setting(s) saved.');
    redirect('admin/settings.php');
}
include dirname(__DIR__) . '/includes/app_header.php';
?>
<form method="post" class="space-y-6 max-w-3xl">
  <?= csrf_field() ?>
  <?php foreach ($editable as $section => $keys): ?>
  <div class="card p-6">
    <h3 class="font-bold mb-4"><?= e($section) ?></h3>
    <div class="space-y-4">
      <?php foreach ($keys as $key): ?>
      <div>
        <label for="<?= e($key) ?>" class="label"><?= e($labels[$key] ?? $key) ?></label>
        <?php if (in_array($key, ['payment_instructions','terms','privacy_policy','org_description','mission','vision'], true)): ?>
          <textarea id="<?= e($key) ?>" class="input" name="<?= e($key) ?>" rows="3"><?= e(setting($key, '')) ?></textarea>
        <?php else: ?>
          <input id="<?= e($key) ?>" class="input" name="<?= e($key) ?>" value="<?= e(setting($key, '')) ?>">
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
  <button class="btn-primary">Save all settings</button>
</form>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
