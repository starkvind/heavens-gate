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
    history.onclick = event => event.stopPropagation();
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
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',()=>refresh(document));
  else refresh(document);
  window.addEventListener('focus',()=>refresh(document));
})();
