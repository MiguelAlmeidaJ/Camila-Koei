const copyButton = document.getElementById('copy-pix');
const pixCode = document.getElementById('pix-code');
if (copyButton && pixCode && navigator.clipboard) {
  copyButton.hidden = false;
  copyButton.addEventListener('click', async () => {
    const feedback = document.getElementById('copy-status');
    try {
      await navigator.clipboard.writeText(pixCode.value);
      feedback.textContent = 'Código Pix copiado.';
    } catch (_) {
      pixCode.select();
      feedback.textContent = 'Selecione e copie o código Pix.';
    }
  });
}

const order = document.querySelector('[data-status-url]');
if (order) {
  const stopAt = Date.now() + 10 * 60 * 1000;
  const check = async () => {
    if (Date.now() > stopAt) {
      order.textContent = 'Use Atualizar status para conferir o pagamento.';
      return;
    }
    if (!document.hidden) {
      try {
        const response = await fetch(order.dataset.statusUrl, {
          cache: 'no-store', signal: AbortSignal.timeout(12000)
        });
        if (response.status === 404) {
          location.reload();
          return;
        }
        if (response.ok && (await response.json()).status !== order.dataset.orderStatus) {
          location.reload();
          return;
        }
      } catch (_) {
        // Uma falha temporária não interrompe o acompanhamento.
      }
    }
    setTimeout(check, 5000);
  };
  setTimeout(check, 5000);
}
