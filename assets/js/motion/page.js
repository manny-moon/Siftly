/*
 * Page motion: the parts of each screen that move once, on load or on scroll.
 *
 * - Headline: SplitText reveals it word by word, then the panels stagger in.
 * - Dashboard: numbers count up, the week's bars grow when scrolled into view (ScrollTrigger),
 *   the dune layers drift at different speeds (parallax), and the streak hourglass is drawn
 *   with DrawSVG and drains in real time.
 * - Deals: promo codes unscramble (ScrambleText); deals ending soon get "dug up" from the sand.
 *
 * Content is visible by default in the HTML; animations only start from a hidden state once
 * JavaScript has confirmed it can run them, and reduced motion skips straight to the end.
 */
(function () {
  'use strict';

  const Siftly = (window.Siftly = window.Siftly || {});
  if (!Siftly.motion) {
    return;
  }
  const gsap = window.gsap;

  document.addEventListener('DOMContentLoaded', () => {
    hourglass();
    if (Siftly.reduced) {
      return;
    }
    headline();
    counters();
    weekBars();
    dunes();
    codes();
    digUp();
  });

  function headline() {
    const tl = Siftly.timeline('page-in', { paused: true });
    Siftly.whenSettled(() => tl.play());
    const h = document.querySelector('[data-split]');
    if (h && window.SplitText) {
      const split = new window.SplitText(h, { type: 'words', wordsClass: 'split-word' });
      tl.from(split.words, { yPercent: 60, opacity: 0, duration: 0.7, ease: 'expo.out', stagger: 0.045 });
    }
    const panels = document.querySelectorAll('[data-reveal]');
    if (panels.length) {
      tl.from(panels, { y: 18, opacity: 0, duration: 0.5, ease: 'expo.out', stagger: 0.06, clearProps: 'transform,opacity' }, h ? '-=0.45' : 0);
    }
  }

  function counters() {
    document.querySelectorAll('[data-count]').forEach((el, i) => {
      const end = parseInt(el.dataset.count, 10) || 0;
      if (end === 0) {
        return;
      }
      const obj = { v: 0 };
      gsap.to(obj, {
        v: end, duration: 0.9, delay: 0.25 + i * 0.08, ease: 'power3.out',
        onUpdate: () => { el.textContent = Math.round(obj.v); },
      });
    });
  }

  function weekBars() {
    const chart = document.querySelector('[data-week-chart]');
    if (!chart || !window.ScrollTrigger) {
      return;
    }
    gsap.from(chart.querySelectorAll('.bar'), {
      scaleY: 0, duration: 0.7, ease: 'expo.out', stagger: 0.035,
      scrollTrigger: { trigger: chart, start: 'top 85%', once: true },
    });
  }

  function dunes() {
    const svg = document.querySelector('.horizon [data-dunes]');
    if (!svg || !window.ScrollTrigger) {
      return;
    }
    svg.querySelectorAll('[data-depth]').forEach((layer) => {
      const depth = parseFloat(layer.dataset.depth);
      gsap.to(layer, {
        y: depth * 120,
        ease: 'none',
        scrollTrigger: { trigger: '.horizon', start: 'top top', end: 'bottom top', scrub: 0.4 },
      });
    });
    // A slow, constant drift so the horizon feels alive even when nobody scrolls.
    gsap.to(svg.querySelector('.dune-far'), { x: -24, duration: 14, ease: 'sine.inOut', yoyo: true, repeat: -1 });
    gsap.to(svg.querySelector('.dune-mid'), { x: 18, duration: 11, ease: 'sine.inOut', yoyo: true, repeat: -1 });
  }

  /** Streak hourglass: top bulb = what's left of today. Drains live and refills at midnight. */
  function hourglass() {
    const svg = document.querySelector('[data-hourglass]');
    if (!svg) {
      return;
    }
    const top = svg.querySelector('[data-sand-top]');
    const bottom = svg.querySelector('[data-sand-bottom]');
    const stream = svg.querySelector('[data-stream]');
    const levelFor = () => {
      const now = new Date();
      const midnight = new Date(now);
      midnight.setHours(24, 0, 0, 0);
      return (midnight - now) / 86400000; // share of the day left
    };
    const place = (left) => {
      const filled = 46 * (1 - left);
      top.setAttribute('y', (14 + filled).toFixed(2));
      bottom.setAttribute('y', (106 - filled).toFixed(2));
    };
    place(levelFor());
    if (Siftly.reduced) {
      return;
    }
    if (window.DrawSVGPlugin) {
      gsap.from(svg.querySelectorAll('[data-glass], [data-frame]'), { drawSVG: 0, duration: 1.2, ease: 'power2.inOut', stagger: 0.15 });
    }
    gsap.to(stream, { strokeDashoffset: -12, duration: 0.6, ease: 'none', repeat: -1 });
    let lastLeft = levelFor();
    gsap.delayedCall(30, function tick() {
      const left = levelFor();
      if (left > lastLeft + 0.5) {
        // Midnight: flip the glass and refill.
        gsap.fromTo(svg, { rotation: 0 }, { rotation: 180, duration: 0.8, ease: 'slump', transformOrigin: '50% 50%', onComplete: () => gsap.set(svg, { rotation: 0 }) });
      }
      place(left);
      lastLeft = left;
      gsap.delayedCall(30, tick);
    });
  }

  /** Promo codes scramble into view, a little like sand settling into letters. */
  function codes() {
    if (!window.ScrambleTextPlugin) {
      return;
    }
    const els = document.querySelectorAll('[data-scramble] [data-code-text]');
    els.forEach((el, i) => {
      const code = el.textContent.trim();
      gsap.to(el, {
        duration: 0.9,
        delay: 0.3 + Math.min(i, 8) * 0.07,
        scrambleText: { text: code, chars: 'ABCDEFGHJKLMNPQRSTUVWXYZ0123456789', revealDelay: 0.25, speed: 0.6 },
      });
    });
  }

  /**
   * Delight: deals that end within two days are "dug up" by the monster: they rise out of
   * a little drift of sand. The rest stay calmly buried in the list.
   */
  function digUp() {
    const list = document.querySelectorAll('[data-dig]');
    list.forEach((deal, i) => {
      gsap.from(deal, {
        clipPath: 'inset(100% 0 0 0)',
        y: 14,
        duration: 0.8,
        delay: 0.2 + i * 0.12,
        ease: 'slump',
        clearProps: 'clipPath,transform',
      });
      const grains = document.createElement('span');
      grains.className = 'dig-grains';
      grains.setAttribute('aria-hidden', 'true');
      deal.appendChild(grains);
      for (let g = 0; g < 14; g++) {
        const dot = document.createElement('i');
        grains.appendChild(dot);
        gsap.fromTo(dot, { x: 0, y: 0, opacity: 1 }, {
          physics2D: { velocity: 90 + Math.random() * 120, angle: 200 + Math.random() * 140, gravity: 500 },
          opacity: 0,
          duration: 1.1,
          delay: 0.35 + i * 0.12,
          ease: 'none',
        });
      }
    });
  }
})();
