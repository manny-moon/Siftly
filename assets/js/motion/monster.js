/*
 * The sand monster.
 *
 * 1. Read the silhouette path (an SVG path string from PHP's MonsterShapes).
 * 2. Rasterise it with Path2D and sample random points inside it: each point becomes a grain's home.
 * 3. A SandField in 'home' mode pulls grains to their homes; the monster's mood changes how
 *    (calm breathes, thrilled swirls, worried leaks and sags).
 * 4. The eyes, mouth and gear are a crisp SVG layer on top, so the face always reads clearly.
 *
 * If canvas fails, the static SVG body underneath simply stays visible.
 * With reduced motion, the grains are drawn once and never move.
 */
(function () {
  'use strict';

  const Siftly = (window.Siftly = window.Siftly || {});
  if (!Siftly.motion) {
    return;
  }
  const gsap = window.gsap;
  const NS = 'http://www.w3.org/2000/svg';

  const MOODS = {
    calm: { breathe: 1, swirl: 0, leak: 0, turbulence: 0.04, settle: 1 },
    thrilled: { breathe: 0.6, swirl: 1, leak: 0, turbulence: 0.1, settle: 0.8 },
    worried: { breathe: 0.25, swirl: 0, leak: 0.2, turbulence: 0.08, settle: 1 },
  };

  class SandMonster {
    constructor(stage) {
      this.stage = stage;
      this.config = JSON.parse(stage.dataset.monster);
      this.form = this.config.form;
      this.mood = this.config.mood;
      this.canvas = stage.querySelector('canvas');
      this.body = stage.querySelector('[data-body]');
      this.face = stage.querySelector('[data-face]');
      this.eyes = stage.querySelector('[data-eyes]');
      this.mouth = stage.querySelector('[data-mouth]');
      this.gear = stage.querySelector('[data-gear]');
      this.faceLayer = stage.querySelector('.monster-face');
      this.shadow = stage.querySelector('.monster-shadow');
      this.status = stage.parentElement.querySelector('[data-monster-status]');
      this.small = stage.closest('[data-dock]') !== null;

      try {
        this.field = new Siftly.SandField(this.canvas, {
          mode: 'home',
          count: this.small ? 900 : (Siftly.isSmall() ? 1300 : 2400),
          colors: this.config.tint,
          sizeMin: this.small ? 1 : 1.3,
          sizeMax: this.small ? 1.9 : 2.5,
        });
      } catch (err) {
        return; // no canvas: the SVG body stays as the fallback
      }

      // On resize, grains jump to their new homes, except mid-entrance, where they keep flying.
      this.field.onResized = () => this.resample(!this.entering);
      this.resample(true);
      stage.classList.add('is-live');

      if (Siftly.reduced) {
        this.field.still();
        return;
      }

      // Entrance: grains pour up out of the ground a few at a time, bottom of the body first,
      // so the shape piles up like sand instead of lurching up all at once. `reveal` lets grains
      // join in order; each one springs from the ground to its home on its own.
      // The faint body fills in under them as they arrive, then the face opens.
      const f = this.field;
      f.orderFromGround();
      for (let i = 0; i < f.count; i++) {
        f.x[i] = f.hx[i] + (Math.random() - 0.5) * 24;
        f.y[i] = f.groundY + 2;
        f.vx[i] = 0;
        f.vy[i] = -Math.random() * 60;
      }
      f.params.reveal = 0;
      this.entering = true;
      const entrance = gsap.timeline({ paused: true, onComplete: () => { this.entering = false; } })
        .to(f.params, { reveal: 1, duration: 1.1, ease: 'power1.inOut' }, 0)
        .fromTo(this.shadow, { opacity: 0 }, { opacity: 1, duration: 0.6 }, 0)
        .fromTo(this.body, { opacity: 0 }, { opacity: 0.42, duration: 0.8, ease: 'power1.inOut' }, 0.7)
        .fromTo(this.faceLayer, { opacity: 0 }, { opacity: 1, duration: 0.35 }, 1.25);
      Siftly.whenSettled(() => entrance.play());
      this.field.start();
      this.setMood(this.mood, null, true);
      this.idle();
    }

    /** Sample the current form's path into grain homes. */
    resample(jump) {
      const shape = this.config.shapes[this.form];
      const w = this.field.width;
      const scale = w / 200;
      const points = SandMonster.sample(shape.path, this.field.count);
      const ys = points.map((p) => p.y);
      const top = Math.min(...ys);
      const bottom = Math.max(...ys);
      this.field.setHomes(points.map((p) => ({
        x: p.x * scale,
        y: p.y * scale,
        // lighter on top, darker at the base, with grain-to-grain variety
        shade: Math.min(0.999, Math.max(0, ((p.y - top) / (bottom - top || 1)) * 0.75 + Math.random() * 0.3)),
      })), jump);
      this.field.centerX = 100 * scale;
      this.field.groundY = 182 * scale;
      this.scale = scale;
    }

    /** Random points inside an SVG path (in the path's own 200x200 space). */
    static sample(d, n) {
      const ctx = document.createElement('canvas').getContext('2d');
      const path = new Path2D(d);
      const out = [];
      let tries = 0;
      while (out.length < n && tries < n * 12) {
        tries++;
        const x = Math.random() * 200;
        const y = Math.random() * 200;
        if (ctx.isPointInPath(path, x, y)) {
          out.push({ x: x + (Math.random() - 0.5) * 0.8, y: y + (Math.random() - 0.5) * 0.8 });
        }
      }
      return out;
    }

    /**
     * Change mood. `line` is the sentence for the status text ("Dune is calm: inbox zero."); it comes
     * from the server so the words always match what PHP would print.
     */
    setMood(mood, line, instant) {
      this.mood = MOODS[mood] ? mood : 'calm';
      const target = MOODS[this.mood];
      if (instant || Siftly.reduced) {
        Object.assign(this.field.params, target);
      } else {
        gsap.to(this.field.params, { ...target, duration: 0.8, ease: 'power2.out', overwrite: 'auto' });
      }
      // The face layer was drawn for the starting form; moveFace() shifts the whole layer after a morph.
      const a = this.config.shapes[this.config.form].anchors;
      const curve = { calm: 5, thrilled: 8, worried: -4 }[this.mood];
      this.mouth.setAttribute('d', `M94 ${a.mouthY} Q100 ${a.mouthY + curve} 106 ${a.mouthY}`);
      gsap.to(this.eyes, { scaleY: this.mood === 'worried' ? 0.8 : 1, svgOrigin: `100 ${a.eyeY}`, duration: 0.3 });
      if (line && this.status) {
        const mood = this.status.querySelector('.mood');
        mood.dataset.mood = this.mood;
        mood.textContent = line;
      }
    }

    /** Blinking, watching the cursor, and the occasional sand sneeze. */
    idle() {
      const lookX = gsap.quickTo(this.eyes, 'x', { duration: 0.5, ease: 'power3.out' });
      const lookY = gsap.quickTo(this.eyes, 'y', { duration: 0.5, ease: 'power3.out' });
      window.addEventListener('pointermove', (e) => {
        const r = this.stage.getBoundingClientRect();
        const dx = (e.clientX - (r.left + r.width / 2)) / window.innerWidth;
        const dy = (e.clientY - (r.top + r.height / 2)) / window.innerHeight;
        lookX(Math.max(-1, Math.min(1, dx * 2)) * 4);
        lookY(Math.max(-1, Math.min(1, dy * 2)) * 2.5);
      }, { passive: true });

      const blink = () => {
        gsap.to(this.eyes.querySelectorAll('[data-eye] ellipse, [data-pupil]'), {
          scaleY: 0.08, transformOrigin: '50% 50%', duration: 0.07, yoyo: true, repeat: 1, ease: 'power1.in',
        });
        gsap.delayedCall(2.5 + Math.random() * 4, blink);
      };
      gsap.delayedCall(1.5, blink);

      const sneeze = () => {
        if (document.hidden || !this.field.onScreen) {
          gsap.delayedCall(10, sneeze);
          return;
        }
        this.sneeze();
        gsap.delayedCall(28 + Math.random() * 30, sneeze);
      };
      gsap.delayedCall(14 + Math.random() * 10, sneeze);
    }

    sneeze() {
      const a = this.config.shapes[this.form].anchors;
      const tl = gsap.timeline();
      tl.to(this.face, { y: -2, scaleY: 1.05, svgOrigin: `100 ${a.eyeY}`, duration: 0.35, ease: 'power2.in' })
        .to(this.face, { y: 2, scaleY: 0.92, duration: 0.08, ease: 'power4.out' })
        .add(() => {
          this.field.burst(this.field.centerX, a.mouthY * this.scale, 180);
          this.field.params.turbulence = 0.5;
          gsap.to(this.field.params, { turbulence: MOODS[this.mood].turbulence, duration: 1.2 });
        })
        .to(this.face, { y: 0, scaleY: 1, duration: 0.6, ease: 'slump' });
    }

    /** A satisfied gulp when archived grains arrive. */
    feed() {
      if (Siftly.reduced) {
        return;
      }
      gsap.fromTo(this.stage, { scaleX: 1.07, scaleY: 0.93 }, { scaleX: 1, scaleY: 1, duration: 0.55, ease: 'slump', transformOrigin: '50% 100%' });
      this.field.params.turbulence = 0.3;
      gsap.to(this.field.params, { turbulence: MOODS[this.mood].turbulence, duration: 0.8 });
    }

    /** Screen-space point where falling grains should land. */
    mouthPoint() {
      const r = this.canvas.getBoundingClientRect();
      const a = this.config.shapes[this.form].anchors;
      return { x: r.left + r.width / 2, y: r.top + (a.mouthY / 200) * r.height };
    }

    /**
     * Level up. Same form: a celebratory sand burst. New form: loosen the grains, fade the faint body
     * away and MorphSVG it into the next silhouette while it's hidden, re-home the grains in the new
     * shape, and bring the body back once they've slumped into place. No outline is ever drawn.
     */
    levelUp(newForm) {
      if (Siftly.reduced) {
        if (newForm && this.config.shapes[newForm]) {
          this.form = newForm;
          gsap.set(this.body, { morphSVG: this.config.shapes[newForm].path });
          this.resample(true);
          this.field.still();
          this.moveFace(newForm, true);
        }
        return;
      }
      const burstAt = () => this.field.burst(this.field.centerX, this.field.groundY * 0.7, 320);
      if (!newForm || newForm === this.form || !this.config.shapes[newForm]) {
        burstAt();
        gsap.fromTo(this.field.params, { swirl: 2 }, { swirl: MOODS[this.mood].swirl, duration: 2 });
        return;
      }

      const tl = Siftly.timeline('level-up');
      const body = this.body;
      tl.add(() => { burstAt(); this.field.params.assemble = 0.08; })
        .to(body, { opacity: 0, duration: 0.25, ease: 'power1.in' }, 0)
        .to(body, { morphSVG: this.config.shapes[newForm].path, duration: 0.01 }, 0.3)
        .add(() => {
          this.form = newForm;
          this.resample(false);
          this.moveFace(newForm, false);
        }, 0.5)
        .to(this.field.params, { assemble: 1, duration: 1.4, ease: 'slump' }, 0.6)
        .to(body, { opacity: 0.42, duration: 0.6, ease: 'power1.out' }, 1.6);
    }

    /** Slide eyes, mouth and gear to where the new body puts them. */
    moveFace(newForm, instant) {
      const from = this.config.shapes[this.faceForm || this.config.form].anchors;
      const to = this.config.shapes[newForm].anchors;
      this.faceForm = newForm;
      // Relative moves ("+=") because the hat group already has its own translate().
      const move = (el, dy) => el && gsap.to(el, { y: `+=${dy}`, duration: instant ? 0 : 0.9, ease: 'slump' });
      move(this.face, to.eyeY - from.eyeY);
      move(this.gear.querySelector('[data-hat]'), to.hatY - from.hatY);
      move(this.gear.querySelector('[data-scarf]'), to.scarfY - from.scarfY);
    }
  }

  Siftly.SandMonster = SandMonster;

  document.addEventListener('DOMContentLoaded', () => {
    const stage = document.querySelector('[data-monster]');
    if (stage && Siftly.SandField) {
      Siftly.monster = new SandMonster(stage);
    }
  });
})();
