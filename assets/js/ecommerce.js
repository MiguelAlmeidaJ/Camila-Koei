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
    if (!response.ok) {
      const error = new Error(data.error || 'Não foi possível concluir. Tente novamente.');
      error.status = response.status;
      throw error;
    }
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
    const form = document.getElementById('checkout-form');
    if (!form) return;

    const steps = Array.from(form.querySelectorAll('.k-stp'));
    const headings = steps.map(step => step.querySelector('summary'));
    const postalField = form.elements.namedItem('postal_code');
    const postalStatus = document.getElementById('koei-postal-status');
    const locationButton = document.getElementById('koei-use-location');
    const addressFields = {
      address: form.elements.namedItem('address'),
      city: form.elements.namedItem('city'),
      state: form.elements.namedItem('state')
    };
    const quoteBox = document.getElementById('koei-shipping-options');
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
    const errorBox = document.getElementById('checkout-error');
    const button = form.querySelector('button[type="submit"]');
    const buttonText = button.textContent;
    let activeStep = 0;
    let unlockedStep = 0;
    let submitting = false;
    form.noValidate = true;

    function showError(message) {
      errorBox.textContent = message;
      errorBox.hidden = false;
      errorBox.scrollIntoView({behavior: 'smooth', block: 'center'});
    }

    function updateStepControls() {
      headings.forEach((heading, index) => heading.setAttribute('aria-disabled', String(submitting || index > unlockedStep)));
      button.disabled = submitting || activeStep !== 2 || unlockedStep < 2;
    }

    function openStep(index, focus = true) {
      activeStep = index;
      steps.forEach((step, stepIndex) => { step.open = stepIndex === index; });
      errorBox.hidden = true;
      updateStepControls();
      if (focus) headings[index].focus();
    }

    function validateStep(index) {
      for (const field of steps[index].querySelectorAll('input[required]')) {
        field.setCustomValidity(field.value && !field.value.trim() ? 'Preencha este campo.' : '');
        if (!field.validity.valid) {
          openStep(index, false);
          field.reportValidity();
          return false;
        }
      }
      if (index === 1 && (!selectedShipping || !currentCart?.items.length)) {
        openStep(1, false);
        showError(!currentCart
          ? 'Não foi possível confirmar a sacola. Atualize a página e tente novamente.'
          : !currentCart.items.length ? 'Sua sacola está vazia.' : 'Calcule e selecione uma forma de entrega.');
        return false;
      }
      return true;
    }

    function advance() {
      if (!validateStep(activeStep)) return;
      unlockedStep = Math.max(unlockedStep, activeStep + 1);
      openStep(activeStep + 1);
    }

    headings.forEach((heading, index) => heading.addEventListener('click', event => {
      event.preventDefault();
      if (!submitting && index <= unlockedStep) openStep(index);
    }));
    form.querySelectorAll('[data-next-step]').forEach(next => {
      next.hidden = false;
      next.addEventListener('click', advance);
    });
    form.addEventListener('keydown', event => {
      if (event.key !== 'Enter' || activeStep === 2 || !event.target.matches('input:not([type="radio"], [type="checkbox"])')) return;
      event.preventDefault();
      advance();
    });
    form.addEventListener('input', event => {
      const index = steps.indexOf(event.target.closest('details'));
      if (event.target.required) event.target.setCustomValidity('');
      if (index >= 0 && index < 2) {
        unlockedStep = Math.min(unlockedStep, index);
        if (index < activeStep) openStep(index, false);
        else {
          errorBox.hidden = true;
          updateStepControls();
        }
      }
    });
    openStep(0, false);

    let quoteId = '';
    let quotes = [];
    let quoteRequest = 0;
    let cartRevision = 0;
    const postalCode = () => postalField.value.replace(/\D/g, '');
    const maskPostalCode = value => {
      const digits = value.replace(/\D/g, '').slice(0, 8);
      return digits.length > 5 ? digits.slice(0, 5) + '-' + digits.slice(5) : digits;
    };
    const filledAddress = new Map();
    let previousPostalCode = '';
    let postalTimer;
    let postalAttempt = 0;
    let locationAttempt = 0;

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
      label.className = 'k-shipping-option';
      const input = document.createElement('input');
      input.type = 'radio';
      input.name = 'frete';
      input.value = quote.id;
      const text = document.createElement('span');
      const title = document.createElement('strong');
      title.textContent = [quote.company, quote.name].filter(Boolean).join(' · ');
      const detail = document.createElement('span');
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

    async function lookupPostalAddress(cep, attempt, fromLocation) {
      const before = Object.fromEntries(Object.entries(addressFields).map(([name, field]) => [name, field.value]));
      try {
        const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`, {
          credentials: 'omit', referrerPolicy: 'no-referrer', signal: AbortSignal.timeout(8000)
        });
        if (!response.ok) throw new Error();
        const data = await response.json();
        if (attempt !== postalAttempt) return;
        if (data.erro === true || data.erro === 'true' || !data.localidade || !data.uf) {
          postalStatus.textContent = 'CEP não encontrado. Confira o número ou preencha o endereço manualmente.';
          return;
        }
        const values = {address: data.logradouro, city: data.localidade, state: data.uf};
        Object.entries(addressFields).forEach(([name, field]) => {
          if (!values[name] || field.value !== before[name]) return;
          field.value = values[name];
          field.setCustomValidity('');
          filledAddress.set(name, field.value);
        });
        postalStatus.textContent = fromLocation
          ? 'CEP sugerido pela localização. Confira o endereço antes de continuar.'
          : !values.address ? 'Cidade e UF preenchidas. Informe o endereço.' : 'Endereço encontrado. Confira os dados e informe o número.';
      } catch (_) {
        if (attempt === postalAttempt) {
          postalStatus.textContent = fromLocation
            ? 'CEP sugerido pela localização. Confira o número e preencha o endereço.'
            : 'Não foi possível consultar o CEP. Você pode preencher o endereço manualmente.';
        }
      }
    }

    function updatePostalCode(fromLocation = false) {
      const cep = postalCode();
      if (cep === previousPostalCode && !fromLocation) return;
      if (cep !== previousPostalCode) {
        filledAddress.forEach((value, name) => {
          if (addressFields[name].value === value) addressFields[name].value = '';
        });
        filledAddress.clear();
        previousPostalCode = cep;
        resetQuotes('Calcule o frete para este CEP.');
      }
      clearTimeout(postalTimer);
      const attempt = ++postalAttempt;
      postalStatus.textContent = '';
      if (cep.length !== 8) return;
      postalStatus.textContent = 'Buscando endereço…';
      postalTimer = setTimeout(() => {
        lookupPostalAddress(cep, attempt, fromLocation);
        quoteShipping();
      }, 250);
    }

    function onPostalInput() {
      const original = postalField.value;
      const digitsBeforeCaret = original.slice(0, postalField.selectionStart).replace(/\D/g, '').length;
      const formatted = maskPostalCode(original);
      if (original !== formatted) {
        postalField.value = formatted;
        const cursor = Math.min(formatted.length, digitsBeforeCaret + Number(digitsBeforeCaret > 5));
        postalField.setSelectionRange(cursor, cursor);
      }
      if (postalCode() !== previousPostalCode) {
        locationAttempt += 1;
        locationButton.disabled = false;
      }
      updatePostalCode();
    }

    async function useLocation() {
      if (!navigator.geolocation || !window.isSecureContext) {
        postalStatus.textContent = 'A localização está indisponível aqui. Digite o CEP manualmente.';
        return;
      }
      const attempt = ++locationAttempt;
      locationButton.disabled = true;
      postalStatus.textContent = 'Buscando sua localização…';
      try {
        const {coords} = await new Promise((resolve, reject) =>
          navigator.geolocation.getCurrentPosition(resolve, reject, {timeout: 10000, maximumAge: 60000})
        );
        if (attempt !== locationAttempt) return;
        const params = new URLSearchParams({
          latitude: coords.latitude, longitude: coords.longitude, localityLanguage: 'pt'
        });
        const response = await fetch('https://api.bigdatacloud.net/data/reverse-geocode-client?' + params, {
          credentials: 'omit', referrerPolicy: 'no-referrer', signal: AbortSignal.timeout(8000)
        });
        if (!response.ok) throw new Error();
        const place = await response.json();
        if (attempt !== locationAttempt) return;
        if (place.countryCode === 'BR' && /^[0-9]{5}-?[0-9]{3}$/.test(place.postcode)) {
          postalField.value = maskPostalCode(place.postcode);
          postalField.setCustomValidity('');
          unlockedStep = Math.min(unlockedStep, 1);
          updateStepControls();
          updatePostalCode(true);
        } else {
          postalStatus.textContent = 'Não encontramos um CEP para essa localização. Digite o CEP manualmente.';
        }
      } catch (error) {
        if (attempt !== locationAttempt) return;
        postalStatus.textContent = error.code === 1
          ? 'Localização não autorizada. Digite o CEP manualmente.'
          : 'Não foi possível localizar seu CEP. Digite o CEP manualmente.';
      } finally {
        if (attempt === locationAttempt) locationButton.disabled = false;
      }
    }

    resetQuotes('Informe o CEP para ver as opções de envio.');
    quoteButton.addEventListener('click', quoteShipping);
    postalField.addEventListener('input', onPostalInput);
    postalField.addEventListener('change', onPostalInput);
    locationButton.addEventListener('click', useLocation);
    locationButton.hidden = false;
    document.getElementById('koei-location-note').hidden = false;
    onPostalInput();
    window.addEventListener('koei-cart-changed', () => {
      cartRevision += 1;
      unlockedStep = Math.min(unlockedStep, 1);
      resetQuotes('A sacola mudou. Confira a entrega antes de continuar.');
      if (!submitting && activeStep === 2) openStep(1);
      else updateStepControls();
    });
    steps[1].addEventListener('change', event => {
      if (event.target.name === 'frete') selectShipping();
    });

    form.addEventListener('submit', async event => {
      event.preventDefault();
      errorBox.hidden = true;
      if (submitting) return;
      if (activeStep !== 2) {
        advance();
        return;
      }
      if (!validateStep(0) || !validateStep(1)) return;
      const shipping = form.querySelector('input[name="frete"]:checked');
      const body = Object.fromEntries(new FormData(form).entries());
      body.shipping_id = shipping.value;
      body.shipping_quote_id = quoteId;
      body.checkout_attempt = config.checkoutAttempt;
      body.gift = form.elements.namedItem('gift').checked;
      body.csrf = config.csrf;
      const revision = cartRevision;
      submitting = true;
      updateStepControls();
      button.textContent = 'Abrindo pagamento seguro…';
      try {
        const cart = await syncCart(cartFromBrowser(), true);
        if (!cart) throw new Error('Não foi possível atualizar a sacola. Tente novamente.');
        if (revision !== cartRevision || !cart.items.length) {
          unlockedStep = 1;
          throw new Error(cart.items.length ? 'A sacola mudou. Confira a entrega.' : 'Sua sacola está vazia.');
        }
        const result = await api('api/checkout', {method: 'POST', body: JSON.stringify(body)});
        location.href = result.checkout_url;
      } catch (error) {
        submitting = false;
        if (error.status === 422) {
          unlockedStep = 1;
          if (shipping.value !== 'pickup') resetQuotes('Calcule o frete novamente antes de continuar.');
        }
        if (unlockedStep < 2) openStep(1);
        updateStepControls();
        button.textContent = buttonText;
        showError(error.message);
      }
    });
    window.addEventListener('pageshow', event => {
      if (!event.persisted || !submitting) return;
      submitting = false;
      button.textContent = buttonText;
      openStep(Math.min(activeStep, unlockedStep), false);
    });
  }

  document.addEventListener('DOMContentLoaded', async () => {
    applyCatalogPrices();
    checkoutSetup();
    await syncCart(cartFromBrowser(), true);
  });
})();
