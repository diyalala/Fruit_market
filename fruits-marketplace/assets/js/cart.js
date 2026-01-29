class CartManager {
  constructor() {
    this.initCartListeners();
    this.updateCartCount();
  }

  initCartListeners() {
    // Handle quantity changes
    document.querySelectorAll('.quantity-input').forEach((input) => {
      input.addEventListener('change', (e) => {
        this.validateQuantity(e.target);
      });
    });

    // Handle add to cart forms
    document.querySelectorAll('.add-to-cart-form').forEach((form) => {
      form.addEventListener('submit', (e) => {
        e.preventDefault();
        this.addToCart(form);
      });
    });
  }

  validateQuantity(input) {
    const max = parseInt(input.getAttribute('max'));
    const min = parseInt(input.getAttribute('min'));
    let value = parseInt(input.value);

    if (isNaN(value)) value = min;
    if (value < min) value = min;
    if (value > max) value = max;

    input.value = value;
  }

  async addToCart(form) {
    const formData = new FormData(form);
    const productId = formData.get('product_id');
    const quantity = formData.get('quantity');
    const csrfToken = formData.get('csrf_token');

    try {
      const response = await fetch('cart.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
          action: 'add',
          product_id: productId,
          quantity: quantity,
          csrf_token: csrfToken,
        }),
      });

      if (response.ok) {
        this.showNotification('Product added to cart!', 'success');
        this.updateCartCount();

        // Disable button if product is now in cart
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = 'Already in Cart';
      } else {
        this.showNotification('Failed to add to cart', 'error');
      }
    } catch (error) {
      this.showNotification('Network error', 'error');
    }
  }

  async updateCartCount() {
    try {
      const response = await fetch('cart.php?ajax=count');
      if (response.ok) {
        const count = await response.text();
        document.querySelectorAll('#cart-count, #cart-count-header').forEach((el) => {
          el.textContent = count;
        });
      }
    } catch (error) {
      console.error('Failed to update cart count:', error);
    }
  }

  showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;

    // Style notification
    notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            background-color: ${type === 'success' ? '#2ecc71' : '#e74c3c'};
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 9999;
            animation: slideIn 0.3s ease;
        `;

    // Add to document
    document.body.appendChild(notification);

    // Remove after 3 seconds
    setTimeout(() => {
      notification.style.animation = 'slideOut 0.3s ease';
      setTimeout(() => notification.remove(), 300);
    }, 3000);

    // Add CSS animations
    if (!document.querySelector('#notification-styles')) {
      const style = document.createElement('style');
      style.id = 'notification-styles';
      style.textContent = `
                @keyframes slideIn {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                @keyframes slideOut {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
            `;
      document.head.appendChild(style);
    }
  }
}

// Initialize cart manager when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
  window.cartManager = new CartManager();
});
