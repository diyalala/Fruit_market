# FreshFruits Marketplace

A secure, full-featured fruit and vegetable marketplace built with PHP, MySQL, and vanilla JavaScript.

## Features

### User Roles
- **Admin**: Full system control, user management, analytics
- **Seller**: List products, manage orders, view sales history
- **Buyer**: Browse products, add to cart, purchase items

### Security Features
- Password policy enforcement (12+ chars, mixed case, numbers, symbols)
- Password history tracking (prevent reuse)
- Brute force protection with rate limiting
- Secure session management
- CSRF protection on all forms
- SQL injection prevention (prepared statements)
- XSS protection (input sanitization, output escaping)
- File upload security (MIME validation, random filenames)
- Security headers (CSP, X-Frame-Options, etc.)

## Installation

### Prerequisites
- PHP 7.4+ with PDO MySQL extension
- MySQL 5.7+
- Apache/Nginx web server
- VS Code (recommended)

### Setup Steps

1. **Clone/Download Project**
   ```bash
   git clone [repository-url]
   cd fruits-marketplace