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
  function sportLabel(name) {
    if (!/^de(?:-|$)/i.test(lang)) return name;
    var defaultNames = {'running':'Laufen','cycling':'Radfahren','swimming':'Schwimmen','strength':'Krafttraining','triathlon':'Triathlon','other':'Sonstiges'};
    return defaultNames[(name||'').trim().toLowerCase()] || name;
  }
  function sportClass(name) { var s = (name || '').toLowerCase(); if (/run|lauf|jog/.test(s)) return 'running'; if (/cycl|rad|bike|velo/.test(s)) return 'cycling'; if (/swim|schwimm/.test(s)) return 'swimming'; if (/strength|kraft|fitness|gym/.test(s)) return 'strength'; if (/triathlon/.test(s)) return 'triathlon'; return 'other'; }
  function colorFor(ev) { return /^#[0-9a-f]{6}$/i.test(ev.sport_color || '') ? ev.sport_color : '#64748b'; }
  function lightColor(hex) { var h = hex.substring(1); var v = [0,2,4].map(function (i) {return parseInt(h.slice(i,i+2),16);}); return 'rgb('+v.map(function (n) {return Math.round(n*0.13+255*0.87);}).join(',')+')'; }
  function darkColor(hex) { var h = hex.substring(1); var v = [0,2,4].map(function (i) {return parseInt(h.slice(i,i+2),16);}); return 'rgb('+v.map(function(n){return Math.round(n*0.43);}).join(',')+')'; }
  function setSport(button, ev) { var col=colorFor(ev);button.style.setProperty('--sport-accent',col);button.style.setProperty('--sport-surface',lightColor(col));button.style.setProperty('--sport-ink',darkColor(col)); }
  function details(root, ev) {
    var modal = el('div', 'iskra-tm-overlay'); modal.setAttribute('role','presentation');
    var panel = el('section','iskra-tm-dialog');panel.setAttribute('role','dialog');panel.setAttribute('aria-modal','true');panel.setAttribute('aria-label',words.details || 'Training details');
    panel.style.setProperty('--sport-accent',colorFor(ev));
    var close=el('button','iskra-tm-close','×');close.type='button';close.setAttribute('aria-label',words.close||'Close');panel.appendChild(close);
    var head=el('div','iskra-tm-dialog-head');
    if(ev.sport) head.appendChild(el('span','iskra-tm-pill',sportLabel(ev.sport)));
    if(ev.cancelled) head.appendChild(el('span','iskra-tm-status',words.cancelled||'Cancelled'));
    head.appendChild(el('h3',ev.cancelled?'iskra-tm-cancelled-title':'',ev.title));
    head.appendChild(el('p','iskra-tm-dialog-date',fmt(dateFrom(ev.date),{weekday:'long',month:'long',day:'numeric',year:'numeric'})+' · '+ev.start+'–'+ev.end));
    panel.appendChild(head);
    var body=el('div','iskra-tm-dialog-body');var data=el('div','iskra-tm-dialog-data');
    [[words.coach||'Coach',ev.coach],[words.location||'Location',ev.location]].forEach(function(pair){if(!pair[1])return;var cell=el('div','iskra-tm-dialog-data-item');cell.appendChild(el('small','',pair[0]));cell.appendChild(el('strong','',pair[1]));data.appendChild(cell);});
    if(data.children.length)body.appendChild(data);
    if(ev.description)body.appendChild(el('p','iskra-tm-description',ev.description));
    if(!ev.cancelled && ev.url && /^https?:\/\//i.test(ev.url)){var a=el('a','iskra-tm-details-link',words.details||'Training details');a.href=ev.url;body.appendChild(a);}
    panel.appendChild(body);modal.appendChild(panel);document.body.appendChild(modal);var before=document.activeElement;close.focus();
    function dismiss(){document.removeEventListener('keydown',onKey);modal.remove();if(before&&before.focus)before.focus();}
    function onKey(e){if(e.key==='Escape')dismiss();if(e.key==='Tab'){var all=Array.from(panel.querySelectorAll('button,a'));if(all.length){var first=all[0],last=all[all.length-1];if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus();}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}}}}
    close.addEventListener('click',dismiss);modal.addEventListener('click',function(e){if(e.target===modal)dismiss();});document.addEventListener('keydown',onKey);
  }
  function eventButton(root, ev, compact) {
    var btn = el('button', 'iskra-tm-event ' + sportClass(ev.sport) + (ev.cancelled ? ' is-cancelled' : '')); btn.type = 'button'; btn.title = ev.title + ' · ' + ev.start + '–' + ev.end;
    btn.appendChild(el('span', 'iskra-tm-event-compact-label', ev.cancelled ? '×' : ev.start)); if(ev.cancelled)btn.appendChild(el('span','iskra-tm-event-status',words.cancelled || 'Cancelled')); btn.appendChild(el('span', 'iskra-tm-event-title', ev.title)); btn.appendChild(el('span', 'iskra-tm-event-time', ev.start + '–' + ev.end));
    setSport(btn,ev);btn.addEventListener('click', function () { details(root, ev); }); return btn;
  }
  function start(root) {
    var selectedSport = ''; var showCancelled = true; var cachedEvents = []; var view = root.dataset.view || 'month'; var current = dateFrom(cfg.today || dateKey(new Date())); var today = dateFrom(cfg.today || dateKey(new Date())); var seq = 0;
    root.textContent = ''; var wrap = el('div', 'iskra-tm-wrap');
    // Club-neutral, brand-customizable heading. Month and count remain dynamic.
    var intro = el('div','iskra-tm-intro');
    var eyebrow = el('div','iskra-tm-eyebrow',words.eyebrow || 'Club training calendar');
    var introTitle = el('h2','iskra-tm-intro-title');
    var titlePart = el('span','iskra-tm-intro-subtitle',words.calendarTitle || 'Training & Events');
    introTitle.appendChild(titlePart);
    var subtitle = el('p','iskra-tm-intro-description',words.calendarSubtitle || 'Training sessions, competitions and club events at a glance.');
    var metrics = el('div','iskra-tm-intro-metrics');
    var monthPart = el('span','iskra-tm-intro-month');
    var meta = el('span','iskra-tm-intro-meta');
    metrics.appendChild(monthPart);metrics.appendChild(meta);
    intro.appendChild(eyebrow);intro.appendChild(introTitle);intro.appendChild(subtitle);intro.appendChild(metrics);
    wrap.appendChild(intro);
    var toolbar = el('div', 'iskra-tm-toolbar');
    var left = el('div', 'iskra-tm-tools'); var prev = el('button', 'iskra-tm-nav', '‹'); var next = el('button', 'iskra-tm-nav', '›'); var now = el('button', 'iskra-tm-today', words.today || 'Today');
    prev.type = next.type = now.type = 'button'; prev.setAttribute('aria-label', words.previous || 'Previous'); next.setAttribute('aria-label', words.next || 'Next');
    left.appendChild(prev); left.appendChild(next); left.appendChild(now);
    var heading = el('h2', 'iskra-tm-period'); var views = el('div', 'iskra-tm-views');
    ['month', 'week', 'list'].forEach(function (v) { var b = el('button', 'iskra-tm-view', words[v] || v); b.type = 'button'; b.dataset.view = v; b.addEventListener('click', function () { view = v; refresh(); }); views.appendChild(b); });
    toolbar.appendChild(left); toolbar.appendChild(heading); toolbar.appendChild(views); wrap.appendChild(toolbar);
    var filters = el('div','iskra-tm-filters'); var filterLabel=el('label','iskra-tm-filter-label', words.sportFilter || 'Filter by sport'); var filter=el('select','iskra-tm-filter'); filter.setAttribute('aria-label',words.sportFilter || 'Filter by sport');
    function option(text,val){var o=el('option','',text);o.value=val;filter.appendChild(o);}
    option(words.allSports || 'All sports',''); (cfg.sports || []).forEach(function(sp){option(sportLabel(sp),sp);});
    filter.addEventListener('change',function(){selectedSport=filter.value;display(cachedEvents);});
    filterLabel.appendChild(filter);filters.appendChild(filterLabel);wrap.appendChild(filters);
    var legend=el('div','iskra-tm-legend');
    // The color legend reflects the taxonomy color settings, without changing filters or API values.
    var sportColors=cfg.sportColors || {};
    (cfg.sports || []).forEach(function(sp){
      var badge=el('span','iskra-tm-legend-item');
      var dot=el('i','iskra-tm-legend-dot');dot.style.backgroundColor=sportColors[sp] || '#64748b';
      badge.appendChild(dot);badge.appendChild(document.createTextNode(sportLabel(sp)));legend.appendChild(badge);
    });
    filters.insertBefore(legend,filterLabel);
    var cancelLabel=el('label','iskra-tm-cancel-filter');var cancelCheck=el('input');cancelCheck.type='checkbox';cancelCheck.checked=true;cancelCheck.addEventListener('change',function(){showCancelled=cancelCheck.checked;display(cachedEvents);});cancelLabel.appendChild(cancelCheck);cancelLabel.appendChild(document.createTextNode(' '+(words.showCancelled || 'Show cancelled trainings')));filters.appendChild(cancelLabel);var content = el('div', 'iskra-tm-content'); content.setAttribute('aria-live', 'polite'); wrap.appendChild(content); root.appendChild(wrap);
    // Use the actual rendered width, not viewport width: themes can contain calendars in narrow columns.
    function updateWidth() { root.classList.toggle('iskra-tm-compact', root.getBoundingClientRect().width < 640); }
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
        groups[date].forEach(function (e) { var row = el('button', 'iskra-tm-list-event ' + sportClass(e.sport) + (e.cancelled ? ' is-cancelled' : '')); row.type = 'button'; row.appendChild(el('span', 'iskra-tm-list-time', e.start + '–' + e.end)); var text = el('span', 'iskra-tm-list-name'); text.appendChild(el('strong', '', e.title));if(e.cancelled)text.appendChild(el('small','iskra-tm-status',words.cancelled || 'Cancelled')); text.appendChild(el('small', '', [sportLabel(e.sport), e.location].filter(Boolean).join(' · '))); row.appendChild(text); setSport(row,e);row.addEventListener('click', function () { details(root,e); }); section.appendChild(row); }); list.appendChild(section); }); return list;
    }
    function display(events) {
      var filtered=events.filter(function(e){return (!selectedSport || e.sport===selectedSport) && (showCancelled || !e.cancelled);});
      var r=range(); content.replaceChildren(view==='list'?renderList(filtered):renderGrid(filtered,r[0],r[1]));
      var n=filtered.length;
      meta.textContent = n+' '+(n===1 ? (words.sessionSingular||'session') : (words.sessionPlural||'sessions'));
      if(view==='month' && n){
        var agenda=el('section','iskra-tm-editorial-agenda');
        var row=el('div','iskra-tm-editorial-agenda-top');
        row.appendChild(el('div','iskra-tm-agenda-kicker',words.nextSessions||'AT A GLANCE'));
        row.appendChild(el('h3','iskra-tm-editorial-agenda-heading',words.agenda||'Scheduled trainings'));
        agenda.appendChild(row);
        var sorted=filtered.slice().sort(function(a,b){return (a.date+a.start).localeCompare(b.date+b.start);});
        var future=sorted.filter(function(e){return e.date >= dateKey(today);});
        var shown=(future.length ? future : sorted).slice(0,6);
        shown.forEach(function(e){
          var item=el('button','iskra-tm-agenda-row'+(e.cancelled?' is-cancelled':''));item.type='button';setSport(item,e);
          var d=dateFrom(e.date),day=el('span','iskra-tm-agenda-date');
          day.appendChild(el('strong','',String(d.getDate())));
          day.appendChild(el('small','',fmt(d,{weekday:'short'})));item.appendChild(day);
          var info=el('span','iskra-tm-agenda-info');info.appendChild(el('small','',e.start+'–'+e.end+'  ·  '+(e.location||sportLabel(e.sport))));
          info.appendChild(el('strong','',e.title));if(e.cancelled)info.appendChild(el('em','',words.cancelled||'Cancelled'));
          item.appendChild(info);item.appendChild(el('span','iskra-tm-agenda-arrow','↗'));
          item.addEventListener('click',function(){details(root,e);});agenda.appendChild(item);
        });content.appendChild(agenda);
      }
    }
    function refresh() {
      var r = range(); var active = ++seq; content.replaceChildren(el('p', 'iskra-tm-loading', words.loading || 'Loading trainings…'));
      updateWidth();
      views.querySelectorAll('button').forEach(function (b) { b.classList.toggle('active', b.dataset.view === view); b.setAttribute('aria-pressed', b.dataset.view === view ? 'true' : 'false'); });
      monthPart.textContent=fmt(current,{month:'long',year:'numeric'});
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
