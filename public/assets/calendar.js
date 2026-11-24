(function () {
  'use strict';
  var cfg = window.IskraTMCalendarConfig || {};
  var words = cfg.strings || {};
  var lang = (cfg.locale || 'en').replace('_', '-');
  function dateFrom(s) { var p = s.split('-').map(Number); return new Date(p[0], p[1] - 1, p[2], 12); }
  function dateKey(d) { return [d.getFullYear(), String(d.getMonth() + 1).padStart(2, '0'), String(d.getDate()).padStart(2, '0')].join('-'); }
  function add(d, n) { var a = new Date(d.getTime()); a.setDate(a.getDate() + n); return a; }
  function el(tag, cls, content) { var n = document.createElement(tag); if (cls) n.className = cls; if (content !== undefined) n.textContent = content; return n; }
  function fmt(d, opts) { try { return new Intl.DateTimeFormat(lang, opts).format(d); } catch(e) { return new Intl.DateTimeFormat('en', opts).format(d); } }
  function monday(d) { return add(d, -((d.getDay() + 6) % 7)); }
  function dayName(d) { return fmt(d, { weekday: 'short' }); }
  function sportClass(name) { var s = (name || '').toLowerCase(); if (/run|lauf|jog/.test(s)) return 'running'; if (/cycl|rad|bike|velo/.test(s)) return 'cycling'; if (/swim|schwimm/.test(s)) return 'swimming'; if (/strength|kraft|fitness|gym/.test(s)) return 'strength'; if (/triathlon/.test(s)) return 'triathlon'; return 'other'; }
  function details(root, ev) {
    var modal = el('div', 'iskra-tm-overlay'); modal.setAttribute('role', 'presentation');
    var panel = el('section', 'iskra-tm-dialog'); panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-modal', 'true'); panel.setAttribute('aria-label', words.details || 'Training details');
    var close = el('button', 'iskra-tm-close', '×'); close.type = 'button'; close.setAttribute('aria-label', words.close || 'Close');
    var h = el('h3', ev.cancelled ? 'iskra-tm-cancelled-title' : '', ev.title); if(ev.cancelled)panel.appendChild(el('span','iskra-tm-status',words.cancelled || 'Cancelled')); var when = el('p', 'iskra-tm-dialog-date', fmt(dateFrom(ev.date), { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) + ' · ' + ev.start + '–' + ev.end);
    panel.appendChild(close); panel.appendChild(h); panel.appendChild(when);
    if (ev.sport) panel.appendChild(el('span', 'iskra-tm-pill ' + sportClass(ev.sport), ev.sport));
    if (ev.coach) panel.appendChild(el('p', '', (words.coach || 'Coach') + ': ' + ev.coach));
    if (ev.location) panel.appendChild(el('p', '', (words.location || 'Location') + ': ' + ev.location));
    if (ev.description) panel.appendChild(el('p', 'iskra-tm-description', ev.description));
    if (!ev.cancelled && ev.url && /^https?:\/\//i.test(ev.url)) { var a = el('a', 'iskra-tm-details-link', words.details || 'Training details'); a.href = ev.url; panel.appendChild(a); }
    modal.appendChild(panel); document.body.appendChild(modal); var before = document.activeElement; close.focus();
    function dismiss() { document.removeEventListener('keydown', onKey); modal.remove(); if (before && before.focus) before.focus(); }
    function onKey(e) { if (e.key === 'Escape') dismiss(); if (e.key === 'Tab') { var focusable = Array.from(panel.querySelectorAll('button,a')); if (focusable.length) { var first = focusable[0], last = focusable[focusable.length - 1]; if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); } else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); } } } }
    close.addEventListener('click', dismiss); modal.addEventListener('click', function (e) { if (e.target === modal) dismiss(); }); document.addEventListener('keydown', onKey);
  }
  function eventButton(root, ev, compact) {
    var btn = el('button', 'iskra-tm-event ' + sportClass(ev.sport) + (ev.cancelled ? ' is-cancelled' : '')); btn.type = 'button'; btn.title = ev.title + ' · ' + ev.start + '–' + ev.end;
    btn.appendChild(el('span', 'iskra-tm-event-compact-label', ev.cancelled ? '×' : ev.start)); if(ev.cancelled)btn.appendChild(el('span','iskra-tm-event-status',words.cancelled || 'Cancelled')); btn.appendChild(el('span', 'iskra-tm-event-title', ev.title)); btn.appendChild(el('span', 'iskra-tm-event-time', ev.start + '–' + ev.end));
    btn.addEventListener('click', function () { details(root, ev); }); return btn;
  }
  function start(root) {
    var selectedSport = ''; var showCancelled = true; var cachedEvents = []; var view = root.dataset.view || 'month'; var current = dateFrom(cfg.today || dateKey(new Date())); var today = dateFrom(cfg.today || dateKey(new Date())); var seq = 0;
    root.textContent = ''; var wrap = el('div', 'iskra-tm-wrap'); var toolbar = el('div', 'iskra-tm-toolbar');
    var left = el('div', 'iskra-tm-tools'); var prev = el('button', 'iskra-tm-nav', '‹'); var next = el('button', 'iskra-tm-nav', '›'); var now = el('button', 'iskra-tm-today', words.today || 'Today');
    prev.type = next.type = now.type = 'button'; prev.setAttribute('aria-label', words.previous || 'Previous'); next.setAttribute('aria-label', words.next || 'Next');
    left.appendChild(prev); left.appendChild(next); left.appendChild(now);
    var heading = el('h2', 'iskra-tm-period'); var views = el('div', 'iskra-tm-views');
    ['month', 'week', 'list'].forEach(function (v) { var b = el('button', 'iskra-tm-view', words[v] || v); b.type = 'button'; b.dataset.view = v; b.addEventListener('click', function () { view = v; refresh(); }); views.appendChild(b); });
    toolbar.appendChild(left); toolbar.appendChild(heading); toolbar.appendChild(views); wrap.appendChild(toolbar);
    var filters = el('div','iskra-tm-filters'); var filterLabel=el('label','iskra-tm-filter-label', words.sportFilter || 'Filter by sport'); var filter=el('select','iskra-tm-filter'); filter.setAttribute('aria-label',words.sportFilter || 'Filter by sport');
    function option(text,val){var o=el('option','',text);o.value=val;filter.appendChild(o);}
    option(words.allSports || 'All sports',''); (cfg.sports || []).forEach(function(sp){option(sp,sp);});
    filter.addEventListener('change',function(){selectedSport=filter.value;display(cachedEvents);});
    filterLabel.appendChild(filter);filters.appendChild(filterLabel);wrap.appendChild(filters);
    var cancelLabel=el('label','iskra-tm-cancel-filter');var cancelCheck=el('input');cancelCheck.type='checkbox';cancelCheck.checked=true;cancelCheck.addEventListener('change',function(){showCancelled=cancelCheck.checked;display(cachedEvents);});cancelLabel.appendChild(cancelCheck);cancelLabel.appendChild(document.createTextNode(' '+(words.showCancelled || 'Show cancelled trainings')));filters.appendChild(cancelLabel);var content = el('div', 'iskra-tm-content'); content.setAttribute('aria-live', 'polite'); wrap.appendChild(content); root.appendChild(wrap);
    // Use the actual rendered width, not viewport width: themes can contain calendars in narrow columns.
    function updateWidth() { root.classList.toggle('iskra-tm-compact', root.getBoundingClientRect().width < 760); }
    updateWidth();
    if (window.ResizeObserver) { var ro = new ResizeObserver(updateWidth); ro.observe(root); }
    else { window.addEventListener('resize', updateWidth); }
    function range() {
      if (view === 'week') { var begin = monday(current); return [begin, add(begin, 6)]; }
      if (view === 'list') { var base = new Date(current.getFullYear(), current.getMonth(), 1, 12); return [base, new Date(base.getFullYear(), base.getMonth() + 1, 0, 12)]; }
      var first = new Date(current.getFullYear(), current.getMonth(), 1, 12); var beginMonth = monday(first); var last = new Date(current.getFullYear(), current.getMonth() + 1, 0, 12); return [beginMonth, add(last, 6 - ((last.getDay() + 6) % 7))];
    }
    function renderGrid(events, startDay, endDay) {
      var grid = el('div', 'iskra-tm-grid'); grid.setAttribute('aria-label', words.month || 'Month'); for (var i = 0; i < 7; i++) grid.appendChild(el('div', 'iskra-tm-weekday', dayName(add(monday(new Date(2026, 10, 16, 12)), i))));
      var groups = Object.create(null); events.forEach(function (e) { (groups[e.date] || (groups[e.date] = [])).push(e); });
      for (var d = new Date(startDay); d <= endDay; d = add(d, 1)) {
        var key = dateKey(d); var cell = el('div', 'iskra-tm-day' + (d.getMonth() !== current.getMonth() && view === 'month' ? ' is-outside' : '') + (key === dateKey(today) ? ' is-today' : ''));
        cell.appendChild(el('div', 'iskra-tm-day-number', String(d.getDate()))); (groups[key] || []).forEach(function (e) { cell.appendChild(eventButton(root, e, true)); }); grid.appendChild(cell);
      }
      // Compact month/week layouts keep the visual date grid but expose full titles in a readable agenda.
      var section = el('div', 'iskra-tm-grid-section'); section.appendChild(grid);
      var agenda = el('div', 'iskra-tm-compact-agenda');
      agenda.appendChild(el('h3', 'iskra-tm-agenda-heading', words.agenda || 'Scheduled trainings'));
      agenda.appendChild(renderList(events));
      section.appendChild(agenda);
      return section;
    }
    function renderList(events) {
      var list = el('div', 'iskra-tm-list'); if (!events.length) { list.appendChild(el('p', 'iskra-tm-empty', words.empty || 'No trainings scheduled.')); return list; }
      var groups = Object.create(null); events.forEach(function (e) { (groups[e.date] || (groups[e.date] = [])).push(e); });
      Object.keys(groups).sort().forEach(function (date) { var section = el('section', 'iskra-tm-list-day'); section.appendChild(el('h3', '', fmt(dateFrom(date), {weekday:'long', day:'numeric', month:'long'})));
        groups[date].forEach(function (e) { var row = el('button', 'iskra-tm-list-event ' + sportClass(e.sport) + (e.cancelled ? ' is-cancelled' : '')); row.type = 'button'; row.appendChild(el('span', 'iskra-tm-list-time', e.start + '–' + e.end)); var text = el('span', 'iskra-tm-list-name'); text.appendChild(el('strong', '', e.title));if(e.cancelled)text.appendChild(el('small','iskra-tm-status',words.cancelled || 'Cancelled')); text.appendChild(el('small', '', [e.sport, e.location].filter(Boolean).join(' · '))); row.appendChild(text); row.addEventListener('click', function () { details(root,e); }); section.appendChild(row); }); list.appendChild(section); }); return list;
    }
    function display(events) { var filtered=events.filter(function(e){return (!selectedSport || e.sport===selectedSport) && (showCancelled || !e.cancelled);}); var r=range(); content.replaceChildren(view==='list'?renderList(filtered):renderGrid(filtered,r[0],r[1])); }
    function refresh() {
      var r = range(); var active = ++seq; content.replaceChildren(el('p', 'iskra-tm-loading', words.loading || 'Loading trainings…'));
      updateWidth();
      views.querySelectorAll('button').forEach(function (b) { b.classList.toggle('active', b.dataset.view === view); b.setAttribute('aria-pressed', b.dataset.view === view ? 'true' : 'false'); });
      heading.textContent = view === 'week' ? fmt(r[0], {month:'short', day:'numeric'}) + ' – ' + fmt(r[1], {month:'short',day:'numeric',year:'numeric'}) : fmt(current, {month:'long',year:'numeric'});
      var url = cfg.endpoint + '?start=' + encodeURIComponent(dateKey(r[0])) + '&end=' + encodeURIComponent(dateKey(r[1]));
      fetch(url, { credentials:'same-origin' }).then(function (resp) { if (!resp.ok) throw new Error('HTTP '+resp.status); return resp.json(); }).then(function (events) { if (active !== seq) return; if (!Array.isArray(events)) throw new Error('Response'); cachedEvents=events; display(events); }).catch(function () { if (active === seq) content.replaceChildren(el('p', 'iskra-tm-error', words.error || 'Calendar could not load. Please try again.')); });
    }
    prev.addEventListener('click', function () { current = view === 'week' ? add(current, -7) : new Date(current.getFullYear(), current.getMonth() - 1, 1, 12); refresh(); });
    next.addEventListener('click', function () { current = view === 'week' ? add(current, 7) : new Date(current.getFullYear(), current.getMonth() + 1, 1, 12); refresh(); });
    now.addEventListener('click', function () { current = new Date(today); refresh(); }); refresh();
  }
  function init() { document.querySelectorAll('.iskra-tm-calendar').forEach(start); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
