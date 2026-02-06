<?php
require 'vendor/autoload.php';
use Smalot\PdfParser\Parser;

$text = "";
$fileName = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["pdf"])) {
  if (!empty($_FILES["pdf"]["tmp_name"])) {
    $fileName = $_FILES["pdf"]["name"] ?? "";
    $parser = new Parser();
    $pdf = $parser->parseFile($_FILES["pdf"]["tmp_name"]);
    $text = $pdf->getText();
  }
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PDF Audio Reader</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
  <link rel="stylesheet" href="style.css">
</head>

<body class="py-4">

  <!-- Top Bar -->
  <div class="container mb-4">
    <div class="topbar">
      <div class="brand">
        <div class="brand-icon"><i class="bi bi-soundwave"></i></div>
        <div class="brand-text">
          <div class="brand-title">PDF Audio Reader</div>
          <div class="brand-subtitle">Upload → read → listen (no highlighting)</div>
        </div>
      </div>

      <div class="topbar-actions">
        <button class="btn btn-ghost" id="themeToggle" type="button" aria-label="Toggle theme">
          <i class="bi bi-moon-stars"></i>
          <span>Dark</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Page -->
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-xl-10 col-lg-11">

        <div class="hero mb-4">
          <div class="hero-left">
            <span class="pill"><i class="bi bi-lightning-charge-fill"></i> Fast • Accessible • Clean</span>
            <h1 class="hero-title">Turn PDFs into audio in seconds.</h1>
            <p class="hero-desc">
              Upload a PDF and use your browser's text-to-speech engine to listen.
              Designed with modern UI/UX and supports light & dark mode.
            </p>
          </div>
          <div class="hero-right" aria-hidden="true">
            <div class="hero-card">
              <div class="hero-card-top">
                <div class="dot"></div><div class="dot"></div><div class="dot"></div>
              </div>
              <div class="hero-card-body">
                <div class="fake-line w-80"></div>
                <div class="fake-line w-60"></div>
                <div class="fake-line w-90"></div>
                <div class="fake-line w-70"></div>
                <div class="fake-pill"></div>
              </div>
            </div>
          </div>
        </div>

        <div class="app-card">
          <div class="app-card-header">
            <div>
              <h4 class="mb-1">Upload PDF</h4>
              <p class="text-muted mb-0">Supported format: PDF. No text highlighting will be shown.</p>
            </div>

            <button class="btn btn-ghost" type="button" id="resetAllBtn">
              <i class="bi bi-arrow-counterclockwise"></i>
              Reset
            </button>
          </div>

          <div class="app-card-body">

            <form method="POST" enctype="multipart/form-data" id="uploadForm">
              <div class="upload-area mb-4" id="dropZone">
                <div class="upload-icon">
                  <i class="bi bi-file-earmark-pdf"></i>
                </div>
                <h5 class="mb-1">Drag & drop your PDF here</h5>
                <p class="text-muted mb-3">or choose a file from your computer</p>

                <div class="upload-row">
                  <input type="file" name="pdf" id="pdfInput" class="form-control" accept="application/pdf" required>
                  <button type="submit" class="btn btn-primary">
                    <i class="bi bi-upload me-2"></i>PROCEED
                  </button>
                </div>

                <?php if (!empty($fileName)): ?>
                  <div class="file-chip mt-3">
                    <i class="bi bi-paperclip"></i>
                    <span><?= htmlspecialchars($fileName) ?></span>
                  </div>
                <?php endif; ?>
              </div>
            </form>

            <?php if ($text): ?>
              <textarea id="pdfText" class="d-none"><?= htmlspecialchars($text) ?></textarea>

              <!-- Viewer -->
              <div class="viewer mb-4">
                <div class="viewer-head">
                  <div>
                    <h6 class="section-title mb-1">Document Preview</h6>
                    <small class="text-muted">Showing first 5000 characters for performance.</small>
                  </div>
                  <small class="position-indicator" id="positionDisplay">Ready</small>
                </div>

                <div class="progress-container">
                  <div class="progress-bar" id="readingProgress"></div>
                </div>

                <div id="textDisplay">
                  <?= nl2br(htmlspecialchars(substr($text, 0, 5000))) ?>
                  <?php if (strlen($text) > 5000): ?>
                    <div class="text-muted mt-2">... [Text continues]</div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Controls -->
              <div class="control-panel mb-3">
                <h6 class="section-title">Playback</h6>

                <div class="controls-row">
                  <button class="btn-control" onclick="playPDF()" id="playBtn" type="button">
                    <i class="bi bi-play-fill me-2"></i>Play
                  </button>
                  <button class="btn-control" onclick="pausePDF()" id="pauseBtn" type="button">
                    <i class="bi bi-pause-fill me-2"></i>Pause
                  </button>
                  <button class="btn-control" onclick="stopPDF()" id="stopBtn" type="button">
                    <i class="bi bi-stop-fill me-2"></i>Stop
                  </button>
                </div>

                <div class="row mt-3">
                  <div class="col-md-6 mb-3">
                    <label class="form-label mb-2">
                      <i class="bi bi-speedometer2 me-2"></i>
                      Speed: <span id="speedValue">1.0</span>x
                    </label>
                    <input type="range" class="form-range" min="0.5" max="2" step="0.1" value="1" id="speedControl">
                  </div>

                  <div class="col-md-6 mb-3">
                    <label class="form-label mb-2">
                      <i class="bi bi-person-circle me-2"></i>Voice
                    </label>
                    <select class="form-select" id="voiceSelect">
                      <option value="">Default Voice</option>
                    </select>
                  </div>
                </div>

                <div class="hint">
                  <i class="bi bi-info-circle me-2"></i>
                  Uses your browser’s text-to-speech engine. If voice list is empty, click Play once then open voice dropdown again.
                </div>
              </div>
            <?php else: ?>
              <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-cloud-upload"></i></div>
                <div>
                  <h6 class="mb-1">No PDF loaded yet</h6>
                  <p class="text-muted mb-0">Upload a PDF to preview text and enable audio controls.</p>
                </div>
              </div>
            <?php endif; ?>

          </div>

          <div class="app-card-footer">
            <small>© <?= date('Y') ?> PDF Audio Reader</small>
          </div>
        </div>

      </div>
    </div>
  </div>

  <script src="script.js"></script>
  <script>
    window.addEventListener('beforeunload', function () {
      if (typeof speechSynthesis !== 'undefined') speechSynthesis.cancel();
    });
  </script>

</body>
</html>
