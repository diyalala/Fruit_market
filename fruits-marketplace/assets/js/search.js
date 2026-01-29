class SearchManager {
  constructor() {
    this.initSearch();
    this.initFilters();
    this.initSorting();
  }

  initSearch() {
    const searchInput = document.querySelector('input[name="search"]');
    const searchForm = searchInput?.closest('form');

    if (searchInput && searchForm) {
      // Debounced search
      let timeout;
      searchInput.addEventListener('input', (e) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => {
          if (searchInput.value.length >= 3 || searchInput.value.length === 0) {
            searchForm.submit();
          }
        }, 500);
      });

      // Clear search button
      const clearBtn = document.createElement('button');
      clearBtn.type = 'button';
      clearBtn.className = 'search-clear';
      clearBtn.innerHTML = '&times;';
      clearBtn.style.display = searchInput.value ? 'block' : 'none';

      searchInput.parentNode.appendChild(clearBtn);

      clearBtn.addEventListener('click', () => {
        searchInput.value = '';
        clearBtn.style.display = 'none';
        searchForm.submit();
      });

      searchInput.addEventListener('input', () => {
        clearBtn.style.display = searchInput.value ? 'block' : 'none';
      });
    }
  }

  initFilters() {
    // Price range filter
    const priceMin = document.querySelector('input[name="min_price"]');
    const priceMax = document.querySelector('input[name="max_price"]');

    if (priceMin && priceMax) {
      const updatePriceDisplay = () => {
        const min = priceMin.value || priceMin.min;
        const max = priceMax.value || priceMax.max;
        const display = document.querySelector('.price-range-display');
        if (display) {
          display.textContent = `$${min} - $${max}`;
        }
      };

      priceMin.addEventListener('input', updatePriceDisplay);
      priceMax.addEventListener('input', updatePriceDisplay);
      updatePriceDisplay();
    }

    // Category filter with AJAX
    const categorySelect = document.querySelector('select[name="category_id"]');
    if (categorySelect) {
      categorySelect.addEventListener('change', function () {
        // Submit form or update via AJAX
        const form = this.closest('form');
        if (form) {
          form.submit();
        }
      });
    }

    // Stock filter
    const stockFilter = document.querySelector('input[name="in_stock"]');
    if (stockFilter) {
      stockFilter.addEventListener('change', function () {
        const form = this.closest('form');
        if (form) {
          form.submit();
        }
      });
    }
  }

  initSorting() {
    const sortSelect = document.querySelector('select[name="sort"]');
    if (sortSelect) {
      sortSelect.addEventListener('change', function () {
        const form = this.closest('form');
        if (form) {
          form.submit();
        }
      });
    }

    // Table sorting
    const sortableHeaders = document.querySelectorAll('.sortable-header');
    sortableHeaders.forEach((header) => {
      header.addEventListener('click', () => {
        const currentSort = header.dataset.sort;
        const currentDir = header.dataset.dir || 'asc';
        const newDir = currentDir === 'asc' ? 'desc' : 'asc';

        // Update all headers
        sortableHeaders.forEach((h) => {
          h.classList.remove('sort-asc', 'sort-desc');
          h.dataset.dir = '';
        });

        // Set current header
        header.classList.add(`sort-${newDir}`);
        header.dataset.dir = newDir;

        // Submit form with new sort parameters
        const form = header.closest('form') || document.createElement('form');
        form.method = 'GET';

        // Add sort parameters
        const sortInput = document.createElement('input');
        sortInput.type = 'hidden';
        sortInput.name = 'sort';
        sortInput.value = currentSort;
        form.appendChild(sortInput);

        const dirInput = document.createElement('input');
        dirInput.type = 'hidden';
        dirInput.name = 'sort_dir';
        dirInput.value = newDir;
        form.appendChild(dirInput);

        // Keep existing parameters
        const params = new URLSearchParams(window.location.search);
        params.forEach((value, key) => {
          if (key !== 'sort' && key !== 'sort_dir') {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = value;
            form.appendChild(input);
          }
        });

        document.body.appendChild(form);
        form.submit();
      });
    });
  }

  // Live search for products (AJAX)
  initLiveSearch() {
    const liveSearchInput = document.querySelector('.live-search');
    if (liveSearchInput) {
      let timeout;
      liveSearchInput.addEventListener('input', (e) => {
        clearTimeout(timeout);
        const query = e.target.value.trim();

        if (query.length >= 2) {
          timeout = setTimeout(() => {
            this.performLiveSearch(query);
          }, 300);
        } else {
          this.hideLiveResults();
        }
      });

      // Hide results when clicking outside
      document.addEventListener('click', (e) => {
        if (!e.target.closest('.live-search-container')) {
          this.hideLiveResults();
        }
      });
    }
  }

  performLiveSearch(query) {
    fetch(`/api/search.php?q=${encodeURIComponent(query)}`)
      .then((response) => response.json())
      .then((data) => {
        this.displayLiveResults(data);
      })
      .catch((error) => {
        console.error('Search error:', error);
      });
  }

  displayLiveResults(results) {
    const container = document.querySelector('.live-results');
    if (!container) return;

    if (results.length === 0) {
      container.innerHTML = '<div class="no-results">No products found</div>';
      container.style.display = 'block';
      return;
    }

    let html = '<ul>';
    results.forEach((result) => {
      html += `
                <li>
                    <a href="/product.php?id=${result.id}">
                        ${result.image ? `<img src="${result.image}" alt="${result.name}">` : ''}
                        <div>
                            <strong>${this.escapeHtml(result.name)}</strong>
                            <span class="price">$${result.price.toFixed(2)}</span>
                            ${result.category ? `<span class="category">${this.escapeHtml(result.category)}</span>` : ''}
                        </div>
                    </a>
                </li>
            `;
    });
    html += '</ul>';

    container.innerHTML = html;
    container.style.display = 'block';
  }

  hideLiveResults() {
    const container = document.querySelector('.live-results');
    if (container) {
      container.style.display = 'none';
    }
  }

  escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  // Advanced filters
  initAdvancedFilters() {
    const toggleBtn = document.querySelector('.toggle-advanced-filters');
    const filtersPanel = document.querySelector('.advanced-filters');

    if (toggleBtn && filtersPanel) {
      toggleBtn.addEventListener('click', () => {
        filtersPanel.classList.toggle('active');
        toggleBtn.textContent = filtersPanel.classList.contains('active')
          ? 'Hide Filters'
          : 'Show Filters';
      });
    }

    // Price slider
    const priceSlider = document.querySelector('.price-slider');
    if (priceSlider) {
      noUiSlider.create(priceSlider, {
        start: [0, 1000],
        connect: true,
        range: {
          min: 0,
          max: 1000,
        },
        step: 1,
      });

      priceSlider.noUiSlider.on('update', (values) => {
        const [min, max] = values.map((v) => parseInt(v));
        document.querySelector('.price-min').textContent = `$${min}`;
        document.querySelector('.price-max').textContent = `$${max}`;

        // Update hidden inputs
        document.querySelector('input[name="min_price"]').value = min;
        document.querySelector('input[name="max_price"]').value = max;
      });
    }
  }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
  window.searchManager = new SearchManager();
});

// Utility function for AJAX requests
async function fetchWithTimeout(resource, options = {}) {
  const { timeout = 8000 } = options;

  const controller = new AbortController();
  const id = setTimeout(() => controller.abort(), timeout);

  const response = await fetch(resource, {
    ...options,
    signal: controller.signal,
  });

  clearTimeout(id);
  return response;
}
