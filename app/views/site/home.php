<?php $reserve = $next ? url('events/' . $next['slug'] . '/reserve') : url('events'); ?>
<?php $isDec20 = $next_date->format('Y-m-d') === '2026-12-20'; ?>
<?php $flyer = !empty($next['poster']) ? $next['poster'] : ($next_date->format('Y-m-d') === '2026-12-20' ? 'img/flyer-dec-20-2026-lira-tickets.jpg' : ($next_date->format('Y-m-d') === '2026-12-06' ? 'img/flyer-dec-6-2026.jpg' : '')); ?>
<?php if ($flyer === 'img/flyer-gulu-2027-schedule.jpg') $flyer = ''; /* already shown in the programme update above */ ?>
<?php /* Important announcement: Chill & Bite MEATINGS no longer operates from Revelation Cottages (December 2026) */ $annImg = asset('img/announcement-revelation-cottages.jpg'); ?>
<style>
.ann{background:linear-gradient(180deg,#fff8ec,#fbeedd);border-top:4px solid #7a1424;border-bottom:4px solid #e0a83a;padding:40px 0}
.ann-in{display:flex;flex-wrap:wrap;gap:30px;align-items:center;justify-content:center}
.ann-pic{flex:0 1 380px;display:block;border-radius:12px;overflow:hidden;box-shadow:0 14px 36px rgba(60,20,10,.22);border:1px solid #ead7b8}
.ann-pic img{display:block;width:100%;height:auto}
.ann-txt{flex:1 1 320px;max-width:560px;color:#2b1d14}
.ann-kick{display:inline-flex;align-items:center;gap:8px;background:#7a1424;color:#fff;border-radius:99px;padding:6px 14px;font-weight:800;font-size:.78rem;letter-spacing:.14em;text-transform:uppercase;margin:0 0 12px}
.ann h2{color:#7a1424;font-size:clamp(1.6rem,4.6vw,2.4rem);line-height:1.15;margin:0 0 12px}
.ann p{margin:0 0 12px;color:#3d2c20}
.ann-key{background:#fff;border:2px solid #e0a83a;border-radius:12px;padding:12px 16px;font-weight:700;color:#7a1424}
.ann-sign{font-weight:700;color:#7a1424!important}
@media(max-width:600px){.ann{padding:28px 0}.ann-in{gap:20px}}
</style>
<section class="ann" id="announcement" aria-labelledby="annT">
  <div class="wrap ann-in">
    <a class="ann-pic" href="<?= h($annImg) ?>" data-lightbox aria-label="Enlarge the announcement"><img src="<?= h($annImg) ?>" alt="A note of appreciation and update from Chill and Bite MEATINGS to the management of Revelation Cottages" width="1170" height="1280" decoding="async"></a>
    <div class="ann-txt">
      <p class="ann-kick"><span aria-hidden="true">📢</span> Important announcement</p>
      <h2 id="annT">A note of appreciation &amp; update</h2>
      <p>On behalf of the entire Chill and Bite MEATINGS team, we sincerely thank the management of Revelation Cottages for providing us with a space to operate, and for the valuable business opportunities extended to us over the past year of service.</p>
      <p class="ann-key">Chill and Bite MEATINGS will no longer be operating from Revelation Cottages moving forward.</p>
      <p>We remain grateful for the partnership and the milestones achieved together, and wish Revelation Cottages continued growth, prosperity and success. <b>Our new venue will be announced soon</b>: follow our Events page and WhatsApp group for updates.</p>
      <p class="ann-sign">Management, Chill and Bite MEATINGS</p>
    </div>
  </div>
</section>

<?php /* 2027 programme update: the "Upcoming events" flyer beside the live list of dates (each links to its event page) */
$progImg = asset('img/flyer-gulu-2027-schedule.jpg'); $progEvents = array_slice(upcoming_events(12), 0, 8); ?>
<style>
.prog{background:radial-gradient(ellipse at 30% 0,#3a2a0c,#140f08 70%);color:#fff;padding:44px 0;border-bottom:3px solid #f6b319}
.prog-in{display:flex;flex-wrap:wrap;gap:32px;align-items:center;justify-content:center}
.prog-pic{flex:0 1 360px;display:block;border-radius:14px;overflow:hidden;box-shadow:0 18px 44px rgba(0,0,0,.55);border:2px solid rgba(246,179,25,.55)}
.prog-pic img{display:block;width:100%;height:auto}
.prog-txt{flex:1 1 330px;max-width:560px}
.prog-kick{display:inline-block;background:#f6b319;color:#1a1206;border-radius:99px;padding:5px 13px;font-weight:800;font-size:.76rem;letter-spacing:.14em;text-transform:uppercase;margin:0 0 10px}
.prog h2{color:#fff;font-size:clamp(1.6rem,4.6vw,2.4rem);line-height:1.12;margin:0 0 6px}
.prog h2 span{color:#f6b319}
.prog-sub{color:#e6dccb;margin:0 0 16px}
.prog-list{list-style:none;margin:0 0 18px;padding:0;display:grid;gap:9px}
.prog-list a{display:flex;align-items:center;gap:14px;background:#0d0a06;border:1.5px solid rgba(246,179,25,.6);border-radius:12px;padding:8px 12px 8px 8px;color:#fff;text-decoration:none;transition:transform .15s,border-color .15s}
.prog-list a:hover,.prog-list a:focus-visible{transform:translateX(3px);border-color:#f6b319}
.prog-d{flex:0 0 58px;text-align:center;background:#c8161d;border-radius:9px;padding:5px 0;line-height:1}
.prog-d b{display:block;font-size:1.45rem;font-weight:800}
.prog-d small{display:block;font-size:.72rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;margin-top:3px}
.prog-t{min-width:0}
.prog-t b{display:block;font-size:.98rem;line-height:1.25}
.prog-t small{color:#cfc4b2;font-size:.82rem}
@media(max-width:600px){.prog{padding:30px 0}.prog-in{gap:22px}.prog-d{flex-basis:52px}.prog-d b{font-size:1.25rem}}
</style>
<section class="prog" id="programme" aria-labelledby="progT">
  <div class="wrap prog-in">
    <a class="prog-pic" href="<?= h($progImg) ?>" data-lightbox aria-label="Enlarge the 2027 upcoming events flyer"><img src="<?= h($progImg) ?>" alt="Chill and Bite MEATINGS Gulu City upcoming events: 3 January, 7 February, Festival by the River 5 to 7 March, and 4 April. Bookings 0768202585." width="904" height="1280" decoding="async"></a>
    <div class="prog-txt">
      <p class="prog-kick">Update · 2027 programme</p>
      <h2 id="progT">Gulu City: <span>upcoming events</span></h2>
      <p class="prog-sub">Mark your calendar. Venues will be announced soon. Tap a date for details and to reserve.</p>
      <?php if ($progEvents): ?><ul class="prog-list"><?php foreach ($progEvents as $pe): $pd = new DateTimeImmutable($pe['start_at']); ?>
        <li><a href="<?= url('events/' . h($pe['slug'])) ?>"><span class="prog-d"><b><?= $pd->format('d') ?></b><small><?= $pd->format('M') ?></small></span><span class="prog-t"><b><?= h($pe['title']) ?></b><small><?= $pd->format('l') ?> · <?= $pd->format('g:i A') ?> · <?= h($pe['venue'] === 'To be announced' ? 'Venue to be announced' : $pe['venue']) ?></small></span></a></li>
      <?php endforeach; ?></ul><?php endif; ?>
      <div class="btn-row">
        <a class="btn btn-primary" href="<?= url('events') ?>?view=calendar&amp;month=2027-01">See the calendar</a>
        <a class="btn btn-outline" href="tel:0768202585">Bookings: 0768202585</a>
      </div>
    </div>
  </div>
</section>

<section class="hero">
  <div class="hero-slides" aria-hidden="true"><?php $slides = !empty($hero_photos) ? array_map('upload_url', $hero_photos) : array_map('photo', [44, 3, 6, 41, 18]); foreach ($slides as $i => $src): ?><div style="background-image:url('<?= h($src) ?>');animation-delay:<?= $i * 6 - 2 ?>s"></div><?php endforeach; ?></div>
  <div class="wrap hero-in<?= $flyer ? ' has-pf' : '' ?>">
    <div class="hero-copy">
      <span class="eyebrow gold"><?= cth('home.hero.eyebrow') ?></span>
      <h1><?= cth('home.hero.headline') ?> <span><?= cth('home.hero.accent') ?></span></h1>
      <p class="lead"><?= cth('home.hero.intro') ?></p>
      <div class="btn-row">
        <a class="btn btn-primary btn-lg" href="<?= h($reserve) ?>"><?= cth('home.hero.btn_reserve') ?></a>
        <a class="btn btn-outline btn-lg" href="<?= url('events') ?>"><?= cth('home.hero.btn_events') ?></a>
      </div>
    </div>
    <aside class="info-panel<?= $flyer ? ' info-pf' : '' ?>" aria-label="Event information">
      <?php if ($flyer): $evUrl = url(!empty($next['slug']) ? 'events/' . $next['slug'] : 'events'); $evName = $next['title'] ?? 'Chill & Bite MEATINGS';
            $waText = $evName . ' - ' . $next_date->format('l, j F Y') . ' at ' . $next_date->format('g:i A') . (!empty($next['venue']) ? ', ' . $next['venue'] . ', ' . $next['location'] : '') . '. ' . ($evUrl ? abs_url(!empty($next['slug']) ? 'events/' . $next['slug'] : 'events') : ''); ?>
      <div class="pf-col">
        <a class="panel-flyer pf-tilt" href="<?= h(upload_url($flyer)) ?>" data-lightbox aria-label="Enlarge the official flyer">
          <img src="<?= h(upload_url($flyer)) ?>" alt="<?= h($evName . ' official flyer') ?>" loading="eager" decoding="async" draggable="false">
          <span class="pf-shine" aria-hidden="true"></span><span class="pf-badge"><i aria-hidden="true">&#10530;</i> Tap to enlarge</span>
        </a>
        <div class="pf-actions"><a href="<?= h($evUrl) ?>">Event details</a><a target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode($waText) ?>">Share on WhatsApp</a></div>
      </div>
      <?php endif; ?>
      <div class="pf-body">
      <p class="eyebrow gold"><?= cth('home.panel.label') ?></p>
      <?php [$cdAt, $cdLabel, $cdCustom] = $cd ?? [$next_date, null, false]; ?>
      <p class="countdown-date"><?= $cdAt->format('l, j F Y') ?> · <?= $cdAt->format('g:i A') ?></p>
      <?php if ($cdCustom && $cdLabel): ?><p class="countdown-sub"><?= h($cdLabel) ?> at <?= h($cdAt->format('g:i A')) ?></p><?php endif; ?>
      <div class="countdown" id="countdown" data-target="<?= h($cdAt->format('c')) ?>" role="timer" aria-label="Time until <?= h($cdLabel ?: 'the next event') ?>">
        <div><b data-u="d">00</b><span>Days</span></div><div><b data-u="h">00</b><span>Hours</span></div><div><b data-u="m">00</b><span>Mins</span></div><div><b data-u="s">00</b><span>Secs</span></div>
      </div>
      <p class="live-note" id="live-note" hidden>Happening now! Come and join us.</p>
      <dl>
        <?php $ev = !empty($next['title']); ?>
        <dt>Event</dt><dd><?= $ev ? h($next['title']) : cth('home.panel.event') ?></dd>
        <dt>Venue</dt><dd><?= $ev ? h($next['venue'] . ', ' . $next['location']) : cth('home.panel.venue') ?></dd>
        <dt>Schedule</dt><dd><?= $ev && $next_date->format('j') > 7 ? h($next_date->format('l, j F Y') . ' (special edition)') : cth('home.panel.schedule') ?></dd>
        <dt>Starting time</dt><dd><?= $ev ? h($next_date->format('g:i A')) : cth('home.panel.time') ?></dd>
        <dt>Host</dt><dd><?= $isDec20 ? 'MC Kash Owakabi &amp; Shakira' : cth('home.panel.host') ?></dd>
        <?php if (!$isDec20 && $ev && preg_match('/Dress code: ([^.]+)/i', (string)($next['short_desc'] ?? ''), $dcM)): ?><dt>Dress code</dt><dd><?= h(ucfirst(trim($dcM[1]))) ?></dd><?php endif; ?>
        <?php if ($isDec20): ?><dt>DJs</dt><dd>DJ BigVal The Captain, DJ Joelfresh, DJ Drey, DJ Shad</dd>
        <dt>Dress code</dt><dd>All White Affairs</dd>
        <dt>Reservations</dt><dd><a href="https://wa.me/256768202585" target="_blank" rel="noopener">WhatsApp 0768202585</a></dd><?php endif; ?>
      </dl>
      </div>
    </aside>
  </div>
</section>


<?php /* Memorial notice for Dr. Lawrence Ogweng, below the hero until 21 December 2026 */ if (time() < strtotime('2026-12-22 00:00:00')): $memImg = asset('img/memorial-dr-lawrence-ogweng.jpg'); ?>
<style>
.mem{background:radial-gradient(ellipse at 50% 0,#2f2921,#0e0c09 70%);color:#f4eee2;padding:40px 0;border-bottom:2px solid #b9985a}
.mem-in{display:flex;flex-wrap:wrap;gap:32px;align-items:center;justify-content:center}
.mem-pic{flex:0 1 340px;display:block;border:1px solid rgba(185,152,90,.6);padding:6px;border-radius:6px}
.mem-pic img{display:block;width:100%;height:auto}
.mem-txt{flex:1 1 320px;max-width:560px;text-align:center}
.mem-kick{letter-spacing:.34em;text-transform:uppercase;font-size:.8rem;font-weight:700;color:#d9bd82;margin:0 0 8px}
.mem h2{color:#fff;font-size:clamp(1.8rem,5vw,2.7rem);margin:0 0 12px;line-height:1.12}
.mem p{color:#e4dccd;margin:0 0 14px}
.mem-sign{color:#d9bd82!important;font-weight:600;font-size:.9rem}
.mem-btn{display:inline-block;border:1px solid #d9bd82;color:#f0d9a4!important;border-radius:999px;padding:10px 20px;text-decoration:none;font-weight:600;font-size:.92rem}
.mem-btn:hover{background:#d9bd82;color:#17140f!important}
</style>
<section class="mem" aria-labelledby="memT">
  <div class="wrap mem-in">
    <a class="mem-pic" href="<?= h($memImg) ?>" data-lightbox aria-label="Enlarge the memorial notice"><img src="<?= h($memImg) ?>" alt="In loving memory of Dr. Lawrence Ogweng, from the Management of Chill and Bite" width="1080" height="1350"></a>
    <div class="mem-txt">
      <p class="mem-kick">In Loving Memory</p>
      <h2 id="memT">Dr. Lawrence Ogweng</h2>
      <p>It is with deep sorrow and heavy hearts that we mourn the passing of our colleague, Dr. Lawrence Ogweng, from our Lira Team at Lavington Park, who tragically lost his life in an accident while returning to Lira from Gulu.</p>
      <p>Our thoughts and prayers are with his family, friends and colleagues, and with our colleagues receiving medical attention in hospital. May God grant them healing, and grant Dr. Lawrence eternal rest.</p>
      <p class="mem-sign">Management, Chill and Bite</p>
      <a class="mem-btn" href="<?= h($memImg) ?>" download="Dr-Lawrence-Ogweng-memorial.jpg">Download the notice</a>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($advert)): $ticker = ctl('home.advert.ticker'); $shareUrl = abs_url(''); $dlOn = gallery_downloads_on(); ?>
<section class="advert" id="advert" aria-label="Featured flyers">
  <div class="advert-ticker" aria-hidden="true"><div class="advert-track"><?php for ($rep = 0; $rep < 4; $rep++) foreach ($ticker as $t): ?><span><?= h($t) ?></span><i>&#9733;</i><?php endforeach; ?></div></div>
  <div class="wrap advert-stage">
    <div class="advert-head"><span class="eyebrow gold"><span class="live-dot" aria-hidden="true"></span> <?= cth('home.advert.eyebrow') ?></span><h2><?= cth('home.advert.heading') ?></h2></div>
    <div class="cf" data-cf data-interval="4500">
      <button class="cf-nav cf-prev" type="button" aria-label="Previous flyer">&#8249;</button>
      <div class="cf-viewport" tabindex="0" aria-roledescription="carousel" aria-label="Event flyers">
        <?php foreach ($advert as $i => $s): $src = upload_url($s['file']); ?>
          <a class="cf-slide" href="<?= h($src) ?>" data-lightbox data-name="<?= h($s['name']) ?>" data-sub="<?= h($s['sub']) ?>" data-id="<?= (int)$s['id'] ?>" data-link="<?= $s['link'] !== '' ? '1' : '' ?>" aria-label="<?= h($s['name']) ?>">
            <img src="<?= h($src) ?>" alt="<?= h($s['name'] . ($s['sub'] ? ', ' . $s['sub'] : '') . ' - Chill & Bite MEATINGS flyer') ?>" width="763" height="1080" <?= $i < 3 ? '' : 'loading="lazy" ' ?>decoding="async" draggable="false">
          </a>
        <?php endforeach; ?>
      </div>
      <button class="cf-nav cf-next" type="button" aria-label="Next flyer">&#8250;</button>
    </div>
    <div class="cf-info" aria-live="polite"><b class="cf-title"></b><span class="cf-sub"></span></div>
    <div class="cf-progress" aria-hidden="true"><i></i></div>
    <div class="cf-chips" role="tablist" aria-label="Choose a flyer"><?php foreach ($advert as $i => $s): ?><button type="button" role="tab" data-go="<?= $i ?>"><?= h($s['name']) ?></button><?php endforeach; ?></div>
    <div class="btn-row cf-actions">
      <a class="btn btn-primary btn-lg" href="<?= h($reserve) ?>"><?= cth('home.advert.button') ?></a>
      <a class="btn btn-outline btn-lg cf-share" target="_blank" rel="noopener" href="#" data-share-url="<?= h($shareUrl) ?>">Share on WhatsApp</a>
      <a class="btn btn-ghost btn-lg cf-more" href="#" data-more="<?= h(url('ad/')) ?>" target="_blank" rel="noopener" hidden>Learn more</a>
      <?php if ($dlOn): ?><a class="btn btn-ghost btn-lg cf-dl" href="#" data-dl="<?= h(url('ad/')) ?>">Download flyer</a><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php $homePk = $next ? event_packages((int)$next['id']) : []; if ($homePk): $ratesImg = !empty($next['poster']) ? upload_url($next['poster']) : cti('home.packages.photo');   /* the current event's own flyer, never an old one */ ?>
<section class="section section-dark rates-section" id="packages">
  <div class="wrap rates-grid">
    <a class="rates-flyer" href="<?= h($ratesImg) ?>" data-lightbox><img src="<?= h($ratesImg) ?>" alt="<?= h($next['title']) ?>: packages and rates" loading="lazy" decoding="async"></a>
    <div class="rates-list">
      <span class="eyebrow gold"><?= cth('home.packages.eyebrow') ?></span><h2><?= cth('home.packages.heading') ?></h2>
      <p class="lead"><?= cth('home.packages.intro') ?></p>
      <ul class="rates-pk"><?php foreach ($homePk as $p): $ad = (int)($p['admits'] ?? 0); ?>
        <li><div class="rp-top"><b><?= h($p['name']) ?></b><span class="rp-price"><?= h(money($p['price'])) ?></span></div>
          <small><?= $ad === 1 ? 'per person' : ($ad > 1 ? 'table of ' . $ad : 'per table') ?></small>
          <?php if (($pl = pk_perk_list($p['perks'] ?? '')) && !preg_match('/^(table of \d+ people|single entry)$/i', implode(' ', $pl))): ?><p><?= h(implode(' + ', $pl)) ?></p><?php endif; ?>
          <a class="btn btn-primary btn-sm" href="<?= h(url('events/' . $next['slug'] . '/reserve') . '?type=table&package=' . rawurlencode($p['name'])) ?>"><?= cth('home.packages.button') ?></a></li>
      <?php endforeach; ?></ul>
    </div>
  </div>
</section>
<?php endif; ?>

<?php photo_strip(strip_nums(['crowd', 'people', 'stage'], 11, 16), 'Moments from our events', 'strip-hero'); ?>

<section class="section">
  <div class="wrap">
    <div class="section-head"><span class="eyebrow"><?= cth('home.events.eyebrow') ?></span><h2><?= cth('home.events.heading') ?></h2></div>
    <?php if ($next): ?>
      <div class="featured-event">
        <div class="fe-poster"><?php media($next['poster'], $next['title'], 'poster-img', fmt_date($next['start_at'], 'M j'), photo(10)); ?></div>
        <div class="fe-body">
          <span class="eyebrow gold"><?= h($next['category'] ?? 'Next event') ?></span>
          <h3><?= h($next['title']) ?></h3>
          <p class="meta"><?= fmt_date($next['start_at'], 'l, j F Y') ?> · <?= fmt_time($next['start_at']) ?> · <?= h($next['venue']) ?>, <?= h($next['location']) ?></p>
          <p><?= h($next['short_desc']) ?></p>
          <p class="small muted"><?= cth('home.events.note') ?></p>
          <div class="btn-row">
            <a class="btn btn-outline" href="<?= url('events/' . h($next['slug'])) ?>">View event</a>
            <a class="btn btn-primary" href="<?= h($reserve) ?>">Reserve now</a>
          </div>
        </div>
      </div>
      <?php if ($others): ?><div class="grid grid-3 mt"><?php foreach ($others as $e) event_card($e, true); ?></div><?php endif; ?>
    <?php else: ?>
      <p class="muted">No event is scheduled yet. The next Chill &amp; Bite is expected on <strong><?= $next_date->format('l, j F Y') ?></strong>. Check back soon!</p>
    <?php endif; ?>
  </div>
</section>

<section class="section section-dark taste">
  <div class="wrap">
    <div class="section-head center"><span class="eyebrow gold"><?= cth('home.food.eyebrow') ?></span><h2><?= cth('home.food.heading') ?></h2><p class="lead narrow"><?= cth('home.food.intro') ?></p></div>
    <div class="mosaic" data-stagger>
      <?php foreach ([
          ['a', 2,  'Skewers',          'Charcoal-grilled, served hot'],
          ['b', 23, 'Slow-roasted chicken', 'Turned over the fire'],
          ['c', 25, 'Sticky ribs',      'Sweet, smoky glaze'],
          ['e', 26, 'BBQ ribs',         'Fall-off-the-bone tender'],
          ['d', 30, 'Glazed wings',     'Crispy outside, juicy inside'],
      ] as $i => [$area, $n, $name, $sub]): ?>
        <a class="mosaic-item m-<?= $area ?>" style="--i:<?= $i ?>" href="<?= h(photo($n)) ?>" data-lightbox aria-label="<?= h($name) ?>: view larger">
          <img src="<?= h(photo($n)) ?>" alt="<?= h($name) ?> at Chill &amp; Bite MEATINGS" loading="lazy" decoding="async">
          <span class="m-cap"><b><?= h($name) ?></b><small><?= h($sub) ?></small></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-cream">
  <div class="wrap host">
    <div class="host-photo"><img class="host-img" src="<?= h(cti('home.host.photo')) ?>" alt="MC Kash Owakabi, host of Chill &amp; Bite MEATINGS" width="592" height="800" loading="lazy" decoding="async"><span class="host-tag"><?= cth('home.host.tag') ?></span></div>
    <div>
      <span class="eyebrow"><?= cth('home.host.eyebrow') ?></span>
      <h2><?= cth('home.host.heading') ?></h2>
      <p><?= cth('home.host.bio') ?></p>
      <p><?= cth('home.host.bio2') ?></p>
      <ul class="ticks"><?php foreach (ctl('home.host.points') as $pt): ?><li><?= h($pt) ?></li><?php endforeach; ?></ul>
      <div class="btn-row"><a class="btn btn-primary" href="<?= url('laugh') ?>"><?= cth('home.host.button') ?></a>
        <?php foreach (social_links() as $n => $u): ?><a class="btn btn-ghost btn-sm" href="<?= h($u) ?>" target="_blank" rel="noopener"><?= h($n) ?></a><?php endforeach; ?></div>
    </div>
  </div>
</section>

<section class="section section-dark">
  <div class="wrap">
    <div class="section-head"><span class="eyebrow gold"><?= cth('home.comedy.eyebrow') ?></span><h2><?= cth('home.comedy.heading') ?></h2></div>
    <div class="grid grid-2">
      <div><?php if ($video): video_embed($video, true); else: ?><div class="ph video-ph"><span>Video coming soon</span></div><?php endif; ?></div>
      <div>
        <h3><?= cth('home.comedy.shows_title') ?></h3>
        <?php if ($comedy_events): foreach ($comedy_events as $e): ?>
          <p><a href="<?= url('events/' . h($e['slug'])) ?>"><strong><?= h($e['title']) ?></strong></a><br><span class="muted"><?= fmt_date($e['start_at']) ?> · <?= h($e['venue']) ?></span></p>
        <?php endforeach; else: ?><p class="muted">New show dates are announced soon.</p><?php endif; ?>
        <p><?= cth('home.comedy.blurb') ?></p>
        <div class="btn-row"><a class="btn btn-primary" href="<?= url('laugh#book') ?>"><?= cth('home.comedy.btn_book') ?></a><a class="btn btn-outline" href="<?= url('laugh') ?>"><?= cth('home.comedy.btn_more') ?></a></div>
      </div>
    </div>
  </div>
</section>

<section class="section section-dark">
  <div class="wrap center">
    <span class="eyebrow gold"><?= cth('home.partners.eyebrow') ?></span>
    <h2><?= cth('home.partners.heading') ?></h2>
    <p class="lead narrow"><?= cth('home.partners.intro') ?></p>
    <?php if ($sponsors): ?><ul class="sponsor-row"><?php foreach ($sponsors as $s) sponsor_item($s); ?></ul><?php endif; ?>
    <a class="btn btn-primary btn-lg" href="<?= url('advertise#proposal') ?>"><?= cth('home.partners.btn_proposal') ?></a> <a class="btn btn-outline btn-lg" href="<?= url('partner') ?>"><?= cth('home.partners.btn_partner') ?></a>
  </div>
</section>

<?php if ($gallery): ?>
<section class="section wall-section">
  <div class="wrap wall-head">
    <div><span class="eyebrow"><?= cth('home.gallery.eyebrow') ?></span><h2><?= cth('home.gallery.heading') ?></h2><p class="lead"><?= cth('home.gallery.intro') ?></p></div>
    <a class="btn btn-outline" href="<?= url('gallery') ?>"><?= cth('home.gallery.button') ?></a>
  </div>
  <?php photo_wall($gallery, 3); ?>
  <p class="center small muted wall-note">Hover to pause · tap any photo to enlarge · <?= (int)$gallery_total ?> photos in our gallery</p>
</section>
<?php endif; ?>


<section class="cta-final" style="--cta-photo:url('<?= h(cti('home.cta.photo')) ?>')">
  <div class="wrap center">
    <div class="cta-card">
      <p class="cta-date"><span aria-hidden="true">📅</span> <?= $next_date->format('l, j F Y') ?> · <?= $next_date->format('g:i A') ?></p>
      <h2><?= cth('home.cta.heading') ?></h2>
      <p class="lead"><?= cth('home.cta.tagline') ?></p>
      <p class="cta-text"><?= cth('home.cta.text') ?></p>
      <div class="btn-row" style="justify-content:center">
        <a class="btn btn-primary btn-lg" href="<?= h($reserve) ?>"><?= cth('home.cta.button') ?></a>
        <?php if (setting('whatsapp_group')): ?><a class="btn btn-outline btn-lg" href="<?= h(setting('whatsapp_group')) ?>" target="_blank" rel="noopener">Join our WhatsApp group</a><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php /* Big pop-up inviting visitors to the WhatsApp group. Shown on the home page until midnight on 6 December 2026 (Kampala time). */
$waEnd = strtotime('2026-12-07 00:00:00'); $waLink = (string)setting('whatsapp_group', '');
if ($waLink !== '' && time() < $waEnd): ?>
<style>
.wap{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(10,8,5,.78);backdrop-filter:blur(4px)}
.wap.on{display:flex;animation:wapIn .35s ease}
@keyframes wapIn{from{opacity:0}to{opacity:1}}
.wap-card{position:relative;width:min(560px,100%);max-height:94vh;overflow:auto;border-radius:22px;background:linear-gradient(160deg,#1b1610,#0e0b07 70%);color:#fff;text-align:center;padding:34px 28px 28px;border:2px solid #f6b319;box-shadow:0 30px 80px rgba(0,0,0,.6)}
.wap-card img.wap-logo{width:120px;margin:0 auto 10px}
.wap-ic{width:84px;height:84px;margin:0 auto 14px;border-radius:50%;background:#25d366;display:grid;place-items:center;box-shadow:0 0 0 10px rgba(37,211,102,.18)}
.wap-card h2{font-size:clamp(1.7rem,6vw,2.5rem);line-height:1.1;margin:0 0 10px;color:#fff}
.wap-card h2 span{color:#f6b319}
.wap-card p{margin:0 0 16px;font-size:1.02rem;color:#e6dccb}
.wap-go{display:block;background:#25d366;color:#06240f!important;font-weight:800;font-size:1.2rem;padding:16px 20px;border-radius:14px;text-decoration:none;box-shadow:0 8px 24px rgba(37,211,102,.35)}
.wap-go:hover{background:#2be071}
.wap-x{position:absolute;top:10px;right:12px;width:38px;height:38px;border-radius:50%;border:0;background:rgba(255,255,255,.12);color:#fff;font-size:22px;cursor:pointer;line-height:1}
.wap-x:hover{background:rgba(255,255,255,.25)}
.wap-skip{margin-top:12px;background:none;border:0;color:#bdb2a0;font-size:.9rem;text-decoration:underline;cursor:pointer}
.wap-left{display:inline-block;margin-top:14px;font-size:.82rem;letter-spacing:.06em;text-transform:uppercase;color:#f6b319;font-weight:700}
</style>
<div class="wap" id="wap" role="dialog" aria-modal="true" aria-labelledby="wapT" hidden>
  <div class="wap-card">
    <button class="wap-x" type="button" id="wapX" aria-label="Close">&times;</button>
    <img class="wap-logo" src="<?= h(brand_logo()) ?>" alt="Chill &amp; Bite MEATINGS" width="120" height="95">
    <div class="wap-ic" aria-hidden="true"><svg width="48" height="48" viewBox="0 0 32 32" fill="#fff"><path d="M16 3C9 3 3.3 8.6 3.3 15.5c0 2.3.6 4.4 1.8 6.3L3 29l7.4-1.9c1.8 1 3.7 1.5 5.6 1.5 7 0 12.7-5.6 12.7-12.5S23 3 16 3zm0 22.9c-1.8 0-3.5-.5-5-1.4l-.4-.2-4.4 1.1 1.2-4.2-.3-.4a10 10 0 0 1-1.6-5.3C5.5 9.9 10.2 5.3 16 5.3s10.500 4.600 10.500 10.200S21.800 25.900 16 25.900zm5.800-7.600c-.3-.2-1.900-.9-2.200-1-.3-.1-.5-.2-.7.2-.2.300-.8 1-.9 1.200-.2.200-.3.200-.6.100-.3-.2-1.300-.5-2.500-1.500-.9-.8-1.500-1.800-1.700-2.100-.2-.3 0-.5.100-.6l.5-.5c.1-.2.2-.3.300-.5.1-.2 0-.4 0-.5 0-.2-.7-1.700-1-2.300-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.5.100-.8.400-.3.300-1 1-1 2.500s1.100 2.900 1.200 3.100c.2.200 2.100 3.300 5.200 4.500 3.100 1.200 3.100.8 3.600.8.600-.1 1.900-.8 2.100-1.500.3-.7.300-1.400.2-1.500-.1-.2-.3-.2-.6-.4z"/></svg></div>
    <h2 id="wapT">Join the Chill &amp; Bite <span>WhatsApp group</span></h2>
    <p>Be first to hear about events, table offers, line-ups and announcements. Tap the button and you are in.</p>
    <a class="wap-go" id="wapGo" href="<?= h($waLink) ?>" target="_blank" rel="noopener">Join the WhatsApp group</a>
    <span class="wap-left" id="wapLeft">Open today only</span>
    <div><button class="wap-skip" type="button" id="wapSkip">Maybe later</button></div>
  </div>
</div>
<script>
(function () {
  var box = document.getElementById('wap'), end = <?= (int)$waEnd ?> * 1000, left = document.getElementById('wapLeft'), shown = false;
  function pad(n) { return ('0' + n).slice(-2); }
  function tick() {
    var s = Math.floor((end - Date.now()) / 1000);
    if (s <= 0) { box.classList.remove('on'); box.hidden = true; return; }
    left.textContent = 'Invitation closes at midnight: ' + pad(Math.floor(s / 3600)) + ':' + pad(Math.floor(s % 3600 / 60)) + ':' + pad(s % 60);
  }
  function close() { box.classList.remove('on'); box.hidden = true; document.body.style.overflow = ''; try { sessionStorage.setItem('wapClosed', '1'); } catch (e) {} }
  var closed = false; try { closed = sessionStorage.getItem('wapClosed') === '1'; } catch (e) {}
  if (!closed && Date.now() < end) {
    setTimeout(function () { box.hidden = false; box.classList.add('on'); document.body.style.overflow = 'hidden'; tick(); setInterval(tick, 1000); document.getElementById('wapGo').focus(); }, 800);
  }
  document.getElementById('wapX').addEventListener('click', close);
  document.getElementById('wapSkip').addEventListener('click', close);
  document.getElementById('wapGo').addEventListener('click', function () { setTimeout(close, 300); });
  box.addEventListener('click', function (e) { if (e.target === box) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();
</script>
<?php endif; ?>
