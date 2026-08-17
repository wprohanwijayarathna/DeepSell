/**
 * DeepSell - Global Shared JavaScript Utilities
 */

const DeepSell = {
  settings: {
    store_name: 'DeepSell',
    currency: 'LKR',
    currency_symbol: 'Rs. ',
    whatsapp_number: '94771234567',
    store_phone: '+94 77 123 4567',
    store_email: 'support@deepsell.lk',
    store_address: '123 Galle Road, Colombo 03, Sri Lanka'
  },

  /**
   * Initialize Global Scripts
   */
  async init() {
    this.checkFileProtocol();
    this.setupMobileMenu();
    this.setupHeaderSearch();
    this.updateCartBadge();
    this.highlightActiveNav();
    await this.fetchStoreSettings();
  },

  /**
   * Detect if opened via file:// protocol and show helpful prompt
   */
  checkFileProtocol() {
    if (window.location.protocol === 'file:') {
      const banner = document.createElement('div');
      banner.style.cssText = 'background: linear-gradient(135deg, #ff6600, #ffa600); color: #fff; padding: 10px 16px; text-align: center; font-size: 0.85rem; font-weight: 700; position: sticky; top: 0; z-index: 99999; box-shadow: 0 4px 12px rgba(0,0,0,0.3);';
      banner.innerHTML = `
        <span>ℹ️ You are viewing this file via <code>file://</code>. To run the PHP API and Admin Login, start the server by double-clicking <strong>start-server.bat</strong> or using <code>http://localhost:8000</code> / XAMPP.</span>
      `;
      document.body.insertBefore(banner, document.body.firstChild);
    }
  },

  /**
   * Fetch public store settings from API
   */
  async fetchStoreSettings() {
    try {
      const res = await fetch('api/settings.php');
      if (res.ok) {
        const data = await res.json();
        if (data.success && data.settings) {
          this.settings = { ...this.settings, ...data.settings };
          this.applySettingsToDOM();
        }
      }
    } catch (e) {
      console.warn('Using default store settings fallback:', e);
    }
  },

  /**
   * Apply settings to all matching DOM placeholders
   */
  applySettingsToDOM() {
    document.querySelectorAll('.store-name-text').forEach(el => el.textContent = this.settings.store_name);
    document.querySelectorAll('.store-phone-text').forEach(el => el.textContent = this.settings.store_phone);
    document.querySelectorAll('.store-email-text').forEach(el => el.textContent = this.settings.store_email);
    document.querySelectorAll('.store-address-text').forEach(el => el.textContent = this.settings.store_address);
    document.querySelectorAll('.store-whatsapp-link').forEach(el => {
      const cleanNo = this.settings.whatsapp_number.replace(/\D/g, '');
      el.href = `https://wa.me/${cleanNo}`;
    });
  },

  /**
   * Format numbers into local currency string (e.g. Rs. 24,500)
   */
  formatCurrency(num) {
    const symbol = this.settings.currency_symbol || 'Rs. ';
    const val = Number(num) || 0;
    return `${symbol}${val.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 })}`;
  },

  /**
   * Toast Notification Helper
   */
  showToast(message, type = 'success', duration = 3500) {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    let iconSvg = type === 'success' 
      ? '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>'
      : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';

    toast.innerHTML = `${iconSvg}<span>${message}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(10px)';
      toast.style.transition = 'all 0.3s ease';
      setTimeout(() => toast.remove(), 300);
    }, duration);
  },

  /**
   * Sync Cart Item Count in Header
   */
  updateCartBadge() {
    const badge = document.getElementById('header-cart-badge');
    const drawerBadge = document.getElementById('drawer-cart-badge');
    if (!badge && !drawerBadge) return;

    try {
      const cart = JSON.parse(localStorage.getItem('deepsell_cart')) || [];
      const totalCount = cart.reduce((sum, item) => sum + (item.quantity || 1), 0);
      
      if (badge) {
        badge.textContent = totalCount;
        badge.style.display = totalCount > 0 ? 'flex' : 'none';
      }
      if (drawerBadge) {
        drawerBadge.textContent = totalCount;
      }
    } catch (e) {
      if (badge) badge.textContent = '0';
    }
  },

  /**
   * Setup Mobile Drawer navigation
   */
  setupMobileMenu() {
    const toggleBtn = document.getElementById('mobile-menu-btn');
    const drawer = document.getElementById('mobile-nav-drawer');
    const overlay = document.getElementById('mobile-drawer-overlay');
    const closeBtn = document.getElementById('close-drawer-btn');

    if (!toggleBtn || !drawer) return;

    const openDrawer = () => {
      drawer.classList.add('open');
      if (overlay) overlay.classList.add('open');
      document.body.style.overflow = 'hidden';
    };

    const closeDrawer = () => {
      drawer.classList.remove('open');
      if (overlay) overlay.classList.remove('open');
      document.body.style.overflow = '';
    };

    toggleBtn.addEventListener('click', openDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (overlay) overlay.addEventListener('click', closeDrawer);
  },

  /**
   * Setup Header Search Form
   */
  setupHeaderSearch() {
    const searchForm = document.getElementById('header-search-form');
    const searchInput = document.getElementById('header-search-input');
    if (!searchForm || !searchInput) return;

    searchForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const q = searchInput.value.trim();
      if (q) {
        window.location.href = `products.html?search=${encodeURIComponent(q)}`;
      }
    });
  },

  /**
   * Highlight current nav link based on pathname
   */
  highlightActiveNav() {
    const currentPath = window.location.pathname.split('/').pop() || 'index.html';
    document.querySelectorAll('.nav-link, .drawer-link').forEach(link => {
      const href = link.getAttribute('href');
      if (href && (href === currentPath || (currentPath === '' && href === 'index.html'))) {
        link.classList.add('active');
      }
    });
  }
};

document.addEventListener('DOMContentLoaded', () => {
  DeepSell.init();
});
