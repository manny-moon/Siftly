/*
 * Small progressive enhancements that work with or without GSAP:
 * confirm before destructive posts, copy promo codes, the snooze picker, auto-submitting
 * filter chips, toasts, and updating points/level after an action earns XP.
 */
(function () {
  'use strict';

  const Siftly = (window.Siftly = window.Siftly || {});
  const gsap = window.gsap;

  document.addEventListener('DOMContentLoaded', () => {
    // Confirm destructive actions (delete user, delete email...). The server still checks everything.
    document.addEventListener('submit', (e) => {
      const form = e.target.closest('form[data-confirm]');
      if (form && !window.confirm(form.dataset.confirm)) {
        e.preventDefault();
        e.stopImmediatePropagation();
      }
    }, true);

    // Copy a promo code.
    document.addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-copy]');
      if (!btn) {
        return;
      }
      try {
        await navigator.clipboard.writeText(btn.dataset.copy);
        Siftly.toast(`Copied <strong>${escapeHtml(btn.dataset.copy)}</strong>. Go get that deal.`);
      } catch (err) {
        Siftly.toast(`Code: <strong>${escapeHtml(btn.dataset.copy)}</strong>`);
      }
    });

    // Snooze: the custom date field only matters for "Pick a date and time".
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

    // Radio chips that act as tabs submit straight away.
    document.querySelectorAll('[data-autosubmit]').forEach((input) => {
      input.addEventListener('change', () => input.form.submit());
    });

    // Points-earning forms outside the inbox list (save deal, unsubscribe): fetch + reward animation.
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
        // Let the counters play, then show the page's fresh state.
        setTimeout(() => window.location.reload(), Siftly.reduced ? 300 : 1400);
      } catch (err) {
        delete form.dataset.busy;
        form.submit();
      }
    });
  });

  /** A short message in the corner, read out by screen readers (aria-live region). */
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

  /** After the server confirms points: tick the counter, fill the bar, level up, change the weather. */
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
        const label = `Level ${xp.level} ${Siftly.monster.config.species} ${xp.form}.`;
        Siftly.monster.setMood(xp.mood, xp.mood_line, false, label);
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
