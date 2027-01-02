/* Native editor visibility switches; writes use the existing publication service. */
(function () {
  'use strict';
  const element = document.getElementById('hgEntityVisibilityConfig');
  if (!element) return;
  const config = JSON.parse(element.textContent);
  const allowed = new Set(['character','group','organization','chapter','season','chronicle','item','document','map_poi','timeline_event','character_relation']);
  function markup(kind, id) {
    id = Number(id);
    return allowed.has(kind) && Number.isSafeInteger(id) && id > 0
      ? '<span class="hg-entity-visibility" data-entity-visibility="'+kind+'" data-entity-id="'+id+'"></span>' : '';
  }
  async function request(values) {
    const response = await fetch(config.endpoint, {method:'POST', credentials:'same-origin', cache:'no-store',
      headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},
      body:new URLSearchParams(Object.assign({csrf:config.csrf},values))});
    const data = await response.json();
    if (!response.ok || !data.ok) throw new Error(data.message || 'No se pudo consultar la visibilidad.');
    return data.data;
  }
  const historyLabels = {
    character:'Personaje', group:'Manada', organization:'Organización', chapter:'Episodio',
    season:'Temporada', chronicle:'Crónica', item:'Objeto', document:'Documento',
    map_poi:'Punto de interés', timeline_event:'Evento', character_relation:'Relación'
  };
  let historyDialog, historyTrigger, historyGeneration = 0;

  function canShowHistory() {
    return typeof HTMLDialogElement !== 'undefined' && typeof HTMLDialogElement.prototype.showModal === 'function';
  }
  function historyModal() {
    if (historyDialog) return historyDialog;
    const dialog = document.createElement('dialog');
    dialog.id = 'hgEntityVisibilityHistoryDialog';
    dialog.className = 'hg-entity-visibility-history-modal';
    dialog.setAttribute('aria-labelledby','hgEntityVisibilityHistoryTitle');
    dialog.setAttribute('aria-describedby','hgEntityVisibilityHistoryEntity');
    // Static structure only. All data from the audit endpoint is inserted as text.
    dialog.innerHTML = '<header class="hg-entity-visibility-history-modal__header">'
      + '<div><h2 id="hgEntityVisibilityHistoryTitle">Historial de visibilidad</h2>'
      + '<p id="hgEntityVisibilityHistoryEntity"></p></div>'
      + '<button type="button" class="hg-entity-visibility-history-modal__close" aria-label="Cerrar historial" autofocus>Cerrar ×</button></header>'
      + '<div class="hg-entity-visibility-history-modal__body">'
      + '<p class="hg-entity-visibility-history-modal__status" role="status"></p>'
      + '<div class="hg-entity-visibility-history-modal__entries"></div></div>';
    const close = dialog.querySelector('button');
    close.addEventListener('click',()=>dialog.close());
    // Native dialog handles Escape, inert background, focus containment and top-layer stacking.
    let backdropPressed = false;
    const outside = event => {
      const rect = dialog.getBoundingClientRect();
      return event.target === dialog && (event.clientX < rect.left || event.clientX > rect.right
        || event.clientY < rect.top || event.clientY > rect.bottom);
    };
    dialog.addEventListener('pointerdown', event => { backdropPressed = outside(event); });
    dialog.addEventListener('click', event => {
      if (backdropPressed && outside(event)) dialog.close();
      backdropPressed = false;
    });
    dialog.addEventListener('close',()=>{
      if (dialog.open) return;
      historyGeneration++;
      const trigger = historyTrigger;
      historyTrigger = null;
      if (trigger?.isConnected) trigger.focus({preventScroll:true});
    });
    document.body.append(dialog);
    return historyDialog = dialog;
  }
  function historyTable(events, recent) {
    const table = document.createElement('table');
    const header = table.createTHead().insertRow();
    const headings = recent ? ['Entidad','Fecha','Estado','Administrador'] : ['Fecha','Estado','Administrador'];
    for (const heading of headings) {
      const th = document.createElement('th');
      th.scope = 'col';
      th.textContent = heading;
      header.append(th);
    }
    const body = table.createTBody();
    for (const event of events) {
      const row = body.insertRow();
      const values = [event.changed_at, event.action === 'hide' ? 'Oculta' : event.action === 'publish' ? 'Publicada' : event.action, event.actor];
      if (recent) values.unshift((event.label || '') + ' (#' + event.entity_id + ')');
      for (const value of values) row.insertCell().textContent = String(value ?? '');
    }
    return table;
  }
  async function openHistory(kind, id, trigger) {
    const dialog = historyModal();
    const generation = ++historyGeneration;
    historyTrigger = trigger;
    const entity = dialog.querySelector('#hgEntityVisibilityHistoryEntity');
    const status = dialog.querySelector('[role="status"]');
    const entries = dialog.querySelector('.hg-entity-visibility-history-modal__entries');
    const subject = id === 0 ? 'Decisiones recientes · ' + historyLabels[kind] : historyLabels[kind] + ' #' + id;
    entity.textContent = subject;
    status.textContent = 'Consultando el historial…';
    status.dataset.error = 'false';
    entries.replaceChildren();
    dialog.querySelector('.hg-entity-visibility-history-modal__body').scrollTop = 0;
    if (!dialog.open) dialog.showModal();
    dialog.querySelector('button').focus({preventScroll:true});
    try {
      const events = await request({entity_visibility_action:'history', entity_kind:kind, entity_id:String(id)});
      // A late response from a closed/replaced dialog must never overwrite the new entity.
      if (!dialog.open || historyGeneration !== generation) return;
      if (!Array.isArray(events)) throw new Error('Respuesta no válida.');
      if (!events.length) {
        status.textContent = 'Sin decisiones de visibilidad registradas.';
        return;
      }
      if (id > 0 && events[0].label) entity.textContent = subject + ' · ' + events[0].label;
      status.textContent = events.length === 100 ? 'Últimas 100 decisiones registradas.' : events.length + (events.length === 1 ? ' decisión registrada.' : ' decisiones registradas.');
      entries.append(historyTable(events,id === 0));
    } catch (error) {
      if (!dialog.open || historyGeneration !== generation) return;
      status.dataset.error = 'true';
      status.textContent = 'No se pudo consultar el historial. Cierra y vuelve a abrir la ventana para reintentar.';
    }
  }
  function historyTarget(node, fallback = false) {
    const kind = fallback ? node.dataset.entityVisibilityHistoryFallback : node.dataset.entityVisibilityHistory;
    const id = Number(node.dataset.entityId);
    return allowed.has(kind) && node.dataset.entityId !== '' && Number.isSafeInteger(id) && id >= 0 ? {kind,id} : null;
  }
  // Delegation also covers server-rendered history links and AJAX-replaced rows.
  document.addEventListener('click',event=>{
    const trigger = event.target.closest?.('a[data-entity-visibility-history]');
    if (!trigger || !canShowHistory() || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const target = historyTarget(trigger);
    if (!target) return;
    event.preventDefault();
    event.stopPropagation();
    openHistory(target.kind,target.id,trigger);
  },true);

  let statusSequence = 0;
  function setStatus(node, message, error = false) {
    const button = node.querySelector('button');
    const status = node.querySelector('[role="status"]');
    status.textContent = message;
    status.dataset.error = String(error);
    button.dataset.error = String(error);
    const editorial = node.state ? (node.state.editorial_public ? 'Publicada' : 'Oculta') + ' · ' : '';
    node.title = button.title = editorial + message;
  }
  function paint(node, state) {
    const button = node.querySelector('button');
    node.state = state;
    button.disabled = !state;
    button.setAttribute('aria-checked', String(!!state?.editorial_public));
    button.dataset.inheritedHidden = String(!!state?.inherited_hidden);
    setStatus(node, !state ? 'No se pudo consultar el estado.' : state.inherited_hidden ? 'Oculta por ' + (state.inherited_from === 'character' ? 'personaje' : state.inherited_from === 'chronicle' ? 'crónica' : 'temporada') : state.effective_public ? 'Visible al público' : 'Oculta al público', !state);
  }
  function build(node) {
    if (node.querySelector('button')) return;
    node.generation = 0;
    const button = document.createElement('button');
    button.type = 'button'; button.className = 'hg-entity-visibility__switch';
    button.setAttribute('role','switch'); button.setAttribute('aria-checked','false');
    button.disabled = true;
    button.setAttribute('aria-label','Visibilidad editorial de entidad');
    const status = document.createElement('span'); status.className = 'hg-entity-visibility__status'; status.setAttribute('role','status');
    status.id = 'hg-entity-visibility-status-' + (++statusSequence);
    button.setAttribute('aria-describedby', status.id);
    // Keep history as a separate, compact action rather than widening the switch cell.
    const actionCell = node.closest('td.hg-entity-visibility-cell')?.nextElementSibling;
    const actions = actionCell?.querySelector('.adm-actions-inline') || actionCell;
    const history = actions?.querySelector('.hg-entity-visibility__history--compact') || document.createElement('a');
    history.className = 'hg-entity-visibility__history' + (actions ? ' hg-entity-visibility__history--compact' : '');
    history.textContent = actions ? '◷' : 'Historial';
    history.setAttribute('aria-label','Historial de visibilidad');
    history.title = 'Historial de visibilidad';
    history.dataset.entityVisibilityHistory = node.dataset.entityVisibility;
    history.dataset.entityId = node.dataset.entityId;
    history.setAttribute('aria-haspopup','dialog');
    history.href = node.dataset.entityVisibility === 'character_relation'
      ? '/talim?s=admin_relations&visibility_entity='+Number(node.dataset.entityId)+'#relationVisibilityHistory'
      : '/talim?s=admin_spoilers&kind='+node.dataset.entityVisibility+'&visibility_entity='+Number(node.dataset.entityId);
    node.append(button,status);
    (actions || node).append(history);
    setStatus(node,'Consultando…');
    button.addEventListener('click', async function (event) {
      event.stopPropagation();
      if (!node.state || button.disabled) return;
      node.generation++;
      button.disabled = true; setStatus(node,'Guardando…');
      try {
        const states = await request({entity_visibility_action:'set',entity_kind:node.dataset.entityVisibility,
          entity_id:node.dataset.entityId,is_published:node.state.editorial_public?'0':'1'});
        paint(node,states.find(state=>state.id===Number(node.dataset.entityId)));
      } catch (error) {
        // A lost response can follow a committed write. Re-read rather than
        // claiming the previous state still applies or blindly retrying a flip.
        node.state = null; button.disabled = true; setStatus(node,'Verificando…');
        try {
          const states = await request({entity_visibility_action:'read',entity_kind:node.dataset.entityVisibility,entity_ids:node.dataset.entityId});
          paint(node,states.find(state=>state.id===Number(node.dataset.entityId)));
          setStatus(node,status.textContent + ' · '+error.message,true);
        } catch (readError) { paint(node,null); setStatus(node,'Estado no disponible. Recarga la página.',true); }
      }
    });
  }
  async function refresh(root) {
    const groups = new Map();
    (root || document).querySelectorAll('[data-entity-visibility]').forEach(node=>{
      const kind = node.dataset.entityVisibility;
      if (!allowed.has(kind)) return;
      build(node);
      if (!groups.has(kind)) groups.set(kind,[]);
      groups.get(kind).push(node);
    });
    for (const [kind,nodes] of groups) {
      const ids = [...new Set(nodes.map(node=>Number(node.dataset.entityId)).filter(id=>Number.isSafeInteger(id)&&id>0))];
      for (let offset=0;offset<ids.length;offset+=200) {
        const batch = ids.slice(offset,offset+200);
        const affected = nodes.filter(node=>batch.includes(Number(node.dataset.entityId)));
        const generations = new Map(affected.map(node=>[node,node.generation]));
        try {
          const states = await request({entity_visibility_action:'read',entity_kind:kind,entity_ids:batch.join(',')});
          for (const node of affected) if (generations.get(node)===node.generation && (!node.querySelector('button').disabled || !node.state)) paint(node,states.find(state=>state.id===Number(node.dataset.entityId)));
        } catch (error) { for (const node of affected) if (!node.state) paint(node,null); }
      }
    }
  }
  window.HGEntityVisibility = {markup,refresh};
  function init() {
    refresh(document);
    // Old bookmarks still work; the server's fallback is only shown if dialogs are unavailable.
    const fallback = document.querySelector('[data-entity-visibility-history-fallback]');
    if (fallback && canShowHistory()) {
      const target = historyTarget(fallback,true);
      if (target) {
        fallback.hidden = true;
        openHistory(target.kind,target.id,null);
      }
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',init);
  else init();
  window.addEventListener('focus',()=>refresh(document));
})();
