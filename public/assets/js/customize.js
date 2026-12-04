// Customize page: edit each team member's ability, item, nature, moves, level, IVs and EVs, then save.
(function () {
  'use strict';
  const { api, el, typeBadges, calcStats, STATS, STAT_LABEL, NATURE_KEY } = window.PTB;

  const data = JSON.parse(document.getElementById('team-data').textContent);
  const tabs = document.getElementById('member-tabs');
  const editor = document.getElementById('member-editor');
  const nameInput = document.getElementById('team-name');
  const saveBtn = document.getElementById('save-team');
  const errorBox = document.getElementById('save-errors');
  const PENDING_KEY = 'ptb_pending_team';

  const naturesById = Object.fromEntries(data.natures.map((n) => [n.nature_id, n]));
  const movesCache = new Map();   // pokemon_id -> Promise<moves[]>
  let current = 0;

  // ---------- restore edits made before a forced login ----------
  try {
    const pending = JSON.parse(sessionStorage.getItem(PENDING_KEY) || 'null');
    const sameTeam = pending && pending.team_id === data.team_id &&
      pending.members?.length === data.members.length &&
      pending.members.every((m, i) => m.pokemon_id === data.members[i].pokemon_id);
    if (sameTeam) {
      nameInput.value = pending.team_name;
      pending.members.forEach((m, i) => {
        const keepAbility = data.random_abilities ? data.members[i].ability_id : m.ability_id;
        Object.assign(data.members[i], m, { ability_id: keepAbility, card: data.members[i].card });
      });
      showErrors(['Your changes were kept. Press “Save team” to finish saving.'], 'info');
    }
    sessionStorage.removeItem(PENDING_KEY);
  } catch { /* storage unavailable: nothing to restore */ }

  function loadMoves(pokemonId) {
    if (!movesCache.has(pokemonId)) {
      movesCache.set(pokemonId, api(`api/pokemon.php?id=${pokemonId}`).then((r) => r.moves));
    }
    return movesCache.get(pokemonId);
  }

  // ---------- tabs ----------
  function memberProblems(m) {
    const p = [];
    if (!m.moves.some((x) => x)) p.push('no moves');
    if (STATS.reduce((a, s) => a + m.evs[s], 0) > 510) p.push('EVs over 510');
    return p;
  }

  function renderTabs() {
    tabs.replaceChildren(...data.members.map((m, i) => {
      const warn = memberProblems(m).length > 0;
      return el('li', {},
        el('button', {
          type: 'button',
          class: `member-tab${i === current ? ' active' : ''}${warn ? ' warn' : ''}`,
          'aria-current': i === current ? 'true' : null,
          onclick: () => { current = i; renderTabs(); renderEditor(); },
        },
        el('img', { src: m.card.sprite_url, alt: '' }),
        el('span', {}, m.card.name),
        warn ? el('span', { class: 'warn-dot', title: memberProblems(m).join(', ') }, '!') : null));
    }));
  }

  // ---------- editor ----------
  function field(label, control, hint) {
    return el('label', { class: 'field' }, el('span', { class: 'field-label' }, label), control,
      hint instanceof Node ? hint : hint ? el('small', { class: 'hint' }, hint) : null);
  }

  function natureLabel(n) {
    if (!n.plus) return `${n.name} (neutral)`;
    return `${n.name} (+${STAT_LABEL[NATURE_KEY[n.plus]]} −${STAT_LABEL[NATURE_KEY[n.minus]]})`;
  }

  function moveLabel(mv) {
    const bits = [mv.type, mv.category];
    if (mv.power) bits.push(`${mv.power} BP`);
    return `${mv.name} — ${bits.filter(Boolean).join(', ')}`;
  }

  function renderEditor() {
    const m = data.members[current];
    const c = m.card;

    // Ability
    const abilitySelect = el('select', { disabled: data.random_abilities, onchange: (e) => {
      m.ability_id = Number(e.target.value); abilityInfo.textContent = abilityEffect(); } },
      c.abilities.map((a) => el('option', { value: a.ability_id, selected: a.ability_id === m.ability_id },
        a.name + (a.hidden ? ' (hidden)' : ''))));
    const abilityEffect = () => c.abilities.find((a) => a.ability_id === m.ability_id)?.effect || '';
    const abilityInfo = el('small', { class: 'hint' }, abilityEffect());
    if (data.random_abilities && !c.abilities.some((a) => a.ability_id === m.ability_id)) {
      abilitySelect.append(el('option', { value: m.ability_id, selected: true }, 'Rolled ability'));
    }

    // Item: only items this species may hold, grouped by category
    const allowed = data.items.filter((it) => it.only_dex.length === 0 || it.only_dex.includes(c.dex_number));
    const groups = {};
    for (const it of allowed) (groups[it.category || 'Other'] ||= []).push(it);
    const special = allowed.filter((it) => it.only_dex.length > 0);
    const itemSelect = el('select', { onchange: (e) => {
      m.item_id = e.target.value ? Number(e.target.value) : null; itemInfo.textContent = itemEffect(); } },
      el('option', { value: '' }, '— none —'),
      special.length ? el('optgroup', { label: `Just for ${c.name}` },
        special.map((it) => el('option', { value: it.item_id, selected: it.item_id === m.item_id }, it.name))) : null,
      Object.keys(groups).sort().map((g) => el('optgroup', { label: g },
        groups[g].filter((it) => it.only_dex.length === 0)
          .map((it) => el('option', { value: it.item_id, selected: it.item_id === m.item_id }, it.name)))));
    const itemEffect = () => data.items.find((it) => it.item_id === m.item_id)?.effect || '';
    const itemInfo = el('small', { class: 'hint' }, itemEffect());

    // Nature
    const natureSelect = el('select', { onchange: (e) => {
      m.nature_id = e.target.value ? Number(e.target.value) : null; updateStats(); } },
      el('option', { value: '' }, '— none (neutral) —'),
      data.natures.map((n) => el('option', { value: n.nature_id, selected: n.nature_id === m.nature_id }, natureLabel(n))));

    // Level
    const levelInput = el('input', { type: 'number', min: 1, max: 100, value: m.level, oninput: (e) => {
      m.level = clamp(e.target.value, 1, 100); updateStats(); } });

    // Moves (filled after the learnset loads)
    const moveBox = el('div', { class: 'moves' }, el('p', { class: 'hint' }, 'Loading moves…'));
    loadMoves(m.pokemon_id).then((moves) => {
      if (data.members[current] !== m) return; // user switched tabs
      const byId = Object.fromEntries(moves.map((mv) => [mv.move_id, mv]));
      const rows = [0, 1, 2, 3].map((slot) => {
        const info = el('small', { class: 'hint move-info' });
        const showInfo = () => {
          const mv = byId[m.moves[slot]];
          info.textContent = mv ? [mv.accuracy ? `${mv.accuracy}% acc` : null, mv.pp ? `${mv.pp} PP` : null,
            mv.priority ? `priority ${mv.priority > 0 ? '+' : ''}${mv.priority}` : null, mv.effect]
            .filter(Boolean).join(' · ') : '';
        };
        const sel = el('select', { 'aria-label': `Move ${slot + 1}`, onchange: (e) => {
          const v = e.target.value ? Number(e.target.value) : null;
          if (v && m.moves.some((x, j) => j !== slot && x === v)) {
            e.target.value = m.moves[slot] ?? '';
            info.textContent = 'That move is already in another slot.';
            return;
          }
          m.moves[slot] = v; showInfo(); renderTabs();
        } },
        el('option', { value: '' }, '— empty —'),
        moves.map((mv) => el('option', { value: mv.move_id, selected: mv.move_id === m.moves[slot] }, moveLabel(mv))));
        showInfo();
        return el('div', { class: 'move-row' }, el('span', { class: 'move-num' }, slot + 1), el('div', {}, sel, info));
      });
      moveBox.replaceChildren(el('p', { class: 'hint' }, `${moves.length} moves ${c.name} can learn.`), ...rows);
    }).catch((err) => {
      moveBox.replaceChildren(el('p', { class: 'flash error' }, `Couldn't load moves: ${err.message}`));
    });

    // IVs / EVs / final stats
    const statCells = {};
    const levelHead = el('th', {}, `Lv. ${m.level}`);
    const evLeft = el('span', { class: 'ev-left' });
    const statRows = STATS.map((s) => {
      const iv = el('input', { type: 'number', min: 0, max: 31, value: m.ivs[s], 'aria-label': `${STAT_LABEL[s]} IV`,
        oninput: (e) => { m.ivs[s] = clamp(e.target.value, 0, 31); updateStats(); } });
      const evNum = el('input', { type: 'number', min: 0, max: 252, step: 4, value: m.evs[s], 'aria-label': `${STAT_LABEL[s]} EV`,
        oninput: (e) => { m.evs[s] = clamp(e.target.value, 0, 252); evRange.value = m.evs[s]; updateStats(); } });
      const evRange = el('input', { type: 'range', min: 0, max: 252, step: 4, value: m.evs[s], tabindex: -1, 'aria-hidden': 'true',
        oninput: (e) => { m.evs[s] = clamp(e.target.value, 0, 252); evNum.value = m.evs[s]; updateStats(); } });
      statCells[s] = el('td', { class: 'final' });
      return el('tr', {}, el('th', {}, STAT_LABEL[s]), el('td', { class: 'base' }, c.stats[s]),
        el('td', {}, iv), el('td', { class: 'ev' }, evRange, evNum), statCells[s]);
    });

    function updateStats() {
      const nature = m.nature_id ? naturesById[m.nature_id] : null;
      const st = calcStats(c.stats, m.ivs, m.evs, m.level, nature);
      for (const s of STATS) {
        statCells[s].textContent = st[s];
        statCells[s].className = 'final' + (nature && NATURE_KEY[nature.plus] === s ? ' up' : '') +
          (nature && NATURE_KEY[nature.minus] === s ? ' down' : '');
      }
      levelHead.textContent = `Lv. ${m.level}`;
      const used = STATS.reduce((a, s) => a + m.evs[s], 0);
      evLeft.textContent = used > 510 ? `${used - 510} EVs over the 510 limit` : `${510 - used} EVs left`;
      evLeft.classList.toggle('over', used > 510);
      renderTabs();
    }

    const presets = el('div', { class: 'presets' },
      el('button', { type: 'button', class: 'btn', onclick: () => setIvs(31) }, 'All IVs 31'),
      el('button', { type: 'button', class: 'btn', onclick: () => setEvs(0) }, 'Clear EVs'));
    function setIvs(v) { STATS.forEach((s) => { m.ivs[s] = v; }); renderEditor(); }
    function setEvs(v) { STATS.forEach((s) => { m.evs[s] = v; }); renderEditor(); }

    editor.replaceChildren(
      el('header', { class: 'editor-head' },
        el('img', { src: c.sprite_url, alt: '' }),
        el('div', {}, el('h2', {}, c.name), el('div', {}, typeBadges(c.types)),
          el('p', { class: 'hint' }, `Slot ${m.slot} · base stat total ${c.bst}`))),
      el('div', { class: 'editor-grid' },
        field('Ability', abilitySelect, abilityInfoWrap(abilityInfo, data.random_abilities)),
        field('Held item', itemSelect, itemInfo),
        field('Nature', natureSelect, null),
        field('Level', levelInput, null)),
      el('h3', {}, 'Moves'), moveBox,
      el('div', { class: 'stats-head' }, el('h3', {}, 'IVs, EVs and stats'), evLeft, presets),
      el('table', { class: 'stat-editor' },
        el('thead', {}, el('tr', {}, el('th', {}, ''), el('th', {}, 'Base'), el('th', {}, 'IV'),
          el('th', {}, 'EV'), levelHead)),
        el('tbody', {}, statRows)));
    updateStats();
  }

  function abilityInfoWrap(info, locked) {
    if (locked) info.textContent = `Locked by random abilities. ${info.textContent}`;
    return info;
  }

  function clamp(v, lo, hi) {
    const n = Math.round(Number(v));
    return Number.isFinite(n) ? Math.min(hi, Math.max(lo, n)) : lo;
  }

  // ---------- save ----------
  function payload() {
    return {
      team_id: data.team_id,
      team_name: nameInput.value.trim(),
      members: data.members.map((m) => ({
        pokemon_id: m.pokemon_id, ability_id: m.ability_id, item_id: m.item_id, nature_id: m.nature_id,
        moves: m.moves, level: m.level, ivs: m.ivs, evs: m.evs,
      })),
    };
  }

  function showErrors(list, kind = 'error') {
    errorBox.className = `flash ${kind}`;
    errorBox.replaceChildren(el('ul', {}, list.map((e) => el('li', {}, e))));
    errorBox.hidden = list.length === 0;
    if (list.length) errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  saveBtn.addEventListener('click', async () => {
    const body = payload();
    const local = [];
    if (!body.team_name) local.push('Give your team a name.');
    data.members.forEach((m) => {
      const p = memberProblems(m);
      if (p.length) local.push(`${m.card.name}: ${p.join(', ')}.`);
    });
    if (local.length) { showErrors(local); return; }

    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving…';
    try {
      const res = await api('api/team_save.php', body);
      window.location.href = res.redirect;
    } catch (err) {
      if (err.status === 401) {
        try { sessionStorage.setItem(PENDING_KEY, JSON.stringify(body)); } catch { /* ignore */ }
        window.location.href = err.data.login_url;
        return;
      }
      showErrors([err.message, ...(err.data.errors || [])]);
    } finally {
      saveBtn.disabled = false;
      saveBtn.textContent = 'Save team';
    }
  });

  renderTabs();
  renderEditor();
})();
