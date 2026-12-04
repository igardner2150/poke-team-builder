// Draft page: shows three choices per round and sends picks to api/draft.php without reloading.
(function () {
  'use strict';
  const { api, el, typeBadges } = window.PTB;

  const offerBox = document.getElementById('offer');
  const slots = document.getElementById('team-slots');
  const status = document.getElementById('draft-status');
  const title = document.getElementById('round-title');
  const done = document.getElementById('draft-done');
  let state = JSON.parse(document.getElementById('draft-data').textContent);
  let busy = false;

  function abilityLine(p) {
    if (p.rolled_ability) {
      return el('p', { class: 'ability rolled', title: p.rolled_ability.effect || '' },
        el('span', { class: 'label' }, 'Ability'), p.rolled_ability.name);
    }
    return el('p', { class: 'ability' }, el('span', { class: 'label' }, 'Abilities'),
      p.abilities.map((a) => a.name + (a.hidden ? ' (H)' : '')).join(' / '));
  }

  function offerCard(p, index) {
    return el('article', { class: 'pick-card' },
      el('img', { src: p.sprite_url, alt: '', loading: 'lazy', width: 120, height: 120 }),
      el('h3', {}, p.name),
      el('div', { class: 'types' }, typeBadges(p.types)),
      abilityLine(p),
      el('p', { class: 'stats-line' }, ['hp', 'atk', 'def', 'spa', 'spd', 'spe']
        .map((k) => `${{ hp: 'HP', atk: 'Atk', def: 'Def', spa: 'SpA', spd: 'SpD', spe: 'Spe' }[k]} ${p.stats[k]}`).join(' / ')),
      el('p', { class: 'bst' }, `Base stat total ${p.bst}`),
      el('button', { type: 'button', class: 'btn full', onclick: () => pick(index) }, `Choose ${p.name}`));
  }

  function render() {
    title.textContent = state.complete ? 'Draft complete' : `Round ${state.round} of ${state.team_size}`;
    offerBox.replaceChildren(...state.offer.map(offerCard));
    offerBox.hidden = state.complete;
    done.hidden = !state.complete;
    status.textContent = state.complete ? '' : 'Choose one Pokémon to add to your team.';

    const items = [];
    for (let i = 0; i < state.team_size; i++) {
      const p = state.team[i];
      items.push(p
        ? el('li', { class: 'slot filled' },
            el('img', { src: p.sprite_url, alt: '' }),
            p.name, p.rolled_ability ? el('small', {}, ` (${p.rolled_ability.name})`) : null,
            el('div', {}, typeBadges(p.types)))
        : el('li', { class: 'slot empty' }, '(empty)'));
    }
    slots.replaceChildren(...items);
  }

  async function pick(index) {
    if (busy) return;
    busy = true;
    offerBox.classList.add('loading');
    offerBox.querySelectorAll('button').forEach((b) => { b.disabled = true; });
    status.textContent = 'Adding to your team…';
    try {
      const res = await api('api/draft.php', { action: 'pick', index });
      state = res.draft;
      render();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (err) {
      status.textContent = err.message;
      if (err.status === 409 || err.status === 404) {
        // Out of sync (e.g. picked in another tab): reload the real state.
        try { state = (await api('api/draft.php')).draft; render(); } catch { /* ignore */ }
      }
      offerBox.querySelectorAll('button').forEach((b) => { b.disabled = false; });
    } finally {
      busy = false;
      offerBox.classList.remove('loading');
    }
  }

  render();
})();
