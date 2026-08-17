/**
 * DeepSell - Products & Catalog JavaScript Controller
 */

const ProductsApp = {
  currentPage: 1,
  currentCategory: '',
  currentSort: 'newest',
  currentSearch: '',
  inStockOnly: false,
  totalPages: 1,

  /**
   * Initialize on page load
   */
  init() {
    const pageType = document.body.dataset.page;

    if (pageType === 'home') {
      this.initHomePage();
    } else if (pageType === 'products') {
      this.initCatalogPage();
    } else if (pageType === 'product-detail') {
      this.initProductDetailPage();
    }
  },

  /**
   * ----------------------------------------------------
   * Homepage Logic (`index.html`)
   * ----------------------------------------------------
   */
  async initHomePage() {
    await this.loadHeroAnimatedProducts();
    this.loadFeaturedProducts();
    this.loadHomeCategories();
    this.loadLatestProducts();
  },

  /**
   * Dynamically Load Animated Hero Products from MySQL Database
   */
  async loadHeroAnimatedProducts() {
    const slider = document.getElementById('hero-product-slider');
    const dotsContainer = document.getElementById('hero-slider-dots');
    const bgTrack = document.getElementById('hero-bg-anim-track');
    if (!slider) return;

    try {
      // 1. Fetch featured products from MySQL via PHP API
      let res = await fetch('api/products.php?featured=1&limit=5');
      let data = await res.json();
      let products = data.success && data.products && data.products.length > 0 ? data.products : [];

      // Fallback if no products are marked as featured
      if (products.length === 0) {
        res = await fetch('api/products.php?limit=5');
        data = await res.json();
        products = data.success && data.products ? data.products : [];
      }

      if (products.length > 0) {
        const currency = window.DeepSell ? DeepSell.settings.currency_symbol : 'Rs. ';

        // 2. Generate Dynamic Hero Slides from SQL records
        slider.innerHTML = products.map((p, index) => {
          const formattedPrice = window.DeepSell ? DeepSell.formatCurrency(p.current_price) : `${currency}${p.current_price.toLocaleString()}`;
          const formattedOldPrice = p.discount_price && p.discount_price < p.price 
            ? (window.DeepSell ? DeepSell.formatCurrency(p.price) : `${currency}${p.price.toLocaleString()}`)
            : null;
          
          const imgSrc = p.image ? `uploads/products/${p.image}` : 'uploads/products/default-product.svg';

          const chipLeftText = p.category_name ? `✨ ${p.category_name}` : '🔥 Featured Item';
          const chipRightText = p.discount_percent > 0 ? `⚡ Save ${p.discount_percent}%` : '🛡️ In Stock';

          return `
            <div class="hero-slide ${index === 0 ? 'active' : ''}" data-product-id="${p.id}">
              <span class="floating-chip chip-left">${chipLeftText}</span>
              <span class="floating-chip chip-right">${chipRightText}</span>
              <a href="product.html?id=${p.id}" style="display: block; width: 100%;">
                <img src="${imgSrc}" alt="${p.name}" onerror="this.src='uploads/products/default-product.svg'">
              </a>
              <div class="hero-slide-info">
                <h3 class="hero-slide-title" style="display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden;">${p.name}</h3>
                <div class="hero-slide-price">
                  <span>${formattedPrice}</span>
                  ${formattedOldPrice ? `<span style="font-size: 0.85rem; color: var(--text-dim); text-decoration: line-through;">${formattedOldPrice}</span>` : ''}
                </div>
                <div style="display: flex; gap: 0.5rem; justify-content: center;">
                  <a href="product.html?id=${p.id}" class="btn btn-secondary btn-sm">
                    <span>View Product</span>
                  </a>
                  <button class="btn btn-primary btn-sm" onclick="Cart.addItem(${JSON.stringify(p).replace(/"/g, '&quot;')}, 1)">
                    <span>+ Add to Cart</span>
                  </button>
                </div>
              </div>
            </div>
          `;
        }).join('');

        // 3. Generate Dynamic Navigation Dots
        if (dotsContainer) {
          dotsContainer.innerHTML = products.map((_, i) => `
            <span class="hero-dot ${i === 0 ? 'active' : ''}" data-index="${i}"></span>
          `).join('');
        }

        // 4. Update Background Marquee Track with Real Database Product Images
        if (bgTrack) {
          const trackHtml = products.map(p => {
            const imgSrc = p.image ? `uploads/products/${p.image}` : 'uploads/products/default-product.svg';
            return `<img src="${imgSrc}" alt="" onerror="this.src='uploads/products/default-product.svg'">`;
          }).join('');
          bgTrack.innerHTML = trackHtml + trackHtml; // Duplicate for continuous seamless marquee loop
        }

        // 5. Initialize the Slider Animation Timer
        this.setupHeroSliderControls();
      }
    } catch (e) {
      console.warn('Could not dynamically load hero products from MySQL, keeping static fallback:', e);
      this.setupHeroSliderControls();
    }
  },

  /**
   * Hero Product Slider Controls & Auto-Rotation
   */
  setupHeroSliderControls() {
    const slider = document.getElementById('hero-product-slider');
    const dots = document.querySelectorAll('.hero-dot');
    if (!slider || dots.length === 0) return;

    const slides = slider.querySelectorAll('.hero-slide');
    let currentSlide = 0;
    let autoSlideInterval;

    const showSlide = (index) => {
      slides.forEach((s, i) => {
        s.classList.toggle('active', i === index);
      });
      dots.forEach((d, i) => {
        d.classList.toggle('active', i === index);
      });
      currentSlide = index;
    };

    const nextSlide = () => {
      let next = (currentSlide + 1) % slides.length;
      showSlide(next);
    };

    dots.forEach((dot, idx) => {
      dot.addEventListener('click', () => {
        showSlide(idx);
        restartTimer();
      });
    });

    const startTimer = () => {
      if (autoSlideInterval) clearInterval(autoSlideInterval);
      autoSlideInterval = setInterval(nextSlide, 4200);
    };

    const stopTimer = () => {
      if (autoSlideInterval) clearInterval(autoSlideInterval);
    };

    const restartTimer = () => {
      stopTimer();
      startTimer();
    };

    const showcaseBox = document.getElementById('hero-showcase-box');
    if (showcaseBox) {
      showcaseBox.addEventListener('mouseenter', stopTimer);
      showcaseBox.addEventListener('mouseleave', startTimer);
    }

    startTimer();
  },

  async loadFeaturedProducts() {
    const container = document.getElementById('featured-products-grid');
    if (!container) return;

    try {
      const res = await fetch('api/products.php?featured=1&limit=4');
      const data = await res.json();
      if (data.success && data.products && data.products.length > 0) {
        container.innerHTML = data.products.map(p => this.createProductCardHTML(p)).join('');
      } else {
        // Fallback to top 4 products
        const fallbackRes = await fetch('api/products.php?limit=4');
        const fbData = await fallbackRes.json();
        if (fbData.success && fbData.products) {
          container.innerHTML = fbData.products.map(p => this.createProductCardHTML(p)).join('');
        }
      }
    } catch (e) {
      console.error('Failed to load featured products', e);
      container.innerHTML = `<div style="grid-column: 1/-1; text-align: center; color: var(--text-muted);">Unable to load featured products at this time.</div>`;
    }
  },

  async loadHomeCategories() {
    const container = document.getElementById('home-categories-grid');
    if (!container) return;

    try {
      const res = await fetch('api/categories.php');
      const data = await res.json();
      if (data.success && data.categories) {
        container.innerHTML = data.categories.map(cat => {
          const imgSrc = cat.image ? `uploads/products/${cat.image}` : 'uploads/products/category-audio.svg';
          return `
            <a href="products.html?category=${cat.slug}" class="category-card">
              <div class="category-icon-box">
                <img src="${imgSrc}" alt="${cat.name}" onerror="this.src='uploads/products/category-audio.svg'">
              </div>
              <h3>${cat.name}</h3>
              <span class="cat-count">${cat.product_count} Products</span>
            </a>
          `;
        }).join('');
      }
    } catch (e) {
      console.error('Failed to load categories', e);
    }
  },

  async loadLatestProducts() {
    const container = document.getElementById('latest-products-grid');
    if (!container) return;

    try {
      const res = await fetch('api/products.php?sort=newest&limit=8');
      const data = await res.json();
      if (data.success && data.products) {
        container.innerHTML = data.products.map(p => this.createProductCardHTML(p)).join('');
      }
    } catch (e) {
      console.error('Failed to load latest products', e);
      container.innerHTML = `<div style="grid-column: 1/-1; text-align: center; color: var(--text-muted);">Unable to load products.</div>`;
    }
  },

  /**
   * ----------------------------------------------------
   * Products Catalog Page Logic (`products.html`)
   * ----------------------------------------------------
   */
  async initCatalogPage() {
    // Parse query params
    const urlParams = new URLSearchParams(window.location.search);
    this.currentCategory = urlParams.get('category') || '';
    this.currentSearch = urlParams.get('search') || '';
    this.currentSort = urlParams.get('sort') || 'newest';

    const searchInput = document.getElementById('catalog-search-input');
    if (searchInput && this.currentSearch) {
      searchInput.value = this.currentSearch;
    }

    const sortSelect = document.getElementById('catalog-sort-select');
    if (sortSelect && this.currentSort) {
      sortSelect.value = this.currentSort;
    }

    this.setupCatalogEventListeners();
    await this.loadCatalogCategories();
    this.fetchCatalogProducts();
  },

  setupCatalogEventListeners() {
    const searchInput = document.getElementById('catalog-search-input');
    if (searchInput) {
      let debounceTimer;
      searchInput.addEventListener('input', (e) => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
          this.currentSearch = e.target.value.trim();
          this.currentPage = 1;
          this.fetchCatalogProducts();
        }, 350);
      });
    }

    const sortSelect = document.getElementById('catalog-sort-select');
    if (sortSelect) {
      sortSelect.addEventListener('change', (e) => {
        this.currentSort = e.target.value;
        this.currentPage = 1;
        this.fetchCatalogProducts();
      });
    }

    const inStockCheckbox = document.getElementById('filter-in-stock');
    if (inStockCheckbox) {
      inStockCheckbox.addEventListener('change', (e) => {
        this.inStockOnly = e.target.checked;
        this.currentPage = 1;
        this.fetchCatalogProducts();
      });
    }
  },

  async loadCatalogCategories() {
    const filterList = document.getElementById('category-filter-list');
    if (!filterList) return;

    try {
      const res = await fetch('api/categories.php');
      const data = await res.json();
      if (data.success && data.categories) {
        let html = `
          <button class="cat-filter-btn ${this.currentCategory === '' ? 'active' : ''}" onclick="ProductsApp.selectCategory('')">
            <span>All Products</span>
          </button>
        `;

        html += data.categories.map(cat => `
          <button class="cat-filter-btn ${this.currentCategory === cat.slug ? 'active' : ''}" onclick="ProductsApp.selectCategory('${cat.slug}')">
            <span>${cat.name}</span>
            <span style="font-size: 0.75rem; opacity: 0.7;">(${cat.product_count})</span>
          </button>
        `).join('');

        filterList.innerHTML = html;
      }
    } catch (e) {
      console.error('Failed to load filter categories', e);
    }
  },

  selectCategory(slug) {
    this.currentCategory = slug;
    this.currentPage = 1;
    
    // Update active UI classes
    document.querySelectorAll('.cat-filter-btn').forEach(btn => btn.classList.remove('active'));
    
    // Sync URL without reload
    const url = new URL(window.location);
    if (slug) {
      url.searchParams.set('category', slug);
    } else {
      url.searchParams.delete('category');
    }
    window.history.pushState({}, '', url);

    this.loadCatalogCategories();
    this.fetchCatalogProducts();
  },

  async fetchCatalogProducts() {
    const grid = document.getElementById('catalog-products-grid');
    const resultCount = document.getElementById('catalog-results-count');
    const paginationContainer = document.getElementById('catalog-pagination');
    if (!grid) return;

    // Show skeleton / loading state
    grid.innerHTML = `
      <div style="grid-column: 1/-1; text-align: center; padding: 4rem 1rem;">
        <div style="font-size: 2rem; margin-bottom: 0.5rem; animation: spin 1s linear infinite;">⏳</div>
        <p style="color: var(--text-muted);">Loading products...</p>
      </div>
    `;

    try {
      const params = new URLSearchParams();
      if (this.currentCategory) params.append('category', this.currentCategory);
      if (this.currentSearch) params.append('search', this.currentSearch);
      if (this.currentSort) params.append('sort', this.currentSort);
      if (this.inStockOnly) params.append('in_stock', '1');
      params.append('page', this.currentPage);
      params.append('limit', '12');

      const res = await fetch(`api/products.php?${params.toString()}`);
      const data = await res.json();

      if (data.success && data.products) {
        if (data.products.length === 0) {
          grid.innerHTML = `
            <div style="grid-column: 1/-1; text-align: center; padding: 4rem 1rem; background: var(--bg-card); border-radius: var(--radius-md);">
              <div style="font-size: 3rem; margin-bottom: 1rem;">🔍</div>
              <h3 style="font-size: 1.3rem; font-weight: 700; color: var(--text-white); margin-bottom: 0.5rem;">No Products Found</h3>
              <p style="color: var(--text-muted); margin-bottom: 1.5rem;">Try adjusting your search terms or clearing your category filters.</p>
              <button class="btn btn-secondary btn-sm" onclick="ProductsApp.resetFilters()">Clear Filters</button>
            </div>
          `;
          if (resultCount) resultCount.textContent = '0 products found';
          if (paginationContainer) paginationContainer.innerHTML = '';
          return;
        }

        grid.innerHTML = data.products.map(p => this.createProductCardHTML(p)).join('');

        if (resultCount && data.pagination) {
          resultCount.textContent = `Showing ${data.products.length} of ${data.pagination.total} products`;
        }

        if (paginationContainer && data.pagination) {
          this.totalPages = data.pagination.total_pages;
          this.renderPagination(data.pagination);
        }
      } else {
        grid.innerHTML = `<div style="grid-column: 1/-1; text-align: center; color: var(--danger);">Failed to load products: ${data.error || 'Unknown error'}</div>`;
      }
    } catch (e) {
      console.error('Fetch catalog products error', e);
      grid.innerHTML = `<div style="grid-column: 1/-1; text-align: center; color: var(--danger);">Error connecting to product API. Please verify the MySQL database.</div>`;
    }
  },

  resetFilters() {
    this.currentCategory = '';
    this.currentSearch = '';
    this.currentSort = 'newest';
    this.inStockOnly = false;
    this.currentPage = 1;

    const searchInput = document.getElementById('catalog-search-input');
    if (searchInput) searchInput.value = '';

    const sortSelect = document.getElementById('catalog-sort-select');
    if (sortSelect) sortSelect.value = 'newest';

    const inStockCheckbox = document.getElementById('filter-in-stock');
    if (inStockCheckbox) inStockCheckbox.checked = false;

    window.history.pushState({}, '', 'products.html');
    this.loadCatalogCategories();
    this.fetchCatalogProducts();
  },

  renderPagination(pagination) {
    const container = document.getElementById('catalog-pagination');
    if (!container || pagination.total_pages <= 1) {
      if (container) container.innerHTML = '';
      return;
    }

    let html = '';
    
    // Prev Button
    if (pagination.page > 1) {
      html += `<button class="page-btn" onclick="ProductsApp.goToPage(${pagination.page - 1})">&laquo;</button>`;
    }

    for (let i = 1; i <= pagination.total_pages; i++) {
      if (i === 1 || i === pagination.total_pages || (i >= pagination.page - 1 && i <= pagination.page + 1)) {
        html += `<button class="page-btn ${i === pagination.page ? 'active' : ''}" onclick="ProductsApp.goToPage(${i})">${i}</button>`;
      } else if (i === pagination.page - 2 || i === pagination.page + 2) {
        html += `<span style="padding: 0 4px; color: var(--text-dim);">...</span>`;
      }
    }

    // Next Button
    if (pagination.page < pagination.total_pages) {
      html += `<button class="page-btn" onclick="ProductsApp.goToPage(${pagination.page + 1})">&raquo;</button>`;
    }

    container.innerHTML = html;
  },

  goToPage(page) {
    this.currentPage = page;
    this.fetchCatalogProducts();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  },

  /**
   * ----------------------------------------------------
   * Single Product Details Logic (`product.html`)
   * ----------------------------------------------------
   */
  async initProductDetailPage() {
    const urlParams = new URLSearchParams(window.location.search);
    const productId = urlParams.get('id');
    const productSlug = urlParams.get('slug');

    const container = document.getElementById('product-detail-container');
    if (!container) return;

    if (!productId && !productSlug) {
      container.innerHTML = `<div style="text-align: center; padding: 4rem 1rem;"><h2>No product selected.</h2><a href="products.html" class="btn btn-primary" style="margin-top: 1rem;">Back to Products</a></div>`;
      return;
    }

    try {
      const query = productId ? `id=${productId}` : `slug=${encodeURIComponent(productSlug)}`;
      const res = await fetch(`api/product.php?${query}`);
      const data = await res.json();

      if (data.success && data.product) {
        this.renderProductDetail(data.product, data.related_products);
      } else {
        container.innerHTML = `
          <div style="text-align: center; padding: 4rem 1rem;">
            <h2>Product Not Found</h2>
            <p style="color: var(--text-muted); margin-bottom: 1.5rem;">${data.error || 'This product does not exist or has been removed.'}</p>
            <a href="products.html" class="btn btn-primary">Browse All Products</a>
          </div>
        `;
      }
    } catch (e) {
      console.error('Failed to fetch product details', e);
      container.innerHTML = `<div style="text-align: center; color: var(--danger); padding: 4rem 1rem;">Error loading product details.</div>`;
    }
  },

  renderProductDetail(product, relatedProducts = []) {
    const container = document.getElementById('product-detail-container');
    if (!container) return;

    document.title = `${product.name} — DeepSell`;

    const currency = window.DeepSell ? DeepSell.settings.currency_symbol : 'Rs. ';
    const formattedPrice = window.DeepSell ? DeepSell.formatCurrency(product.current_price) : `${currency}${product.current_price.toLocaleString()}`;
    const formattedOldPrice = product.discount_price && product.discount_price < product.price 
      ? (window.DeepSell ? DeepSell.formatCurrency(product.price) : `${currency}${product.price.toLocaleString()}`)
      : null;

    const imgSrc = product.image ? `uploads/products/${product.image}` : 'uploads/products/default-product.svg';

    let badgesHtml = '';
    if (product.discount_percent > 0) {
      badgesHtml += `<span class="badge badge-discount">-${product.discount_percent}% OFF</span>`;
    }
    if (product.stock_quantity > 0) {
      badgesHtml += `<span class="badge badge-stock-in">In Stock (${product.stock_quantity} available)</span>`;
    } else {
      badgesHtml += `<span class="badge badge-stock-out">Out of Stock</span>`;
    }

    container.innerHTML = `
      <div class="breadcrumb">
        <a href="index.html">Home</a>
        <span>/</span>
        <a href="products.html">Products</a>
        <span>/</span>
        <a href="products.html?category=${product.category_slug || ''}">${product.category_name || 'Category'}</a>
        <span>/</span>
        <span style="color: var(--text-white);">${product.name}</span>
      </div>

      <div class="product-detail-grid">
        <!-- Left: Product Image Card -->
        <div class="product-gallery-card">
          <div style="position: absolute; top: 1.5rem; left: 1.5rem; display: flex; gap: 0.5rem;">
            ${badgesHtml}
          </div>
          <img src="${imgSrc}" alt="${product.name}" onerror="this.src='uploads/products/default-product.svg'">
        </div>

        <!-- Right: Product Information & Purchase Actions -->
        <div class="product-detail-info">
          <div style="font-size: 0.85rem; font-weight: 700; color: var(--primary-light); text-transform: uppercase; margin-bottom: 0.5rem;">
            ${product.category_name || 'Electronics'}
          </div>
          <h1 class="detail-title">${product.name}</h1>
          <div style="font-size: 0.82rem; color: var(--text-dim); margin-bottom: 1.25rem;">SKU: DS-${product.id.toString().padStart(4, '0')}</div>

          <div class="detail-price-box">
            <span class="price-current">${formattedPrice}</span>
            ${formattedOldPrice ? `<span class="price-old">${formattedOldPrice}</span>` : ''}
            ${product.discount_percent > 0 ? `<span style="font-size: 0.85rem; color: var(--success); font-weight: 700;">Save ${product.discount_percent}%</span>` : ''}
          </div>

          <div class="detail-desc">
            ${product.description ? product.description.replace(/\n/g, '<br>') : 'Premium high-quality product engineered for exceptional performance and daily durability.'}
          </div>

          <!-- Quantity Stepper -->
          <div style="margin-bottom: 1.5rem;">
            <label style="display: block; font-size: 0.88rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.6rem;">Quantity</label>
            <div class="quantity-picker">
              <button class="qty-btn" id="qty-minus" onclick="ProductsApp.changeDetailQty(-1, ${product.stock_quantity})">-</button>
              <input type="number" id="detail-qty-input" class="qty-input" value="1" min="1" max="${product.stock_quantity || 1}" readonly>
              <button class="qty-btn" id="qty-plus" onclick="ProductsApp.changeDetailQty(1, ${product.stock_quantity})">+</button>
            </div>
          </div>

          <!-- Actions -->
          <div class="detail-actions">
            <button class="btn btn-primary btn-lg" id="detail-add-cart-btn" onclick="ProductsApp.addDetailProductToCart(${JSON.stringify(product).replace(/"/g, '&quot;')})" ${product.stock_quantity <= 0 ? 'disabled' : ''}>
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
              <span>${product.stock_quantity > 0 ? 'Add to Cart' : 'Out of Stock'}</span>
            </button>

            <button class="btn btn-whatsapp btn-lg" onclick="ProductsApp.buyNowWithWhatsApp(${JSON.stringify(product).replace(/"/g, '&quot;')})" ${product.stock_quantity <= 0 ? 'disabled' : ''}>
              <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
              <span>Instant Buy with WhatsApp</span>
            </button>
          </div>

          <!-- Key Guarantees Box -->
          <div class="detail-features-box">
            <div class="feature-item">
              <span class="f-icon">✓</span>
              <div>
                <strong>100% Genuine Guarantee</strong>
                <p style="font-size: 0.82rem; color: var(--text-dim);">Directly sourced authentic brand equipment with standard merchant warranty.</p>
              </div>
            </div>
            <div class="feature-item">
              <span class="f-icon">✓</span>
              <div>
                <strong>Direct WhatsApp Customer Support</strong>
                <p style="font-size: 0.82rem; color: var(--text-dim);">Real-time live assistance and fast order confirmation.</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Related Products Section -->
      ${relatedProducts.length > 0 ? `
        <div style="margin-top: 5rem;">
          <div class="section-header">
            <div>
              <div class="section-subtitle">Recommended For You</div>
              <h2 class="section-title">Related Products</h2>
            </div>
          </div>
          <div class="products-grid">
            ${relatedProducts.map(rp => this.createProductCardHTML(rp)).join('')}
          </div>
        </div>
      ` : ''}
    `;
  },

  changeDetailQty(delta, maxStock) {
    const input = document.getElementById('detail-qty-input');
    if (!input) return;
    let current = parseInt(input.value, 10) || 1;
    let next = current + delta;
    if (next < 1) next = 1;
    if (maxStock && next > maxStock) next = maxStock;
    input.value = next;
  },

  addDetailProductToCart(product) {
    const input = document.getElementById('detail-qty-input');
    const qty = input ? parseInt(input.value, 10) || 1 : 1;
    if (window.Cart) {
      Cart.addItem(product, qty);
    }
  },

  buyNowWithWhatsApp(product) {
    const input = document.getElementById('detail-qty-input');
    const qty = input ? parseInt(input.value, 10) || 1 : 1;
    if (window.Cart) {
      Cart.addItem(product, qty, false);
      window.location.href = 'checkout.html';
    }
  },

  /**
   * Helper: Product Card HTML Template
   */
  createProductCardHTML(product) {
    const currency = window.DeepSell ? DeepSell.settings.currency_symbol : 'Rs. ';
    const formattedPrice = window.DeepSell ? DeepSell.formatCurrency(product.current_price) : `${currency}${product.current_price.toLocaleString()}`;
    const formattedOldPrice = product.discount_price && product.discount_price < product.price 
      ? (window.DeepSell ? DeepSell.formatCurrency(product.price) : `${currency}${product.price.toLocaleString()}`)
      : null;

    const imgSrc = product.image ? `uploads/products/${product.image}` : 'uploads/products/default-product.svg';
    const escapedProduct = JSON.stringify(product).replace(/"/g, '&quot;');

    return `
      <div class="product-card" data-id="${product.id}">
        <div class="product-card-img-wrap">
          <div class="product-badges">
            ${product.discount_percent > 0 ? `<span class="badge badge-discount">-${product.discount_percent}%</span>` : ''}
            ${product.stock_quantity <= 0 ? `<span class="badge badge-stock-out">Out of Stock</span>` : ''}
          </div>
          <a href="product.html?id=${product.id}" style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
            <img src="${imgSrc}" alt="${product.name}" loading="lazy" onerror="this.src='uploads/products/default-product.svg'">
          </a>
        </div>
        <div class="product-card-body">
          <div class="product-category-name">${product.category_name || 'Product'}</div>
          <h3 class="product-card-title">
            <a href="product.html?id=${product.id}">${product.name}</a>
          </h3>
          <div class="product-price-row">
            <span class="current-price">${formattedPrice}</span>
            ${formattedOldPrice ? `<span class="original-price">${formattedOldPrice}</span>` : ''}
          </div>
          <div class="product-card-actions">
            <button class="btn btn-primary btn-sm" onclick="Cart.addItem(${escapedProduct}, 1)" ${product.stock_quantity <= 0 ? 'disabled' : ''}>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
              <span>Add</span>
            </button>
            <a href="product.html?id=${product.id}" class="btn btn-secondary btn-sm" title="View Details">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </a>
          </div>
        </div>
      </div>
    `;
  }
};

document.addEventListener('DOMContentLoaded', () => {
  ProductsApp.init();
});
