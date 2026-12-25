<?php /* Site pop-up (Admin > Pop-ups): a picture shown over the page during its time frame. Not shown on booking or payment pages. */
$pp = function_exists('popup_current') ? popup_current() : null;
if ($pp): $ppImg = upload_url($pp['image']); $ppKey = 'cb_popup_' . (int)$pp['id']; $ppLink = (string)($pp['link'] ?? ''); if ($ppLink !== '' && str_starts_with($ppLink, '/')) $ppLink = url(ltrim($ppLink, '/')); ?>
<style>
.ppop{position:fixed;inset:0;z-index:9990;display:none;align-items:center;justify-content:center;padding:14px;background:rgba(8,6,4,.8);-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px)}
.ppop.on{display:flex;animation:ppIn .3s ease}
@keyframes ppIn{from{opacity:0}to{opacity:1}}
.ppop-card{position:relative;display:flex;flex-direction:column;align-items:center;gap:12px;max-width:min(520px,100%);max-height:100%}
.ppop-card img{display:block;max-width:100%;max-height:calc(100dvh - 110px);width:auto;height:auto;border-radius:14px;box-shadow:0 24px 70px rgba(0,0,0,.6);animation:ppZoom .35s ease}
@keyframes ppZoom{from{transform:scale(.94)}to{transform:none}}
.ppop-x{position:absolute;top:-12px;right:-12px;width:42px;height:42px;border-radius:50%;border:2px solid #fff;background:#171717;color:#fff;font-size:24px;line-height:1;cursor:pointer;box-shadow:0 6px 18px rgba(0,0,0,.5)}
.ppop-x:hover{background:#000}
.ppop-row{display:flex;gap:10px;flex-wrap:wrap;justify-content:center}
.ppop-close2{background:none;border:0;color:#e9dfcf;text-decoration:underline;cursor:pointer;font-size:.95rem;padding:8px}
@media(max-width:480px){.ppop-x{top:-8px;right:-6px}}
@media(prefers-reduced-motion:reduce){.ppop.on,.ppop-card img{animation:none}}
</style>
<div class="ppop" id="ppop" role="dialog" aria-modal="true" aria-label="<?= h($pp['title']) ?>" hidden data-key="<?= h($ppKey) ?>" data-freq="<?= h($pp['frequency']) ?>" data-seen="<?= h(url('popup/' . (int)$pp['id'] . '/seen')) ?>" data-csrf="<?= h(csrf_token()) ?>">
  <div class="ppop-card">
    <button class="ppop-x" type="button" data-ppclose aria-label="Close">&times;</button>
    <?php if ($ppLink !== '' && $pp['button'] === ''): ?><a href="<?= h($ppLink) ?>"><?php endif; ?><img src="<?= h($ppImg) ?>" alt="<?= h($pp['title']) ?>" decoding="async"><?php if ($ppLink !== '' && $pp['button'] === ''): ?></a><?php endif; ?>
    <div class="ppop-row"><?php if ($ppLink !== '' && $pp['button'] !== ''): ?><a class="btn btn-primary" href="<?= h($ppLink) ?>"><?= h($pp['button']) ?></a><?php endif; ?><button class="ppop-close2" type="button" data-ppclose>Close</button></div>
  </div>
</div>
<script>
(function () {
  var box = document.getElementById('ppop'); if (!box) return;
  if (document.getElementById('rsForm') || document.getElementById('payBox')) return;   // never interrupt a booking or payment
  var key = box.dataset.key, freq = box.dataset.freq, store = freq === 'session' ? 'sessionStorage' : 'localStorage';
  try { if (freq !== 'always' && window[store].getItem(key)) return; } catch (e) {}
  var last = null;
  function close() { box.classList.remove('on'); box.hidden = true; document.body.style.overflow = ''; document.removeEventListener('keydown', onKey); if (last) try { last.focus(); } catch (e) {} }
  function onKey(e) { if (e.key === 'Escape') close(); }
  function open() {
    last = document.activeElement; box.hidden = false; box.classList.add('on'); document.body.style.overflow = 'hidden';
    box.querySelector('.ppop-x').focus(); document.addEventListener('keydown', onKey);
    try { if (freq !== 'always') window[store].setItem(key, '1'); } catch (e) {}
    try { var f = new FormData(); f.append('_csrf', box.dataset.csrf); fetch(box.dataset.seen, { method: 'POST', body: f, credentials: 'same-origin', keepalive: true }); } catch (e) {}
  }
  box.querySelectorAll('[data-ppclose]').forEach(function (b) { b.addEventListener('click', close); });
  box.addEventListener('click', function (e) { if (e.target === box) close(); });
  var img = box.querySelector('img');
  function go() { setTimeout(open, 700); }
  if (img.complete) go(); else { img.addEventListener('load', go); img.addEventListener('error', function () { box.remove(); }); }
})();
</script>
<?php endif; ?>
