<?php /** @var array $days @var array $times @var array $grid @var array $stats @var string $prev @var string $next */ ?>
<div class="page-head">
  <h1>Weekly calendar</h1>
  <p class="lead"><?= h(fmt_date($days[0])) ?> to <?= h(fmt_date($days[6])) ?></p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="row-gap cal-bar">
    <a class="btn btn-ghost btn-sm" href="<?= url('/doctor/calendar?week=' . $prev) ?>">&larr; Previous week</a>
    <a class="btn btn-soft btn-sm" href="<?= url('/doctor/calendar') ?>">This week</a>
    <a class="btn btn-ghost btn-sm" href="<?= url('/doctor/calendar?week=' . $next) ?>">Next week &rarr;</a>
    <span class="cal-legend"><i class="lg lg-booked"></i> Booked (<?= (int)$stats['booked'] ?>) <i class="lg lg-free"></i> Free (<?= (int)$stats['free'] ?>) <i class="lg lg-done"></i> Completed (<?= (int)$stats['completed'] ?>)</span>
  </div>
  <?php if (!$times): ?>
    <div class="card empty-state"><h3>Nothing scheduled this week</h3><p class="muted">Add availability so patients can book you.</p><a class="btn btn-primary" href="<?= url('/doctor/availability') ?>">Manage availability</a></div>
  <?php else: ?>
  <div class="cal-wrap card dw-cal-desktop">
    <table class="cal">
      <thead><tr><th class="cal-time"></th>
        <?php foreach ($days as $d): $isToday = $d === date('Y-m-d'); ?>
          <th class="<?= $isToday ? 'today' : '' ?>"><?= h(date('D', strtotime($d))) ?><span><?= h(date('j M', strtotime($d))) ?></span></th>
        <?php endforeach; ?>
      </tr></thead>
      <tbody>
        <?php foreach ($times as $t): ?>
          <tr><th class="cal-time"><?= h($t) ?></th>
            <?php foreach ($days as $d): $c = $grid[$d][$t] ?? null; ?>
              <td>
                <?php if ($c && $c['type'] === 'free'): ?><div class="cell cell-free">Free</div>
                <?php elseif ($c): ?>
                  <a class="cell cell-<?= $c['type'] === 'completed' ? 'done' : 'booked' ?>" href="<?= url('/doctor/visit/' . (int)$c['id']) ?>" title="<?= h(($c['reason'] ?? 'Visit')) ?>">
                    <b><?= h($c['name']) ?></b><small><?= h($c['reason'] ?? 'Visit') ?></small>
                  </a>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="dw-agenda">
    <?php foreach ($days as $d):
      $cells = $grid[$d] ?? []; ksort($cells); ?>
      <div class="dw-card dw-agenda-day<?= $d === date('Y-m-d') ? ' today' : '' ?>">
        <div class="dw-card-head"><h2><?= h(date('D', strtotime($d))) ?> <?= h(date('j M', strtotime($d))) ?></h2><?php if ($d === date('Y-m-d')): ?><span class="badge badge-primary"><?= cb_t('Today', 'اليوم') ?></span><?php endif; ?></div>
        <?php if (!$cells): ?><p class="muted dw-empty"><?= cb_t('Nothing scheduled.', 'لا شيء مجدول.') ?></p>
        <?php else: foreach ($cells as $t => $c): ?>
          <?php if ($c['type'] === 'free'): ?>
            <div class="dw-slot dw-slot-free"><b><?= h($t) ?></b><span><?= cb_t('Free', 'متاح') ?></span></div>
          <?php else: ?>
            <a class="dw-slot dw-slot-<?= $c['type'] === 'completed' ? 'done' : 'booked' ?>" href="<?= url('/doctor/visit/' . (int)$c['id']) ?>"><b><?= h($t) ?></b><span><?= h($c['name']) ?> <small><?= h($c['reason'] ?? cb_t('Visit', 'زيارة')) ?></small></span></a>
          <?php endif; ?>
        <?php endforeach; endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
