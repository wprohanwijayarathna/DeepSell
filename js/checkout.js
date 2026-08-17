/**
 * DeepSell - WhatsApp Checkout JavaScript Controller
 */

const CheckoutApp = {
  init() {
    this.renderOrderSummary();
    this.setupCheckoutForm();
  },

  /**
   * Render current cart items and totals inside Checkout Summary
   */
  renderOrderSummary() {
    const itemsListContainer = document.getElementById('checkout-items-list');
    const subtotalEl = document.getElementById('checkout-subtotal');
    const totalEl = document.getElementById('checkout-total');
    
    if (!itemsListContainer) return;

    const items = window.Cart ? Cart.getItems() : [];

    if (items.length === 0) {
      itemsListContainer.innerHTML = `
        <div style="text-align: center; padding: 2rem 1rem;">
          <p style="color: var(--text-muted); margin-bottom: 1rem;">Your cart is currently empty.</p>
          <a href="products.html" class="btn btn-secondary btn-sm">Shop Products</a>
        </div>
      `;
      const submitBtn = document.getElementById('checkout-submit-btn');
      if (submitBtn) submitBtn.disabled = true;
      return;
    }

    const currency = window.DeepSell ? DeepSell.settings.currency_symbol : 'Rs. ';
    const subtotal = window.Cart ? Cart.getSubtotal() : 0;
    const formattedSubtotal = window.DeepSell ? DeepSell.formatCurrency(subtotal) : `${currency}${subtotal.toLocaleString()}`;

    itemsListContainer.innerHTML = items.map(item => {
      const itemSubtotal = item.price * item.quantity;
      const formattedItemSubtotal = window.DeepSell ? DeepSell.formatCurrency(itemSubtotal) : `${currency}${itemSubtotal.toLocaleString()}`;
      return `
        <div class="checkout-item-preview">
          <div>
            <div class="checkout-item-name">${item.name}</div>
            <div style="font-size: 0.8rem; color: var(--text-dim);">Qty: ${item.quantity} &times; ${window.DeepSell ? DeepSell.formatCurrency(item.price) : `${currency}${item.price.toLocaleString()}`}</div>
          </div>
          <div style="font-weight: 700; color: var(--text-white);">${formattedItemSubtotal}</div>
        </div>
      `;
    }).join('');

    if (subtotalEl) subtotalEl.textContent = formattedSubtotal;
    if (totalEl) totalEl.textContent = formattedSubtotal;
  },

  /**
   * Setup checkout form submit event and server order creation
   */
  setupCheckoutForm() {
    const form = document.getElementById('checkout-form');
    const submitBtn = document.getElementById('checkout-submit-btn');
    if (!form || !submitBtn) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      const items = window.Cart ? Cart.getItems() : [];
      if (items.length === 0) {
        if (window.DeepSell) DeepSell.showToast('Your cart is empty. Add products before checking out.', 'error');
        return;
      }

      const name = document.getElementById('cust-name').value.trim();
      const phone = document.getElementById('cust-phone').value.trim();
      const address = document.getElementById('cust-address').value.trim();
      const note = document.getElementById('cust-note') ? document.getElementById('cust-note').value.trim() : '';

      // Client validation
      if (!name) {
        if (window.DeepSell) DeepSell.showToast('Please enter your full name.', 'error');
        document.getElementById('cust-name').focus();
        return;
      }
      if (!phone || phone.length < 8) {
        if (window.DeepSell) DeepSell.showToast('Please enter a valid phone number.', 'error');
        document.getElementById('cust-phone').focus();
        return;
      }
      if (!address || address.length < 5) {
        if (window.DeepSell) DeepSell.showToast('Please enter your delivery address.', 'error');
        document.getElementById('cust-address').focus();
        return;
      }

      // Build payload
      const orderPayload = {
        customer_name: name,
        customer_phone: phone,
        customer_address: address,
        customer_note: note,
        items: items.map(i => ({
          product_id: i.product_id,
          quantity: i.quantity
        }))
      };

      // Disable button with spinner
      submitBtn.disabled = true;
      const originalBtnHTML = submitBtn.innerHTML;
      submitBtn.innerHTML = `
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation: spin 1s linear infinite;"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
        <span>Validating Order with Server...</span>
      `;

      try {
        const response = await fetch('api/order.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(orderPayload)
        });

        const data = await response.json();

        if (data.success && data.whatsapp_url) {
          // Clear Cart
          if (window.Cart) {
            Cart.clearCart();
          }

          // Show success modal or direct redirect
          this.showOrderSuccessModal(data);
        } else {
          if (window.DeepSell) {
            DeepSell.showToast(data.error || 'Failed to place order. Please try again.', 'error');
          }
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalBtnHTML;
        }
      } catch (err) {
        console.error('Order submission error:', err);
        if (window.DeepSell) {
          DeepSell.showToast('Failed to connect to the order server. Please check your connection.', 'error');
        }
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnHTML;
      }
    });
  },

  /**
   * Display confirmation modal and redirect to WhatsApp
   */
  showOrderSuccessModal(orderData) {
    const modal = document.createElement('div');
    modal.className = 'drawer-overlay open';
    modal.style.display = 'flex';
    modal.style.alignItems = 'center';
    modal.style.justifyContent = 'center';
    modal.style.padding = '1.5rem';

    modal.innerHTML = `
      <div style="background: var(--bg-surface); border: 1px solid var(--border-medium); border-radius: var(--radius-lg); max-width: 520px; width: 100%; padding: 2.5rem; text-align: center; box-shadow: var(--shadow-lg); animation: slideInToast 0.3s ease;">
        <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--whatsapp-subtle); color: var(--whatsapp); display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 1.25rem;">
          ✓
        </div>
        <h2 style="font-size: 1.6rem; font-weight: 800; color: var(--text-white); margin-bottom: 0.5rem;">Order #${orderData.order_id} Placed!</h2>
        <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 1.75rem; line-height: 1.6;">
          Your order has been recorded in the database. Click below to proceed with WhatsApp and send your order confirmation directly to our merchant team.
        </p>

        <a href="${orderData.whatsapp_url}" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp btn-lg btn-block" style="margin-bottom: 1rem;">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
          <span>Open WhatsApp to Confirm</span>
        </a>

        <a href="index.html" class="btn btn-secondary btn-block">Return to Homepage</a>
      </div>
    `;

    document.body.appendChild(modal);

    // Also automatically trigger opening WhatsApp in a new tab
    setTimeout(() => {
      window.open(orderData.whatsapp_url, '_blank');
    }, 600);
  }
};

document.addEventListener('DOMContentLoaded', () => {
  CheckoutApp.init();
});
