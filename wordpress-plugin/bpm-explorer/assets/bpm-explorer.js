(function () {
  var root = document.getElementById("bpm-explorer-root");
  if (!root) return;

  var slider = root.querySelector("#bpmx-slider");
  var sliderValueEl = root.querySelector("#bpmx-slider-value");
  var statusEl = root.querySelector("#bpmx-filter-status");
  var rangeTabs = Array.prototype.slice.call(root.querySelectorAll("[data-range-tab]"));
  var langTabs = Array.prototype.slice.call(root.querySelectorAll("[data-lang-tab]"));
  var cards = Array.prototype.slice.call(root.querySelectorAll("[data-bpm-card]"));

  var activeRange = "all";
  var activeLang = "all";
  var sliderBpm = null;

  // Web Audio API Metronome State
  var audioCtx = null;
  var timerId = null;
  var playingCardId = null;
  var beatIndex = 0;

  function ensureAudioContext() {
    if (!audioCtx) {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      if (Ctx) audioCtx = new Ctx();
    }
    if (audioCtx && audioCtx.state === "suspended") {
      audioCtx.resume();
    }
    return audioCtx;
  }

  function playClick(isAccent) {
    var ctx = ensureAudioContext();
    if (!ctx) return;

    var now = ctx.currentTime;
    var osc = ctx.createOscillator();
    var gain = ctx.createGain();

    osc.type = isAccent ? "triangle" : "sine";
    osc.frequency.setValueAtTime(isAccent ? 1050 : 720, now);
    osc.frequency.exponentialRampToValueAtTime(isAccent ? 320 : 240, now + 0.045);

    gain.gain.setValueAtTime(isAccent ? 0.35 : 0.18, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.06);

    osc.connect(gain);
    gain.connect(ctx.destination);

    osc.start(now);
    osc.stop(now + 0.065);
  }

  function stopMetronome() {
    if (timerId) {
      clearInterval(timerId);
      timerId = null;
    }
    if (playingCardId) {
      var prevBtn = root.querySelector('[data-beat-btn="' + playingCardId + '"]');
      if (prevBtn) {
        prevBtn.classList.remove("is-playing");
        var bpm = prevBtn.getAttribute("data-bpm");
        var dot = prevBtn.querySelector(".bpmx-pulse-dot");
        if (dot) dot.classList.remove("is-flash");
        var txt = prevBtn.querySelector(".bpmx-beat-label");
        if (txt) txt.textContent = "試聽節拍 (" + bpm + " BPM)";
      }
    }
    playingCardId = null;
    beatIndex = 0;
  }

  function startMetronome(cardId, bpm) {
    if (playingCardId === cardId) {
      stopMetronome();
      return;
    }
    stopMetronome();

    var btn = root.querySelector('[data-beat-btn="' + cardId + '"]');
    if (!btn) return;

    playingCardId = cardId;
    beatIndex = 0;
    btn.classList.add("is-playing");
    var txt = btn.querySelector(".bpmx-beat-label");
    if (txt) txt.textContent = "停止節拍 (" + bpm + " BPM)";

    var intervalMs = Math.round(60000 / bpm);

    function tick() {
      var isAccent = beatIndex % 4 === 0;
      playClick(isAccent);
      var dot = btn.querySelector(".bpmx-pulse-dot");
      if (dot) {
        dot.classList.add("is-flash");
        setTimeout(function () {
          dot.classList.remove("is-flash");
        }, Math.min(140, intervalMs * 0.45));
      }
      beatIndex += 1;
    }

    tick();
    timerId = setInterval(tick, intervalMs);
  }

  function applyFilters() {
    var visibleCount = 0;
    var gapMode = false;

    if (sliderBpm !== null && sliderBpm > 150 && sliderBpm < 160) {
      gapMode = true;
    }

    cards.forEach(function (card) {
      var id = card.getAttribute("data-bpm-card");
      var minBpm = Number(card.getAttribute("data-min-bpm"));
      var maxBpm = Number(card.getAttribute("data-max-bpm"));
      var show = true;

      if (activeRange !== "all") {
        show = id === activeRange;
      } else if (sliderBpm !== null) {
        if (gapMode) {
          show = id === "bpm-130-150" || id === "bpm-160-180";
        } else {
          show = sliderBpm >= minBpm && sliderBpm <= maxBpm;
        }
      }

      if (show) {
        card.classList.remove("is-hidden");
        visibleCount += 1;
      } else {
        card.classList.add("is-hidden");
        if (playingCardId === id) stopMetronome();
      }

      var groups = card.querySelectorAll("[data-lang-group]");
      groups.forEach(function (grp) {
        var lang = grp.getAttribute("data-lang-group");
        if (activeLang === "all" || lang === activeLang) {
          grp.classList.remove("is-hidden");
        } else {
          grp.classList.add("is-hidden");
        }
      });
    });

    if (statusEl) {
      if (activeRange !== "all") {
        var activeBtn = root.querySelector('[data-range-tab="' + activeRange + '"]');
        statusEl.textContent = "目前顯示區間：" + (activeBtn ? activeBtn.textContent : activeRange) + "（共 " + visibleCount + " 個區間卡片）";
      } else if (sliderBpm !== null) {
        statusEl.textContent = gapMode
          ? "目前滑桿為 " + sliderBpm + " BPM（介於 150 與 160 之間），為您顯示最接近的 2 個區間。"
          : "目前依滑桿 " + sliderBpm + " BPM 篩選，共顯示 " + visibleCount + " 個符合區間。";
      } else {
        statusEl.textContent = "目前顯示全部 6 個 BPM 音樂區間（60 – 180 BPM）。";
      }
    }
  }

  rangeTabs.forEach(function (tab) {
    tab.addEventListener("click", function () {
      activeRange = tab.getAttribute("data-range-tab");
      sliderBpm = null;
      rangeTabs.forEach(function (t) {
        t.classList.toggle("is-active", t === tab);
      });
      if (activeRange === "all") {
        if (sliderValueEl) sliderValueEl.textContent = "全部區間 (60 – 180 BPM)";
      } else {
        var typical = tab.getAttribute("data-typical-bpm");
        if (slider && typical) slider.value = typical;
        if (sliderValueEl && typical) sliderValueEl.textContent = typical + " BPM（區間篩選）";
      }
      applyFilters();
    });
  });

  langTabs.forEach(function (tab) {
    tab.addEventListener("click", function () {
      activeLang = tab.getAttribute("data-lang-tab");
      langTabs.forEach(function (t) {
        t.classList.toggle("is-active", t === tab);
      });
      applyFilters();
    });
  });

  if (slider) {
    slider.addEventListener("input", function () {
      sliderBpm = Number(slider.value);
      activeRange = "all";
      rangeTabs.forEach(function (t) {
        t.classList.toggle("is-active", t.getAttribute("data-range-tab") === "all");
      });
      if (sliderValueEl) sliderValueEl.textContent = sliderBpm + " BPM";
      applyFilters();
    });
  }

  root.addEventListener("click", function (e) {
    var beatBtn = e.target.closest("[data-beat-btn]");
    if (beatBtn) {
      var id = beatBtn.getAttribute("data-beat-btn");
      var bpm = Number(beatBtn.getAttribute("data-bpm"));
      if (id && bpm) startMetronome(id, bpm);
    }
  });
})();
