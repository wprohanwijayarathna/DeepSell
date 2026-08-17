/**
 * DeepSell - Shopping Cart Logic (Vanilla JavaScript & localStorage)
 */

const Cart = {
  storageKey: 'deepsell_cart',

  /**
   * Get all items currently in cart
   * @returns {Array}
   */
  getItems() {
    try {
      const data = localStorage.getItem(this.storageKey);
      return data ? JSON.parse(data) : [];
    } catch (e) {
      console.error('Failed to read cart from localStorage', e);
      return [];
    }
  },

  /**
   * Save items array to localStorage
   */
  saveItems(items) {
    try {
      localStorage.setItem(this.storageKey, JSON.stringify(items));
      if (window.DeepSell) {
        DeepSell.updateCartBadge();
      }
    } catch (e) {
      console.error('Failed to save cart to localStorage', e);
    }
  },

  /**
   * Add a product to the cart with stock limit check
   */
  addItem(product, qty = 1, showToast = true) {
    const items = this.getItems();
    const productId = parseInt(product.id || product.product_id, 10);
    const existingIndex = items.findIndex(item => item.product_id === productId);
    const maxStock = parseInt(product.stock_quantity, 10) || 999;

    const unitPrice = parseFloat(
      product.discount_price && parseFloat(product.discount_price) > 0
        ? product.discount_price
        : product.price
    );

    if (existingIndex > -1) {
      const currentQty = items[existingIndex].quantity;
      if (currentQty + qty > maxStock) {
        if (showToast && window.DeepSell) {
          DeepSell.showToast(`Only ${maxStock} items available in stock!`, 'error');
        }
        return false;
      }
      items[existingIndex].quantity += qty;
      items[existingIndex].price = unitPrice; // Keep price synced
      items[existingIndex].stock_quantity = maxStock;
    } else {
      if (qty > maxStock) {
        if (showToast && window.DeepSell) {
          DeepSell.showToast(`Only ${maxStock} items available in stock!`, 'error');
        }
        return false;
      }
      items.push({
        product_id: productId,
        name: product.name,
        slug: product.slug || '',
        image: product.image || 'default-product.svg',
        price: unitPrice,
        original_price: parseFloat(product.price),
        discount_price: product.discount_price ? parseFloat(product.discount_price) : null,
        quantity: qty,
        stock_quantity: maxStock
      });
    }

    this.saveItems(items);

    if (showToast && window.DeepSell) {
      DeepSell.showToast(`Added "${product.name}" to cart!`, 'success');
    }

    return true;
  },

  /**
   * Update item quantity
   */
  updateQuantity(productId, qty) {
    const items = this.getItems();
    const item = items.find(i => i.product_id === parseInt(productId, 10));
    if (!item) return;

    const newQty = parseInt(qty, 10);
    if (newQty <= 0) {
      this.removeItem(productId);
      return;
    }

    if (item.stock_quantity && newQty > item.stock_quantity) {
      if (window.DeepSell) {
        DeepSell.showToast(`Maximum available stock is ${item.stock_quantity}`, 'error');
      }
      return;
    }

    item.quantity = newQty;
    this.saveItems(items);
    this.renderCartPage();
  },

  /**
   * Remove item from cart
   */
  removeItem(productId) {
    let items = this.getItems();
    const id = parseInt(productId, 10);
    const item = items.find(i => i.product_id === id);
    items = items.filter(i => i.product_id !== id);
    this.saveItems(items);

    if (window.DeepSell && item) {
      DeepSell.showToast(`Removed "${item.name}" from cart`, 'success');
    }

    this.renderCartPage();
  },

  /**
   * Clear all items in cart
   */
  clearCart() {
    localStorage.removeItem(this.storageKey);
    if (window.DeepSell) {
      DeepSell.updateCartBadge();
    }
    this.renderCartPage();
  },

  /**
   * Calculate cart subtotal
   */
  getSubtotal() {
    const items = this.getItems();
    return items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
  },

  /**
   * Render cart page elements if on cart.html
   */
  renderCartPage() {
    const cartContainer = document.getElementById('cart-page-content');
    if (!cartContainer) return;

    const items = this.getItems();
    const currency = window.DeepSell ? DeepSell.settings.currency_symbol : 'Rs. ';

    if (items.length === 0) {
      cartContainer.innerHTML = `
        <div style="text-align: center; padding: 5rem 1rem; background: var(--bg-card); border-radius: var(--radius-md); border: 1px solid var(--border-subtle);">
          <div style="font-size: 3.5rem; margin-bottom: 1rem; color: var(--text-dim);">🛒</div>
          <h2 style="font-size: 1.6rem; font-weight: 800; color: var(--text-white); margin-bottom: 0.5rem;">Your Shopping Cart is Empty</h2>
          <p style="color: var(--text-muted); max-width: 420px; margin: 0 auto 2rem;">Looks like you haven't added any products to your cart yet. Explore our curated selection and find what you need!</p>
          <a href="products.html" class="btn btn-primary btn-lg">
            <span>Browse Products</span>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </a>
        </div>
      `;
      return;
    }

    const subtotal = this.getSubtotal();
    const formattedSubtotal = window.DeepSell ? DeepSell.formatCurrency(subtotal) : `${currency}${subtotal.toLocaleString()}`;

    let itemsRowsHtml = items.map(item => {
      const itemSubtotal = item.price * item.quantity;
      const formattedItemSubtotal = window.DeepSell ? DeepSell.formatCurrency(itemSubtotal) : `${currency}${itemSubtotal.toLocaleString()}`;
      const formattedPrice = window.DeepSell ? DeepSell.formatCurrency(item.price) : `${currency}${item.price.toLocaleString()}`;
      
      const imgSrc = item.image.startsWith('http') || item.image.startsWith('uploads/') 
        ? item.image 
        : `uploads/products/${item.image}`;

      return `
        <tr data-product-id="${item.product_id}">
          <td>
            <div class="cart-item-info">
              <div class="cart-item-img">
                <img src="${imgSrc}" alt="${item.name}" onerror="this.src='uploads/products/default-product.svg'">
              </div>
              <div>
                <a href="product.html?id=${item.product_id}" class="cart-item-title">${item.name}</a>
                <div style="font-size: 0.8rem; color: var(--text-dim); margin-top: 0.2rem;">ID: #${item.product_id}</div>
                <button class="cart-item-remove-btn" onclick="Cart.removeItem(${item.product_id})" style="margin-top: 0.5rem;">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                  <span>Remove</span>
                </button>
              </div>
            </div>
          </td>
          <td>
            <div style="font-weight: 700; color: var(--text-white);">${formattedPrice}</div>
          </td>
          <td>
            <div class="quantity-picker" style="transform: scale(0.9); transform-origin: left center;">
              <button class="qty-btn" onclick="Cart.updateQuantity(${item.product_id}, ${item.quantity - 1})">-</button>
              <input type="number" class="qty-input" value="${item.quantity}" min="1" max="${item.stock_quantity || 99}" onchange="Cart.updateQuantity(${item.product_id}, this.value)">
              <button class="qty-btn" onclick="Cart.updateQuantity(${item.product_id}, ${item.quantity + 1})">+</button>
            </div>
          </td>
          <td style="text-align: right;">
            <div style="font-weight: 800; font-size: 1.1rem; color: var(--primary-light);">${formattedItemSubtotal}</div>
          </td>
        </tr>
      `;
    }).join('');

    cartContainer.innerHTML = `
      <div class="cart-layout">
        <!-- Left: Cart Items Table -->
        <div class="cart-table-wrapper">
          <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
            <h2 style="font-size: 1.25rem; font-weight: 800; color: var(--text-white);">Items in Cart (${items.length})</h2>
            <button onclick="if(confirm('Are you sure you want to clear your cart?')) Cart.clearCart();" style="color: var(--danger); font-size: 0.85rem; font-weight: 600;">Clear All</button>
          </div>
          <table class="cart-table">
            <thead>
              <tr>
                <th>Product</th>
                <th>Price</th>
                <th>Quantity</th>
                <th style="text-align: right;">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              ${itemsRowsHtml}
            </tbody>
          </table>
          <div style="margin-top: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <a href="products.html" class="btn btn-secondary btn-sm">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
              <span>Continue Shopping</span>
            </a>
          </div>
        </div>

        <!-- Right: Order Summary Card -->
        <div class="cart-summary-box">
          <h3 class="summary-title">Order Summary</h3>
          <div class="summary-row">
            <span>Items Subtotal</span>
            <span>${formattedSubtotal}</span>
          </div>
          <div class="summary-row">
            <span>Delivery</span>
            <span style="color: var(--success); font-weight: 700;">WhatsApp Direct Confirmation</span>
          </div>
          <div class="summary-row total-row">
            <span>Total</span>
            <span style="color: var(--primary-light);">${formattedSubtotal}</span>
          </div>

          <div style="margin-top: 2rem;">
            <a href="checkout.html" class="btn btn-whatsapp btn-block btn-lg" style="margin-bottom: 0.75rem;">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
              <span>Proceed to Checkout</span>
            </a>
            <div style="font-size: 0.8rem; color: var(--text-dim); text-align: center;">
              Fast and direct confirmation via WhatsApp with live merchant assistance.
            </div>
          </div>
        </div>
      </div>
    `;
  }
};

document.addEventListener('DOMContentLoaded', () => {
  Cart.renderCartPage();
});
