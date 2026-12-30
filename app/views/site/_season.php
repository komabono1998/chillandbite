<?php
/* Season 2027: an interactive programme of the upcoming events. Ticket-style cards with live countdowns,
   a month filter, multi-day events (e.g. "Festival by the River: Day 1..3") grouped as one pass with day chips,
   and a tap-to-open panel with venue, price from, dress code, reserve, calendar and WhatsApp. */
$seasonImg = asset('img/flyer-gulu-2027-schedule.jpg');
$seasonEvents = array_slice(upcoming_events(12), 0, 10);
$groups = [];
foreach ($seasonEvents as $se) {
    $key = trim(preg_replace('/:\s*Day\s*\d+\s*$/i', '', $se['title']));
    $last = $groups ? array_key_last($groups) : null;
    if ($last !== null && $groups[$last]['key'] === $key && count($groups[$last]['days']) < 7) { $groups[$last]['days'][] = $se; continue; }
    $groups[] = ['key' => $key, 'days' => [$se]];
}
$tba = fn($v) => ($v === '' || stripos($v, 'announced') !== false);
$dayData = function (array $e) use ($tba): array {
    $pk = event_packages((int)$e['id']);
    $from = $pk ? min(array_map(fn($p) => (int)$p['price'], $pk)) : 0;
    $dress = preg_match('/Dress code: ([^.]+)/i', (string)$e['short_desc'], $m) ? ucfirst(trim($m[1])) : '';
    $venue = $tba((string)$e['venue']) ? 'Venue to be announced' : $e['venue'] . ', ' . $e['location'];
    $d = new DateTimeImmutable($e['start_at']);
    $wa = 'https://wa.me/?text=' . rawurlencode($e['title'] . ' - ' . $d->format('l j F Y, g:i A') . ($tba((string)$e['venue']) ? '' : ' at ' . $e['venue']) . '. Book: ' . abs_url('events/' . $e['slug']));
    return ['slug' => $e['slug'], 'date' => $d, 'start' => $d->format('c'), 'venue' => $venue, 'tba' => $tba((string)$e['venue']),
            'from' => $from, 'dress' => $dress, 'reserve' => url('events/' . $e['slug'] . '/reserve'), 'page' => url('events/' . $e['slug']),
            'gcal' => gcal_link($e), 'wa' => $wa, 'poster' => (string)($e['poster'] ?? '')];
};
$months = [];
foreach ($groups as $g) { $m = (new DateTimeImmutable($g['days'][0]['start_at']))->format('Y-m'); $months[$m] = (new DateTimeImmutable($m . '-01'))->format('M'); }
if (!$groups) return;
?>
<style>
.season{position:relative;overflow:hidden;padding:56px 0 60px;color:#fff;background:#120d07}
.season::before{content:"";position:absolute;inset:-20%;background:radial-gradient(40% 35% at 15% 20%,rgba(246,179,25,.22),transparent 70%),radial-gradient(35% 40% at 85% 75%,rgba(200,22,29,.20),transparent 70%);animation:ssGlow 14s ease-in-out infinite alternate;pointer-events:none}
@keyframes ssGlow{to{transform:translate3d(3%,-2%,0) scale(1.05)}}
.season .wrap{position:relative}
.ss-head{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:22px}
.ss-kick{display:inline-flex;align-items:center;gap:8px;font-size:.74rem;font-weight:800;letter-spacing:.2em;text-transform:uppercase;color:#f6b319;margin:0 0 8px}
.ss-kick i{width:8px;height:8px;border-radius:50%;background:#f6b319;box-shadow:0 0 0 0 rgba(246,179,25,.7);animation:ssPulse 1.8s infinite}
@keyframes ssPulse{70%{box-shadow:0 0 0 10px rgba(246,179,25,0)}100%{box-shadow:0 0 0 0 rgba(246,179,25,0)}}
.ss-title{font-size:clamp(2rem,6vw,3.6rem);line-height:.95;margin:0;text-transform:uppercase;letter-spacing:-.02em}
.ss-title span{display:block;background:linear-gradient(90deg,#ffd34d,#f6b319 40%,#ff7a3d);-webkit-background-clip:text;background-clip:text;color:transparent}
.ss-tabs{display:flex;gap:6px;flex-wrap:wrap;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:99px;padding:5px}
.ss-tabs button{border:0;background:transparent;color:#e9dfcf;font:inherit;font-weight:700;font-size:.85rem;padding:7px 15px;border-radius:99px;cursor:pointer;transition:background .2s,color .2s}
.ss-tabs button[aria-pressed="true"]{background:#f6b319;color:#1a1206}
.ss-grid{display:grid;grid-template-columns:minmax(0,360px) minmax(0,1fr);gap:40px;align-items:center}
.ss-flyer{position:relative;perspective:900px;display:flex;flex-direction:column;align-items:center;justify-content:center;align-self:stretch}
.ss-flyer a{width:100%}
.ss-flyer a{display:block;border-radius:16px;overflow:hidden;box-shadow:0 26px 60px rgba(0,0,0,.6);border:2px solid rgba(246,179,25,.5);transform-style:preserve-3d;transition:transform .15s ease-out}
.ss-flyer img{display:block;width:100%;height:auto}
.ss-flyer small{display:block;text-align:center;color:#bdb2a0;font-size:.78rem;margin-top:10px}
.ss-list{list-style:none;margin:0;padding:0;display:grid;gap:14px}
.ss-card{position:relative;background:linear-gradient(135deg,#1f1810,#140f09);border:1.5px solid rgba(246,179,25,.35);border-radius:16px;transition:border-color .2s,transform .2s,box-shadow .2s;animation:ssIn .5s both;animation-delay:calc(var(--i)*70ms)}
@keyframes ssIn{from{opacity:0;transform:translateY(14px)}}
.ss-card:hover{border-color:#f6b319;box-shadow:0 14px 34px rgba(0,0,0,.45)}
.ss-card.is-next{border-color:#f6b319;box-shadow:0 0 0 1px #f6b319,0 18px 40px rgba(246,179,25,.18)}
.ss-card[hidden]{display:none}
.ss-top{display:flex;align-items:stretch;width:100%;border:0;background:none;color:inherit;font:inherit;text-align:left;cursor:pointer;padding:0}
.ss-date{position:relative;flex:0 0 92px;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:14px 6px;background:linear-gradient(180deg,#d21a22,#9e0f15);border-radius:14px 0 0 14px;line-height:1}
.ss-date::after{content:"";position:absolute;right:-1px;top:8px;bottom:8px;border-right:2px dashed rgba(18,13,7,.85)}
.ss-date b{font-size:2.1rem;font-weight:800}
.ss-date b.multi{font-size:1.45rem;white-space:nowrap}
.ss-date small{font-size:.75rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;margin-top:4px}
.ss-date em{font-style:normal;font-size:.68rem;opacity:.85;margin-top:5px;text-transform:uppercase;letter-spacing:.08em}
.ss-main{flex:1;min-width:0;padding:13px 16px;display:flex;flex-direction:column;justify-content:center;gap:5px}
.ss-chips{display:flex;flex-wrap:wrap;gap:6px}
.ss-chip{font-size:.68rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;border-radius:99px;padding:3px 9px;background:rgba(255,255,255,.09);color:#e9dfcf}
.ss-chip.next{background:#f6b319;color:#1a1206}
.ss-chip.fest{background:rgba(80,180,255,.16);color:#9fd6ff}
.ss-name{font-size:1.05rem;font-weight:800;line-height:1.25;margin:0}
.ss-meta{font-size:.84rem;color:#cfc4b2}
.ss-cd{font-variant-numeric:tabular-nums;color:#ffd34d;font-weight:700}
.ss-arrow{flex:0 0 44px;display:grid;place-items:center;color:#f6b319;font-size:1.3rem;transition:transform .25s}
.ss-card.open .ss-arrow{transform:rotate(90deg)}
.ss-more{display:grid;grid-template-rows:0fr;transition:grid-template-rows .3s ease}
.ss-card.open .ss-more{grid-template-rows:1fr}
.ss-more>div{overflow:hidden}
.ss-body{padding:2px 16px 16px 108px;display:grid;gap:12px}
.ss-days{display:flex;gap:8px;flex-wrap:wrap}
.ss-days button{border:1.5px solid rgba(246,179,25,.5);background:transparent;color:#fff;font:inherit;font-size:.85rem;font-weight:700;border-radius:10px;padding:6px 12px;cursor:pointer}
.ss-days button[aria-pressed="true"]{background:#f6b319;border-color:#f6b319;color:#1a1206}
.ss-facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}
.ss-facts div{background:rgba(255,255,255,.05);border-radius:10px;padding:8px 11px}
.ss-facts dt{font-size:.68rem;letter-spacing:.12em;text-transform:uppercase;color:#bdb2a0;margin:0}
.ss-facts dd{margin:2px 0 0;font-weight:700;font-size:.92rem}
.ss-acts{display:flex;flex-wrap:wrap;gap:8px}
.ss-acts a{display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:9px 14px;font-weight:700;font-size:.88rem;text-decoration:none}
.ss-acts .go{background:#d96b27;color:#fff}.ss-acts .go:hover{background:#b9561b;color:#fff}
.ss-acts .ghost{border:1.5px solid rgba(255,255,255,.25);color:#fff}.ss-acts .ghost:hover{border-color:#f6b319;color:#f6b319}
.ss-foot{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px}
@media(max-width:860px){.ss-grid{grid-template-columns:1fr}.ss-flyer{max-width:300px;margin:0 auto;align-self:auto}}
@media(max-width:520px){.season{padding:38px 0 44px}.ss-date{flex-basis:74px}.ss-date b{font-size:1.7rem}.ss-date b.multi{font-size:1.15rem}.ss-body{padding:2px 14px 14px}.ss-arrow{flex-basis:34px}.ss-tabs{width:100%;justify-content:space-between}.ss-tabs button{padding:7px 11px}}
@media(prefers-reduced-motion:reduce){.season::before,.ss-card,.ss-kick i{animation:none}.ss-more,.ss-flyer a{transition:none}}
</style>
<section class="season" id="programme" aria-labelledby="ssT">
  <div class="wrap">
    <div class="ss-head">
      <div><p class="ss-kick"><i aria-hidden="true"></i> Update · Season <?= h((new DateTimeImmutable($groups[0]['days'][0]['start_at']))->format('Y')) ?></p>
        <h2 class="ss-title" id="ssT">Gulu City <span>Upcoming events</span></h2></div>
      <div class="ss-tabs" role="group" aria-label="Filter by month">
        <button type="button" data-m="all" aria-pressed="true">All</button>
        <?php foreach ($months as $m => $lbl): ?><button type="button" data-m="<?= h($m) ?>" aria-pressed="false"><?= h($lbl) ?></button><?php endforeach; ?>
      </div>
    </div>
    <div class="ss-grid">
      <div class="ss-flyer"><a href="<?= h($seasonImg) ?>" data-lightbox aria-label="Enlarge the upcoming events flyer"><img src="<?= h($seasonImg) ?>" alt="Chill and Bite MEATINGS Gulu City upcoming events flyer" width="904" height="1280" loading="lazy" decoding="async"></a><small>Tap the flyer to enlarge</small></div>
      <div>
        <ul class="ss-list">
        <?php foreach ($groups as $gi => $g): $days = array_map($dayData, $g['days']); $d0 = $days[0]; $multi = count($days) > 1; $dl = end($days)['date']; reset($days); ?>
          <li class="ss-card<?= $gi === 0 ? ' is-next open' : '' ?>" style="--i:<?= $gi ?>" data-month="<?= $d0['date']->format('Y-m') ?>" data-days='<?= h(json_encode(array_map(fn($x) => ['start' => $x['start'], 'venue' => $x['venue'], 'from' => $x['from'] ? money($x['from']) : 'Free', 'dress' => $x['dress'], 'reserve' => $x['reserve'], 'page' => $x['page'], 'gcal' => $x['gcal'], 'wa' => $x['wa'], 'label' => $x['date']->format('l j M')], $days))) ?>'>
            <button class="ss-top" type="button" aria-expanded="<?= $gi === 0 ? 'true' : 'false' ?>" aria-controls="ssm<?= $gi ?>">
              <span class="ss-date"><b<?= $multi ? ' class="multi"' : '' ?>><?= $d0['date']->format('d') ?><?= $multi ? '–' . $dl->format('d') : '' ?></b><small><?= $d0['date']->format('M') ?></small><em><?= $multi ? count($days) . ' days' : $d0['date']->format('D') ?></em></span>
              <span class="ss-main">
                <span class="ss-chips"><?php if ($gi === 0): ?><span class="ss-chip next">Next up</span><?php endif; ?><?php if ($multi): ?><span class="ss-chip fest"><?= count($days) ?>-day pass</span><?php endif; ?><?php if ($d0['tba']): ?><span class="ss-chip">Venue TBA</span><?php endif; ?></span>
                <span class="ss-name"><?= h($g['key']) ?></span>
                <span class="ss-meta"><?= $d0['date']->format('g:i A') ?> · <?= h($d0['tba'] ? 'Gulu City' : $d0['venue']) ?> · <span class="ss-cd" data-cd="<?= h($d0['start']) ?>"></span></span>
              </span>
              <span class="ss-arrow" aria-hidden="true">&#10095;</span>
            </button>
            <div class="ss-more" id="ssm<?= $gi ?>"><div><div class="ss-body">
              <?php if ($multi): ?><div class="ss-days" role="group" aria-label="Choose a day"><?php foreach ($days as $di => $x): ?><button type="button" data-day="<?= $di ?>" aria-pressed="<?= $di === 0 ? 'true' : 'false' ?>"><?= h($x['date']->format('D j')) ?></button><?php endforeach; ?></div><?php endif; ?>
              <dl class="ss-facts">
                <div><dt>When</dt><dd data-f="label"><?= h($d0['date']->format('l j M')) ?> · <?= $d0['date']->format('g:i A') ?></dd></div>
                <div><dt>Where</dt><dd data-f="venue"><?= h($d0['venue']) ?></dd></div>
                <div><dt>Tickets from</dt><dd data-f="from"><?= $d0['from'] ? h(money($d0['from'])) : 'Free' ?></dd></div>
                <?php if ($d0['dress'] !== ''): ?><div><dt>Dress code</dt><dd data-f="dress"><?= h($d0['dress']) ?></dd></div><?php endif; ?>
              </dl>
              <div class="ss-acts">
                <a class="go" data-f="reserve" href="<?= h($d0['reserve']) ?>">Reserve now</a>
                <a class="ghost" data-f="page" href="<?= h($d0['page']) ?>">Details</a>
                <a class="ghost" data-f="gcal" href="<?= h($d0['gcal']) ?>" target="_blank" rel="noopener">＋ Calendar</a>
                <a class="ghost" data-f="wa" href="<?= h($d0['wa']) ?>" target="_blank" rel="noopener">Share</a>
              </div>
            </div></div></div>
          </li>
        <?php endforeach; ?>
        </ul>
        <div class="ss-foot"><a class="btn btn-primary" href="<?= url('events') ?>?view=calendar&amp;month=<?= h(array_key_first($months)) ?>">Full calendar</a><a class="btn btn-outline" href="tel:0768202585">Bookings: 0768202585</a></div>
      </div>
    </div>
  </div>
</section>
<script>
(function () {
  var root = document.getElementById('programme'); if (!root) return;
  var cards = [].slice.call(root.querySelectorAll('.ss-card'));
  function fmt(ms) {
    if (ms <= 0) return 'Happening now';
    var m = Math.floor(ms / 60000), d = Math.floor(m / 1440), h = Math.floor(m % 1440 / 60), mi = m % 60;
    if (d >= 14) return 'in ' + d + ' days';
    if (d >= 1) return 'starts in ' + d + 'd ' + h + 'h';
    return 'starts in ' + h + 'h ' + ('0' + mi).slice(-2) + 'm';
  }
  function tick() { root.querySelectorAll('[data-cd]').forEach(function (el) { el.textContent = fmt(new Date(el.dataset.cd) - Date.now()); }); }
  tick(); setInterval(tick, 30000);
  cards.forEach(function (c) {
    var btn = c.querySelector('.ss-top');
    btn.addEventListener('click', function () { var on = !c.classList.contains('open'); c.classList.toggle('open', on); btn.setAttribute('aria-expanded', on ? 'true' : 'false'); });
    var days = []; try { days = JSON.parse(c.dataset.days || '[]'); } catch (e) {}
    c.querySelectorAll('.ss-days button').forEach(function (b) {
      b.addEventListener('click', function () {
        var x = days[+b.dataset.day]; if (!x) return;
        c.querySelectorAll('.ss-days button').forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
        var t = new Date(x.start), time = t.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
        var set = function (f, v, attr) { var el = c.querySelector('[data-f="' + f + '"]'); if (el) { if (attr) el.setAttribute('href', v); else el.textContent = v; } };
        set('label', x.label + ' · ' + time); set('venue', x.venue); set('from', x.from); if (x.dress) set('dress', x.dress);
        ['reserve', 'page', 'gcal', 'wa'].forEach(function (f) { set(f, x[f], true); });
        var cd = c.querySelector('[data-cd]'); if (cd) { cd.dataset.cd = x.start; tick(); }
      });
    });
  });
  root.querySelectorAll('.ss-tabs button').forEach(function (b) {
    b.addEventListener('click', function () {
      root.querySelectorAll('.ss-tabs button').forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
      cards.forEach(function (c) { c.hidden = !(b.dataset.m === 'all' || c.dataset.month === b.dataset.m); });
    });
  });
  var fl = root.querySelector('.ss-flyer a');
  if (fl && window.matchMedia('(hover:hover) and (prefers-reduced-motion:no-preference)').matches) {
    fl.addEventListener('mousemove', function (e) { var r = fl.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5; fl.style.transform = 'rotateY(' + (x * 10) + 'deg) rotateX(' + (-y * 10) + 'deg) scale(1.02)'; });
    fl.addEventListener('mouseleave', function () { fl.style.transform = ''; });
  }
})();
</script>
