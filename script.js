let utterance;
let isPaused = false;

const pdfTextEl = document.getElementById("pdfText");
const progressBar = document.getElementById("readingProgress");
const positionDisplay = document.getElementById("positionDisplay");
const speedControl = document.getElementById("speedControl");
const speedValue = document.getElementById("speedValue");
const voiceSelect = document.getElementById("voiceSelect");

const themeToggle = document.getElementById("themeToggle");
const resetAllBtn = document.getElementById("resetAllBtn");
const uploadForm = document.getElementById("uploadForm");
const pdfInput = document.getElementById("pdfInput");

let progressTimer = null;

function initUI() {
  // Theme init
  const savedTheme = localStorage.getItem("theme") || "light";
  setTheme(savedTheme);

  if (themeToggle) {
    themeToggle.addEventListener("click", () => {
      const current = document.documentElement.getAttribute("data-theme") || "light";
      setTheme(current === "light" ? "dark" : "light");
    });
  }

  // Reset clears everything (file + speech + UI) then reload page
  if (resetAllBtn) {
    resetAllBtn.addEventListener("click", () => {
      stopPDF();
      if (uploadForm) uploadForm.reset();
      if (pdfInput) pdfInput.value = "";
      window.location.href = window.location.pathname; // reload to clear parsed text
    });
  }

  // Voices
  if (typeof speechSynthesis !== "undefined" && voiceSelect) {
    loadVoices();
    speechSynthesis.onvoiceschanged = loadVoices;
  }

  // Speed label
  if (speedControl && speedValue) {
    speedValue.textContent = speedControl.value;
    speedControl.addEventListener("input", () => {
      speedValue.textContent = speedControl.value;
      if (utterance) utterance.rate = parseFloat(speedControl.value);
    });
  }

  updateUI();
}

function setTheme(theme) {
  document.documentElement.setAttribute("data-theme", theme);
  localStorage.setItem("theme", theme);

  if (themeToggle) {
    const icon = themeToggle.querySelector("i");
    const label = themeToggle.querySelector("span");
    if (theme === "dark") {
      if (icon) icon.className = "bi bi-sun";
      if (label) label.textContent = "Light";
    } else {
      if (icon) icon.className = "bi bi-moon-stars";
      if (label) label.textContent = "Dark";
    }
  }
}

function loadVoices() {
  const voices = speechSynthesis.getVoices();
  if (!voiceSelect) return;

  const current = voiceSelect.value;
  voiceSelect.innerHTML = `<option value="">Default Voice</option>`;

  voices.forEach((v, idx) => {
    const opt = document.createElement("option");
    opt.value = String(idx);
    opt.textContent = `${v.name} (${v.lang})`;
    voiceSelect.appendChild(opt);
  });

  voiceSelect.value = current || "";
}

function playPDF() {
  if (!pdfTextEl) return;
  const text = pdfTextEl.value || "";
  if (!text.trim()) return;

  if (typeof speechSynthesis === "undefined") {
    alert("Text-to-speech is not supported in this browser.");
    return;
  }

  // Resume if paused
  if (speechSynthesis.speaking && isPaused) {
    speechSynthesis.resume();
    isPaused = false;
    positionDisplay && (positionDisplay.innerText = "Playing...");
    updateUI();
    return;
  }

  // If already speaking, do nothing
  if (speechSynthesis.speaking) return;

  utterance = new SpeechSynthesisUtterance(text);
  utterance.rate = speedControl ? parseFloat(speedControl.value) : 1;

  // Voice
  const voices = speechSynthesis.getVoices();
  if (voiceSelect && voiceSelect.value !== "") {
    const v = voices[parseInt(voiceSelect.value, 10)];
    if (v) utterance.voice = v;
  }

  utterance.onstart = () => {
    positionDisplay && (positionDisplay.innerText = "Playing...");
    startProgressTimer(text);
    updateUI();
  };

  utterance.onend = () => {
    positionDisplay && (positionDisplay.innerText = "Finished");
    progressBar && (progressBar.style.width = "100%");
    stopProgressTimer();
    updateUI();
  };

  utterance.onerror = () => {
    positionDisplay && (positionDisplay.innerText = "Error");
    stopProgressTimer();
    updateUI();
  };

  // ✅ NO HIGHLIGHTING LOGIC AT ALL
  speechSynthesis.speak(utterance);
  updateUI();
}

function pausePDF() {
  if (typeof speechSynthesis === "undefined") return;

  if (speechSynthesis.speaking && !isPaused) {
    speechSynthesis.pause();
    isPaused = true;
    positionDisplay && (positionDisplay.innerText = "Paused");
  }
  updateUI();
}

function stopPDF() {
  if (typeof speechSynthesis === "undefined") return;

  speechSynthesis.cancel();
  isPaused = false;
  stopProgressTimer();

  positionDisplay && (positionDisplay.innerText = "Stopped");
  if (progressBar) progressBar.style.width = "0%";
  updateUI();
}

// Rough progress based on text length (no boundary tracking)
function startProgressTimer(text) {
  stopProgressTimer();
  if (!progressBar) return;

  const textLen = (text || "").length;
  const estimatedSeconds = Math.max(10, Math.min(1200, Math.floor(textLen / 14))); // rough estimate
  const start = Date.now();

  progressTimer = setInterval(() => {
    if (!speechSynthesis.speaking || isPaused) return;

    const elapsed = (Date.now() - start) / 1000;
    const pct = Math.min(99, Math.floor((elapsed / estimatedSeconds) * 100));
    progressBar.style.width = pct + "%";
  }, 250);
}

function stopProgressTimer() {
  if (progressTimer) clearInterval(progressTimer);
  progressTimer = null;
}

function updateUI() {
  const hasText = !!(pdfTextEl && (pdfTextEl.value || "").trim());
  const playBtn = document.getElementById("playBtn");
  const pauseBtn = document.getElementById("pauseBtn");
  const stopBtn = document.getElementById("stopBtn");

  if (playBtn) playBtn.disabled = !hasText;
  if (pauseBtn) pauseBtn.disabled = !hasText;
  if (stopBtn) stopBtn.disabled = !hasText;
}

document.addEventListener("DOMContentLoaded", initUI);

window.addEventListener("beforeunload", function () {
  if (typeof speechSynthesis !== "undefined") speechSynthesis.cancel();
});
