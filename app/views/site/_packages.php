<?php
/* Packages deck: tier cards (silver / gold / platinum) that tilt and glow toward the cursor, a party-size picker
   that recommends the best-value package as a table, and a booking bar for the chosen card.
   Needs $homePk (packages of $next), $ratesImg and $next from home.php. */
$pkReserve = url('events/' . $next['slug'] . '/reserve');
$pkTier = function (string $n): string {
    $n = strtolower($n);
    foreach (['platinum', 'gold', 'silver'] as $t) if (str_contains($n, $t)) return $t;
    return 'single';
};
$pkData = [];
foreach ($homePk as $i => $p) {
    $ad = max(1, (int)($p['admits'] ?? 0));
    $perks = pk_perk_list($p['perks'] ?? '');
    if ($perks && preg_match('/^(table of \d+ people|single entry)$/i', implode(' ', $perks))) $perks = [];
    $pkData[] = ['i' => $i, 'name' => preg_replace('/\s+Package$/i', '', $p['name']), 'full' => $p['name'], 'price' => (int)$p['price'], 'admits' => $ad,
                 'tier' => $pkTier($p['name']), 'pro' => (bool)preg_match('/\bpro\b/i', $p['name']), 'perks' => $perks,
                 'href' => $pkReserve . '?type=table&package=' . rawurlencode($p['name'])];
}
$maxAd = max(array_column($pkData, 'admits'));
$evDate = new DateTimeImmutable($next['start_at']);
?>
<style>
.deck{position:relative;overflow:hidden;background:#141210;padding:60px 0 70px;color:#fff}
.deck::before{content:"";position:absolute;inset:0;background:radial-gradient(600px 400px at var(--mx,70%) var(--my,30%),rgba(230,182,92,.13),transparent 70%);transition:background .2s;pointer-events:none}
.deck .wrap{position:relative}
.dk-grid{display:grid;grid-template-columns:minmax(0,360px) minmax(0,1fr);gap:44px;align-items:center}
.dk-flyer{position:relative;perspective:1000px;align-self:center}
.dk-flyer a{display:block;border-radius:18px;overflow:hidden;box-shadow:0 30px 70px rgba(0,0,0,.65);transform-style:preserve-3d;transition:transform .2s ease-out}
.dk-flyer img{display:block;width:100%;height:auto}
.dk-flyer .dk-date{display:flex;justify-content:center;gap:8px;margin-top:14px;font-size:.85rem;color:#d8cdbb}
.dk-flyer .dk-date b{color:#f6b319}
.dk-kick{font-size:.74rem;font-weight:800;letter-spacing:.2em;text-transform:uppercase;color:#e6b65c;margin:0 0 6px}
.dk-title{font-size:clamp(2rem,5vw,3.2rem);margin:0 0 8px;line-height:1}
.dk-lead{color:#d8cdbb;margin:0 0 20px;max-width:620px}
.dk-party{display:flex;flex-wrap:wrap;align-items:center;gap:14px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.12);border-radius:16px;padding:12px 16px;margin-bottom:22px}
.dk-party label{font-weight:700}
.dk-step{display:flex;align-items:center;background:#0d0b09;border:1.5px solid rgba(230,182,92,.55);border-radius:99px;overflow:hidden}
.dk-step button{width:42px;height:40px;border:0;background:transparent;color:#f6b319;font-size:1.3rem;font-weight:800;cursor:pointer}
.dk-step button:hover{background:rgba(246,179,25,.12)}
.dk-step output{min-width:46px;text-align:center;font-weight:800;font-size:1.15rem;font-variant-numeric:tabular-nums}
.dk-people{display:flex;gap:3px;flex-wrap:wrap;max-width:260px}
.dk-people i{width:12px;height:16px;border-radius:6px 6px 3px 3px;background:#f6b319;opacity:.95;animation:dkPop .25s both}
@keyframes dkPop{from{transform:scale(0)}}
.dk-hint{flex-basis:100%;margin:0;font-size:.9rem;color:#cfc4b2}
.dk-hint b{color:#ffd34d}
.dk-cards{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;perspective:1200px}
.dk-card{--rx:0deg;--ry:0deg;--gx:50%;--gy:50%;position:relative;border-radius:18px;padding:18px 18px 16px;cursor:pointer;color:#fff;transform:rotateX(var(--rx)) rotateY(var(--ry)) translateZ(0);transform-style:preserve-3d;transition:transform .18s ease-out,box-shadow .25s,opacity .3s,filter .3s;outline:none;animation:dkIn .55s backwards;animation-delay:calc(var(--i)*60ms);isolation:isolate;overflow:hidden;min-height:210px;display:flex;flex-direction:column}
@keyframes dkIn{from{opacity:0;transform:translateY(22px) scale(.97)}}
.dk-card::before{content:"";position:absolute;inset:0;z-index:-2;background:var(--bg)}
.dk-card::after{content:"";position:absolute;inset:0;z-index:-1;background:radial-gradient(240px circle at var(--gx) var(--gy),rgba(255,255,255,.15),transparent 60%);opacity:0;transition:opacity .25s}
.dk-card:hover::after,.dk-card:focus-visible::after,.dk-card.sel::after{opacity:1}
.dk-card .shine{position:absolute;inset:0;z-index:-1;background:linear-gradient(115deg,transparent 35%,rgba(255,255,255,.35) 48%,transparent 60%);transform:translateX(-120%);pointer-events:none}
.dk-card:hover .shine{transition:transform .9s ease;transform:translateX(120%)}
.dk-card[data-tier="single"]{grid-column:1/-1;min-height:0;flex-direction:row;align-items:center;gap:18px;padding:14px 16px;--bg:linear-gradient(145deg,#2c2620,#1b1714);border:1.5px solid rgba(230,182,92,.45)}
.dk-card[data-tier="silver"]{--bg:linear-gradient(145deg,#5e6670,#2b3036 55%,#1d2125);border:1.5px solid #b9c2cc}
.dk-card[data-tier="gold"]{--bg:linear-gradient(145deg,#7a5410,#3f2b08 55%,#241904);border:1.5px solid #f2c14e}
.dk-card[data-tier="platinum"]{--bg:linear-gradient(145deg,#4b5a73,#252c3b 55%,#151a25);border:1.5px solid #cfe0ff}
.dk-card[data-tier="single"] .dk-info{flex:1;min-width:0}.dk-card[data-tier="single"] .dk-name{margin-bottom:0}.dk-card[data-tier="single"] .dk-badges{min-height:0;margin-bottom:4px}.dk-card[data-tier="single"] .dk-badges:empty{display:none}.dk-card[data-tier="single"] .dk-seats{display:none}.dk-card[data-tier="single"] .dk-go{margin-top:0;padding:11px 20px}
.dk-card:hover,.dk-card:focus-visible{box-shadow:0 22px 46px rgba(0,0,0,.55)}
.dk-card.sel{box-shadow:0 0 0 3px #f6b319,0 24px 50px rgba(246,179,25,.25)}
.dk-card.best{box-shadow:0 0 0 2px #ffd34d,0 18px 44px rgba(255,211,77,.22)}
.dk-badges{display:flex;gap:6px;flex-wrap:wrap;min-height:22px;margin-bottom:8px;transform:translateZ(30px)}
.dk-b{font-size:.64rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase;border-radius:99px;padding:3px 8px;background:rgba(0,0,0,.35);color:#fff}
.dk-b.pro{background:rgba(255,255,255,.18)}
.dk-b.best{background:#ffd34d;color:#1a1206;display:none}
.dk-card.best .dk-b.best{display:inline-block}
.dk-tier{font-size:.72rem;font-weight:800;letter-spacing:.22em;text-transform:uppercase;opacity:.8;transform:translateZ(25px)}
.dk-name{font-size:1.3rem;font-weight:800;margin:2px 0 8px;line-height:1.15;transform:translateZ(40px)}
.dk-price{font-size:1.55rem;font-weight:800;letter-spacing:-.01em;transform:translateZ(50px)}
.dk-price{font-size:clamp(1.15rem,1.7vw,1.45rem);white-space:nowrap}
.dk-price small{display:block;font-size:.72rem;font-weight:700;opacity:.8;margin:1px 0 0;letter-spacing:.02em}
.dk-pp{font-size:.82rem;opacity:.85;margin-top:2px}
.dk-seats{display:flex;gap:3px;flex-wrap:wrap;margin:10px 0 12px}
.dk-seats i{width:9px;height:12px;border-radius:5px 5px 2px 2px;background:rgba(255,255,255,.75)}
.dk-perks{margin:0 0 10px;padding:0;list-style:none;font-size:.8rem;opacity:.9}
.dk-card .dk-go{margin-top:auto;display:inline-flex;justify-content:center;align-items:center;gap:6px;background:#d96b27;color:#fff;text-decoration:none;font-weight:800;font-size:.9rem;border-radius:11px;padding:10px 12px;transform:translateZ(35px);transition:background .2s}
.dk-card .dk-go:hover{background:#b9561b;color:#fff}
.dk-bar{position:fixed;left:50%;bottom:16px;z-index:58;transform:translate(-50%,140%);width:min(640px,calc(100% - 24px));display:flex;align-items:center;gap:14px;background:rgba(18,15,12,.94);-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px);border:1.5px solid #f6b319;border-radius:18px;padding:10px 12px 10px 18px;box-shadow:0 18px 50px rgba(0,0,0,.55);visibility:hidden;transition:transform .35s cubic-bezier(.2,.9,.3,1.2),visibility 0s .35s}
.dk-bar.on{transform:translate(-50%,0);visibility:visible;transition:transform .35s cubic-bezier(.2,.9,.3,1.2),visibility 0s}
.dk-bar div{flex:1;min-width:0;line-height:1.25}
.dk-bar b{display:block;font-size:1rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.dk-bar small{color:#cfc4b2}
.dk-bar a{background:#d96b27;color:#fff;text-decoration:none;font-weight:800;border-radius:12px;padding:12px 18px;white-space:nowrap}
.dk-bar a:hover{background:#b9561b;color:#fff}
.dk-bar button{border:0;background:none;color:#bdb2a0;font-size:1.4rem;cursor:pointer;padding:4px 6px}
body:has(.dk-bar.on) .wa-fab{bottom:96px}
@media(max-width:1100px){.dk-cards{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:900px){.dk-grid{grid-template-columns:1fr}.dk-flyer{max-width:300px;margin:0 auto}.dk-cards{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:700px){.dk-cards{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:520px){.deck{padding:40px 0 56px}.dk-price small{display:block;margin:2px 0 0}.dk-cards{gap:10px}.dk-card[data-tier="single"]{flex-wrap:wrap;gap:10px}.dk-card[data-tier="single"] .dk-go{flex-basis:100%}.dk-card{padding:13px 12px;min-height:178px;border-radius:14px}.dk-name{font-size:1.05rem}.dk-price{font-size:1.15rem}.dk-perks{display:none}.dk-card .dk-go{font-size:.82rem;padding:9px 6px}.dk-party{padding:10px 12px}}
@media(prefers-reduced-motion:reduce){.dk-card,.dk-people i{animation:none}.dk-card,.dk-flyer a{transition:none}.dk-card:hover .shine{transition:none}}
</style>
<section class="deck" id="packages" aria-labelledby="dkT">
  <div class="wrap dk-grid">
    <div class="dk-flyer">
      <a href="<?= h($ratesImg) ?>" data-lightbox aria-label="Enlarge the flyer"><img src="<?= h($ratesImg) ?>" alt="<?= h($next['title']) ?>: packages and rates" loading="lazy" decoding="async"></a>
      <p class="dk-date"><span><b><?= $evDate->format('D j M') ?></b> · <?= $evDate->format('g:i A') ?></span></p>
    </div>
    <div>
      <p class="dk-kick"><?= cth('home.packages.eyebrow') ?></p>
      <h2 class="dk-title" id="dkT"><?= cth('home.packages.heading') ?></h2>
      <p class="dk-lead"><?= cth('home.packages.intro') ?></p>
      <div class="dk-party">
        <label id="dkPl">How many are you?</label>
        <div class="dk-step" role="group" aria-labelledby="dkPl"><button type="button" data-d="-1" aria-label="Fewer people">−</button><output id="dkN" aria-live="polite">1</output><button type="button" data-d="1" aria-label="More people">+</button></div>
        <div class="dk-people" aria-hidden="true"></div>
        <p class="dk-hint" id="dkHint" aria-live="polite"></p>
      </div>
      <ul class="dk-cards" data-max="<?= (int)$maxAd ?>">
      <?php foreach ($pkData as $k): $pp = (int)round($k['price'] / $k['admits']); ?>
        <li class="dk-card" tabindex="0" style="--i:<?= (int)$k['i'] ?>" data-tier="<?= h($k['tier']) ?>" data-name="<?= h($k['full']) ?>" data-price="<?= (int)$k['price'] ?>" data-admits="<?= (int)$k['admits'] ?>" data-href="<?= h($k['href']) ?>" aria-label="<?= h($k['full'] . ', ' . money($k['price']) . ($k['admits'] > 1 ? ', table of ' . $k['admits'] . ' people' : ', single entry')) ?>">
          <span class="shine" aria-hidden="true"></span>
          <div class="dk-info"><div class="dk-badges"><?php if ($k['pro']): ?><span class="dk-b pro">Pro</span><?php endif; ?><span class="dk-b best">Best for you</span></div>
          <div class="dk-tier"><?= $k['tier'] === 'single' ? 'Entry · no table' : h(ucfirst($k['tier'])) ?></div>
          <div class="dk-name"><?= h($k['name']) ?></div></div>
          <div class="dk-pricebox"><div class="dk-price"><?= h(money($k['price'])) ?><small><?= $k['admits'] > 1 ? '/ table' : 'single entry' ?></small></div>
          <?php if ($k['admits'] > 1): ?><div class="dk-pp">Table of <?= (int)$k['admits'] ?> people</div><?php endif; ?>
          <div class="dk-seats" aria-hidden="true"><?= str_repeat('<i></i>', min(12, $k['admits'])) ?></div></div>
          <?php if ($k['perks']): ?><ul class="dk-perks"><?php foreach (array_slice($k['perks'], 0, 3) as $pk): ?><li>✓ <?= h($pk) ?></li><?php endforeach; ?></ul><?php endif; ?>
          <a class="dk-go" href="<?= h($k['href']) ?>"><?= cth('home.packages.button') ?> <span aria-hidden="true">→</span></a>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="dk-bar" id="dkBar" role="region" aria-label="Your choice" aria-hidden="true">
    <div><b id="dkBarName"></b><small id="dkBarInfo"></small></div>
    <a id="dkBarGo" href="<?= h($pkReserve) ?>" tabindex="-1">Book now</a>
    <button type="button" id="dkBarX" aria-label="Close" tabindex="-1">&times;</button>
  </div>
</section>
<script>
(function () {
  var sec = document.getElementById('packages'); if (!sec) return;
  var cards = [].slice.call(sec.querySelectorAll('.dk-card'));
  var fine = window.matchMedia('(hover:hover) and (pointer:fine)').matches, calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var money = function (n) { return 'UGX ' + Math.round(n).toLocaleString('en-US'); };
  var max = +sec.querySelector('.dk-cards').dataset.max || 10, n = 1;
  var out = document.getElementById('dkN'), hint = document.getElementById('dkHint'), ppl = sec.querySelector('.dk-people');
  var bar = document.getElementById('dkBar'), barGo = document.getElementById('dkBarGo');

  // section spotlight follows the cursor
  if (fine && !calm) sec.addEventListener('pointermove', function (e) { var r = sec.getBoundingClientRect(); sec.style.setProperty('--mx', (e.clientX - r.left) + 'px'); sec.style.setProperty('--my', (e.clientY - r.top) + 'px'); });

  // cards tilt and glow toward the cursor
  cards.forEach(function (c) {
    if (fine && !calm) {
      c.addEventListener('pointermove', function (e) {
        var r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
        c.style.setProperty('--ry', ((x - .5) * 14) + 'deg'); c.style.setProperty('--rx', ((.5 - y) * 12) + 'deg');
        c.style.setProperty('--gx', (x * 100) + '%'); c.style.setProperty('--gy', (y * 100) + '%');
      });
      c.addEventListener('pointerleave', function () { c.style.setProperty('--rx', '0deg'); c.style.setProperty('--ry', '0deg'); });
    }
    c.addEventListener('click', function (e) { if (e.target.closest('.dk-go')) return; choose(c); });
    c.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choose(c); } });
  });

  function choose(c) {
    cards.forEach(function (o) { o.classList.toggle('sel', o === c); });
    var ad = +c.dataset.admits, pr = +c.dataset.price, tables = Math.max(1, Math.ceil(n / ad));
    document.getElementById('dkBarName').textContent = c.dataset.name + (tables > 1 ? ' × ' + tables : '');
    document.getElementById('dkBarInfo').textContent = (ad > 1 ? (tables > 1 ? tables + ' tables of ' + ad : 'Table of ' + ad + ' people') : (tables > 1 ? tables + ' single entries' : 'Single entry')) + ' · ' + money(pr * tables);
    barGo.href = c.dataset.href; bar.classList.add('on'); bar.setAttribute('aria-hidden', 'false'); barGo.tabIndex = 0; document.getElementById('dkBarX').tabIndex = 0;
  }
  document.getElementById('dkBarX').addEventListener('click', function () { bar.classList.remove('on'); bar.setAttribute('aria-hidden', 'true'); barGo.tabIndex = -1; this.tabIndex = -1; cards.forEach(function (o) { o.classList.remove('sel'); }); });

  // party size: cheapest way to seat everyone (one package, as many tables as needed)
  function plan() {
    out.textContent = n;
    ppl.innerHTML = new Array(Math.min(n, 20) + 1).join('<i></i>');
    var tables = cards.filter(function (c) { return +c.dataset.admits > 1; }), single = cards.filter(function (c) { return +c.dataset.admits === 1; })[0];
    var fits = tables.filter(function (c) { return +c.dataset.admits >= n; }), best = null, t = 1;
    // one table that seats everyone: the cheapest (the smaller table on a tie); a bigger group: the fewest-cost mix of one package
    fits.forEach(function (c) { if (!best || +c.dataset.price < +best.dataset.price || (+c.dataset.price === +best.dataset.price && +c.dataset.admits < +best.dataset.admits)) best = c; });
    if (!best) tables.forEach(function (c) { var k = Math.ceil(n / +c.dataset.admits), cost = k * +c.dataset.price; if (!best || cost < t * +best.dataset.price) { best = c; t = k; } });
    cards.forEach(function (c) { c.classList.toggle('best', n > 1 && c === best); });
    if (n === 1 || !best) { cards.forEach(function (c) { c.classList.toggle('best', n === 1 && c === single); }); hint.innerHTML = 'Coming alone? <b>Singles</b> is your ticket. Coming with friends? Add people to find your table.'; return; }
    var cost = t * +best.dataset.price;
    hint.innerHTML = 'Best table for ' + n + ': <b>' + best.dataset.name.replace(/ Package$/, '') + (t > 1 ? ' × ' + t : '') + '</b> · ' + money(cost)
      + (single ? '<br><small>No table needed? ' + n + ' Singles tickets cost ' + money(n * +single.dataset.price) + '.</small>' : '');
    if (sec.querySelector('.dk-card.sel')) choose(sec.querySelector('.dk-card.sel'));
  }
  sec.querySelectorAll('.dk-step button').forEach(function (b) { b.addEventListener('click', function () { n = Math.min(max + 5, Math.max(1, n + +b.dataset.d)); plan(); }); });
  plan();

  // flyer tilt
  var fl = sec.querySelector('.dk-flyer a');
  if (fl && fine && !calm) {
    fl.addEventListener('pointermove', function (e) { var r = fl.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5; fl.style.transform = 'rotateY(' + (x * 10) + 'deg) rotateX(' + (-y * 10) + 'deg) scale(1.02)'; });
    fl.addEventListener('pointerleave', function () { fl.style.transform = ''; });
  }
  // hide the booking bar once the section is out of view
  if ('IntersectionObserver' in window) new IntersectionObserver(function (es) { es.forEach(function (en) { if (!en.isIntersecting && bar.classList.contains('on')) bar.style.transform = 'translate(-50%,140%)'; else bar.style.transform = ''; }); }).observe(sec);
})();
</script>
