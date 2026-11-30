<?php /** @var array $a @var array|null $visit @var array $rx */
$rows = $rx; while (count($rows) < 3) $rows[] = ['medication' => '', 'dosage' => '', 'instructions' => '']; ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/doctor') ?>">Dashboard</a> / Visit notes</div>
  <h1>Visit notes</h1>
  <p class="lead"><?= h($a['pfirst'] . ' ' . $a['plast']) ?> · <?= h(fmt_date($a['date'])) ?> <?= h($a['start_time']) ?> · Ref <?= h($a['ref']) ?><?= $a['reason'] ? ' · ' . h($a['reason']) : '' ?></p>
</div>
<section class="section" style="padding-top:1.4rem">
  <form class="card card-pad" method="post" action="<?= url('/doctor/visit/' . (int)$a['id']) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="diagnosis">Diagnosis</label><input type="text" id="diagnosis" name="diagnosis" maxlength="250" value="<?= h($visit['diagnosis'] ?? '') ?>" placeholder="e.g. Mild seasonal allergy"></div>
    <div class="field"><label for="notes">Notes for the patient</label><textarea id="notes" name="notes" rows="5" placeholder="Findings, advice and follow-up plan"><?= h($visit['notes'] ?? '') ?></textarea></div>
    <h3 style="margin:1rem 0 .5rem">Prescription</h3>
    <div class="rx-grid">
      <?php foreach ($rows as $r): ?>
        <input type="text" name="med[]" placeholder="Medication" maxlength="150" value="<?= h($r['medication']) ?>">
        <input type="text" name="dose[]" placeholder="Dosage" maxlength="150" value="<?= h($r['dosage'] ?? '') ?>">
        <input type="text" name="instr[]" placeholder="Instructions" maxlength="250" value="<?= h($r['instructions'] ?? '') ?>">
      <?php endforeach; ?>
    </div>
    <p class="muted small">Leave a medication empty to skip the row. Demo data only.</p>
    <?php if ($a['status'] === 'booked'): ?>
      <label class="check"><input type="checkbox" name="complete" value="1" checked> Mark this visit as completed</label>
    <?php endif; ?>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Save visit record</button>
      <?php if ($a['status'] === 'completed'): ?><a class="btn btn-soft" href="<?= url('/doctor/patients/' . (int)$a['patient_id'] . '/record?appt=' . (int)$a['id']) ?>"><?= cb_t('Add to patient record', 'إضافة إلى ملف المريض') ?></a><?php endif; ?>
      <a class="btn btn-ghost" href="<?= url('/doctor') ?>">Back</a>
    </div>
  </form>
</section>
