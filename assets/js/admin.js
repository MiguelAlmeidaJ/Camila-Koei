(() => {
  const drawer = document.getElementById('admin-drawer');
  const trigger = document.querySelector('[aria-controls="admin-drawer"]');
  const mobile = window.matchMedia('(max-width: 760px)');
  const tablet = window.matchMedia('(max-width: 1024px)');
  const shell = document.querySelector('.admin-shell');
  const sidebar = document.getElementById('admin-sidebar');
  const toggle = sidebar.querySelector('[data-sidebar-toggle]');
  const sidebarLinks = sidebar.querySelectorAll('.admin-nav-link');
  const preferenceKey = 'koei-admin-sidebar';
  let preference;

  try {
    preference = localStorage.getItem(preferenceKey);
  } catch (_) {
    // The controls still work when browser storage is unavailable.
  }

  function updateSidebar() {
    const compact = preference === 'compact' || (preference !== 'expanded' && tablet.matches);
    const label = compact ? 'Expandir menu' : 'Recolher menu';
    shell.dataset.sidebar = compact ? 'compact' : 'expanded';
    toggle.setAttribute('aria-expanded', String(!compact));
    toggle.setAttribute('aria-label', label);
    toggle.title = label;
    sidebarLinks.forEach(link => {
      if (compact) {
        link.title = link.querySelector('.admin-nav-label').textContent;
      } else {
        link.removeAttribute('title');
      }
    });
  }

  toggle.addEventListener('click', () => {
    preference = shell.dataset.sidebar === 'compact' ? 'expanded' : 'compact';
    try {
      localStorage.setItem(preferenceKey, preference);
    } catch (_) {
      // Keep the choice for this page.
    }
    updateSidebar();
  });
  tablet.addEventListener('change', updateSidebar);
  updateSidebar();
  toggle.hidden = false;

  trigger.addEventListener('click', () => {
    drawer.showModal();
    trigger.setAttribute('aria-expanded', 'true');
  });
  drawer.addEventListener('close', () => {
    trigger.setAttribute('aria-expanded', 'false');
  });
  drawer.addEventListener('click', event => {
    if (event.target === drawer) drawer.close();
  });
  mobile.addEventListener('change', event => {
    if (!event.matches && drawer.open) drawer.close();
  });

  document.querySelectorAll('[data-confirm]').forEach(element => {
    element.addEventListener('click', event => {
      if (!window.confirm(element.dataset.confirm)) event.preventDefault();
    });
  });
})();
