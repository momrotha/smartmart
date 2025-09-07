# SmartMart - Retail Management System

A comprehensive PHP-based retail management system designed for small to medium-sized businesses.

## Features

### Core Functionality
- **Product Management**: Complete CRUD operations for products, categories, and suppliers
- **Inventory Management**: Real-time stock tracking with low stock alerts
- **Point of Sale (POS)**: Modern, responsive POS interface with barcode scanning
- **Order Management**: Complete order processing and tracking system
- **Customer Management**: Customer database with loyalty points tracking
- **Payment Processing**: Multiple payment methods including Stripe and PayPal integration
- **Dashboard & Analytics**: Comprehensive reporting and business intelligence

### Security Features
- Role-based access control (Owner/Employee permissions)
- Password hashing with PHP's password_hash()
- CSRF protection on all forms
- SQL injection prevention with prepared statements
- Session management with timeout and activity tracking

### Technical Features
- Responsive design with Bootstrap and custom CSS
- AJAX-powered search and real-time updates
- Barcode scanning support
- Chart.js integration for analytics
- RESTful API endpoints
- Webhook support for payment gateways

## Installation

### Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Composer (optional, for dependencies)

### Setup Steps

1. **Clone or download the project files**
   \`\`\`bash
   git clone <repository-url> smartmart
   cd smartmart
   \`\`\`

2. **Database Setup**
   - Create a new MySQL database
   - Import the schema: `mysql -u username -p database_name < database/schema.sql`
   - Update database credentials in `.env` file

3. **Configuration**
   - Copy `.env.example` to `.env`
   - Update database credentials and other settings
   - Set proper file permissions for uploads directory

4. **Web Server Configuration**
   - Point document root to the project directory
   - Ensure mod_rewrite is enabled (for Apache)
   - Configure SSL certificate for production

### Environment Variables

Create a `.env` file with the following variables:

\`\`\`env
# Database Configuration
DB_HOST=localhost
DB_NAME=smartmart
DB_USER=your_username
DB_PASS=your_password

# Application Settings
APP_NAME=SmartMart
APP_URL=http://localhost/smartmart
APP_ENV=development

# Payment Gateway Keys
STRIPE_PUBLIC_KEY=pk_test_...
STRIPE_SECRET_KEY=sk_test_...
PAYPAL_CLIENT_ID=your_paypal_client_id
PAYPAL_CLIENT_SECRET=your_paypal_client_secret

# Security
SESSION_TIMEOUT=3600
CSRF_TOKEN_EXPIRE=1800
\`\`\`

## Usage

### Default Login
- **Username**: admin
- **Password**: admin123
- **Role**: Owner

### Key Workflows

1. **Product Management**
   - Navigate to Products → Add Product
   - Fill in product details, set pricing and stock levels
   - Upload product images
   - Assign to categories and suppliers

2. **Processing Sales**
   - Go to POS system
   - Search for products or scan barcodes
   - Add items to cart
   - Select payment method and process payment
   - Print receipt

3. **Inventory Management**
   - Monitor stock levels from dashboard
   - Receive low stock alerts
   - Update stock quantities as needed
   - Generate inventory reports

4. **Customer Management**
   - Add customer information
   - Track purchase history
   - Manage loyalty points
   - Generate customer reports

## File Structure

\`\`\`
smartmart/
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── app.js
│   └── images/
├── config/
│   ├── database.php
│   ├── config.php
│   └── constants.php
├── controllers/
│   ├── AuthController.php
│   ├── ProductController.php
│   ├── OrderController.php
│   ├── PaymentController.php
│   └── DashboardController.php
├── models/
│   ├── BaseModel.php
│   ├── User.php
│   ├── Product.php
│   ├── Order.php
│   ├── Payment.php
│   └── Customer.php
├── views/
│   ├── layouts/
│   ├── auth/
│   ├── products/
│   ├── orders/
│   ├── payments/
│   └── dashboard/
├── includes/
│   ├── session.php
│   └── functions.php
├── database/
│   └── schema.sql
├── uploads/
└── api/
\`\`\`

## API Endpoints

### Products
- `GET /api/products` - List all products
- `POST /api/products` - Create new product
- `GET /api/products/{id}` - Get product details
- `PUT /api/products/{id}` - Update product
- `DELETE /api/products/{id}` - Delete product

### Orders
- `GET /api/orders` - List orders
- `POST /api/orders` - Create new order
- `GET /api/orders/{id}` - Get order details

### Payments
- `POST /api/payments/process` - Process payment
- `POST /api/payments/refund` - Process refund
- `POST /api/stripe/webhook` - Stripe webhook handler

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## Security Considerations

- Always use HTTPS in production
- Regularly update dependencies
- Monitor access logs
- Implement proper backup procedures
- Use strong passwords and enable 2FA where possible

## Support

For support and questions:
- Check the documentation
- Review the code comments
- Create an issue in the repository

## License

This project is licensed under the MIT License - see the LICENSE file for details.
\`\`\`

```htaccess file=".htaccess"
# SmartMart .htaccess Configuration

# Enable URL Rewriting
RewriteEngine On

# Security Headers
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"
Header always set Referrer-Policy "strict-origin-when-cross-origin"
Header always set Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://js.stripe.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; img-src 'self' data: https:; font-src 'self' https://fonts.gstatic.com; connect-src 'self' https://api.stripe.com;"

# Hide sensitive files
<Files ".env">
    Order allow,deny
    Deny from all
</Files>

<Files "*.sql">
    Order allow,deny
    Deny from all
</Files>

<Files "composer.json">
    Order allow,deny
    Deny from all
</Files>

<Files "composer.lock">
    Order allow,deny
    Deny from all
</Files>

# Prevent access to PHP files in uploads directory
<Directory "uploads">
    <Files "*.php">
        Order allow,deny
        Deny from all
    </Files>
</Directory>

# Enable compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/plain
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/xml
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE application/xml
    AddOutputFilterByType DEFLATE application/xhtml+xml
    AddOutputFilterByType DEFLATE application/rss+xml
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/x-javascript
</IfModule>

# Set cache headers
<IfModule mod_expires.c>
    ExpiresActive on
    ExpiresByType text/css "access plus 1 year"
    ExpiresByType application/javascript "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/gif "access plus 1 year"
    ExpiresByType image/svg+xml "access plus 1 year"
</IfModule>

# URL Rewriting Rules
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^api/(.*)$ api/index.php [QSA,L]

# Redirect to HTTPS (uncomment for production)
# RewriteCond %{HTTPS} off
# RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Remove trailing slashes
RewriteCond %{REQUEST_FILENAME} !-d
RewriteCond %{THE_REQUEST} /+[^\s?]*?/[\s?]
RewriteRule ^(.+)/$ /$1 [R=301,L]

# Custom error pages
ErrorDocument 404 /404.php
ErrorDocument 500 /500.php
