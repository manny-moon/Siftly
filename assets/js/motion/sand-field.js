/*
 * SandField: thousands of sand grains on one Canvas 2D, cheap enough for 60fps.
 *
 * How it stays fast:
 * - Grain data lives in typed arrays (position, velocity, home position, size, phase),
 *   not in thousands of objects, and is never tweened grain by grain.
 * - GSAP tweens only a handful of shared values in `params` (assemble, wind, turbulence,
 *   settle, swirl, leak, breathe). Every frame, step() reads them and moves all grains.
 * - Grains are stored grouped by colour, so drawing changes fillStyle 4 times per frame,
 *   not 4,000 times.
 * - devicePixelRatio is capped at 2, the field pauses off screen, and if frames get slow
 *   the active grain count drops automatically.
 *
 * Two modes:
 *   'ambient'  grains drift with the wind across the page and dodge the cursor
 *   'home'     grains spring toward home positions (the monster's silhouette)
 */
(function () {
  'use strict';

  const Siftly = (window.Siftly = window.Siftly || {});
  const TAU = Math.PI * 2;

  class SandField {
    constructor(canvas, options = {}) {
      this.canvas = canvas;
      this.ctx = canvas.getContext('2d', { alpha: true });
      if (!this.ctx) {
        throw new Error('Canvas 2D is not available');
      }
      this.mode = options.mode || 'ambient';
      this.colors = options.colors || ['#e9c47f', '#d6a058', '#b77d3d', '#8a5a2b'];
      this.alpha = options.alpha ?? 1;
      this.minCount = options.minCount ?? 300;
      this.sizeMin = options.sizeMin ?? 1;
      this.sizeMax = options.sizeMax ?? 2;
      this.time = 0;
      this.frameCost = 16;
      this.slowFrames = 0;
      this.onScreen = true;
      this.running = false;

      // Shared values that GSAP tweens. step() reads these every frame.
      this.params = {
        assemble: 1,    // 0 = grains ignore home, 1 = grains pulled fully home
        wind: 0,        // sideways push, px/s²
        turbulence: 0.2, // random jitter strength
        settle: 1,      // damping: higher = grains calm down faster
        swirl: 0,       // thrilled: grains orbit their homes
        leak: 0,        // worried: share of grains that drip off and sag
        breathe: 0,     // calm: gentle rise and fall of the whole body
        gravity: 0,
        reveal: 1,      // home mode: grains whose order is above this wait unseen (the entrance)
      };

      this.allocate(options.count || 1000);
      this.resize();

      this.loop = (dt) => this.frame(dt);
      if ('IntersectionObserver' in window) {
        this.observer = new IntersectionObserver((entries) => {
          this.onScreen = entries[0].isIntersecting;
        });
        this.observer.observe(canvas);
      }
      this.onResize = () => this.resize();
      window.addEventListener('resize', this.onResize);
    }

    allocate(count) {
      this.count = count;
      this.active = count;
      this.x = new Float32Array(count);
      this.y = new Float32Array(count);
      this.vx = new Float32Array(count);
      this.vy = new Float32Array(count);
      this.hx = new Float32Array(count);
      this.hy = new Float32Array(count);
      this.size = new Float32Array(count);
      this.phase = new Float32Array(count);
      this.order = new Float32Array(count); // 0..1, when each grain joins in during the entrance
      // Grains are stored in colour order; ranges[b] = [start, end) for colour b.
      this.ranges = [];
      const per = Math.ceil(count / this.colors.length);
      for (let b = 0; b < this.colors.length; b++) {
        this.ranges.push([b * per, Math.min(count, (b + 1) * per)]);
      }
      for (let i = 0; i < count; i++) {
        this.size[i] = this.sizeMin + Math.random() * (this.sizeMax - this.sizeMin);
        this.phase[i] = Math.random();
      }
    }

    resize() {
      const rect = this.canvas.getBoundingClientRect();
      const dpr = Siftly.dpr();
      this.width = Math.max(1, rect.width);
      this.height = Math.max(1, rect.height);
      this.canvas.width = Math.round(this.width * dpr);
      this.canvas.height = Math.round(this.height * dpr);
      this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      if (this.onResized) {
        this.onResized(this.width, this.height);
      }
    }

    /** Scatter grains randomly over the canvas (ambient mode start). */
    scatter() {
      for (let i = 0; i < this.count; i++) {
        this.x[i] = Math.random() * this.width;
        this.y[i] = Math.random() * this.height;
        this.vx[i] = 0;
        this.vy[i] = 0;
      }
    }

    /**
     * Give every grain a home. `points` is [{x, y, shade}] in canvas px; shade 0..1 picks
     * the colour (lighter on top, darker below), and grains are re-ordered into colour groups.
     */
    setHomes(points, jumpThere = false) {
      const buckets = this.colors.map(() => []);
      points.forEach((p) => {
        const b = Math.max(0, Math.min(this.colors.length - 1, Math.floor(p.shade * this.colors.length)));
        buckets[b].push(p);
      });
      let i = 0;
      this.ranges = buckets.map((list) => {
        const start = i;
        list.forEach((p) => {
          if (i < this.count) {
            this.hx[i] = p.x;
            this.hy[i] = p.y;
            if (jumpThere) {
              this.x[i] = p.x;
              this.y[i] = p.y;
            }
            i++;
          }
        });
        return [start, i];
      });
      this.active = i;
    }

    /** Entrance order: grains near the ground go first, so the shape piles up from the bottom. */
    orderFromGround() {
      let top = Infinity;
      let bottom = -Infinity;
      for (let i = 0; i < this.active; i++) {
        top = Math.min(top, this.hy[i]);
        bottom = Math.max(bottom, this.hy[i]);
      }
      const range = bottom - top || 1;
      for (let i = 0; i < this.count; i++) {
        this.order[i] = 0.85 * (1 - (this.hy[i] - top) / range) + 0.15 * Math.random();
      }
    }

    start() {
      if (!this.running) {
        this.running = true;
        Siftly.addLoop(this.loop);
      }
    }

    stop() {
      this.running = false;
      Siftly.removeLoop(this.loop);
    }

    destroy() {
      this.stop();
      window.removeEventListener('resize', this.onResize);
      if (this.observer) {
        this.observer.disconnect();
      }
    }

    frame(dt) {
      if (!this.onScreen) {
        return;
      }
      const t0 = performance.now();
      this.time += dt;
      this.step(dt);
      this.draw();
      this.adapt(performance.now() - t0, dt);
    }

    /** If frames are slow for a couple of seconds, run with fewer grains. */
    adapt(cost, dt) {
      this.frameCost = this.frameCost * 0.95 + cost * 0.05;
      if (dt > 0.024 && this.frameCost > 6) {
        this.slowFrames++;
      } else {
        this.slowFrames = Math.max(0, this.slowFrames - 1);
      }
      if (this.slowFrames > 90 && this.active > this.minCount) {
        this.active = Math.max(this.minCount, Math.floor(this.active * 0.8));
        this.slowFrames = 0;
      }
    }

    step(dt) {
      if (this.mode === 'home') {
        this.stepHome(dt);
      } else {
        this.stepAmbient(dt);
      }
    }

    stepAmbient(dt) {
      const p = this.params;
      const w = this.width;
      const h = this.height;
      const ptr = Siftly.pointer;
      const repel = 90;
      const repel2 = repel * repel;
      const t = this.time;
      const damp = Math.exp(-p.settle * dt);
      const ratio = this.active / this.count;

      for (const [start, end] of this.ranges) {
        const stop = start + Math.floor((end - start) * ratio);
        for (let i = start; i < stop; i++) {
          const ph = this.phase[i];
          // A slow sine "breeze" per grain plus the global wind and some jitter.
          let ax = p.wind * (0.6 + ph * 0.8) + Math.sin(t * 0.6 + ph * TAU) * 6;
          let ay = Math.cos(t * 0.45 + ph * 9) * 4 + p.gravity;
          ax += (Math.random() - 0.5) * p.turbulence * 120;
          ay += (Math.random() - 0.5) * p.turbulence * 60;

          if (ptr.active) {
            const dx = this.x[i] - ptr.x;
            const dy = this.y[i] - ptr.y;
            const d2 = dx * dx + dy * dy;
            if (d2 < repel2 && d2 > 0.01) {
              const f = (1 - d2 / repel2) * 900;
              const d = Math.sqrt(d2);
              ax += (dx / d) * f;
              ay += (dy / d) * f;
            }
          }

          this.vx[i] = (this.vx[i] + ax * dt) * damp;
          this.vy[i] = (this.vy[i] + ay * dt) * damp;
          this.x[i] += this.vx[i] * dt * (0.5 + ph);
          this.y[i] += this.vy[i] * dt;

          // Wrap around the edges so the field never runs dry.
          if (this.x[i] > w + 4) this.x[i] = -4;
          else if (this.x[i] < -4) this.x[i] = w + 4;
          if (this.y[i] > h + 4) this.y[i] = -4;
          else if (this.y[i] < -4) this.y[i] = h + 4;
        }
      }
    }

    stepHome(dt) {
      const p = this.params;
      const t = this.time;
      const cx = this.centerX ?? this.width / 2;
      const ground = this.groundY ?? this.height;
      const k = 60 * p.assemble;               // spring strength toward home
      const damp = Math.exp(-(4 + p.settle * 6) * dt);
      const breathe = 1 + Math.sin(t * 1.6) * 0.018 * p.breathe;

      const reveal = p.reveal;
      for (const [start, end] of this.ranges) {
        for (let i = start; i < end && i < this.active; i++) {
          if (this.order[i] > reveal) {
            continue; // not its turn yet: it waits, unseen, at its starting spot
          }
          const ph = this.phase[i];
          // Home, moved by mood: breathing scales up from the ground; swirl orbits.
          let tx = this.hx[i];
          let ty = ground - (ground - this.hy[i]) * breathe;
          if (p.swirl > 0) {
            const a = t * (2 + ph * 2) + ph * TAU;
            const r = p.swirl * (3 + ph * 9);
            tx += Math.cos(a) * r;
            ty += Math.sin(a) * r * 0.6;
          }

          // Worried: some grains lose their grip, drip down, then climb back home.
          const leaking = ph < p.leak && ((t * 0.25 + ph * 7) % 1) < 0.55;
          let ax;
          let ay;
          if (leaking) {
            ax = (tx - this.x[i]) * 2 + (cx - this.x[i]) * -0.4;
            ay = 140 + ph * 160;
          } else {
            ax = (tx - this.x[i]) * k;
            ay = (ty - this.y[i]) * k + p.gravity;
          }
          ax += p.wind;
          ax += (Math.random() - 0.5) * p.turbulence * 200;
          ay += (Math.random() - 0.5) * p.turbulence * 200;

          this.vx[i] = (this.vx[i] + ax * dt) * damp;
          this.vy[i] = (this.vy[i] + ay * dt) * damp;
          this.x[i] += this.vx[i] * dt;
          this.y[i] += this.vy[i] * dt;
          if (this.y[i] > ground + 2) {
            this.y[i] = ground + 2;
            this.vy[i] *= -0.2;
          }
        }
      }
    }

    draw() {
      const ctx = this.ctx;
      ctx.clearRect(0, 0, this.width, this.height);
      ctx.globalAlpha = this.alpha;
      const ratio = this.mode === 'ambient' ? this.active / this.count : 1;
      const reveal = this.mode === 'home' ? this.params.reveal : 1;
      for (let b = 0; b < this.ranges.length; b++) {
        const [start, end] = this.ranges[b];
        const stop = this.mode === 'ambient' ? start + Math.floor((end - start) * ratio) : Math.min(end, this.active);
        ctx.fillStyle = this.colors[b % this.colors.length];
        for (let i = start; i < stop; i++) {
          if (reveal < 1 && this.order[i] > reveal) {
            continue;
          }
          const s = this.size[i];
          ctx.fillRect(this.x[i], this.y[i], s, s);
        }
      }
      ctx.globalAlpha = 1;
      if (this.afterDraw) {
        this.afterDraw(ctx);
      }
    }

    /** Draw once without moving (reduced motion: a still, sandy picture). */
    still() {
      for (let i = 0; i < this.count; i++) {
        this.x[i] = this.hx[i];
        this.y[i] = this.hy[i];
      }
      this.draw();
    }

    /** Throw grains outward from a point (sneezes, level-up bursts). */
    burst(x, y, strength = 260) {
      for (let i = 0; i < this.active; i++) {
        const dx = this.x[i] - x;
        const dy = this.y[i] - y;
        const d = Math.sqrt(dx * dx + dy * dy) || 1;
        const f = strength * (0.4 + Math.random());
        this.vx[i] += (dx / d) * f;
        this.vy[i] += (dy / d) * f - strength * 0.3;
      }
    }
  }

  Siftly.SandField = SandField;
})();
