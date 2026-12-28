(function () {
  'use strict';

  var http = window.HGAdminHttp;
  if (!http) return;

  var confirmModal = document.getElementById('spoilerConfirmModal');
  var confirmTitle = document.getElementById('spoilerConfirmTitle');
  var confirmText = document.getElementById('spoilerConfirmText');
  var confirmOk = document.getElementById('spoilerConfirmOk');
  var confirmCancel = document.getElementById('spoilerConfirmCancel');
  var pendingConfirm = null;
  var lastFocus = null;

  function normalize(value) {
    return String(value == null ? '' : value)
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '');
  }

  function endpoint(params) {
    var url = new URL('/talim', window.location.origin);
    url.searchParams.set('s', 'admin_spoilers');
    url.searchParams.set('ajax', '1');
    Object.keys(params || {}).forEach(function (key) {
      var value = params[key];
      if (value === null || value === undefined || value === '') return;
      url.searchParams.set(key, String(value));
    });
    return url.toString();
  }

  function settleConfirm(value) {
    var resolver = pendingConfirm;
    pendingConfirm = null;
    if (confirmModal) confirmModal.style.display = 'none';
    if (lastFocus && typeof lastFocus.focus === 'function') {
      try { lastFocus.focus(); } catch (e) {}
    }
    lastFocus = null;
    if (resolver) resolver(value);
  }

  function confirmAction(options) {
    if (!confirmModal || !confirmOk || !confirmCancel) return Promise.resolve(false);
    return new Promise(function (resolve) {
      pendingConfirm = resolve;
      lastFocus = document.activeElement;
      if (confirmTitle) confirmTitle.textContent = options.title || 'Confirmar';
      if (confirmText) confirmText.textContent = options.message || '';
      confirmOk.textContent = options.confirmLabel || 'Confirmar';
      confirmOk.classList.toggle('btn-red', !!options.danger);
      confirmOk.classList.toggle('btn-green', !options.danger);
      confirmModal.style.display = 'flex';
      confirmOk.focus();
    });
  }

  if (confirmOk) confirmOk.addEventListener('click', function () { settleConfirm(true); });
  if (confirmCancel) confirmCancel.addEventListener('click', function () { settleConfirm(false); });
  if (confirmModal) confirmModal.addEventListener('click', function (ev) {
    if (ev.target === confirmModal) settleConfirm(false);
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && pendingConfirm) settleConfirm(false);
  });

  function syncSpoilerSelect2Palette(scope) {
    if (!scope) return;
    var probe = scope.querySelector('select.select, select');
    if (!probe) return;
    var cs = window.getComputedStyle(probe);
    var bg = (cs.backgroundColor || '').trim() || '#000033';
    var fg = (cs.color || '').trim() || '#ffffff';
    var bd = (cs.borderColor || '').trim() || '#333333';
    scope.style.setProperty('--adm-s2-bg', bg);
    scope.style.setProperty('--adm-s2-color', fg);
    scope.style.setProperty('--adm-s2-border', bd);
  }

  function initCharacterSelect2(scope) {
    if (!scope || !window.jQuery || !window.jQuery.fn || !window.jQuery.fn.select2) return;
    syncSpoilerSelect2Palette(scope);
    var $parent = window.jQuery(scope);
    $parent.find('select.spoiler-character-select').each(function () {
      var $select = window.jQuery(this);
      if ($select.data('select2')) $select.select2('destroy');
      $select.select2({
        width: 'style',
        dropdownParent: $parent,
        placeholder: $select.attr('data-placeholder') || 'Buscar personaje...',
        minimumResultsForSearch: 0,
        matcher: function (params, data) {
          var term = String(params && params.term ? params.term : '').trim();
          if (term === '') return data;
          var haystack = normalize(data.text || '');
          var terms = normalize(term).split(/\s+/).filter(Boolean);
          for (var i = 0; i < terms.length; i++) {
            if (haystack.indexOf(terms[i]) === -1) return null;
          }
          return data;
        }
      });
    });
  }

  var fragmentTargets = {
    editor: 'spoiler-editor-panel',
    layers: 'spoiler-layers-panel',
    layer_state: 'spoiler-layer-state',
    text_visibility: 'spoiler-text-visibility',
    relations: 'spoiler-relations-list',
    relation_form: 'spoiler-relation-form',
    history: 'spoiler-history'
  };

  function applyFragments(fragments) {
    if (!fragments) return;
    Object.keys(fragments).forEach(function (key) {
      var target = document.getElementById(fragmentTargets[key] || '');
      if (target) target.innerHTML = fragments[key];
    });
    initCharacterSelect2(document.getElementById('spoiler-editor-panel'));
    attachFilterSelectHandler();
  }

  function updateUrl(data) {
    if (!data) return;
    var url = new URL(window.location.href);
    url.searchParams.set('s', 'admin_spoilers');
    var characterId = Number(data.character_id || 0);
    if (characterId > 0) url.searchParams.set('character', String(characterId));
    else url.searchParams.delete('character');
    var editId = Number(data.edit_id || 0);
    if (editId > 0) url.searchParams.set('edit', String(editId));
    else url.searchParams.delete('edit');
    url.searchParams.delete('ajax');
    window.history.replaceState({}, '', url.toString());
  }

  function handlePayload(payload, options) {
    var data = payload && payload.data ? payload.data : {};
    applyFragments(data.fragments);
    if (data.edit_id !== undefined || data.character_id !== undefined) updateUrl(data);
    if (!options || options.notify !== false) {
      var message = payload && (payload.message || payload.msg)
        ? (payload.message || payload.msg)
        : 'Guardado';
      http.notify(message, 'ok', 2600);
    }
  }

  function loadFragments(params, options) {
    var opts = options || {};
    return http.request(endpoint(params), {
      method: 'GET',
      loadingEl: opts.loadingEl || null
    }).then(function (payload) {
      handlePayload(payload, { notify: opts.notify === true });
      return payload;
    }).catch(function (err) {
      http.notify(http.errorMessage(err), 'err', 5200);
      return null;
    });
  }

  function submitSpoilerForm(form) {
    var confirmOptions = {
      title: form.getAttribute('data-confirm-title') || '',
      message: form.getAttribute('data-confirm-message') || '',
      confirmLabel: form.getAttribute('data-confirm-label') || 'Confirmar',
      danger: form.getAttribute('data-confirm-danger') === '1'
    };
    var proceed = (confirmOptions.title || confirmOptions.message)
      ? confirmAction(confirmOptions)
      : Promise.resolve(true);
    return proceed.then(function (confirmed) {
      if (!confirmed) return null;
      var submitBtn = form.querySelector('button[type="submit"]');
      return http.request(endpoint(), {
        method: 'POST',
        body: new FormData(form),
        loadingEl: submitBtn || form
      }).then(function (payload) {
        handlePayload(payload, { notify: true });
        return payload;
      }).catch(function (err) {
        http.notify(http.errorMessage(err), 'err', 5200);
        return null;
      });
    });
  }

  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    if (!form || !form.matches || !form.matches('form[data-spoiler-form]')) return;
    ev.preventDefault();
    submitSpoilerForm(form);
  });

  function attachFilterSelectHandler() {
    var select = document.getElementById('spoiler-character-filter');
    var form = document.getElementById('spoiler-filter-form');
    if (select) {
      if (window.jQuery) {
        window.jQuery(select).off('change.hgSpoiler').on('change.hgSpoiler', function () {
          var value = String(select.value || '0');
          loadFragments(value !== '0' ? { character: value } : {}, { notify: false, loadingEl: select });
        });
      } else {
        select.onchange = function () {
          var value = String(select.value || '0');
          loadFragments(value !== '0' ? { character: value } : {}, { notify: false, loadingEl: select });
        };
      }
    }
    if (form) {
      form.onsubmit = function (ev) {
        ev.preventDefault();
        var value = select ? String(select.value || '0') : '0';
        loadFragments(value !== '0' ? { character: value } : {}, { notify: false, loadingEl: form });
      };
    }
  }

  document.addEventListener('click', function (ev) {
    var target = ev.target;
    if (!target || !target.closest) return;
    var editLink = target.closest('[data-spoiler-edit]');
    if (editLink) {
      ev.preventDefault();
      var editId = editLink.getAttribute('data-spoiler-edit') || '';
      if (editId) loadFragments({ edit: editId }, { notify: false, loadingEl: editLink });
      return;
    }
    var resetLink = target.closest('[data-spoiler-reset]');
    if (resetLink) {
      ev.preventDefault();
      loadFragments({}, { notify: false, loadingEl: resetLink });
    }
  });

  window.hgAddSpoilerTextField = function () {
    var root = document.getElementById('spoiler-text-fields');
    if (!root) return;
    var item = document.createElement('div');
    item.className = 'spoiler-text-field';
    item.innerHTML = '<label>Clave <input class="inp" type="text" name="text_field_key[]" maxlength="64" pattern="[a-z0-9_]+" required></label>'
      + '<label>Etiqueta <input class="inp" type="text" name="text_field_label[]" maxlength="190" required></label>'
      + '<label>Contenido<textarea class="ta" name="text_field_content[]" rows="5"></textarea></label>';
    root.appendChild(item);
  };

  initCharacterSelect2(document.getElementById('spoiler-filter-form'));
  initCharacterSelect2(document.getElementById('spoiler-editor-panel'));
  attachFilterSelectHandler();
})();
