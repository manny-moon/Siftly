// small extras that work with or without gsap: confirm before deleting, copy promo codes, the
// snooze picker, filter chips that submit themselves, toasts, and updating points after a reward
(function () {
  'use strict';

  const Siftly = (window.Siftly = window.Siftly || {});
  const gsap = window.gsap;

  document.addEventListener('DOMContentLoaded', () => {
    // confirm deletes. the server still checks everything
    document.addEventListener('submit', (e) => {
      const form = e.target.closest('form[data-confirm]');
      if (form && !window.confirm(form.dataset.confirm)) {
        e.preventDefault();
        e.stopImmediatePropagation();
      }
    }, true);

    // slow posts (gmail can take 20s): show it's working and stop double clicks.
    // runs after the confirm check, so a cancelled delete doesn't get stuck
    document.addEventListener('submit', (e) => {
      const button = e.target.querySelector('button[data-busy]');
      if (!button) {
        return;
      }
      setTimeout(() => {
        if (e.defaultPrevented) {
          return;
        }
        button.dataset.idle = button.innerHTML;
        button.textContent = button.dataset.busy;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
      });
    });
    // coming back with the back button shouldn't leave it stuck on "Connecting…"
    window.addEventListener('pageshow', () => {
      document.querySelectorAll('button[data-busy][aria-busy]').forEach((button) => {
        button.innerHTML = button.dataset.idle;
        button.disabled = false;
        button.removeAttribute('aria-busy');
      });
    });

    // demo panel: replay the monster's animations (nothing gets saved), close on escape or a click outside
    const demoMenu = document.querySelector('[data-demo-menu]');
    if (demoMenu) {
      const playGroup = demoMenu.querySelector('[data-demo-play-group]');
      if (!Siftly.monster || !Siftly.monster.field) {
        playGroup.hidden = true; // no monster on this page (or no canvas)
      }
      demoMenu.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-demo-play]');
        const m = Siftly.monster;
        if (!btn || !m) {
          return;
        }
        if (btn.dataset.demoPlay === 'levelup') {
          const forms = ['mound', 'creature', 'guardian'];
          m.levelUp(forms[(forms.indexOf(m.form) + 1) % forms.length]);
        } else if (btn.dataset.demoPlay === 'sneeze') {
          m.sneeze();
        } else {
          m.levelUp(null); // same form: a celebratory burst
        }
      });
      document.addEventListener('click', (e) => {
        if (demoMenu.open && !demoMenu.contains(e.target)) {
          demoMenu.open = false;
        }
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && demoMenu.open) {
          demoMenu.open = false;
          demoMenu.querySelector('summary').focus();
        }
      });
    }

    document.addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-copy]');
      if (!btn) {
        return;
      }
      try {
        await navigator.clipboard.writeText(btn.dataset.copy);
        Siftly.toast(`Copied <strong>${escapeHtml(btn.dataset.copy)}</strong>`);
      } catch (err) {
        Siftly.toast(`Code: <strong>${escapeHtml(btn.dataset.copy)}</strong>`);
      }
    });

    // the custom date field only matters for the custom option
    const snooze = document.querySelector('[data-snooze-select]');
    const custom = document.getElementById('custom');
    if (snooze && custom) {
      const sync = () => {
        const on = snooze.value === 'custom';
        custom.closest('.field').hidden = !on;
        custom.required = on;
      };
      snooze.addEventListener('change', () => { sync(); if (snooze.value === 'custom') custom.focus(); });
      sync();
    }

    // radio chips that act as tabs submit right away
    document.querySelectorAll('[data-autosubmit]').forEach((input) => {
      input.addEventListener('change', () => input.form.submit());
    });

    // point-earning forms outside the inbox list (save deal, unsubscribe): fetch + the reward animation
    document.addEventListener('submit', async (e) => {
      const form = e.target.closest('form[data-xp-form]');
      if (!form || !window.fetch || form.dataset.busy) {
        return;
      }
      e.preventDefault();
      form.dataset.busy = '1';
      try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          throw new Error(data.error);
        }
        Siftly.applyReward(data);
        const btn = form.querySelector('button');
        btn.disabled = true;
        btn.textContent = 'Done';
        // let the counters play, then show the page's fresh state
        setTimeout(() => window.location.reload(), Siftly.reduced ? 300 : 1400);
      } catch (err) {
        delete form.dataset.busy;
        form.submit();
      }
    });
  });

  // a little message in the corner, screen readers read it out too
  Siftly.toast = (html) => {
    const region = document.querySelector('[data-toasts]');
    if (!region) {
      return;
    }
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.innerHTML = html;
    region.appendChild(toast);
    if (gsap && !Siftly.reduced) {
      gsap.from(toast, { y: 16, opacity: 0, duration: 0.3, ease: 'power3.out' });
      gsap.to(toast, { opacity: 0, y: 8, duration: 0.3, delay: 3.2, onComplete: () => toast.remove() });
    } else {
      setTimeout(() => toast.remove(), 3500);
    }
  };

  // once the server confirms the points: tick the counter, fill the bar, level up, change the weather
  Siftly.applyReward = (data) => {
    Siftly.toast(escapeHtml(data.message));
    const xp = data.xp;
    if (!xp) {
      return;
    }
    const pointsEls = document.querySelectorAll('[data-xp-points]');
    const levelEls = document.querySelectorAll('[data-xp-level]');
    const bar = document.querySelector('.xp-chip__bar');
    const levelBar = document.querySelector('[data-level-bar]');

    pointsEls.forEach((el) => {
      const from = parseInt(el.textContent, 10) || 0;
      if (gsap && !Siftly.reduced) {
        const o = { v: from };
        gsap.to(o, { v: xp.spendable, duration: 0.35, ease: 'power2.out', onUpdate: () => { el.textContent = Math.round(o.v); } });
      } else {
        el.textContent = xp.spendable;
      }
    });
    levelEls.forEach((el) => { el.textContent = xp.level; });
    [bar, levelBar].forEach((b) => {
      if (!b) {
        return;
      }
      if (gsap && !Siftly.reduced && xp.leveled_up) {
        gsap.timeline()
          .to(b, { '--progress': '100%', duration: 0.25, ease: 'power2.in' })
          .set(b, { '--progress': '0%' })
          .to(b, { '--progress': xp.progress + '%', duration: 0.35, ease: 'power2.out' });
      } else if (gsap && !Siftly.reduced) {
        gsap.to(b, { '--progress': xp.progress + '%', duration: 0.35, ease: 'power2.out' });
      } else {
        b.style.setProperty('--progress', xp.progress + '%');
      }
    });

    const chip = document.querySelector('[data-xp-chip]');
    if (chip) {
      chip.setAttribute('aria-label', `Level ${xp.level}, ${xp.spendable} points to spend. Open your monster.`);
    }

    if (Siftly.monster) {
      if (xp.leveled_up) {
        Siftly.monster.levelUp(xp.form_changed ? xp.form : null);
        Siftly.toast(`<strong>Level ${xp.level}!</strong> ${xp.form_changed ? 'Your monster changed form.' : 'Your monster grew.'}`);
      }
      if (xp.mood) {
        Siftly.monster.setMood(xp.mood, xp.mood_line, false);
      }
    }
    if (typeof xp.storm === 'number' && Siftly.setWeather) {
      Siftly.setWeather(xp.storm);
    }
    const badge = document.querySelector('.nav .badge');
    if (badge && typeof xp.unread === 'number') {
      badge.textContent = xp.unread;
      badge.hidden = xp.unread === 0;
    }
  };

  function escapeHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }
})();
