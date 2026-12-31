(() => {
  const root = document.documentElement;
  const site = document.querySelector("[data-site]");
  if (!site) return;
  // Tells the inline failsafe in components/obsidian/head that this file arrived.
  window.turanceSite = true;

  const $ = (selector, scope = site) => scope.querySelector(selector);
  const $$ = (selector, scope = site) => [...scope.querySelectorAll(selector)];
  const still = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const finePointer = window.matchMedia("(hover: hover) and (pointer: fine)").matches;
  const clamp = (value, min = 0, max = 1) => Math.min(max, Math.max(min, value));
  let paused = false;

  /* Text preparation ------------------------------------------------------ */
  let letterIndex = 0;
  $$("[data-split]").forEach((line) => {
    // Letters are grouped by word so a line can wrap between words, never inside one.
    const words = line.textContent.trim().split(/\s+/);
    let position = 0;
    line.textContent = "";
    line.setAttribute("aria-hidden", "true");
    line.style.setProperty("--count", words.join("").length);
    words.forEach((word, wordIndex) => {
      const group = document.createElement("span");
      group.className = "tn-word-group";
      [...word].forEach((letter) => {
        const span = document.createElement("span");
        span.className = "tn-letter";
        span.style.setProperty("--i", letterIndex++);
        span.style.setProperty("--n", position++);
        span.textContent = letter;
        group.append(span);
      });
      line.append(group, wordIndex < words.length - 1 ? " " : "");
    });
  });

  const manifesto = $("[data-manifesto]");
  const words = [];
  if (manifesto && !still) {
    // Words light up one by one. Chinese has no spaces, so there each character counts as a word.
    const pattern = /\s+|[\u3400-\u9fff][\u3000-\u303f\uff00-\uffef]*|[^\s\u3400-\u9fff]+/g;
    const copy = [...manifesto.childNodes].flatMap((node) => (node.textContent.match(pattern) || [])
      .map((word) => ({ word, gold: node.nodeType === Node.ELEMENT_NODE && node.hasAttribute("data-gold") })));
    manifesto.textContent = "";
    copy.forEach(({ word, gold }) => {
      if (!word.trim()) {
        manifesto.append(" ");
        return;
      }
      const span = document.createElement("span");
      span.className = gold ? "tn-word tn-word--gold" : "tn-word";
      span.textContent = word;
      words.push(span);
      manifesto.append(span);
    });
  }

  /* Intro counter: first visit of a session only --------------------------- */
  const loader = $("[data-loader]");
  const enter = () => site.classList.add("is-in");
  if (loader && root.classList.contains("tn-intro")) {
    const count = $("[data-loader-count]", loader);
    const bar = $("[data-loader-bar]", loader);
    const started = performance.now();
    const tick = (now) => {
      const value = clamp(Math.round((now - started) / 9), 0, 100);
      count.textContent = value;
      bar.style.transform = `scaleX(${value / 100})`;
      if (value < 100) {
        window.requestAnimationFrame(tick);
        return;
      }
      loader.classList.add("is-done");
      enter();
      window.setTimeout(() => loader.remove(), 1100);
    };
    window.requestAnimationFrame(tick);
    try { sessionStorage.setItem("turance-intro", "1"); } catch (_) { /* Storage unavailable. */ }
  } else {
    loader?.remove();
    window.requestAnimationFrame(enter);
  }

  /* Reveals ---------------------------------------------------------------- */
  const revealTargets = $$("[data-reveal]");
  if (still || !("IntersectionObserver" in window)) {
    revealTargets.forEach((target) => target.classList.add("is-on"));
  } else {
    const revealObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add("is-on");
        revealObserver.unobserve(entry.target);
      });
    }, { threshold: 0.12 });
    revealTargets.forEach((target) => revealObserver.observe(target));
  }

  /* Hero details ----------------------------------------------------------- */
  const slot = $("[data-slot]");
  const slotWords = JSON.parse(slot?.dataset.slot || "[]");
  if (slotWords.length > 1 && !still && typeof slot.animate === "function") {
    let current = 0;
    window.setInterval(() => {
      if (paused || document.hidden || window.scrollY > window.innerHeight) return;
      slot.animate(
        [{ transform: "none", opacity: 1 }, { transform: "translateY(-100%)", opacity: 0 }],
        { duration: 380, easing: "ease-in" },
      ).onfinish = () => {
        current = (current + 1) % slotWords.length;
        slot.textContent = slotWords[current];
        slot.animate(
          [{ transform: "translateY(100%)", opacity: 0 }, { transform: "none", opacity: 1 }],
          { duration: 620, easing: "cubic-bezier(.19,1,.22,1)" },
        );
      };
    }, 2600);
  }

  const clock = $("[data-clock]");
  if (clock) {
    const time = new Intl.DateTimeFormat("en-GB", {
      timeZone: "Africa/Lagos", hour: "2-digit", minute: "2-digit", second: "2-digit",
    });
    const updateClock = () => { clock.textContent = `${clock.dataset.clock} ${time.format(new Date())} WAT`; };
    updateClock();
    window.setInterval(updateClock, 1000);
  }

  const heroContent = $("[data-hero-content]");
  const heroCanvas = $("[data-silk]");
  const heroLines = $$("[data-depth]");
  if (!still && finePointer) {
    window.addEventListener("pointermove", (event) => {
      if (window.scrollY > window.innerHeight) return;
      const x = event.clientX / window.innerWidth - 0.5;
      const y = event.clientY / window.innerHeight - 0.5;
      heroLines.forEach((line) => {
        const depth = Number(line.dataset.depth);
        line.style.transform = `translate(${x * depth}px, ${y * depth * 0.6}px)`;
      });
    }, { passive: true });
  }

  /* Line fields (hero silk and closing aurora) ----------------------------- */
  const lineFields = [];
  function lineField(canvas, options) {
    const context = canvas?.getContext("2d");
    if (!context) return;
    const ratio = Math.min(window.devicePixelRatio || 1, 1.5);
    let width = 0;
    let height = 0;
    let visible = false;
    let frame = null;
    let clockTime = 9000;
    let last = null;

    const draw = (time) => {
      context.clearRect(0, 0, width, height);
      options.before?.(context, width, height, time);
      if (options.glow) context.globalCompositeOperation = "lighter";
      options.x += (options.targetX - options.x) * 0.04;
      options.y += (options.targetY - options.y) * 0.04;
      const count = width < 700 ? 30 : options.count;
      for (let i = 0; i < count; i++) {
        const k = i / count;
        context.beginPath();
        for (let step = 0; step <= 60; step++) {
          const u = step / 60;
          const wave = Math.sin(u * 3.2 + time * 0.00035 + k * 2.4) * height * options.amplitude
            + Math.sin(u * 7 + time * 0.0006 - k * 3) * height * 0.04;
          const pull = Math.exp(-(((u - options.x) * 3) ** 2)) * (options.y - 0.5) * height * 0.5;
          const px = width * (u * 1.1 - 0.05);
          const py = height * (options.top + k * options.spread) + wave + pull + Math.sin(k * 9 + time * 0.0004) * 20;
          if (step) context.lineTo(px, py); else context.moveTo(px, py);
        }
        const alpha = 0.05 + options.alpha * Math.sin(k * Math.PI) ** 3;
        const stroke = context.createLinearGradient(0, 0, width, 0);
        stroke.addColorStop(0, `rgba(155,114,56,${alpha * 0.4})`);
        stroke.addColorStop(0.5, `rgba(246,227,184,${alpha})`);
        stroke.addColorStop(1, `rgba(216,178,115,${alpha * 0.6})`);
        context.strokeStyle = stroke;
        context.lineWidth = 0.6 + Math.sin(k * Math.PI) * 1.2;
        context.stroke();
      }
      context.globalCompositeOperation = "source-over";
      options.after?.(context, width, height, time);
    };
    const loop = (now) => {
      // Advance from frame deltas so pausing resumes exactly where it stopped.
      clockTime += last === null ? 0 : Math.min(now - last, 60);
      last = now;
      draw(clockTime);
      frame = window.requestAnimationFrame(loop);
    };
    const sync = () => {
      const run = visible && !paused && !still && !document.hidden;
      if (run && frame === null) {
        last = null;
        frame = window.requestAnimationFrame(loop);
      } else if (!run && frame !== null) {
        window.cancelAnimationFrame(frame);
        frame = null;
      }
    };
    const resize = () => {
      width = canvas.clientWidth;
      height = canvas.clientHeight;
      canvas.width = width * ratio;
      canvas.height = height * ratio;
      context.setTransform(ratio, 0, 0, ratio, 0, 0);
      draw(clockTime);
    };
    new ResizeObserver(resize).observe(canvas);
    new IntersectionObserver((entries) => {
      visible = entries[entries.length - 1].isIntersecting;
      sync();
    }).observe(canvas);
    document.addEventListener("visibilitychange", sync);
    if (finePointer) {
      canvas.parentElement.addEventListener("pointermove", (event) => {
        const bounds = canvas.getBoundingClientRect();
        options.targetX = (event.clientX - bounds.left) / bounds.width;
        options.targetY = (event.clientY - bounds.top) / bounds.height;
      }, { passive: true });
    }
    lineFields.push(sync);
  }

  const dust = Array.from({ length: 130 }, () => ({
    x: Math.random(), y: Math.random(), radius: Math.random() * 1.6 + 0.3,
    speed: Math.random() * 0.004 + 0.0013, phase: Math.random() * 6.28, dx: 0, dy: 0,
  }));
  const silk = {
    count: 56, x: 0.7, y: 0.4, targetX: 0.7, targetY: 0.4, top: 0.2, spread: 0.46, amplitude: 0.17, alpha: 0.5, glow: true,
    before(context, width, height, time) {
      const glow = context.createRadialGradient(silk.x * width, silk.y * height, 0, silk.x * width, silk.y * height, Math.max(width, height) * 0.45);
      glow.addColorStop(0, "rgba(216,178,115,.16)");
      glow.addColorStop(1, "rgba(216,178,115,0)");
      context.fillStyle = glow;
      context.fillRect(0, 0, width, height);
      context.globalCompositeOperation = "lighter";
      const count = width < 700 ? 14 : 28;
      for (let i = 0; i < count; i++) {
        const k = i / count;
        context.beginPath();
        for (let step = 0; step <= 40; step++) {
          const u = step / 40;
          const px = width * (u * 1.2 - 0.1);
          const py = height * (0.35 + k * 0.4) + Math.sin(u * 2.4 - time * 0.00025 + k * 3) * height * 0.2 + Math.cos(u * 5 + time * 0.0004) * height * 0.03;
          if (step) context.lineTo(px, py); else context.moveTo(px, py);
        }
        context.strokeStyle = `rgba(155,114,56,${0.05 + 0.1 * Math.sin(k * Math.PI)})`;
        context.lineWidth = 2.5;
        context.stroke();
      }
      context.globalCompositeOperation = "source-over";
    },
    after(context, width, height, time) {
      context.globalCompositeOperation = "lighter";
      dust.forEach((mote) => {
        mote.y -= mote.speed * 0.25;
        if (mote.y < -0.02) { mote.y = 1.02; mote.x = Math.random(); }
        let px = mote.x * width;
        let py = mote.y * height;
        const dx = px - silk.x * width;
        const dy = py - silk.y * height;
        const distance = Math.hypot(dx, dy) || 1;
        if (distance < 160) {
          mote.dx += (dx / distance) * (160 - distance) * 0.04;
          mote.dy += (dy / distance) * (160 - distance) * 0.04;
        }
        mote.dx *= 0.94;
        mote.dy *= 0.94;
        px += mote.dx;
        py += mote.dy;
        context.beginPath();
        context.arc(px, py, mote.radius, 0, 6.283);
        context.fillStyle = `rgba(246,227,184,${0.25 + 0.55 * Math.abs(Math.sin(time * 0.0012 + mote.phase))})`;
        context.fill();
      });
      context.globalCompositeOperation = "source-over";
      const fade = context.createLinearGradient(0, height * 0.5, 0, height);
      fade.addColorStop(0, "rgba(7,7,10,0)");
      fade.addColorStop(1, "rgba(7,7,10,1)");
      context.fillStyle = fade;
      context.fillRect(0, 0, width, height);
    },
  };
  lineField(heroCanvas, silk);
  lineField($("[data-aurora]"), {
    count: 44, x: 0.5, y: 0.5, targetX: 0.5, targetY: 0.5, top: 0.05, spread: 0.5, amplitude: 0.12, alpha: 0.3,
  });

  /* Selected work: pinned sideways scroll on roomy screens ------------------ */
  const work = $("[data-work]");
  const pin = $("[data-work-pin]");
  const track = $("[data-work-track]");
  const progress = $("[data-work-progress]");
  const cards = $$("[data-work-card]");
  let pinned = false;
  let travel = 0;

  function layoutWork() {
    if (!work) return;
    pinned = !still && window.innerWidth > 900 && window.innerHeight >= 600;
    work.classList.toggle("is-pinned", pinned);
    if (pinned) {
      travel = Math.max(0, track.scrollWidth - document.documentElement.clientWidth);
      work.style.height = `${window.innerHeight + travel}px`;
    } else {
      work.style.height = "";
      track.style.transform = "";
      travel = 0;
    }
  }
  function tintWork(index) {
    const accent = cards[index]?.style.getPropertyValue("--accent");
    if (accent) work.style.setProperty("--work-accent", accent);
  }
  track?.addEventListener("scroll", () => {
    if (pinned) return;
    const range = track.scrollWidth - track.clientWidth;
    tintWork(Math.round(clamp(track.scrollLeft / range || 0) * (cards.length - 1)));
  }, { passive: true });
  // A card reached by keyboard may sit off-screen, so scroll the page to it.
  cards.forEach((card) => card.addEventListener("focus", () => {
    if (!pinned || !card.matches(":focus-visible")) return;
    pin.scrollLeft = 0;
    const start = work.getBoundingClientRect().top + window.scrollY;
    window.scrollTo({ top: start + clamp(card.offsetLeft - cards[0].offsetLeft, 0, travel) });
  }));

  /* Stacked service panels: a panel reached by keyboard may sit under later ones */
  const panels = $$("[data-stack] > *");
  panels.forEach((panel, index) => panel.addEventListener("focusin", (event) => {
    if (getComputedStyle(panel).position !== "sticky" || !event.target.matches(":focus-visible")) return;
    const start = panel.parentElement.getBoundingClientRect().top + window.scrollY;
    const gap = parseFloat(getComputedStyle(panel.parentElement).rowGap) || 0;
    const before = panels.slice(0, index).reduce((sum, item) => sum + item.offsetHeight + gap, 0);
    window.scrollTo({ top: start + before - (parseFloat(getComputedStyle(panel).top) || 0) });
  }));

  /* Approach --------------------------------------------------------------- */
  const steps = $$("[data-step]");
  const stepNumber = $("[data-step-number]");
  const stepName = $("[data-step-name]");
  if (steps.length && "IntersectionObserver" in window) {
    const stepObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const active = steps.indexOf(entry.target);
        steps.forEach((step, index) => step.classList.toggle("is-on", index <= active));
        stepNumber.textContent = String(active + 1).padStart(2, "0");
        stepName.textContent = $("h3", entry.target).textContent;
      });
    }, { rootMargin: "-45% 0px -45% 0px" });
    steps.forEach((step) => stepObserver.observe(step));
  }

  /* Testimonials: the progress bar's own animation drives the rotation ------ */
  const quotes = $("[data-quotes]");
  if (quotes) {
    const slides = $$("[data-quote]", quotes);
    const bar = $("[data-quote-bar]", quotes);
    let active = 0;
    const show = (index) => {
      active = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => slide.classList.toggle("is-on", i === active));
      bar.classList.remove("is-running");
      void bar.offsetWidth;
      if (!still) bar.classList.add("is-running");
    };
    quotes.classList.add("is-carousel");
    $("[data-quote-nav]", quotes).hidden = false;
    $("[data-quote-previous]", quotes).addEventListener("click", () => show(active - 1));
    $("[data-quote-next]", quotes).addEventListener("click", () => show(active + 1));
    bar.addEventListener("animationend", () => show(active + 1));
    new IntersectionObserver((entries) => {
      quotes.classList.toggle("is-visible", entries[entries.length - 1].isIntersecting);
    }, { threshold: 0.2 }).observe(quotes);
    show(0);
  }

  /* Pause control ----------------------------------------------------------- */
  const pauseButton = $("[data-pause]");
  if (pauseButton && !still) {
    const pauseLabel = pauseButton.textContent;
    pauseButton.hidden = false;
    pauseButton.addEventListener("click", () => {
      paused = !paused;
      site.classList.toggle("is-paused", paused);
      pauseButton.textContent = paused ? pauseButton.dataset.resumeLabel : pauseLabel;
      lineFields.forEach((sync) => sync());
    });
  }

  /* Scroll-linked state ------------------------------------------------------ */
  const header = $("[data-header]");
  let lastY = window.scrollY;
  let scrollQueued = false;
  function onScroll() {
    scrollQueued = false;
    const y = window.scrollY;
    const viewport = window.innerHeight;
    header.classList.toggle("is-solid", y > 40);
    if (Math.abs(y - lastY) > 4) {
      header.classList.toggle("is-hidden", y > lastY && y > 400);
      lastY = y;
    }
    if (!still && heroContent && y < viewport * 1.1) {
      heroContent.style.transform = `translateY(${y * -0.12}px)`;
      heroContent.style.opacity = clamp(1 - y / (viewport * 0.75));
      heroCanvas.style.transform = `scale(${1 + (y / viewport) * 0.18})`;
    }
    if (pinned) {
      const amount = clamp(-work.getBoundingClientRect().top / (travel || 1));
      track.style.transform = `translate3d(${-amount * travel}px, 0, 0)`;
      progress.style.transform = `scaleX(${amount})`;
      tintWork(Math.round(amount * (cards.length - 1)));
    }
    if (words.length) {
      const bounds = manifesto.getBoundingClientRect();
      const lit = Math.round(clamp((viewport * 0.85 - bounds.top) / (bounds.height + viewport * 0.3)) * words.length);
      words.forEach((word, index) => word.classList.toggle("is-on", index < lit));
    }
  }
  const queueScroll = () => {
    if (scrollQueued) return;
    scrollQueued = true;
    window.requestAnimationFrame(onScroll);
  };
  const relayout = () => { layoutWork(); queueScroll(); };
  layoutWork();
  onScroll();
  window.addEventListener("scroll", queueScroll, { passive: true });
  window.addEventListener("resize", relayout);
  window.addEventListener("load", relayout);

  const salesBar = document.querySelector("[data-mobile-sales-bar]");
  if (salesBar) {
    const syncSalesBar = () => salesBar.classList.toggle("is-visible", window.scrollY > 420);
    syncSalesBar();
    window.addEventListener("scroll", syncSalesBar, { passive: true });
  }

  /* Pointer flourishes -------------------------------------------------------- */
  if (finePointer && !still) {
    const ring = $("[data-cursor-ring]");
    const dot = $("[data-cursor-dot]");
    const peek = $("[data-peek]");
    const icons = [
      '<circle cx="50" cy="50" r="30"/><path d="M20 50h60M50 20v60"/>',
      '<rect x="18" y="26" width="64" height="44" rx="6"/><path d="M18 38h64M40 82h20M50 70v12"/>',
      '<rect x="32" y="14" width="36" height="72" rx="8"/><path d="M45 76h10"/>',
      '<path d="M20 30l15 20-15 20M45 70h35"/>',
      '<path d="M50 14l10 26 28 2-22 18 8 28-24-16-24 16 8-28-22-18 28-2z"/>',
    ];
    let x = 0;
    let y = 0;
    let ringX = 0;
    let ringY = 0;
    let peekX = 0;
    let peekY = 0;
    let frame = null;
    const follow = () => {
      ringX += (x - ringX) * 0.18;
      ringY += (y - ringY) * 0.18;
      peekX += (x - peekX) * 0.1;
      peekY += (y - peekY) * 0.1;
      ring.style.transform = `translate(${ringX}px, ${ringY}px)`;
      peek.style.transform = `translate(${peekX}px, ${peekY}px) rotate(${(x - peekX) * 0.05}deg)`;
      const settled = Math.abs(x - peekX) < 0.2 && Math.abs(y - peekY) < 0.2;
      frame = settled ? null : window.requestAnimationFrame(follow);
    };
    window.addEventListener("pointermove", (event) => {
      if (event.pointerType !== "mouse") return;
      x = event.clientX;
      y = event.clientY;
      if (!root.classList.contains("tn-cursor")) {
        root.classList.add("tn-cursor");
        ringX = peekX = x;
        ringY = peekY = y;
      }
      dot.style.transform = `translate(${x}px, ${y}px)`;
      if (frame === null) frame = window.requestAnimationFrame(follow);
    }, { passive: true });
    document.addEventListener("pointerover", (event) => {
      // Embedded pages swallow pointer events, so hand the native cursor back.
      if (event.target.closest("iframe")) root.classList.remove("tn-cursor");
      ring.classList.toggle("is-quiet", Boolean(event.target.closest("input, textarea, select")));
      ring.classList.toggle("is-large", Boolean(event.target.closest("a, button, summary")));
      const row = event.target.closest("[data-peek-icon]");
      peek.classList.toggle("is-on", Boolean(row));
      if (row) peek.innerHTML = `<svg viewBox="0 0 100 100">${icons[Number(row.dataset.peekIcon)] || ""}</svg>`;
    });
    document.documentElement.addEventListener("pointerleave", () => root.classList.remove("tn-cursor"));

    $$("[data-magnet]").forEach((magnet) => {
      magnet.addEventListener("pointermove", (event) => {
        const bounds = magnet.getBoundingClientRect();
        magnet.style.transform = `translate(${(event.clientX - bounds.left - bounds.width / 2) * 0.3}px, ${(event.clientY - bounds.top - bounds.height / 2) * 0.3}px)`;
      });
      magnet.addEventListener("pointerleave", () => { magnet.style.transform = ""; });
    });
    cards.forEach((card) => {
      const panel = card.firstElementChild;
      card.addEventListener("pointermove", (event) => {
        const bounds = card.getBoundingClientRect();
        const tiltY = ((event.clientX - bounds.left) / bounds.width - 0.5) * 7;
        const tiltX = ((event.clientY - bounds.top) / bounds.height - 0.5) * -7;
        panel.style.transform = `rotateY(${tiltY}deg) rotateX(${tiltX}deg)`;
      });
      card.addEventListener("pointerleave", () => { panel.style.transform = ""; });
    });
  }

  /* Conversion events, same shape as the other public pages -------------------- */
  document.addEventListener("click", (event) => {
    const link = event.target.closest("[data-conversion]");
    if (!link) return;
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
      event: "conversion_intent",
      conversion_name: link.getAttribute("data-conversion"),
      destination: link.getAttribute("href") || "",
      page_path: window.location.pathname,
    });
  });
})();
