<?php /** @var array $p */ ?>
<div class="mr-card mb-3 post" id="post<?= (int)$p['id'] ?>">
  <div class="d-flex align-items-center gap-2 mb-2">
    <a href="<?= BASE_URL ?>/modules/profile/?u=<?= urlencode($p['username']) ?>"><?= avatar($p['username'], $p['avatar_path'], 40) ?></a>
    <div class="me-auto"><a class="text-white text-decoration-none fw-semibold" href="<?= BASE_URL ?>/modules/profile/?u=<?= urlencode($p['username']) ?>"><?= e($p['username']) ?></a>
      <div class="small text-muted"><?= e($p['category']) ?> · <?= e($p['created_at']) ?><?= $p['vehicle_info'] ? ' · <i class="bi bi-car-front"></i> ' . e($p['vehicle_info']) : '' ?></div></div>
    <?php if ((int)$p['user_id'] !== (int)$user['id']): ?>
      <button class="btn btn-sm <?= $p['following'] ? 'btn-outline-light' : 'btn-red' ?>" data-act="follow" data-user="<?= (int)$p['user_id'] ?>"><?= $p['following'] ? 'Following' : 'Follow' ?></button>
    <?php else: ?><button class="btn btn-sm btn-outline-danger" data-act="delete" data-post="<?= (int)$p['id'] ?>"><i class="bi bi-trash"></i></button><?php endif; ?>
  </div>
  <div style="white-space:pre-wrap"><?= e($p['body']) ?></div>
  <?php if ($p['images']): ?><div class="row g-2 mt-1"><?php foreach ($p['images'] as $im): ?><div class="col-<?= count($p['images']) === 1 ? '12' : '6' ?>"><img src="<?= url_of($im) ?>" class="w-100 rounded" style="max-height:420px;object-fit:cover" alt=""></div><?php endforeach; ?></div><?php endif; ?>
  <div class="d-flex gap-3 mt-3 border-top border-secondary-subtle pt-2">
    <button class="btn btn-sm btn-link text-decoration-none <?= $p['liked'] ? 'text-danger' : 'text-white' ?>" data-act="like" data-post="<?= (int)$p['id'] ?>"><i class="bi <?= $p['liked'] ? 'bi-heart-fill' : 'bi-heart' ?>"></i> <span class="n"><?= (int)$p['likes'] ?></span></button>
    <button class="btn btn-sm btn-link text-decoration-none text-white" data-act="toggle-comments" data-post="<?= (int)$p['id'] ?>"><i class="bi bi-chat"></i> <span class="n"><?= (int)$p['comments'] ?></span></button>
    <button class="btn btn-sm btn-link text-decoration-none <?= $p['saved'] ? 'text-warning' : 'text-white' ?>" data-act="save" data-post="<?= (int)$p['id'] ?>"><i class="bi <?= $p['saved'] ? 'bi-bookmark-fill' : 'bi-bookmark' ?>"></i></button>
    <button class="btn btn-sm btn-link text-decoration-none text-white ms-auto" data-act="share" data-post="<?= (int)$p['id'] ?>"><i class="bi bi-share"></i> Share</button>
  </div>
  <div id="cm<?= (int)$p['id'] ?>" class="d-none mt-2"><div class="clist"><?php foreach ($p['cmts'] as $c): ?><div class="small py-1"><strong><?= e($c['username']) ?></strong> <?= e($c['body']) ?></div><?php endforeach; ?></div>
    <form class="d-flex gap-2 mt-2" data-comment-form="<?= (int)$p['id'] ?>"><input class="form-control form-control-sm" placeholder="Write a comment…" maxlength="1000"><button class="btn btn-sm btn-red">Send</button></form></div>
</div>
