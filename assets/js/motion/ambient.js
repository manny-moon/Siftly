/*
 * Ambient sand: the fixed canvas behind every page.
 *
 * - Grains drift on a breeze and part around the cursor.
 * - Scrolling fast whips up extra wind for a moment.
 * - Weather (a delight): body[data-storm] is 0..1 from unread mail. A messy inbox brings a
 *   sandstorm (more grains, more wind); a tidy one gives clear skies. It updates live as you archive.
 * - Footprints (a delight): little paw prints follow the cursor across the sand and fade.
 * - Time of day (a delight): the sky colour follows the visitor's own clock.
 */
(function () {
  'use strict';

  const Siftly = (window.Siftly = window.Siftly || {});

  // Sky follows the local clock even without GSAP: dawn, day, golden hour, dusk, night.
  const hour = new Date().getHours();
  const sky = hour >= 5 && hour < 8 ? 'dawn'
    : hour < 16 && hour >= 8 ? 'day'
      : hour < 19 && hour >= 16 ? 'golden'
        : hour < 21 && hour >= 19 ? 'dusk' : 'night';
  document.documentElement.dataset.sky = sky;

  if (!Siftly.motion) {
    return;
  }
  const gsap = window.gsap;

  document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.querySelector('[data-ambient]');
    if (!canvas || !Siftly.SandField) {
      return;
    }

    let field;
    try {
      field = new Siftly.SandField(canvas, {
        mode: 'ambient',
        count: Siftly.isSmall() ? 1500 : 4000,
        minCount: 600,
        colors: ['#7d5a34', '#9c6c3a', '#bb8445', '#cf9a55'],
        sizeMin: 0.7,
        sizeMax: 1.7,
      });
    } catch (err) {
      return;
    }
    field.scatter();
    Siftly.ambient = field;

    // ----- Weather ---------------------------------------------------------------
    const weather = { storm: 0, base: 0 };
    Siftly.setWeather = (storm, instant) => {
      weather.storm = Math.max(0, Math.min(1, storm));
      weather.base = 10 + weather.storm * 140;
      const vars = {
        wind: weather.base,
        turbulence: 0.06 + weather.storm * 0.55,
        settle: 0.7,
      };
      field.alpha = 0.42 + weather.storm * 0.45;
      if (instant || Siftly.reduced) {
        Object.assign(field.params, vars);
      } else {
        gsap.to(field.params, { ...vars, duration: 2.5, ease: 'sine.inOut', overwrite: 'auto' });
      }
    };
    Siftly.setWeather(parseFloat(document.body.dataset.storm || '0') || 0, true);

    if (Siftly.reduced) {
      field.draw(); // a still scatter of sand, no movement
      return;
    }

    // ----- Scroll wind -----------------------------------------------------------
    let lastY = window.scrollY;
    let lastT = performance.now();
    window.addEventListener('scroll', () => {
      const now = performance.now();
      const v = (window.scrollY - lastY) / Math.max(16, now - lastT); // px per ms
      lastY = window.scrollY;
      lastT = now;
      if (Math.abs(v) > 1.2) {
        gsap.to(field.params, { wind: weather.base + Math.sign(v) * Math.min(600, Math.abs(v) * 220), duration: 0.25, overwrite: 'auto' });
        gsap.to(field.params, { wind: weather.base, duration: 1.6, delay: 0.3, ease: 'sine.out' });
      }
    }, { passive: true });

    // ----- Footprints ------------------------------------------------------------
    const prints = [];
    let travelled = 0;
    let lastPx = null;
    let side = 1;
    window.addEventListener('pointermove', (e) => {
      if (e.pointerType !== 'mouse') {
        return;
      }
      if (lastPx) {
        const dx = e.clientX - lastPx.x;
        const dy = e.clientY - lastPx.y;
        travelled += Math.hypot(dx, dy);
        if (travelled > 46) {
          travelled = 0;
          const angle = Math.atan2(dy, dx);
          side *= -1;
          prints.push({
            x: e.clientX + Math.cos(angle + Math.PI / 2) * 7 * side,
            y: e.clientY + Math.sin(angle + Math.PI / 2) * 7 * side,
            angle,
            life: 1,
          });
          if (prints.length > 26) {
            prints.shift();
          }
        }
      }
      lastPx = { x: e.clientX, y: e.clientY };
    }, { passive: true });

    field.afterDraw = (ctx) => {
      for (let i = prints.length - 1; i >= 0; i--) {
        const p = prints[i];
        p.life -= 0.006;
        if (p.life <= 0) {
          prints.splice(i, 1);
          continue;
        }
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.angle + Math.PI / 2);
        ctx.globalAlpha = p.life * 0.45;
        ctx.fillStyle = '#9c6c3a';
        // one pad and three toes
        [[0, 0, 2.6, 3.4], [-2.6, -4.6, 1, 1.3], [0, -5.6, 1, 1.3], [2.6, -4.6, 1, 1.3]].forEach(([x, y, rx, ry]) => {
          ctx.beginPath();
          ctx.ellipse(x, y, rx, ry, 0, 0, Math.PI * 2);
          ctx.fill();
        });
        ctx.restore();
      }
    };

    field.start();
  });
})();
