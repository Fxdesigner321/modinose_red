<?php
$nav = [
  ['dashboard','Dashboard','bi-speedometer2','/index.php'],
  ['garage','My Garage','bi-car-front','/modules/garage/'],
  ['customizer','Car Customizer','bi-palette','/modules/customizer/'],
  ['scanner','AI Car Scanner','bi-camera','/modules/scanner/'],
  ['diagnostics','Diagnostics','bi-activity','/modules/diagnostics/'],
  ['tuning','Engine Tuning','bi-sliders','/modules/tuning/'],
  ['community','Community','bi-people','/modules/community/'],
  ['profile','My Profile','bi-person-circle','/modules/profile/'],
  ['settings','Settings','bi-gear','/modules/settings/'],
];
?>
<aside class="mr-sidebar" id="sidebar">
  <a class="mr-logo" href="<?= BASE_URL ?>/index.php"><span class="mr-wordmark">MODINOSE<small>RED</small></span></a>
  <nav>
    <?php foreach ($nav as [$key,$label,$icon,$href]): ?>
      <a class="mr-nav <?= ($active ?? '') === $key ? 'active' : '' ?>" href="<?= BASE_URL . $href ?>"><i class="bi <?= $icon ?>"></i><span><?= $label ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="mr-userbox">
    <?= avatar($user['username'], $user['avatar_path'] ?? null) ?>
    <div class="mr-userinfo"><strong><?= e($user['display_name'] ?: $user['username']) ?></strong><a href="<?= BASE_URL ?>/logout.php">Log out</a></div>
  </div>
</aside>
