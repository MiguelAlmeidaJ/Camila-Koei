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

  function maskNumericField(field, format) {
    const original = field.value;
    const formatted = format(original.replace(/\D/g, ''));
    if (original === formatted) return;
    let digitsBeforeCaret = original.slice(0, field.selectionStart).replace(/\D/g, '').length;
    let cursor = 0;
    while (cursor < formatted.length && digitsBeforeCaret > 0) {
      if (/\d/.test(formatted[cursor])) digitsBeforeCaret -= 1;
      cursor += 1;
    }
    field.value = formatted;
    field.setSelectionRange(cursor, cursor);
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
    const addressSearchButton = document.getElementById('koei-search-cep');
    const addressSearchStatus = document.getElementById('koei-cep-search-status');
    const addressResults = document.getElementById('koei-cep-results');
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
    let activeStep = 0;
    let unlockedStep = 0;
    let submitting = false;
    let pendingPayment = null;
    form.noValidate = true;

    function showError(message) {
      errorBox.textContent = message;
      errorBox.hidden = false;
      errorBox.scrollIntoView({behavior: 'smooth', block: 'center'});
    }

    function updateStepControls() {
      headings.forEach((heading, index) => heading.setAttribute('aria-disabled', String(submitting || index > unlockedStep)));
      button.disabled = submitting || activeStep !== 2 || unlockedStep < 2;
      if (!submitting) {
        button.textContent = pendingPayment ? 'Tentar novamente' : 'Ir para o pagamento';
      }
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
      if (activeStep === 1 && postalCode().length !== 8 && Object.values(addressFields).includes(event.target)) {
        searchPostalCode();
        return;
      }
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
    const formatPostalCode = digits => digits.slice(0, 8).replace(/^(\d{5})(\d)/, '$1-$2');
    const isPostalCode = value => typeof value === 'string' && /^\d{5}-?\d{3}$/.test(value.trim());
    const lookupOptions = () => ({
      credentials: 'omit', referrerPolicy: 'no-referrer', signal: AbortSignal.timeout(8000)
    });
    const filledAddress = new Map();
    let previousPostalCode = '';
    let postalTimer;
    let postalAttempt = 0;
    let locationAttempt = 0;
    let addressSearchAttempt = 0;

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

    function fillPostalAddress(data, canFill) {
      const values = {address: data.logradouro, city: data.localidade, state: data.uf};
      Object.entries(addressFields).forEach(([name, field]) => {
        if (!values[name] || !canFill(name, field)) return;
        field.value = values[name];
        field.setCustomValidity('');
        filledAddress.set(name, field.value);
      });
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
          postalStatus.textContent = 'CEP não encontrado. Confira os números ou busque pelo endereço.';
          return;
        }
        fillPostalAddress(data, (name, field) => field.value === before[name]
          && (!fromLocation || !field.value || filledAddress.get(name) === field.value));
        postalStatus.textContent = fromLocation
          ? 'CEP sugerido pela localização. Confira o endereço antes de continuar.'
          : !data.logradouro ? 'Cidade e UF preenchidas. Informe o endereço.' : 'Endereço encontrado. Confira os dados e informe o número.';
        if (fromLocation) quoteShipping();
      } catch (_) {
        if (attempt === postalAttempt) {
          postalStatus.textContent = fromLocation
            ? 'CEP sugerido pela localização. Confira o número e preencha o endereço.'
            : 'Não foi possível consultar o CEP. Você pode preencher o endereço manualmente.';
        }
      }
    }

    function updatePostalCode(fromLocation = false, selectedAddress = null) {
      const cep = postalCode();
      if (cep === previousPostalCode && !fromLocation && !selectedAddress) return;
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
      if (selectedAddress) {
        fillPostalAddress(selectedAddress, () => true);
        postalStatus.textContent = 'CEP selecionado. Confira o endereço e informe o número.';
        quoteShipping();
        return;
      }
      postalStatus.textContent = 'Buscando endereço…';
      postalTimer = setTimeout(() => {
        lookupPostalAddress(cep, attempt, fromLocation);
        if (!fromLocation) quoteShipping();
      }, 250);
    }

    function cancelAddressSearch() {
      addressSearchAttempt += 1;
      addressSearchButton.disabled = false;
      addressSearchStatus.hidden = true;
      addressResults.hidden = true;
      addressResults.replaceChildren();
    }

    function onPostalInput() {
      maskNumericField(postalField, formatPostalCode);
      if (postalCode() !== previousPostalCode) {
        locationAttempt += 1;
        locationButton.disabled = false;
        cancelAddressSearch();
      }
      updatePostalCode();
    }

    function chooseAddress(result) {
      cancelAddressSearch();
      postalField.value = formatPostalCode(result.cep.replace(/\D/g, ''));
      postalField.setCustomValidity('');
      unlockedStep = Math.min(unlockedStep, 1);
      updateStepControls();
      updatePostalCode(false, result);
      form.elements.namedItem('number').focus();
    }

    async function searchPostalCode() {
      if (addressSearchButton.disabled) return;
      const street = addressFields.address.value.trim();
      const city = addressFields.city.value.trim();
      const uf = addressFields.state.value.trim().toUpperCase();
      const missing = street.length < 3 ? addressFields.address
        : city.length < 3 ? addressFields.city : !/^[A-Z]{2}$/.test(uf) ? addressFields.state : null;
      cancelAddressSearch();
      addressSearchStatus.hidden = false;
      if (missing) {
        addressSearchStatus.textContent = 'Informe a rua, a cidade e a UF para buscar o CEP. Deixe o número no campo separado.';
        missing.focus();
        return;
      }
      locationAttempt += 1;
      locationButton.disabled = false;
      const attempt = addressSearchAttempt;
      addressSearchButton.disabled = true;
      addressSearchStatus.textContent = 'Buscando CEPs para esse endereço…';
      try {
        const path = [uf, city, street].map(encodeURIComponent).join('/');
        const response = await fetch('https://viacep.com.br/ws/' + path + '/json/', lookupOptions());
        if (!response.ok) throw new Error();
        const data = await response.json();
        if (attempt !== addressSearchAttempt) return;
        const seen = new Set();
        const results = (Array.isArray(data) ? data : []).filter(item => {
          if (!isPostalCode(item?.cep) || !item.logradouro || seen.has(item.cep)) return false;
          seen.add(item.cep);
          return true;
        });
        if (!results.length) {
          addressSearchStatus.textContent = 'Nenhum CEP encontrado. Confira a cidade e tente buscar só pelo nome da rua.';
          return;
        }
        const items = results.slice(0, 10).map(result => {
          const item = document.createElement('li');
          const select = document.createElement('button');
          select.type = 'button';
          const title = document.createElement('strong');
          title.textContent = result.cep + ' · ' + result.logradouro;
          const detail = document.createElement('small');
          detail.textContent = [result.complemento, result.bairro, result.localidade + '/' + result.uf].filter(Boolean).join(' · ');
          select.append(title, detail);
          select.addEventListener('click', () => chooseAddress(result));
          item.append(select);
          return item;
        });
        addressResults.replaceChildren(...items);
        addressResults.hidden = false;
        addressSearchStatus.textContent = results.length > items.length
          ? 'Mostrando os 10 primeiros resultados. Refine a busca ou selecione seu endereço.'
          : 'Selecione o CEP que corresponde ao seu endereço.';
      } catch (_) {
        if (attempt === addressSearchAttempt) {
          addressSearchStatus.textContent = 'A busca de CEP está indisponível. Tente novamente ou informe o CEP manualmente.';
        }
      } finally {
        if (attempt === addressSearchAttempt) addressSearchButton.disabled = false;
      }
    }

    async function useLocation() {
      if (!navigator.geolocation || !window.isSecureContext) {
        postalStatus.textContent = 'A localização está indisponível. Informe o CEP ou busque pelo endereço.';
        return;
      }
      cancelAddressSearch();
      const attempt = ++locationAttempt;
      locationButton.disabled = true;
      postalStatus.textContent = 'Buscando sua localização…';
      try {
        const {coords} = await new Promise((resolve, reject) =>
          navigator.geolocation.getCurrentPosition(resolve, reject, {enableHighAccuracy: true, timeout: 10000, maximumAge: 60000})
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
        if (place.countryCode === 'BR' && isPostalCode(place.postcode)) {
          postalField.value = formatPostalCode(place.postcode.replace(/\D/g, ''));
          postalField.setCustomValidity('');
          unlockedStep = Math.min(unlockedStep, 1);
          updateStepControls();
          updatePostalCode(true);
        } else if (place.countryCode === 'BR') {
          const uf = /^BR-([A-Z]{2})$/.exec(place.principalSubdivisionCode || '')?.[1];
          fillPostalAddress({localidade: place.city || place.locality, uf}, (_, field) => !field.value);
          postalStatus.textContent = 'A localização não trouxe um CEP completo. Confira cidade e UF, informe a rua e use “Buscar CEP pelo endereço”.';
          addressFields.address.focus();
        } else {
          postalStatus.textContent = 'A localização não trouxe um CEP brasileiro. Informe o CEP ou busque pelo endereço.';
        }
      } catch (error) {
        if (attempt !== locationAttempt) return;
        postalStatus.textContent = error.code === 1
          ? 'Localização não autorizada. Você pode buscar o CEP pelo endereço.'
          : 'Não foi possível localizar seu CEP. Você pode buscar pelo endereço.';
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
    addressSearchButton.addEventListener('click', searchPostalCode);
    addressSearchButton.hidden = false;
    Object.values(addressFields).forEach(field => field.addEventListener('input', cancelAddressSearch));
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
      if (!pendingPayment && (!validateStep(0) || !validateStep(1) || !validateStep(2))) return;
      const revision = cartRevision;
      submitting = true;
      updateStepControls();
      button.textContent = 'Preparando pagamento…';
      try {
        if (!pendingPayment) {
          const body = Object.fromEntries(new FormData(form).entries());
          const cart = await syncCart(cartFromBrowser(), true);
          if (!cart) throw new Error('Não foi possível atualizar a sacola. Tente novamente.');
          if (revision !== cartRevision || !cart.items.length) {
            unlockedStep = 1;
            throw new Error(cart.items.length ? 'A sacola mudou. Confira a entrega.' : 'Sua sacola está vazia.');
          }
          body.shipping_id = body.frete;
          body.shipping_quote_id = quoteId;
          body.checkout_attempt = config.checkoutAttempt;
          body.gift = form.elements.namedItem('gift').checked;
          body.csrf = config.csrf;
          pendingPayment = body;
        }
        const result = await api('api/checkout', {method: 'POST', body: JSON.stringify(pendingPayment)});
        location.href = result.checkout_url;
      } catch (error) {
        submitting = false;
        if (error.status === 422) {
          const shipping = pendingPayment?.shipping_id;
          pendingPayment = null;
          if (/(frete|esgotar|sacola|peças mudou)/i.test(error.message)) {
            unlockedStep = 1;
            if (shipping !== 'pickup') resetQuotes('Calcule o frete novamente antes de continuar.');
          }
        }
        if (unlockedStep < 2) openStep(1);
        updateStepControls();
        showError(error.message);
      }
    });
    window.addEventListener('pageshow', event => {
      if (!event.persisted || !submitting) return;
      submitting = false;
      openStep(Math.min(activeStep, unlockedStep), false);
    });
  }

  document.addEventListener('DOMContentLoaded', async () => {
    applyCatalogPrices();
    checkoutSetup();
    await syncCart(cartFromBrowser(), true);
  });
})();

