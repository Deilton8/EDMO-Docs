/* EDMO Docs — comportamento geral da interface (sem dependências). */
(function () {
  'use strict';

  var $ = function (selector, root) { return (root || document).querySelector(selector); };
  var $$ = function (selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); };

  // ---------- Menu móvel ----------
  var navToggle = $('[data-nav-toggle]');
  var nav = $('#main-nav');
  if (navToggle && nav) {
    navToggle.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // ---------- Menu do utilizador: fecha ao clicar fora ou com Esc ----------
  var userMenu = $('.usermenu');
  if (userMenu) {
    document.addEventListener('click', function (e) { if (!userMenu.contains(e.target)) { userMenu.removeAttribute('open'); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { userMenu.removeAttribute('open'); } });
  }

  // ---------- Avisos ----------
  $$('[data-flash]').forEach(function (flash) {
    if (flash.classList.contains('alert--success')) {
      setTimeout(function () { flash.remove(); }, 7000);
    }
  });
  document.addEventListener('click', function (e) {
    var close = e.target.closest('[data-flash-close]');
    if (close) { close.closest('[data-flash]').remove(); }
  });

  // ---------- Imprimir ----------
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-print]')) { window.print(); }
  });

  // ---------- Selects que submetem o formulário ----------
  document.addEventListener('change', function (e) {
    if (e.target.matches('[data-autosubmit]') && e.target.form) { e.target.form.submit(); }
  });

  // ---------- Diálogos ----------
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-dialog-open]');
    if (opener) {
      var dialog = document.getElementById(opener.getAttribute('data-dialog-open'));
      if (dialog && dialog.showModal) { dialog.showModal(); var field = $('textarea, input', dialog); if (field) { field.focus(); } }
    }
    var closer = e.target.closest('[data-dialog-close]');
    if (closer) { closer.closest('dialog').close(); }
  });

  // Reabre diálogos cujo formulário voltou com erros de validação.
  $$('dialog[data-open-if-error]').forEach(function (dialog) {
    if ($('.field__error', dialog) && dialog.showModal) { dialog.showModal(); }
  });

  // ---------- Confirmações ----------
  var confirmDialog = document.getElementById('confirm-dialog');
  function confirmAction(message, onConfirm) {
    if (!confirmDialog || typeof confirmDialog.showModal !== 'function') {
      if (window.confirm(message)) { onConfirm(); }
      return;
    }
    document.getElementById('confirm-text').textContent = message;
    confirmDialog.returnValue = '';
    confirmDialog.addEventListener('close', function () {
      if (confirmDialog.returnValue === 'ok') { onConfirm(); }
    }, { once: true });
    confirmDialog.showModal();
  }

  // Formulários com data-confirm (ex.: eliminar)
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.hasAttribute('data-confirm') && !form.__confirmed) {
      e.preventDefault();
      confirmAction(form.getAttribute('data-confirm'), function () {
        form.__confirmed = true;
        if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
      });
    }
  });

  // Botões com data-confirm (ex.: emitir)
  document.addEventListener('click', function (e) {
    var button = e.target.closest('button[data-confirm]');
    if (!button || !button.form || button.__confirmed) { return; }
    e.preventDefault();
    confirmAction(button.getAttribute('data-confirm'), function () {
      button.__confirmed = true;
      button.form.requestSubmit(button);
      button.__confirmed = false;
    });
  });

  // ---------- Evita duplo envio ----------
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || !form.hasAttribute('data-lock-submit')) { return; }
    if (form.__submitting) { e.preventDefault(); return; }
    form.__submitting = true;
    setTimeout(function () { $$('button[type=submit]', form).forEach(function (b) { b.classList.add('is-busy'); b.setAttribute('aria-disabled', 'true'); }); }, 0);
  });
  window.addEventListener('pageshow', function () {
    $$('form[data-lock-submit]').forEach(function (form) {
      form.__submitting = false;
      $$('button.is-busy', form).forEach(function (b) { b.classList.remove('is-busy'); b.removeAttribute('aria-disabled'); });
    });
  });

  // ---------- Linhas repetíveis (campos extra, bancos) ----------
  document.addEventListener('click', function (e) {
    var add = e.target.closest('[data-repeater-add]');
    if (add) {
      var root = add.closest('[data-repeater]');
      var template = $('[data-repeater-template]', root);
      var rows = $('[data-repeater-rows]', root);
      if (template && rows) {
        rows.appendChild(template.content.cloneNode(true));
        var last = rows.lastElementChild;
        var input = last && $('input', last);
        if (input) { input.focus(); }
      }
      return;
    }
    var remove = e.target.closest('[data-repeater-remove]');
    if (remove) {
      var row = remove.closest('[data-repeater-row]');
      if (row) { row.remove(); }
    }
  });
})();
