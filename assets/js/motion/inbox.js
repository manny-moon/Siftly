/*
 * Inbox motion: the archive moment, drag-to-archive, and Flip when filters change.
 *
 * The archive moment (Siftly's signature):
 *   1. The email row breaks into ~150 grains (Physics2D burst on plain objects, drawn on one canvas).
 *   2. The grains arc onto the sieve that sits over the monster, and slip through its mesh.
 *   3. They stream into the monster, which gulps; the points counter ticks up and the level bar fills.
 *   4. The row collapses and the rest of the list slides up (Flip).
 *
 * The plain Archive button is a real form. This file only takes over when GSAP is available,
 * sends the same form with fetch(), and falls back to a normal submit if anything goes wrong.
 */
(function () {
  'use strict';

  const Siftly = (window.Siftly = window.Siftly || {});
  if (!Siftly.motion) {
    return;
  }
  const gsap = window.gsap;
  const MAX_GRAINS = 150;

  document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('submit', onArchiveSubmit, true);
    setupDrag();
    setupFilters();
  });

  // ---------------------------------------------------------------------------
  // Archive
  // ---------------------------------------------------------------------------

  function onArchiveSubmit(event) {
    const form = event.target.closest('[data-archive-form]');
    if (!form || form.dataset.busy) {
      return;
    }
    event.preventDefault();
    archive(form);
  }

  async function archive(form) {
    form.dataset.busy = '1';
    const row = form.closest('[data-mail]');
    const button = form.querySelector('button');
    if (button) {
      button.disabled = true;
    }
    try {
      const res = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
      });
      const data = await res.json();
      if (!res.ok || !data.ok) {
        throw new Error(data.error || 'Archive failed');
      }
      if (row) {
        await sift(row);
      }
      Siftly.applyReward && Siftly.applyReward(data);
      if (form.hasAttribute('data-archive-single')) {
        // On an email's own page there's no list to tidy; head back to the inbox.
        gsap.delayedCall(Siftly.reduced ? 0 : 0.6, () => { window.location.href = form.action.replace(/action=archive.*$/, ''); });
      }
    } catch (err) {
      // Anything unexpected: let the browser do a normal form post instead.
      delete form.dataset.busy;
      form.submit();
    }
  }

  /** Break a row into grains, drop them through the sieve, feed the monster, close the gap. */
  function sift(row) {
    return new Promise((resolve) => {
      const monster = Siftly.monster;
      if (Siftly.reduced) {
        row.remove();
        monster && monster.feed();
        resolve();
        return;
      }

      const rect = row.getBoundingClientRect();
      const mesh = document.querySelector('[data-sieve-mesh]');
      const meshRect = mesh && mesh.offsetParent ? mesh.getBoundingClientRect() : null;
      const target = monster ? monster.mouthPoint() : { x: window.innerWidth - 80, y: window.innerHeight - 80 };
      // Where grains land first: the sieve over the monster, or (no sieve on small screens) just above it.
      const sieve = meshRect
        ? { x: meshRect.left + meshRect.width / 2, y: meshRect.top + 6, spread: meshRect.width * 0.8 }
        : { x: target.x, y: target.y - 40, spread: 40 };
      const tint = monster ? monster.config.tint : ['#f2dfb2', '#e2c084', '#cb9a5c', '#a97844'];

      const overlay = overlayCanvas();
      const ctx = overlay.getContext('2d');
      const grains = [];
      const n = Math.min(MAX_GRAINS, Math.round((rect.width * rect.height) / 260));
      for (let i = 0; i < n; i++) {
        grains.push({
          x: rect.left + Math.random() * rect.width,
          y: rect.top + Math.random() * rect.height,
          s: 1.4 + Math.random() * 2,
          c: tint[i % tint.length],
          a: 1,
        });
      }

      const draw = () => {
        ctx.clearRect(0, 0, overlay.width, overlay.height);
        for (const g of grains) {
          ctx.globalAlpha = g.a;
          ctx.fillStyle = g.c;
          ctx.fillRect(g.x, g.y, g.s, g.s);
        }
      };
      const remove = Siftly.addLoop(draw);

      const tl = Siftly.timeline('archive-' + row.dataset.id, {
        onComplete: () => {
          remove();
          overlay.remove();
          resolve();
        },
      });

      // 1. The row crumbles away from the top down while the grains burst out of it.
      tl.to(row, { clipPath: 'inset(0 0 100% 0)', opacity: 0, duration: 0.35, ease: 'power2.in' }, 0)
        .to(grains, {
          physics2D: { velocity: 'random(60, 220)', angle: 'random(200, 340)', gravity: 1400 },
          duration: 0.55,
          ease: 'none',
        }, 0)
        // 2. Onto the sieve: each grain arcs over and lands on the mesh...
        .to(grains, {
          x: () => sieve.x + (Math.random() - 0.5) * sieve.spread,
          y: () => sieve.y + Math.random() * 10,
          duration: 0.4,
          ease: 'power2.inOut',
          stagger: { amount: 0.2, from: 'random' },
        }, 0.4)
        // 3. ...slips through, and streams into the monster's mouth.
        .to(grains, {
          x: () => target.x + (Math.random() - 0.5) * 18,
          y: () => target.y + (Math.random() - 0.5) * 10,
          a: 0.15,
          duration: 0.45,
          ease: 'power3.in',
          stagger: { amount: 0.25, from: 'random' },
        }, 0.9)
        .add(() => monster && monster.feed(), 1.3)
        // 4. Close the gap where the row was; Flip slides everything below up smoothly.
        .add(() => {
          const list = row.parentElement;
          const state = window.Flip ? window.Flip.getState(list.querySelectorAll('[data-mail]')) : null;
          row.remove();
          if (state) {
            window.Flip.from(state, { duration: 0.35, ease: 'power3.out', absolute: false });
          }
        }, 0.38);
    });
  }

  function overlayCanvas() {
    const c = document.createElement('canvas');
    const dpr = Siftly.dpr();
    c.width = window.innerWidth * dpr;
    c.height = window.innerHeight * dpr;
    c.setAttribute('aria-hidden', 'true');
    Object.assign(c.style, { position: 'fixed', inset: '0', width: '100%', height: '100%', pointerEvents: 'none', zIndex: '40' });
    c.getContext('2d').setTransform(dpr, 0, 0, dpr, 0, 0);
    document.body.appendChild(c);
    return c;
  }

  // ---------------------------------------------------------------------------
  // Drag (or flick) an email onto the monster or the sieve to archive it
  // ---------------------------------------------------------------------------

  function setupDrag() {
    if (!window.Draggable || Siftly.reduced) {
      return;
    }
    const dock = document.querySelector('[data-dock]');
    const sieve = document.querySelector('[data-sieve]');
    if (!dock || !sieve) {
      return;
    }
    const fine = Siftly.finePointer();

    document.querySelectorAll('[data-mail]').forEach((row) => {
      const form = row.querySelector('[data-archive-form]');
      if (!form) {
        return;
      }
      const overTarget = (d) => d.hitTest(dock, '15%');

      window.Draggable.create(row, {
        // Mouse: drag anywhere. Touch: swipe sideways only, so the page still scrolls.
        type: fine ? 'x,y' : 'x',
        inertia: true,
        minimumMovement: 8,
        // Buttons stay buttons; the subject link can start a drag (a plain click still opens it).
        dragClickables: false,
        clickableTest: (el) => Boolean(el.closest('button, input, select, textarea, label')),
        zIndexBoost: true,
        onPress() {
          gsap.killTweensOf(row);
        },
        onDragStart() {
          row.classList.add('is-dragging');
        },
        onDrag() {
          const hit = overTarget(this);
          dock.classList.toggle('is-target', hit);
        },
        onRelease() {
          const swiped = !fine && this.x > row.offsetWidth * 0.35;
          if (overTarget(this) || swiped) {
            this.disable();
            cleanup();
            gsap.set(row, { x: this.x, y: this.y });
            archive(form);
          }
        },
        onThrowComplete() {
          if (!form.dataset.busy) {
            // Not dropped on the monster: slide back home.
            gsap.to(row, { x: 0, y: 0, duration: 0.35, ease: 'slump', onComplete: cleanup });
          }
        },
        snap: undefined,
      });

      function cleanup() {
        row.classList.remove('is-dragging');
        dock.classList.remove('is-target');
      }
    });
  }

  // ---------------------------------------------------------------------------
  // Filters: fetch the filtered list and Flip between the old and new rows
  // ---------------------------------------------------------------------------

  function setupFilters() {
    const form = document.querySelector('[data-filters]');
    const sieve = document.querySelector('[data-sieve]');
    if (!form || !sieve || !window.Flip) {
      return;
    }
    form.querySelectorAll('.chip input, select').forEach((input) => {
      input.addEventListener('change', () => refresh());
    });
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      refresh();
    });

    async function refresh() {
      const params = new URLSearchParams(new FormData(form));
      [...params.keys()].forEach((k) => { if (params.get(k) === '') params.delete(k); });
      const url = form.action + '?' + params.toString();
      sieve.setAttribute('aria-busy', 'true');
      try {
        const html = await (await fetch(url, { credentials: 'same-origin' })).text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const next = doc.querySelector('[data-sieve]');
        if (!next) {
          throw new Error('no list');
        }
        const state = window.Flip.getState(sieve.querySelectorAll('[data-mail]'));
        sieve.innerHTML = next.innerHTML;
        const heading = doc.querySelector('.page-head');
        if (heading) {
          document.querySelector('.page-head p').innerHTML = heading.querySelector('p').innerHTML;
        }
        history.replaceState(null, '', url);
        if (!Siftly.reduced) {
          window.Flip.from(state, {
            targets: sieve.querySelectorAll('[data-mail]'),
            duration: 0.4,
            ease: 'power3.out',
            stagger: 0.012,
            absolute: true,
            onEnter: (els) => gsap.fromTo(els, { opacity: 0, y: 12 }, { opacity: 1, y: 0, duration: 0.3, stagger: 0.012 }),
            onLeave: (els) => gsap.to(els, { opacity: 0, duration: 0.2 }),
          });
        }
        setupDrag();
      } catch (err) {
        form.submit();
      } finally {
        sieve.removeAttribute('aria-busy');
      }
    }
  }
})();