/* Shared storefront navigation and looping featured products. */
(function () {
  'use strict';
  document.querySelectorAll('.k-nav').forEach((nav, index) => {
    const links = Array.from(nav.children).find(el => el.tagName === 'DIV' && !el.classList.contains('k-icons'));
    if (!links) return;
    links.id = links.id || 'k-mobile-links-' + index;
    links.classList.add('k-mobile-links');
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'k-mobile-toggle';
    toggle.setAttribute('aria-controls', links.id);
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', 'Abrir menu');
    toggle.innerHTML = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>';
    nav.append(toggle);
    nav.classList.add('k-menu-ready');
    const media = matchMedia('(max-width:1100px)');
    const drawer = document.createElement('dialog');
    drawer.className = 'k-menu-drawer';
    drawer.setAttribute('aria-labelledby', 'k-menu-title-' + index);
    drawer.innerHTML = '<div class="k-menu-heading"><h2 id="k-menu-title-' + index + '" class="k-hand">Menu</h2><button type="button" class="k-menu-close" aria-label="Fechar menu">×</button></div>';
    const mobileLinks = links.cloneNode(true);
    mobileLinks.removeAttribute('id');
    mobileLinks.className = 'k-menu-drawer-links';
    mobileLinks.removeAttribute('style');
    mobileLinks.querySelectorAll('.k-drop-panel').forEach(panel => panel.remove());
    mobileLinks.querySelectorAll('[aria-haspopup]').forEach(el => { el.removeAttribute('aria-haspopup'); el.querySelector('svg')?.remove(); });
    drawer.append(mobileLinks);
    document.body.append(drawer);
    drawer.id = 'k-menu-drawer-' + index;
    toggle.setAttribute('aria-controls', drawer.id);
    toggle.setAttribute('aria-haspopup', 'dialog');
    let previousOverflow = '';
    const close = () => { if (drawer.open) drawer.close(); };
    toggle.addEventListener('click', () => {
      if (!media.matches || drawer.open) return;
      previousOverflow = document.body.style.overflow;
      drawer.showModal();
      document.body.style.overflow = 'hidden';
      toggle.setAttribute('aria-expanded', 'true');
      drawer.querySelector('.k-menu-close').focus();
    });
    drawer.querySelector('.k-menu-close').addEventListener('click', close);
    drawer.addEventListener('click', e => {
      if (e.target === drawer) {
        const r = drawer.getBoundingClientRect();
        if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) close();
      } else if (e.target.closest('a')) close();
    });
    drawer.addEventListener('close', () => {
      document.body.style.overflow = previousOverflow;
      toggle.setAttribute('aria-expanded', 'false');
      if (media.matches) toggle.focus();
    });
    media.addEventListener('change', close);
  });
  const viewport = document.querySelector('.k-featured-viewport');
  const track = viewport?.querySelector('.k-featured-track');
  const controls = document.querySelector('.k-featured-controls');
  if (!track || !controls) return;
  const cards = Array.from(track.children);
  if (cards.length < 2) return;
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const pauseButton = controls.querySelector('[data-feature-toggle]');
  let paused = motion.matches, hovering = false, focused = false, touching = false, timer;
  const visible = () => Math.max(1, Math.round(viewport.clientWidth / (cards[0].offsetWidth + 24)));
  const step = () => cards[0].offsetWidth + 24;
  const span = () => step() * cards.length;
  function jump(left) { viewport.scrollTo({left, behavior:'instant'}); }
  function reset() {
    track.querySelectorAll('[data-feature-copy]').forEach(el => el.remove());
    const loop = cards.length > visible();
    if (loop) {
      [0,1].forEach(side => cards.forEach(card => {
        const copy = card.cloneNode(true);
        copy.dataset.featureCopy = '';
        copy.setAttribute('aria-hidden','true');
        copy.querySelectorAll('a,button,input,[tabindex]').forEach(el => el.tabIndex = -1);
        if (side === 0) track.insertBefore(copy, cards[0]); else track.append(copy);
      }));
      jump(span());
    } else jump(0);
    controls.hidden = !loop;
  }
  function move(dir) {
    if (controls.hidden) return;
    const unit = step(), length = span();
    let left = viewport.scrollLeft;
    if (left < length / 2 || left >= length * 2) { left = length + ((left % length + length) % length); jump(left); }
    viewport.scrollTo({left:Math.round(left/unit)*unit + dir*unit,behavior:motion.matches?'instant':'smooth'});
  }
  viewport.addEventListener('scroll', () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
      if (controls.hidden || touching || focused) return;
      const length = span(), left = viewport.scrollLeft;
      if (left < length || left >= length*2) jump(length + ((left % length + length) % length));
    },150);
  }, {passive:true});
  controls.querySelector('[data-feature-prev]').addEventListener('click', () => move(-1));
  controls.querySelector('[data-feature-next]').addEventListener('click', () => move(1));
  function updatePause() {
    pauseButton.textContent = paused ? '▶' : 'Ⅱ';
    pauseButton.setAttribute('aria-label', paused ? 'Retomar rolagem automática' : 'Pausar rolagem automática');
  }
  pauseButton.addEventListener('click', () => { paused = !paused; updatePause(); });
  viewport.addEventListener('mouseenter', () => { hovering = true; });
  viewport.addEventListener('mouseleave', () => { hovering = false; });
  viewport.addEventListener('focusin', () => { focused = true; });
  viewport.addEventListener('focusout', e => { if (!viewport.contains(e.relatedTarget)) focused = false; });
  viewport.addEventListener('touchstart', () => { touching = true; }, {passive:true});
  ['touchend','touchcancel'].forEach(type => viewport.addEventListener(type, () => { touching = false; }, {passive:true}));
  motion.addEventListener('change', e => { paused = e.matches; updatePause(); });
  let oldWidth = 0;
  new ResizeObserver(() => { if (viewport.clientWidth !== oldWidth) { oldWidth = viewport.clientWidth; reset(); } }).observe(viewport);
  updatePause();
  setInterval(() => { if (!paused && !hovering && !focused && !touching && !document.hidden) move(1); }, 4200);
})();
