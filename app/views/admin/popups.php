<?php $dtv = fn($s) => $s ? date('Y-m-d\TH:i', strtotime((string)$s)) : ''; $fmt = fn($s) => $s ? date('D j M Y, g:i A', strtotime((string)$s)) : '';
$badge = ['running' => ['Showing now', '#1f8a4c'], 'scheduled' => ['Scheduled', '#2563eb'], 'expired' => ['Ended', '#8a8378'], 'off' => ['Off', '#8a8378']]; ?>
<h1>Pop-ups</h1>
<div class="panel">
  <p class="small muted" style="margin:0 0 12px">A pop-up is a picture (for example a flyer or a greeting) that opens on top of the website when someone visits. Upload the picture and choose the time frame: it shows automatically from the start time and stops by itself at the end time (Kampala time). If two pop-ups overlap, the one that started most recently is shown.
    <?= $current ? '<br><b style="color:#1f8a4c">Showing now:</b> ' . h($current['title']) . ' (until ' . h($fmt($current['ends_at'])) . ')' : '<br><b>No pop-up is showing right now.</b>' ?></p>
  <form method="post" action="<?= url('admin/popups') ?>" enctype="multipart/form-data" style="border:1.5px dashed #d8cfc0;border-radius:12px;padding:14px"><?= csrf_field() ?><input type="hidden" name="action" value="add"><b>Add a pop-up</b>
    <div class="form-grid" style="margin-top:8px">
      <?php field('title', 'Name (for your reference, also read out to screen readers)', ['value' => '', 'required' => true, 'attrs' => 'maxlength="120" placeholder="e.g. Christmas greeting"']);
            field('starts_at', 'Start showing', ['type' => 'datetime-local', 'value' => date('Y-m-d\TH:i'), 'help' => 'Leave as now to start straight away.']);
            field('ends_at', 'Stop showing', ['type' => 'datetime-local', 'value' => date('Y-m-d\TH:i', strtotime('+7 days')), 'required' => true]);
            field('frequency', 'How often each visitor sees it', ['type' => 'select', 'options' => popup_frequencies(), 'value' => 'once']);
            field('link', 'Button link (optional)', ['value' => '', 'attrs' => 'placeholder="https://… or /events"']);
            field('button', 'Button text (optional)', ['value' => '', 'attrs' => 'maxlength="40" placeholder="e.g. Reserve now"']); ?>
    </div>
    <div class="field"><label for="pp_img">Picture <span aria-hidden="true">*</span></label><input id="pp_img" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" required><small>JPG, PNG, WebP or GIF. A portrait flyer works best.</small></div>
    <button class="btn btn-primary">Add pop-up</button></form>
</div>
<div class="panel"><h2>All pop-ups</h2>
  <?php if (!$popups): ?><p class="muted">No pop-ups yet. Add your first one above.</p><?php endif; ?>
  <div class="ad-admin"><?php foreach ($popups as $p): [$bl, $bc] = $badge[$p['state']]; ?>
    <div class="ad-admin-row"><a href="<?= h(upload_url($p['image'])) ?>" target="_blank" rel="noopener"><img src="<?= h(upload_url($p['image'])) ?>" alt="" loading="lazy" width="70" height="99" style="object-fit:cover"></a>
      <div style="min-width:0"><b><?= h($p['title']) ?></b> <span class="small" style="background:<?= $bc ?>;color:#fff;border-radius:99px;padding:2px 9px"><?= $bl ?></span><?= $p['missing'] ? ' <b style="color:#c0392b" class="small">(picture missing)</b>' : '' ?><br>
        <span class="small muted"><?= $p['starts_at'] ? h($fmt($p['starts_at'])) : 'From the start' ?> &rarr; <?= h($fmt($p['ends_at']) ?: 'no end') ?> · <?= h(popup_frequencies()[$p['frequency']] ?? 'Once per visitor') ?> · seen <?= (int)$p['views'] ?> time<?= (int)$p['views'] === 1 ? '' : 's' ?></span>
        <details style="margin-top:6px"><summary class="small" style="cursor:pointer;color:var(--orange-d,#b9561b)">Edit</summary>
          <form method="post" action="<?= url('admin/popups') ?>" enctype="multipart/form-data" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <div class="form-grid"><?php field('title', 'Name', ['value' => $p['title']]);
              field('starts_at', 'Start showing', ['type' => 'datetime-local', 'value' => $dtv($p['starts_at'])]);
              field('ends_at', 'Stop showing', ['type' => 'datetime-local', 'value' => $dtv($p['ends_at']), 'required' => true]);
              field('frequency', 'How often', ['type' => 'select', 'options' => popup_frequencies(), 'value' => $p['frequency']]);
              field('link', 'Button link', ['value' => (string)$p['link']]); field('button', 'Button text', ['value' => $p['button']]); ?></div>
            <p style="margin:6px 0"><label class="chk"><input type="checkbox" name="active" value="1"<?= $p['active'] ? ' checked' : '' ?>> Switched on</label></p>
            <div class="field"><label>Replace the picture (optional)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif"></div>
            <button class="btn btn-primary btn-sm">Save</button></form></details></div>
      <div class="actions">
        <?php if ($p['state'] === 'running'): ?><form class="inline" method="post" action="<?= url('admin/popups') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="stop_now"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-ghost btn-sm">Stop now</button></form><?php endif; ?>
        <?php foreach (['toggle' => $p['active'] ? 'Switch off' : 'Switch on', 'delete' => 'Delete'] as $a => $l): ?><form class="inline" method="post" action="<?= url('admin/popups') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $a ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-ghost btn-sm"<?= $a === 'delete' ? ' onclick="return confirm(\'Delete this pop-up?\')"' : '' ?>><?= $l ?></button></form><?php endforeach; ?>
      </div></div>
  <?php endforeach; ?></div>
</div>
