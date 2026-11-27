<?php /** @var array $docs @var array $deps @var string $q @var int $dep @var string $gender @var float $minRating @var string $avail @var string $sort */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/') ?>">Home</a> / Find a doctor</div>
  <h1>Find a doctor</h1>
  <p class="lead">Search by name or department, then book your appointment online.</p>
</div>
<div class="section" style="padding-top:1.4rem">
  <form class="card card-pad filter-form" method="get" action="<?= url('/doctors') ?>">
    <div class="field"><label for="q">Name, specialty or keyword</label><input type="text" id="q" name="q" value="<?= h($q) ?>" placeholder="e.g. Haddad, heart, children"></div>
    <div class="field"><label for="dep">Department</label>
      <select id="dep" name="dep">
        <option value="0">All departments</option>
        <?php foreach ($deps as $d): ?>
          <option value="<?= (int)$d['id'] ?>" <?= $dep === (int)$d['id'] ? 'selected' : '' ?>><?= h($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field"><label for="avail">Earliest available</label>
      <select id="avail" name="avail">
        <option value="any" <?= $avail === 'any' ? 'selected' : '' ?>>Any time</option>
        <option value="today" <?= $avail === 'today' ? 'selected' : '' ?>>Today</option>
        <option value="3" <?= $avail === '3' ? 'selected' : '' ?>>Within 3 days</option>
        <option value="7" <?= $avail === '7' ? 'selected' : '' ?>>Within a week</option>
      </select>
    </div>
    <div class="field"><label for="rating">Minimum rating</label>
      <select id="rating" name="rating">
        <option value="0" <?= $minRating == 0 ? 'selected' : '' ?>>Any rating</option>
        <option value="3" <?= $minRating == 3 ? 'selected' : '' ?>>3 stars and up</option>
        <option value="4" <?= $minRating == 4 ? 'selected' : '' ?>>4 stars and up</option>
        <option value="4.5" <?= $minRating == 4.5 ? 'selected' : '' ?>>4.5 stars and up</option>
      </select>
    </div>
    <div class="field"><label for="gender">Doctor gender</label>
      <select id="gender" name="gender">
        <option value="">Any</option>
        <option value="female" <?= $gender === 'female' ? 'selected' : '' ?>>Female</option>
        <option value="male" <?= $gender === 'male' ? 'selected' : '' ?>>Male</option>
      </select>
    </div>
    <div class="field"><label for="sort">Sort by</label>
      <select id="sort" name="sort">
        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
        <option value="soonest" <?= $sort === 'soonest' ? 'selected' : '' ?>>Soonest available</option>
        <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Highest rated</option>
      </select>
    </div>
    <div class="filter-actions"><button class="btn btn-primary" type="submit">Search</button><a class="btn btn-ghost" href="<?= url('/doctors') ?>">Reset</a></div>
  </form>

  <?php if (!$docs): ?>
    <div class="card empty-state">
      <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M16.5 16.5L21 21" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
      <h2>No doctor matches your search</h2>
      <p class="muted">This doctor doesn't exist in our clinic. Try a different name or department.</p>
      <a class="btn btn-soft" href="<?= url('/doctors') ?>">Clear search</a>
    </div>
  <?php else: ?>
    <p class="muted small"><?= count($docs) ?> doctor(s) found</p>
    <div class="grid grid-3">
      <?php foreach ($docs as $doc): ?>
        <?php require __DIR__ . '/partials/doc_card.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
