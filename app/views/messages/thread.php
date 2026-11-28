<?php /** @var array $me @var array $other @var int $key @var array $msgs @var string $otherName @var string $otherRole */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/messages') ?>"><?= cb_t('Messages', 'الرسائل') ?></a> / <?= h($otherName) ?></div>
  <h1><?= h($otherName) ?> <span class="badge badge-primary"><?= h($otherRole) ?></span></h1>
</div>
<section class="section narrow msg-wrap" style="padding-top:1.2rem">
  <div class="card msg-box">
    <div class="msg-list" id="msgList" aria-live="polite"></div>
    <form class="msg-form" id="msgForm" method="post" action="<?= url('/messages/' . (int)$key) ?>">
      <?= csrf_field() ?>
      <textarea name="body" id="msgBody" rows="1" maxlength="2000" required placeholder="<?= h(cb_t('Write a message…', 'اكتب رسالة…')) ?>"></textarea>
      <button class="btn btn-primary" type="submit" id="msgSend"><?= cb_t('Send', 'إرسال') ?></button>
    </form>
  </div>
</section>
<script>
window.OCM_THREAD = {id: <?= (int)$key ?>, api: <?= json_encode(url('/api/messages/' . (int)$key)) ?>, csrf: <?= json_encode(csrf_token()) ?>, lang: <?= json_encode(lang()) ?>,
  messages: <?= json_encode($msgs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
  t: {empty: <?= json_encode(cb_t('No messages yet. Say hello!', 'لا توجد رسائل بعد. ابدأ بالسلام!'), JSON_UNESCAPED_UNICODE) ?>, fail: <?= json_encode(cb_t('Could not send. Please try again.', 'تعذر الإرسال. حاول مرة أخرى.'), JSON_UNESCAPED_UNICODE) ?>}};
</script>
