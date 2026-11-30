<?php /** @var array $me @var array $convos @var array $contacts */ ?>
<div class="page-head">
  <h1><?= cb_t('Messages', 'الرسائل') ?></h1>
  <p class="lead"><?= cb_t('Private conversations between patients, doctors and the clinic admin.', 'محادثات خاصة بين المرضى والأطباء وإدارة العيادة.') ?></p>
</div>
<section class="section narrow msg-wrap" style="padding-top:1.4rem">
  <div class="card card-pad msg-new">
    <label for="msgNew"><?= cb_t('Start a new conversation', 'ابدأ محادثة جديدة') ?></label>
    <?php if (!$contacts): ?>
      <p class="muted small" style="margin:.3rem 0 0"><?= cb_t('You can message a doctor after booking an appointment with them.', 'يمكنك مراسلة الطبيب بعد حجز موعد معه.') ?></p>
    <?php else: ?>
    <div class="row-gap">
      <select id="msgNew" style="flex:1;min-width:180px">
        <option value=""><?= cb_t('Choose who to message…', 'اختر من تريد مراسلته…') ?></option>
        <?php foreach ($contacts as $c): ?><option value="<?= (int)$c['id'] ?>"><?= h($c['name']) ?> (<?= h($c['role']) ?>)</option><?php endforeach; ?>
      </select>
      <button class="btn btn-primary btn-sm" type="button" id="msgNewGo"><?= cb_t('Open', 'فتح') ?></button>
    </div>
    <?php endif; ?>
  </div>
  <div class="msg-convos" id="msgConvos"></div>
</section>
<script>
window.OCM_MSG = {base: <?= json_encode(url('/messages') . '/') ?>, api: <?= json_encode(url('/api/messages')) ?>, lang: <?= json_encode(lang()) ?>,
  convos: <?= json_encode($convos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
  t: {empty: <?= json_encode(cb_t('No conversations yet. Start one above.', 'لا توجد محادثات بعد. ابدأ واحدة من الأعلى.'), JSON_UNESCAPED_UNICODE) ?>, you: <?= json_encode(cb_t('You: ', 'أنت: '), JSON_UNESCAPED_UNICODE) ?>}};
document.getElementById('msgNewGo') && document.getElementById('msgNewGo').addEventListener('click', function () {
  var v = document.getElementById('msgNew').value; if (v) location.href = OCM_MSG.base + v;
});
</script>
