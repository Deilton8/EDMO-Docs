/* EDMO Docs — editor de documentos: itens, totais ao vivo, autocomplete de clientes. */
(function () {
  'use strict';

  var form = document.querySelector('[data-doc-form]');
  if (!form) { return; }

  var $ = function (selector, root) { return (root || form).querySelector(selector); };
  var $$ = function (selector, root) { return Array.prototype.slice.call((root || form).querySelectorAll(selector)); };

  // ================= Dinheiro (BigInt: sem erros de arredondamento) =================
  // Mesma regra do servidor (App\Support\Money): vírgula = decimal; só pontos: "12.5" decimal, "1.234" milhares.
  function parseScaled(text, scale) {
    var v = String(text == null ? '' : text).replace(/[\s\u00A0]/g, '');
    if (v === '' || !/^\d[\d.,]*$/.test(v)) { return null; }
    var integer, fraction;
    if (v.indexOf(',') !== -1) {
      var parts = v.split(',');
      if (parts.length > 2) { return null; }
      integer = parts[0].replace(/\./g, ''); fraction = parts[1];
    } else if (v.indexOf('.') !== -1) {
      var groups = v.split('.');
      if (groups.length === 2 && groups[1].length <= 2) { integer = groups[0]; fraction = groups[1]; }
      else { integer = groups.join(''); fraction = ''; }
    } else { integer = v; fraction = ''; }
    if (integer === '' || integer.length > 12 || !/^\d+$/.test(integer) || (fraction !== '' && !/^\d+$/.test(fraction))) { return null; }
    var padded = fraction; while (padded.length < scale + 1) { padded += '0'; }
    var result = BigInt(integer + padded.slice(0, scale));
    if (parseInt(padded.charAt(scale), 10) >= 5) { result += 1n; }
    return result;
  }

  function formatMoney(cents) {
    var negative = cents < 0n; if (negative) { cents = -cents; }
    var whole = (cents / 100n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    var fraction = (cents % 100n).toString(); while (fraction.length < 2) { fraction = '0' + fraction; }
    return (negative ? '-' : '') + whole + ',' + fraction;
  }

  // ================= Itens e totais =================
  var itemsRoot = $('[data-items]');
  var body = itemsRoot && $('[data-items-body]', itemsRoot);
  var template = itemsRoot && $('[data-item-template]', itemsRoot);
  var withPrice = itemsRoot && itemsRoot.getAttribute('data-with-price') === '1';
  var outputs = {};
  $$('[data-out]').forEach(function (el) { outputs[el.getAttribute('data-out')] = el; });
  var vatInput = $('[data-vat-rate]');
  var discountInputs = $$('[data-discount]');
  var wordsEl = $('[data-words]');
  var wordsTimer = null;

  function rows() { return body ? $$('[data-item-row]', body) : []; }

  function recalc() {
    if (!body || !withPrice) { return; }
    var subtotal = 0n;

    rows().forEach(function (row) {
      var qty = parseScaled($('[data-item-qty]', row).value, 3);
      var priceText = $('[data-item-price]', row).value;
      var price = priceText.trim() === '' ? 0n : parseScaled(priceText, 2);
      var out = $('[data-line-total]', row);
      if (qty !== null && qty > 0n && price !== null) {
        var line = (qty * price + 500n) / 1000n;
        subtotal += line;
        out.textContent = formatMoney(line);
      } else {
        out.textContent = '0,00';
      }
    });

    var discounts = 0n;
    discountInputs.forEach(function (input) { discounts += parseScaled(input.value, 2) || 0n; });
    var base = subtotal - discounts; if (base < 0n) { base = 0n; }
    var rate = vatInput ? (parseScaled(vatInput.value, 2) || 0n) : 0n;
    var vat = (base * rate + 5000n) / 10000n;
    var total = base + vat;

    setOut('subtotal', subtotal); setOut('base', base); setOut('vat', vat); setOut('total', total);
    updateWords(total);
  }

  function setOut(name, cents) { if (outputs[name]) { outputs[name].textContent = formatMoney(cents); } }

  function updateWords(total) {
    if (!wordsEl) { return; }
    clearTimeout(wordsTimer);
    wordsTimer = setTimeout(function () {
      if (total <= 0n) { wordsEl.textContent = '—'; return; }
      fetch(wordsEl.getAttribute('data-url') + '?total=' + encodeURIComponent(total.toString()), {
        headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
      }).then(function (r) { return r.ok ? r.json() : { words: '' }; })
        .then(function (data) { wordsEl.textContent = data.words || '—'; })
        .catch(function () { wordsEl.textContent = '—'; });
    }, 250);
  }

  function addRow(focus) {
    if (!template || !body) { return null; }
    var row = template.content.querySelector('[data-item-row]').cloneNode(true);
    body.appendChild(row);
    if (focus) { var first = $('[data-item-desc]', row) || $('input', row); if (first) { first.focus(); } }
    return row;
  }

  // Remover linha com "Desfazer"
  var undoStack = [];
  function removeRow(row) {
    var all = rows();
    if (all.length <= 1) {
      $$('input', row).forEach(function (i) { i.value = i.hasAttribute('data-item-qty') ? '1' : ''; });
      recalc();
      return;
    }
    var next = row.nextElementSibling;
    var hasData = $$('input', row).some(function (i) { return i.value.trim() !== '' && !i.hasAttribute('data-item-qty'); });
    row.remove();
    recalc();
    if (hasData) {
      undoStack.push({ row: row, next: next });
      toast('Linha removida.', 'Desfazer', function () {
        var entry = undoStack.pop();
        if (entry) { body.insertBefore(entry.row, entry.next && entry.next.parentNode === body ? entry.next : null); recalc(); }
      });
    }
  }

  function toast(message, actionLabel, onAction) {
    var old = document.querySelector('.toast'); if (old) { old.remove(); }
    var el = document.createElement('div');
    el.className = 'toast'; el.setAttribute('role', 'status');
    var text = document.createElement('span'); text.textContent = message; el.appendChild(text);
    if (actionLabel) {
      var button = document.createElement('button');
      button.type = 'button'; button.textContent = actionLabel;
      button.addEventListener('click', function () { onAction(); el.remove(); });
      el.appendChild(button);
    }
    document.body.appendChild(el);
    setTimeout(function () { el.remove(); }, 6000);
  }

  if (body) {
    form.addEventListener('input', function (e) {
      if (e.target.closest('[data-items]') || e.target.matches('[data-discount], [data-vat-rate]')) { recalc(); }
    });

    form.addEventListener('click', function (e) {
      if (e.target.closest('[data-add-row]')) { addRow(true); }
      var remove = e.target.closest('[data-remove-row]');
      if (remove) { removeRow(remove.closest('[data-item-row]')); }
    });

    // Enter avança de campo; no último campo da última linha cria nova linha.
    body.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' || e.target.tagName !== 'INPUT') { return; }
      e.preventDefault();
      var row = e.target.closest('[data-item-row]');
      var inputs = $$('input', row);
      var index = inputs.indexOf(e.target);
      if (index < inputs.length - 1) { inputs[index + 1].focus(); return; }
      var next = row.nextElementSibling || addRow(false);
      var target = $('input', next); if (target) { target.focus(); target.select(); }
    });

    recalc();
  }

  // ================= Autocomplete de clientes =================
  var search = $('[data-client-search]');
  var list = $('#client-results');
  var clientId = $('[data-client-id]');
  var saveClient = $('[data-save-client]');
  var nameInput = $('[name=party_name]');
  var selectedName = null;
  var timer = null;
  var results = [];
  var active = -1;

  var fieldMap = {
    party_name: 'name', party_nuit: 'nuit', party_address: 'address', party_city: 'city',
    party_mobile: 'mobile', party_phone: 'phone', party_email: 'email'
  };

  function closeList() { if (list) { list.hidden = true; list.innerHTML = ''; } results = []; active = -1; }

  function highlight(index) {
    var items = $$('li', list);
    items.forEach(function (li, i) { li.setAttribute('aria-selected', i === index ? 'true' : 'false'); });
    active = index;
  }

  function pick(client) {
    Object.keys(fieldMap).forEach(function (name) {
      var input = $('[name=' + name + ']');
      if (input) { input.value = client[fieldMap[name]] || ''; }
    });
    if (clientId) { clientId.value = client.id; }
    if (saveClient) { saveClient.hidden = true; }
    selectedName = client.name;
    if (search) { search.value = ''; }
    closeList();
  }

  function render(clients) {
    list.innerHTML = '';
    results = clients;
    clients.forEach(function (client, i) {
      var li = document.createElement('li');
      li.setAttribute('role', 'option'); li.setAttribute('aria-selected', 'false');
      var strong = document.createElement('strong'); strong.textContent = client.name; li.appendChild(strong);
      var detail = [client.nuit ? 'NUIT ' + client.nuit : '', client.city].filter(Boolean).join(' · ');
      if (detail) { var small = document.createElement('small'); small.textContent = detail; li.appendChild(small); }
      li.addEventListener('mousedown', function (e) { e.preventDefault(); pick(client); });
      li.addEventListener('mousemove', function () { highlight(i); });
      list.appendChild(li);
    });
    list.hidden = clients.length === 0;
  }

  if (search && list) {
    search.addEventListener('input', function () {
      clearTimeout(timer);
      var q = search.value.trim();
      if (q.length < 2) { closeList(); return; }
      timer = setTimeout(function () {
        fetch(search.getAttribute('data-url') + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
          .then(function (r) { return r.ok ? r.json() : { results: [] }; })
          .then(function (data) { render(data.results || []); })
          .catch(closeList);
      }, 200);
    });

    search.addEventListener('keydown', function (e) {
      if (list.hidden) { return; }
      if (e.key === 'ArrowDown') { e.preventDefault(); highlight(Math.min(active + 1, results.length - 1)); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(Math.max(active - 1, 0)); }
      else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); pick(results[active]); }
      else if (e.key === 'Escape') { closeList(); }
    });
    search.addEventListener('blur', function () { setTimeout(closeList, 120); });
  }

  // Se o utilizador alterar o nome depois de escolher um cliente guardado, deixa de estar "ligado" a ele.
  if (nameInput && clientId) {
    selectedName = clientId.value ? nameInput.value : null;
    nameInput.addEventListener('input', function () {
      if (clientId.value && selectedName !== null && nameInput.value !== selectedName) {
        clientId.value = '';
        selectedName = null;
        if (saveClient) { saveClient.hidden = false; }
      }
    });
  }

  // ================= Aviso de alterações por guardar =================
  var dirty = false;
  form.addEventListener('input', function () { dirty = true; });
  form.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (e) {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });
})();
