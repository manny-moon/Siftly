/*
 * Motion core: one place that every other motion file uses.
 *
 * - Registers the GSAP plugins once.
 * - Runs ONE gsap.ticker loop and lets each canvas add/remove a callback (no competing rAF loops).
 * - Uses gsap.matchMedia() so prefers-reduced-motion swaps in instant changes everywhere.
 * - Pauses the loop when the tab is hidden, and kills named timelines when leaving the page.
 *
 * If GSAP failed to load, Siftly.motion stays false and the app works as plain HTML forms.
 */
(function () {
  'use strict';

  const Siftly = (window.Siftly = window.Siftly || {});
  Siftly.motion = typeof window.gsap !== 'undefined';
  if (!Siftly.motion) {
    return;
  }

  const gsap = window.gsap;
  const plugins = ['ScrollTrigger', 'SplitText', 'Flip', 'Draggable', 'InertiaPlugin', 'Physics2DPlugin',
    'MorphSVGPlugin', 'CustomEase', 'DrawSVGPlugin', 'ScrambleTextPlugin'];
  gsap.registerPlugin(...plugins.map((name) => window[name]).filter(Boolean));

  // "Slump": overshoots a touch, then sags into place like wet sand settling.
  if (window.CustomEase) {
    window.CustomEase.create('slump', 'M0,0 C0.18,0.62 0.32,1.12 0.52,1.06 0.68,1.01 0.8,0.98 1,1');
  }

  // ----- Reduced motion -------------------------------------------------------
  Siftly.reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  Siftly.mm = gsap.matchMedia();
  Siftly.mm.add('(prefers-reduced-motion: reduce)', () => {
    Siftly.reduced = true;
    gsap.globalTimeline.timeScale(1);
    return () => { Siftly.reduced = false; };
  });

  // ----- One shared ticker ----------------------------------------------------
  const loops = new Set();
  let last = performance.now();
  gsap.ticker.add(() => {
    const now = performance.now();
    // Clamp dt so a stalled tab doesn't teleport every grain on its first frame back.
    const dt = Math.min(0.05, (now - last) / 1000);
    last = now;
    loops.forEach((fn) => fn(dt, now));
  });
  Siftly.addLoop = (fn) => { loops.add(fn); return () => loops.delete(fn); };
  Siftly.removeLoop = (fn) => loops.delete(fn);

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      gsap.ticker.sleep();
    } else {
      last = performance.now();
      gsap.ticker.wake();
    }
  });

  // ----- Wait for a calm moment before the big entrances ----------------------
  // Right after a page loads, the browser spends a few frames on fonts, painting and
  // compositing (measured: 100ms, 100ms, then ~275ms frames, even with no animation running).
  // An entrance that starts during those frames stutters, so the monster and headline wait
  // until the page has loaded and four frames in a row have been quick (or 1.2s at most).
  let settled = null;
  Siftly.whenSettled = (fn) => {
    if (!settled) {
      settled = new Promise((resolve) => {
        const begin = () => {
          const t0 = performance.now();
          let last = t0;
          let calm = 0;
          const check = (now) => {
            calm = now - last < 25 ? calm + 1 : 0;
            last = now;
            if (calm >= 4 || now - t0 > 1200) {
              resolve();
            } else {
              requestAnimationFrame(check);
            }
          };
          requestAnimationFrame(check);
        };
        const fonts = document.fonts ? document.fonts.ready : Promise.resolve();
        const loaded = document.readyState === 'complete'
          ? Promise.resolve()
          : new Promise((r) => window.addEventListener('load', r, { once: true }));
        Promise.all([fonts, loaded]).then(begin);
      });
    }
    settled.then(fn);
  };

  // ----- Named timelines, killed on navigation --------------------------------
  const timelines = new Map();
  Siftly.timeline = (name, vars) => {
    if (timelines.has(name)) {
      timelines.get(name).kill();
    }
    const tl = gsap.timeline(vars);
    timelines.set(name, tl);
    return tl;
  };
  window.addEventListener('pagehide', () => {
    timelines.forEach((tl) => tl.kill());
    timelines.clear();
    loops.clear();
    if (window.ScrollTrigger) {
      window.ScrollTrigger.getAll().forEach((st) => st.kill());
    }
  });

  // ----- Shared helpers -------------------------------------------------------
  Siftly.dpr = () => Math.min(2, window.devicePixelRatio || 1);
  Siftly.isSmall = () => window.matchMedia('(max-width: 760px)').matches;
  Siftly.finePointer = () => window.matchMedia('(pointer: fine)').matches;
  Siftly.pointer = { x: -9999, y: -9999, vx: 0, vy: 0, active: false };

  let lastMove = 0;
  window.addEventListener('pointermove', (e) => {
    const p = Siftly.pointer;
    const now = performance.now();
    const dt = Math.max(16, now - lastMove);
    p.vx = (e.clientX - p.x) / dt;
    p.vy = (e.clientY - p.y) / dt;
    p.x = e.clientX;
    p.y = e.clientY;
    p.active = true;
    lastMove = now;
  }, { passive: true });
  document.addEventListener('pointerleave', () => { Siftly.pointer.active = false; });
})();
