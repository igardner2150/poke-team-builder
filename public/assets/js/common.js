// Shared helpers for every page. Exposes window.PTB.
(function () {
  'use strict';

  const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content ?? '';
  const BASE = meta('base-url');

  /** url('api/draft.php') -> '/base/api/draft.php' */
  function url(path) {
    return `${BASE}/${path.replace(/^\//, '')}`;
  }

  /** fetch JSON from our API. Throws an Error with .data on non-2xx so callers can show messages. */
  async function api(path, body) {
    const opts = { headers: { Accept: 'application/json' }, credentials: 'same-origin' };
    if (body !== undefined) {
      opts.method = 'POST';
      opts.headers['Content-Type'] = 'application/json';
      opts.headers['X-CSRF-Token'] = meta('csrf-token');
      opts.body = JSON.stringify(body);
    }
    const res = await fetch(url(path), opts);
    let data = null;
    try { data = await res.json(); } catch { /* not JSON */ }
    if (!res.ok || !data || data.ok === false) {
      const err = new Error(data?.error || `Request failed (${res.status})`);
      err.status = res.status;
      err.data = data || {};
      throw err;
    }
    return data;
  }

  /**
   * Tiny element builder: el('div', {class: 'x', onclick: fn}, 'text', childNode)
   * Text is always inserted with textContent, never innerHTML, so data can't inject markup.
   */
  function el(tag, attrs = {}, ...children) {
    const node = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs || {})) {
      if (v === null || v === undefined || v === false) continue;
      if (k.startsWith('on') && typeof v === 'function') node.addEventListener(k.slice(2), v);
      else if (k === 'class') node.className = v;
      else if (k === 'dataset') Object.assign(node.dataset, v);
      else if (v === true) node.setAttribute(k, '');
      else node.setAttribute(k, v);
    }
    for (const c of children.flat()) {
      if (c === null || c === undefined || c === false) continue;
      node.append(c instanceof Node ? c : document.createTextNode(String(c)));
    }
    return node;
  }

  const typeBadges = (types) => types.map((t) => el('span', { class: `type t-${t}` }, t));

  const STATS = ['hp', 'atk', 'def', 'spa', 'spd', 'spe'];
  const STAT_LABEL = { hp: 'HP', atk: 'Atk', def: 'Def', spa: 'SpA', spd: 'SpD', spe: 'Spe' };
  const NATURE_KEY = { attack: 'atk', defense: 'def', sp_atk: 'spa', sp_def: 'spd', speed: 'spe' };

  /** Same formula as calc_stats() in src/helpers.php. */
  function calcStats(base, ivs, evs, level, nature) {
    const plus = nature ? NATURE_KEY[nature.plus] : null;
    const minus = nature ? NATURE_KEY[nature.minus] : null;
    const out = {};
    for (const s of STATS) {
      const core = Math.floor(((2 * base[s] + ivs[s] + Math.floor(evs[s] / 4)) * level) / 100);
      if (s === 'hp') out[s] = base[s] === 1 ? 1 : core + level + 10;
      else out[s] = Math.floor((core + 5) * (s === plus ? 1.1 : s === minus ? 0.9 : 1));
    }
    return out;
  }

  // "Are you sure?" on forms marked .js-confirm (e.g. delete team)
  document.addEventListener('submit', (e) => {
    const f = e.target.closest('form.js-confirm');
    if (f && !window.confirm(f.dataset.confirm || 'Are you sure?')) e.preventDefault();
  });

  // Copy buttons: <button class="js-copy" data-target="textarea-id">
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('.js-copy');
    if (!b) return;
    const t = document.getElementById(b.dataset.target);
    try {
      await navigator.clipboard.writeText(t.value);
    } catch {
      t.select();
      document.execCommand('copy');
    }
    const old = b.textContent;
    b.textContent = 'Copied!';
    setTimeout(() => { b.textContent = old; }, 1500);
  });

  window.PTB = { url, api, el, typeBadges, calcStats, STATS, STAT_LABEL, NATURE_KEY };
})();
