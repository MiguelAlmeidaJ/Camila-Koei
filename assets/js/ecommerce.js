(function () {
  'use strict';

  const config = window.KOEI || {};
  const money = value => new Intl.NumberFormat('pt-BR', {
    style: 'currency', currency: 'BRL'
  }).format(Number(value || 0));

  let syncTimer;
  let lastSync = Promise.resolve(null);
  let selectedShipping = null;
  let currentCart = null;

  async function api(url, options) {
    const response = await fetch(url, {
      credentials: 'same-origin',
      headers: {'Content-Type': 'application/json', ...(options && options.headers)},
      ...options
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.error || 'Não foi possível concluir. Tente novamente.');
    return data;
  }

  function updateTotals() {
    const cart = currentCart;
    if (!cart) return;
    document.querySelectorAll('#k-cart-foot strong').forEach(el => { el.textContent = money(cart.subtotal); });
    const aside = document.querySelector('aside.t-areia');
    if (!aside) return;
    const rows = Array.from(aside.children).filter(el => el.tagName === 'DIV' && el.id !== 'k-resumo');
    const shippingPrice = Number(selectedShipping?.price || 0);
    if (rows[0]) rows[0].querySelector('span:last-child').textContent = money(cart.subtotal);
    if (rows[1]) rows[1].querySelector('span:last-child').textContent = selectedShipping ? money(shippingPrice) : 'a calcular';
    if (rows[2]) rows[2].querySelector('span:last-child').textContent = money(Number(cart.subtotal) + shippingPrice);
  }

  function syncCart(items, immediate) {
    clearTimeout(syncTimer);
    const run = () => (lastSync = lastSync.then(() => api('api/cart', {
      method: 'PUT',
      body: JSON.stringify({items: items || [], csrf: config.csrf})
    })).then(cart => {
      currentCart = cart;
      updateTotals();
      return cart;
    }).catch(error => {
      console.error('Falha ao sincronizar a sacola:', error.message);
      return null;
    }));
    if (immediate) return run();
    syncTimer = setTimeout(run, 120);
  }

  window.koeiMoney = money;
  window.koeiSyncCart = items => {
    window.dispatchEvent(new Event('koei-cart-changed'));
    syncCart(items, false);
  };

  function applyCatalogPrices() {
    const catalog = new Map((config.catalog || []).map(product => [product.id, product]));
    const targets = Array.from(document.querySelectorAll('.k-add[data-id], .k-add-b[data-id], #quero'));
    targets.forEach(target => {
      const id = target.dataset.id || (target.id === 'quero' ? 'caneca-1' : '');
      const product = catalog.get(id);
      if (!product) return;
      let parent = target.parentElement;
      for (let depth = 0; parent && depth < 5; depth += 1, parent = parent.parentElement) {
        const prices = Array.from(parent.querySelectorAll('span,p')).filter(el => el.textContent.trim() === '[preço]');
        if (prices.length) {
          prices.forEach(el => { el.textContent = money(product.price); });
          break;
        }
      }
    });
  }

  function cartFromBrowser() {
    try { return JSON.parse(localStorage.getItem('koei-sacola') || '[]'); }
    catch (_) { return []; }
  }

  function checkoutSetup() {
    if (!/\/checkout\/?$/.test(location.pathname)) return;
    const form = document.querySelector('main form');
    if (!form) return;

    const byAutocomplete = name => form.querySelector(`[autocomplete="${name}"]`);
    const fields = {
      name: byAutocomplete('name'),
      email: byAutocomplete('email'),
      phone: byAutocomplete('tel'),
      postal_code: byAutocomplete('postal-code'),
      address: byAutocomplete('street-address'),
      city: byAutocomplete('address-level2')
    };
    const blankInputs = Array.from(form.querySelectorAll('input[autocomplete=""]'));
    fields.number = blankInputs[0];
    fields.extra = blankInputs[1];
    Object.entries(fields).forEach(([name, input]) => {
      if (input) { input.name = name; if (name !== 'extra') input.required = true; }
    });

    const deliveryDetails = form.querySelectorAll('details')[1];
    const deliveryGrid = deliveryDetails && deliveryDetails.querySelector('summary + div');
    if (!deliveryGrid || !fields.city) return;

    const stateLabel = fields.city.closest('label').cloneNode(true);
    stateLabel.firstChild.textContent = 'Estado';
    const stateInput = stateLabel.querySelector('input');
    stateInput.value = '';
    stateInput.name = 'state';
    stateInput.removeAttribute('autocomplete');
    stateInput.maxLength = 2;
    stateInput.placeholder = 'MG';
    stateInput.required = true;
    fields.city.closest('label').after(stateLabel);

    const shippingLabels = Array.from(deliveryGrid.querySelectorAll('label')).filter(label => label.querySelector('input[name="frete"]'));
    const quoteBox = document.createElement('div');
    quoteBox.id = 'koei-shipping-options';
    quoteBox.style.cssText = 'grid-column:1 / -1;display:grid;gap:12px';
    const quoteStatus = document.createElement('p');
    quoteStatus.style.cssText = 'margin:0;font-size:14px;color:#5E4E42';
    quoteStatus.setAttribute('role', 'status');
    const quoteButton = document.createElement('button');
    quoteButton.type = 'button';
    quoteButton.textContent = 'Calcular frete';
    quoteButton.style.cssText = 'justify-self:start;padding:9px 16px;border:1px solid #AE4E30;border-radius:999px;background:#FFFDF8;color:#8f321f;cursor:pointer';
    const quoteOptions = document.createElement('div');
    quoteOptions.style.cssText = 'display:grid;gap:12px';
    quoteBox.append(quoteStatus, quoteButton, quoteOptions);
    if (shippingLabels[0]) shippingLabels[0].replaceWith(quoteBox);
    if (shippingLabels[1]) {
      const pickup = shippingLabels[1].querySelector('input');
      pickup.value = 'pickup';
      shippingLabels[1].querySelector('span span').textContent = 'Grátis · combine o horário após a compra';
    }

    const errorBox = document.createElement('p');
    errorBox.hidden = true;
    errorBox.setAttribute('role', 'alert');
    errorBox.style.cssText = 'margin:0;padding:14px 18px;border-radius:14px;background:#fff0ea;color:#8f321f;font-size:14px';
    const button = form.querySelector('button[type="submit"]');
    const buttonText = button.textContent;
    button.before(errorBox);
    button.disabled = false;
    form.addEventListener('invalid', event => {
      const section = event.target.closest('details');
      if (section) section.open = true;
    }, true);

    function showError(message) {
      errorBox.textContent = message;
      errorBox.hidden = false;
      errorBox.scrollIntoView({behavior: 'smooth', block: 'center'});
    }

    let quoteId = '';
    let quotes = [];
    let quoteRequest = 0;
    const postalCode = () => fields.postal_code.value.replace(/\D/g, '');

    function selectShipping() {
      const id = form.querySelector('input[name="frete"]:checked')?.value;
      selectedShipping = id === 'pickup' ? {price: 0} : quotes.find(quote => quote.id === id);
      updateTotals();
    }

    function resetQuotes(message) {
      quoteRequest += 1;
      quoteButton.disabled = false;
      quoteId = '';
      quotes = [];
      quoteOptions.replaceChildren();
      quoteStatus.textContent = message;
      selectShipping();
    }

    function renderQuote(quote) {
      const label = document.createElement('label');
      label.style.cssText = 'display:flex;align-items:center;gap:14px;padding:16px 18px;border-radius:16px;border:1px solid rgba(174,78,48,.3);background:#FFFDF8;cursor:pointer';
      const input = document.createElement('input');
      input.type = 'radio';
      input.name = 'frete';
      input.value = quote.id;
      input.style.cssText = 'width:20px;height:20px;accent-color:#AE4E30';
      const text = document.createElement('span');
      const title = document.createElement('strong');
      title.style.display = 'block';
      title.textContent = [quote.company, quote.name].filter(Boolean).join(' · ');
      const detail = document.createElement('span');
      detail.style.cssText = 'font-size:14px;color:#5E4E42';
      const days = quote.delivery_time === 1 ? '1 dia útil' : `${quote.delivery_time} dias úteis`;
      detail.textContent = `até ${days} · ${money(quote.price)}`;
      text.append(title, detail);
      label.append(input, text);
      return label;
    }

    async function quoteShipping() {
      const cep = postalCode();
      if (cep.length !== 8) {
        resetQuotes('Informe um CEP com 8 números.');
        return;
      }
      resetQuotes('Calculando o frete…');
      const request = quoteRequest;
      quoteButton.disabled = true;
      try {
        const syncedCart = await syncCart(cartFromBrowser(), true);
        if (request !== quoteRequest) return;
        if (!syncedCart) throw new Error('Não foi possível atualizar a sacola. Tente novamente.');
        const data = await api('api/shipping/quote', {
          method: 'POST', body: JSON.stringify({postal_code: cep, csrf: config.csrf})
        });
        if (request !== quoteRequest) return;
        if (!data.quotes.length) throw new Error('Nenhuma opção de envio disponível para este CEP.');
        quoteId = data.quote_id;
        quotes = data.quotes;
        quoteOptions.replaceChildren(...quotes.map(renderQuote));
        if (!form.querySelector('input[name="frete"]:checked')) {
          quoteOptions.querySelector('input').checked = true;
        }
        quoteStatus.textContent = '';
        selectShipping();
      } catch (error) {
        if (request === quoteRequest) quoteStatus.textContent = error.message;
      } finally {
        if (request === quoteRequest) quoteButton.disabled = false;
      }
    }
    resetQuotes('Informe o CEP para ver as opções de envio.');
    quoteButton.addEventListener('click', quoteShipping);
    fields.postal_code.addEventListener('input', () => resetQuotes('Calcule o frete para este CEP.'));
    fields.postal_code.addEventListener('change', () => {
      if (postalCode().length === 8) quoteShipping();
    });
    window.addEventListener('koei-cart-changed', () => resetQuotes('A sacola mudou. Calcule o frete novamente.'));
    deliveryGrid.addEventListener('change', event => {
      if (event.target.name === 'frete') selectShipping();
    });

    form.addEventListener('submit', async event => {
      event.preventDefault();
      errorBox.hidden = true;
      if (button.disabled) return;
      const shipping = form.querySelector('input[name="frete"]:checked');
      if (!shipping) return showError('Calcule e selecione uma forma de entrega.');
      const body = Object.fromEntries(new FormData(form).entries());
      body.shipping_id = shipping.value;
      body.shipping_quote_id = quoteId;
      body.checkout_attempt = config.checkoutAttempt;
      body.gift = Boolean(form.querySelector('input[type="checkbox"]:checked'));
      body.csrf = config.csrf;
      button.disabled = true;
      button.textContent = 'Abrindo pagamento seguro…';
      try {
        if (!await syncCart(cartFromBrowser(), true)) throw new Error('Não foi possível atualizar a sacola. Tente novamente.');
        const result = await api('api/checkout', {method: 'POST', body: JSON.stringify(body)});
        location.href = result.checkout_url;
      } catch (error) {
        showError(error.message);
        button.disabled = false;
        button.textContent = buttonText;
      }
    });
  }

  document.addEventListener('DOMContentLoaded', async () => {
    applyCatalogPrices();
    checkoutSetup();
    await syncCart(cartFromBrowser(), true);
  });
})();
