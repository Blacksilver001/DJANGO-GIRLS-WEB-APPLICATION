<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Project QR Codes';
require_once __DIR__ . '/includes/header.php';

$detectedIp = gethostbyname(gethostname());
if (!filter_var($detectedIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || strpos($detectedIp, '127.') === 0) {
    $detectedIp = '172.20.10.3';
}
$defaultSystemUrl = 'http://' . $detectedIp . '/django_girls_platform/';
$defaultGithubUrl = 'https://github.com/djangogirlssl/django-girls-platform';
?>

<section class="stack-lg">
  <div class="row-between">
    <div>
      <span class="eyebrow">Section 6 &bull; iPhone &amp; Android Compatible QR Codes</span>
      <h1 class="page-title">System &amp; GitHub QR Codes</h1>
      <p class="lead" style="margin: 0;">Standard ISO/IEC 18004 QR codes work natively in both <strong>iPhone Camera</strong> and <strong>Android Camera / Google Lens</strong>. Update either link below or download PNG copies.</p>
    </div>
    <div class="row-wrap">
      <a href="docs/A3_PROJECT_PORTFOLIO.html" target="_blank" class="btn btn-secondary btn-sm">Open A3 Portfolio</a>
      <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">Print QR Sheet</button>
    </div>
  </div>

  <div class="glass-card" style="padding: 1.1rem 1.4rem;">
    <strong style="display:block; margin-bottom: 0.35rem; color: var(--blue-deep);">How to make scanning work on both iPhone &amp; Android</strong>
    <div style="font-size: 0.9rem; color: var(--muted);">
      1. Connect <strong>both phones</strong> to the same Wi-Fi or Hotspot as this PC (auto-detected PC IP: <code><?= e($detectedIp) ?></code>).<br>
      2. Ensure <strong>Apache</strong> is running in XAMPP and <strong>Windows Defender Firewall</strong> allows incoming port <code>80</code> (otherwise both iPhone &amp; Android will time out).<br>
      3. For scanning from <em>any</em> network without Wi-Fi/Hotspot, deploy online (or use a tunnel URL) and paste the public <code>https://...</code> link below.
    </div>
  </div>

  <div class="grid-2">
    <div class="glass-card stack-md">
      <span class="eyebrow" style="margin: 0;">QR Code 01</span>
      <h2 style="margin: 0; font-size: 1.35rem;">Live System Link</h2>
      <div class="form-group" style="margin-bottom: 0.4rem;">
        <label for="systemUrlInput">System URL (iPhone &amp; Android)</label>
        <input type="url" id="systemUrlInput" class="form-control" value="<?= e($defaultSystemUrl) ?>">
      </div>
      <div id="systemQrBox" class="glass-subcard" style="display:flex;justify-content:center;align-items:center;padding:1.25rem;background:#fff;"></div>
      <div class="row-between">
        <small id="systemUrlError" style="color: var(--danger); font-weight: 600;"></small>
        <button type="button" id="downloadSystemQr" class="btn btn-primary btn-sm">Download PNG</button>
      </div>
    </div>

    <div class="glass-card stack-md">
      <span class="eyebrow" style="margin: 0;">QR Code 02</span>
      <h2 style="margin: 0; font-size: 1.35rem;">GitHub Repository</h2>
      <div class="form-group" style="margin-bottom: 0.4rem;">
        <label for="githubUrlInput">GitHub Repository URL</label>
        <input type="url" id="githubUrlInput" class="form-control" value="<?= e($defaultGithubUrl) ?>">
      </div>
      <div id="githubQrBox" class="glass-subcard" style="display:flex;justify-content:center;align-items:center;padding:1.25rem;background:#fff;"></div>
      <div class="row-between">
        <small id="githubUrlError" style="color: var(--danger); font-weight: 600;"></small>
        <button type="button" id="downloadGithubQr" class="btn btn-primary btn-sm">Download PNG</button>
      </div>
    </div>
  </div>
</section>

<script src="assets/js/qrcode-svg.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  function bindQr(inputId, boxId, errId, btnId, filename) {
    const input = document.getElementById(inputId);
    const box = document.getElementById(boxId);
    const err = document.getElementById(errId);
    const btn = document.getElementById(btnId);

    function render() {
      const val = (input.value || '').trim();
      if (!val) {
        box.innerHTML = '<span style="color:#64748b;">Enter a URL above</span>';
        err.textContent = '';
        return;
      }
      try {
        box.innerHTML = DG_QR.renderQrSvg(val, 240);
        err.textContent = '';
      } catch (e) {
        err.textContent = e.message;
      }
    }

    input.addEventListener('input', render);
    btn.addEventListener('click', () => {
      const val = (input.value || '').trim();
      if (val) DG_QR.downloadQrPng(val, filename, 480);
    });
    render();
  }

  bindQr('systemUrlInput', 'systemQrBox', 'systemUrlError', 'downloadSystemQr', 'qr-live-system.png');
  bindQr('githubUrlInput', 'githubQrBox', 'githubUrlError', 'downloadGithubQr', 'qr-github-repo.png');
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
