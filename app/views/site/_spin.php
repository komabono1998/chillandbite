<?php
/* Upcoming events as a spinning 3D prism (a cube for four events, a prism for more): each face is an event flyer,
   and the panel on the right shows the details of the face in front. Auto-spins, pauses on hover,
   and turns with the arrows, the date chips, a swipe or drag, and the arrow keys. */
$spinEvents = array_slice(upcoming_events(12), 0, 8);
if (!$spinEvents) { ?>
<section class="section"><div class="wrap">
  <div class="section-head"><span class="eyebrow"><?= cth('home.events.eyebrow') ?></span><h2><?= cth('home.events.heading') ?></h2></div>
  <p class="muted">No event is scheduled yet. The next Chill &amp; Bite is expected on <strong><?= $next_date->format('l, j F Y') ?></strong>. Check back soon!</p>
</div></section>
<?php return; }
$spinData = [];
foreach ($spinEvents as $e) {
    $d = new DateTimeImmutable($e['start_at']);
    $pk = event_packages((int)$e['id']);
    $tba = $e['venue'] === '' || stripos($e['venue'], 'announced') !== false;
    $spinData[] = [
        'title' => $e['title'], 'cat' => $e['category'] ?? 'Event', 'start' => $d->format('c'),
        'day' => $d->format('d'), 'mon' => $d->format('M'), 'wd' => $d->format('l'), 'when' => $d->format('l, j F Y') . ' · ' . $d->format('g:i A'),
        'venue' => $tba ? 'Venue to be announced' : $e['venue'] . ', ' . $e['location'], 'desc' => (string)$e['short_desc'],
        'from' => $pk ? money(min(array_map(fn($p) => (int)$p['price'], $pk))) : '', 'tables' => count(array_filter($pk, fn($p) => (int)($p['admits'] ?? 0) > 1)),
        'img' => !empty($e['poster']) ? upload_url($e['poster']) : photo(10), 'page' => url('events/' . $e['slug']), 'reserve' => url('events/' . $e['slug'] . '/reserve'),
        'open' => event_open_for_booking($e),
    ];
}
$s0 = $spinData[0]; $n = count($spinData);
?>
<style>
.spin{position:relative;overflow:hidden;padding:64px 0 72px;background:radial-gradient(70% 60% at 30% 40%,#2a1f10 0%,#141110 60%,#0f0d0b 100%);color:#fff}
.spin .wrap{position:relative}
.sp-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:14px;margin-bottom:26px}
.sp-head h2{margin:0;font-size:clamp(1.7rem,4vw,2.6rem)}
.sp-chips{display:flex;gap:6px;flex-wrap:wrap}
.sp-chips button{border:1.5px solid rgba(230,182,92,.45);background:rgba(255,255,255,.04);color:#e9dfcf;font:inherit;font-size:.8rem;font-weight:700;border-radius:10px;padding:6px 10px;cursor:pointer;line-height:1.1;text-align:center;transition:background .2s,color .2s,border-color .2s}
.sp-chips button b{display:block;font-size:1rem}
.sp-chips button[aria-current="true"]{background:#f6b319;border-color:#f6b319;color:#1a1206}
.sp-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:48px;align-items:center}
.sp-stage{--w:300px;position:relative;height:calc(var(--w) * 1.42 + 70px);display:flex;align-items:center;justify-content:center;perspective:1500px;touch-action:pan-y;user-select:none;cursor:grab;outline:none}
.sp-stage:active{cursor:grabbing}
.sp-tilt{transform-style:preserve-3d;transition:transform .4s ease-out}
.sp-prism{position:relative;width:var(--w);height:calc(var(--w) * 1.415);transform-style:preserve-3d;transition:transform 1s cubic-bezier(.65,.05,.25,1)}
.sp-face{position:absolute;inset:0;border-radius:14px;overflow:hidden;backface-visibility:hidden;-webkit-backface-visibility:hidden;background:#222;box-shadow:0 0 0 1px rgba(255,255,255,.08) inset;transition:filter .6s}
.sp-face img{width:100%;height:100%;object-fit:cover;display:block;pointer-events:none}
.sp-face::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,transparent 55%,rgba(0,0,0,.75));pointer-events:none}
.sp-face:not(.front){filter:brightness(.55) saturate(.8)}
.sp-face.front::after,.sp-face.front .sp-cap{opacity:0}
.sp-face::after,.sp-cap{transition:opacity .5s}
.sp-tag{position:absolute;left:12px;top:12px;z-index:2;background:#c8161d;color:#fff;border-radius:10px;padding:6px 10px;line-height:1;text-align:center;box-shadow:0 6px 16px rgba(0,0,0,.4)}
.sp-tag b{display:block;font-size:1.4rem;font-weight:800}.sp-tag small{font-size:.68rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
.sp-cap{position:absolute;left:12px;right:12px;bottom:12px;z-index:2;font-weight:800;font-size:.95rem;line-height:1.2;text-shadow:0 2px 8px rgba(0,0,0,.7)}
.sp-floor{position:absolute;left:50%;bottom:6px;width:calc(var(--w) * 1.3);height:36px;transform:translateX(-50%);background:radial-gradient(50% 50% at 50% 50%,rgba(246,179,25,.32),transparent 70%);filter:blur(6px);pointer-events:none}
.sp-nav{position:absolute;top:50%;z-index:3;width:46px;height:46px;margin-top:-23px;border-radius:50%;border:1.5px solid rgba(246,179,25,.6);background:rgba(15,12,9,.75);color:#f6b319;font-size:1.4rem;cursor:pointer;display:grid;place-items:center;transition:background .2s,transform .2s}
.sp-nav:hover{background:#f6b319;color:#1a1206;transform:scale(1.06)}
.sp-prev{left:0}.sp-next{right:0}
.sp-info{position:relative;min-height:340px}
.sp-card{background:linear-gradient(145deg,rgba(255,255,255,.07),rgba(255,255,255,.02));border:1px solid rgba(255,255,255,.12);border-radius:20px;padding:26px 26px 22px;box-shadow:0 20px 50px rgba(0,0,0,.35)}
.sp-card.out{opacity:0;transform:translateY(12px)}
.sp-card{transition:opacity .35s,transform .35s}
.sp-kick{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 10px}
.sp-kick span{font-size:.7rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;border-radius:99px;padding:4px 10px;background:rgba(246,179,25,.16);color:#f6b319}
.sp-kick .sp-n{background:rgba(255,255,255,.08);color:#d8cdbb}
.sp-title{font-size:clamp(1.4rem,3vw,2rem);line-height:1.12;margin:0 0 12px}
.sp-facts{display:grid;gap:8px;margin:0 0 14px}
.sp-facts div{display:flex;gap:10px;align-items:baseline;font-size:.95rem}
.sp-facts dt{flex:0 0 90px;font-size:.7rem;letter-spacing:.14em;text-transform:uppercase;color:#bdb2a0;margin:0}
.sp-facts dd{margin:0;font-weight:700}
.sp-cd{display:flex;gap:8px;margin:4px 0 16px}
.sp-cd div{background:#0d0b09;border:1px solid rgba(246,179,25,.4);border-radius:10px;padding:6px 10px;text-align:center;min-width:58px}
.sp-cd b{display:block;font-size:1.25rem;font-variant-numeric:tabular-nums;color:#ffd34d}.sp-cd small{font-size:.62rem;letter-spacing:.12em;text-transform:uppercase;color:#bdb2a0}
.sp-desc{color:#d8cdbb;margin:0 0 18px;font-size:.95rem}
.sp-acts{display:flex;gap:10px;flex-wrap:wrap}
.sp-bar{height:3px;border-radius:3px;background:rgba(255,255,255,.1);margin-top:18px;overflow:hidden}
.sp-bar i{display:block;height:100%;width:0;background:linear-gradient(90deg,#f6b319,#ff7a3d)}
.sp-bar i.run{animation:spRun var(--dur,5.5s) linear forwards}
@keyframes spRun{to{width:100%}}
@media(max-width:920px){.sp-grid{grid-template-columns:1fr;gap:26px}.sp-stage{--w:250px}.sp-info{min-height:0}}
@media(max-width:420px){.sp-stage{--w:210px}.sp-nav{width:40px;height:40px;margin-top:-20px}.sp-card{padding:20px 18px}.sp-facts dt{flex-basis:74px}}
@media(prefers-reduced-motion:reduce){.sp-prism,.sp-card,.sp-tilt{transition:none}.sp-bar{display:none}}
</style>
<section class="spin" id="upcoming" aria-labelledby="spT">
  <div class="wrap">
    <div class="sp-head">
      <div><span class="eyebrow gold"><?= cth('home.events.eyebrow') ?></span><h2 id="spT"><?= cth('home.events.heading') ?></h2></div>
      <?php if ($n > 1): ?><div class="sp-chips" role="group" aria-label="Choose an event"><?php foreach ($spinData as $i => $x): ?><button type="button" data-go="<?= $i ?>" aria-current="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="<?= h($x['title'] . ', ' . $x['when']) ?>"><b><?= h($x['day']) ?></b><?= h($x['mon']) ?></button><?php endforeach; ?></div><?php endif; ?>
    </div>
    <div class="sp-grid">
      <div class="sp-stage" tabindex="0" aria-roledescription="carousel" aria-label="Upcoming events. Use the arrow keys to turn.">
        <div class="sp-tilt"><div class="sp-prism">
          <?php foreach ($spinData as $i => $x): ?>
          <a class="sp-face<?= $i === 0 ? ' front' : '' ?>" href="<?= h($x['page']) ?>" draggable="false" tabindex="-1" aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
            <img src="<?= h($x['img']) ?>" alt="<?= h($x['title']) ?> flyer" loading="<?= $i < 2 ? 'eager' : 'lazy' ?>" decoding="async">
            <span class="sp-tag"><b><?= h($x['day']) ?></b><small><?= h($x['mon']) ?></small></span>
            <span class="sp-cap"><?= h($x['title']) ?></span>
          </a>
          <?php endforeach; ?>
        </div></div>
        <span class="sp-floor" aria-hidden="true"></span>
        <?php if ($n > 1): ?><button class="sp-nav sp-prev" type="button" aria-label="Previous event">&#8249;</button><button class="sp-nav sp-next" type="button" aria-label="Next event">&#8250;</button><?php endif; ?>
      </div>
      <div class="sp-info" aria-live="polite">
        <article class="sp-card">
          <p class="sp-kick"><span data-k="cat"><?= h($s0['cat']) ?></span><span class="sp-n" data-k="num"><?= $n > 1 ? '1 / ' . $n : 'Next up' ?></span></p>
          <h3 class="sp-title" data-k="title"><?= h($s0['title']) ?></h3>
          <dl class="sp-facts">
            <div><dt>When</dt><dd data-k="when"><?= h($s0['when']) ?></dd></div>
            <div><dt>Where</dt><dd data-k="venue"><?= h($s0['venue']) ?></dd></div>
            <div data-row="from"<?= $s0['from'] === '' ? ' hidden' : '' ?>><dt>Tickets</dt><dd data-k="fromtxt"><?= h($s0['from'] !== '' ? 'From ' . $s0['from'] . ($s0['tables'] ? ' · ' . $s0['tables'] . ' table packages' : '') : '') ?></dd></div>
          </dl>
          <div class="sp-cd" data-cd="<?= h($s0['start']) ?>" aria-label="Countdown"><div><b data-u="d">0</b><small>Days</small></div><div><b data-u="h">0</b><small>Hrs</small></div><div><b data-u="m">0</b><small>Min</small></div><div><b data-u="s">0</b><small>Sec</small></div></div>
          <p class="sp-desc" data-k="desc"><?= h($s0['desc']) ?></p>
          <div class="sp-acts"><a class="btn btn-outline" data-k="page" href="<?= h($s0['page']) ?>">View event</a><a class="btn btn-primary" data-k="reserve" href="<?= h($s0['reserve']) ?>">Reserve now</a></div>
          <?php if ($n > 1): ?><div class="sp-bar" aria-hidden="true"><i></i></div><?php endif; ?>
        </article>
      </div>
    </div>
  </div>
  <script type="application/json" id="spData"><?= json_encode($spinData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?></script>
</section>
<script>
(function () {
  var sec = document.getElementById('upcoming'); if (!sec) return;
  var data = []; try { data = JSON.parse(document.getElementById('spData').textContent); } catch (e) {}
  var n = data.length, stage = sec.querySelector('.sp-stage'), prism = sec.querySelector('.sp-prism'), tilt = sec.querySelector('.sp-tilt');
  var faces = [].slice.call(sec.querySelectorAll('.sp-face')), card = sec.querySelector('.sp-card'), bar = sec.querySelector('.sp-bar i');
  var chips = [].slice.call(sec.querySelectorAll('.sp-chips button'));
  var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches, fine = window.matchMedia('(hover:hover) and (pointer:fine)').matches;
  var step = 360 / Math.max(n, 1), turn = 0, idx = 0, r = 0, timer = null, paused = false, DUR = 5500;

  function layout() {
    var w = prism.getBoundingClientRect().width || 300;
    r = n > 2 ? Math.round((w / 2) / Math.tan(Math.PI / n)) + 8 : (n === 2 ? 4 : 0);
    faces.forEach(function (f, i) { f.style.transform = 'rotateY(' + (i * step) + 'deg) translateZ(' + r + 'px)'; });
    prism.style.transform = 'translateZ(' + (-r) + 'px) rotateY(' + (-turn * step) + 'deg)';
  }
  function set(k, v, attr) { var el = card.querySelector('[data-k="' + k + '"]'); if (el) { if (attr) el.setAttribute('href', v); else el.textContent = v; } }
  function show(i) {
    var x = data[i]; if (!x) return;
    card.classList.add('out');
    setTimeout(function () {
      set('cat', x.cat); set('num', n > 1 ? (i + 1) + ' / ' + n : 'Next up'); set('title', x.title); set('when', x.when); set('venue', x.venue); set('desc', x.desc);
      var fr = card.querySelector('[data-row="from"]'); fr.hidden = !x.from; set('fromtxt', x.from ? 'From ' + x.from + (x.tables ? ' · ' + x.tables + ' table packages' : '') : '');
      set('page', x.page, true); set('reserve', x.reserve, true);
      card.querySelector('.sp-cd').dataset.cd = x.start; cd();
      card.classList.remove('out');
    }, calm ? 0 : 280);
    faces.forEach(function (f, j) { f.classList.toggle('front', j === i); f.setAttribute('aria-hidden', j === i ? 'false' : 'true'); });
    chips.forEach(function (c, j) { c.setAttribute('aria-current', j === i ? 'true' : 'false'); });
  }
  function go(target, dir) {
    if (n < 2) return;
    var t = ((target % n) + n) % n, d = t - idx;
    if (dir) d = dir > 0 ? ((d % n) + n) % n || n : -(((-d % n) + n) % n || n);       // keep spinning the way the user pushed
    else if (Math.abs(d) > n / 2) d -= Math.sign(d) * n;                               // otherwise take the short way round
    turn += d; idx = t;
    prism.style.transform = 'translateZ(' + (-r) + 'px) rotateY(' + (-turn * step) + 'deg)';
    show(idx); restart();
  }
  function restart() {
    clearTimeout(timer); if (bar) { bar.classList.remove('run'); void bar.offsetWidth; }
    if (calm || paused || n < 2) return;
    if (bar) { bar.style.setProperty('--dur', DUR + 'ms'); bar.classList.add('run'); }
    timer = setTimeout(function () { go(idx + 1, 1); }, DUR);
  }
  function cd() {
    var el = card.querySelector('.sp-cd'), ms = Math.max(0, new Date(el.dataset.cd) - Date.now()), s = Math.floor(ms / 1000);
    var v = { d: Math.floor(s / 86400), h: Math.floor(s % 86400 / 3600), m: Math.floor(s % 3600 / 60), s: s % 60 };
    for (var k in v) { var b = el.querySelector('[data-u="' + k + '"]'); if (b) b.textContent = k === 'd' ? v[k] : ('0' + v[k]).slice(-2); }
  }
  setInterval(cd, 1000); cd();

  var pv = sec.querySelector('.sp-prev'), nx = sec.querySelector('.sp-next');
  if (pv) pv.addEventListener('click', function () { go(idx - 1, -1); });
  if (nx) nx.addEventListener('click', function () { go(idx + 1, 1); });
  chips.forEach(function (c) { c.addEventListener('click', function () { go(+c.dataset.go); }); });
  stage.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') { e.preventDefault(); go(idx + 1, 1); } if (e.key === 'ArrowLeft') { e.preventDefault(); go(idx - 1, -1); } });

  // swipe / drag to turn; a tap on the front face opens the event
  var sx = null, moved = false;
  stage.addEventListener('pointerdown', function (e) { if (e.target.closest('.sp-nav')) return; sx = e.clientX; moved = false; });
  window.addEventListener('pointerup', function (e) { if (sx === null) return; var dx = e.clientX - sx; sx = null; if (Math.abs(dx) > 40) { moved = true; go(idx + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1); } });
  faces.forEach(function (f, j) { f.addEventListener('click', function (e) { if (moved || j !== idx) { e.preventDefault(); if (!moved) go(j); } }); });

  // the prism leans toward the cursor and pauses while you look
  if (fine && !calm) {
    stage.addEventListener('pointermove', function (e) { var b = stage.getBoundingClientRect(), x = (e.clientX - b.left) / b.width - .5, y = (e.clientY - b.top) / b.height - .5; tilt.style.transform = 'rotateX(' + (-y * 12) + 'deg) rotateY(' + (x * 14) + 'deg)'; });
    stage.addEventListener('pointerleave', function () { tilt.style.transform = ''; });
  }
  [stage, card].forEach(function (el) {
    el.addEventListener('pointerenter', function () { paused = true; clearTimeout(timer); if (bar) bar.classList.remove('run'); });
    el.addEventListener('pointerleave', function () { paused = false; restart(); });
  });
  document.addEventListener('visibilitychange', function () { if (document.hidden) clearTimeout(timer); else restart(); });

  layout(); window.addEventListener('resize', layout);
  // start spinning only once the section is on screen
  if ('IntersectionObserver' in window) { var seen = false; new IntersectionObserver(function (es) { es.forEach(function (en) { if (en.isIntersecting && !seen) { seen = true; restart(); } else if (!en.isIntersecting) { clearTimeout(timer); if (bar) bar.classList.remove('run'); } else restart(); }); }, { threshold: .35 }).observe(sec); }
  else restart();
})();
</script>
