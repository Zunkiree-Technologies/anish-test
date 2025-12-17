Prime Tiles - Premium Website Implementation Plan

 Overview

 Redesign Prime Tiles into a premium, corporate-grade tile manufacturing website inspired by Kajaria Ceramics. Desktop-first, clean, modern, and industry-trusted aesthetic.
 Includes a full admin dashboard for content management.

 Tech Stack:
 - Frontend: Plain HTML, CSS, JavaScript (no frameworks)
 - Backend: PHP 8.x + MySQL (cPanel compatible)
 - Admin Panel: HTML/CSS/JS with REST API integration
 - Deployment: cPanel shared hosting

 ---
 Folder Structure

 Frontend (Public Website)

 primetiles/
 ├── index.html                    # Homepage
 ├── about.html                    # About Us
 ├── products.html                 # Product catalog
 ├── product-detail.html           # Product template
 ├── collections.html              # Collections showcase
 ├── where-to-buy.html             # Dealer locator
 ├── contact.html                  # Contact page
 ├── downloads.html                # Catalogues & specs
 ├── 404.html                      # Error page
 │
 ├── assets/
 │   ├── css/
 │   │   ├── main.css              # Combined stylesheet
 │   │   ├── base/
 │   │   │   ├── _variables.css    # Design tokens
 │   │   │   ├── _reset.css        # CSS reset
 │   │   │   ├── _typography.css   # Type system
 │   │   │   └── _utilities.css    # Utility classes
 │   │   ├── components/
 │   │   │   ├── _buttons.css
 │   │   │   ├── _cards.css
 │   │   │   ├── _forms.css
 │   │   │   ├── _navigation.css
 │   │   │   ├── _mega-menu.css
 │   │   │   ├── _modal.css
 │   │   │   └── _slider.css
 │   │   ├── sections/
 │   │   │   ├── _hero.css
 │   │   │   ├── _categories.css
 │   │   │   ├── _stats.css
 │   │   │   ├── _product-grid.css
 │   │   │   └── _footer.css
 │   │   └── layout/
 │   │       ├── _header.css
 │   │       ├── _footer.css
 │   │       └── _grid.css
 │   │
 │   ├── js/
 │   │   ├── main.js               # Entry point
 │   │   └── modules/
 │   │       ├── navigation.js     # Mega-menu & mobile nav
 │   │       ├── slider.js         # Hero carousel
 │   │       ├── product-filter.js # Catalog filtering
 │   │       ├── form-validation.js
 │   │       ├── lazy-load.js
 │   │       └── animations.js     # Scroll animations
 │   │
 │   ├── images/
 │   │   ├── logo/
 │   │   ├── hero/
 │   │   ├── categories/
 │   │   ├── collections/
 │   │   ├── products/
 │   │   └── icons/
 │   │
 │   └── fonts/
 │       ├── playfair-display/     # Serif headings
 │       └── inter/                # Sans-serif body
 │
 ├── robots.txt
 └── sitemap.xml

 Admin Dashboard (Frontend)

 primetiles/admin/
 ├── index.html                    # Dashboard overview
 ├── login.html                    # Admin login
 ├── banners.html                  # Banner management
 ├── products.html                 # Product CRUD
 ├── product-form.html             # Add/Edit product
 ├── collections.html              # Collection management
 ├── dealers.html                  # Dealer management
 ├── downloads.html                # Catalogue uploads
 ├── leads.html                    # Lead/inquiry management
 ├── settings.html                 # Site settings
 │
 ├── assets/
 │   ├── css/
 │   │   └── admin.css             # Admin-specific styles
 │   └── js/
 │       ├── admin.js              # Admin main script
 │       ├── api.js                # API client wrapper
 │       ├── auth.js               # Authentication handling
 │       └── modules/
 │           ├── datatable.js      # Data table component
 │           ├── form-handler.js   # Form submission
 │           ├── image-upload.js   # Image upload with preview
 │           └── notifications.js  # Toast notifications

 Backend (PHP API)

 primetiles/api/
 ├── index.php                     # API router entry point
 ├── .htaccess                     # URL rewriting
 ├── config/
 │   ├── database.php              # MySQL connection
 │   ├── config.php                # App configuration
 │   └── cors.php                  # CORS headers
 │
 ├── controllers/
 │   ├── AuthController.php        # Login/logout
 │   ├── BannerController.php
 │   ├── ProductController.php
 │   ├── CategoryController.php
 │   ├── CollectionController.php
 │   ├── DealerController.php
 │   ├── DownloadController.php
 │   ├── LeadController.php
 │   ├── SettingsController.php
 │   └── UploadController.php
 │
 ├── models/
 │   ├── Database.php              # PDO wrapper
 │   ├── Banner.php
 │   ├── Product.php
 │   ├── Category.php
 │   ├── Collection.php
 │   ├── Dealer.php
 │   ├── Download.php
 │   ├── Lead.php
 │   ├── AdminUser.php
 │   └── Settings.php
 │
 ├── middleware/
 │   ├── AuthMiddleware.php        # JWT verification
 │   └── CorsMiddleware.php
 │
 ├── utils/
 │   ├── JWT.php                   # JWT token handler
 │   ├── Response.php              # JSON response helper
 │   ├── Validator.php             # Input validation
 │   └── FileUpload.php            # File upload handler
 │
 └── sql/
     └── schema.sql                # Database schema

 ---
 Database Schema (MySQL)

 -- Admin User (Single admin)
 CREATE TABLE admin_users (
     id INT AUTO_INCREMENT PRIMARY KEY,
     username VARCHAR(50) UNIQUE NOT NULL,
     password_hash VARCHAR(255) NOT NULL,
     email VARCHAR(100),
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     last_login TIMESTAMP NULL
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 -- Banners (Hero Slides)
 CREATE TABLE banners (
     id INT AUTO_INCREMENT PRIMARY KEY,
     title VARCHAR(200),
     subtitle VARCHAR(500),
     cta_text VARCHAR(100),
     cta_link VARCHAR(255),
     image_url VARCHAR(500) NOT NULL,
     image_mobile_url VARCHAR(500),
     display_order INT DEFAULT 0,
     is_active TINYINT(1) DEFAULT 1,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 -- Product Categories
 CREATE TABLE categories (
     id INT AUTO_INCREMENT PRIMARY KEY,
     name VARCHAR(100) NOT NULL,
     slug VARCHAR(100) UNIQUE NOT NULL,
     description TEXT,
     image_url VARCHAR(500),
     display_order INT DEFAULT 0,
     is_active TINYINT(1) DEFAULT 1
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 -- Collections
 CREATE TABLE collections (
     id INT AUTO_INCREMENT PRIMARY KEY,
     name VARCHAR(100) NOT NULL,
     slug VARCHAR(100) UNIQUE NOT NULL,
     description TEXT,
     image_url VARCHAR(500),
     hero_image_url VARCHAR(500),
     display_order INT DEFAULT 0,
     is_featured TINYINT(1) DEFAULT 0,
     is_active TINYINT(1) DEFAULT 1,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 -- Products
 CREATE TABLE products (
     id INT AUTO_INCREMENT PRIMARY KEY,
     name VARCHAR(200) NOT NULL,
     slug VARCHAR(200) UNIQUE NOT NULL,
     sku VARCHAR(50),
     description TEXT,
     short_description VARCHAR(500),
     category_id INT,
     collection_id INT,
     size VARCHAR(50),              -- e.g., "600x600mm"
     thickness VARCHAR(20),         -- e.g., "10mm"
     finish VARCHAR(50),            -- e.g., "Glossy", "Matte", "Rustic"
     material VARCHAR(50),          -- e.g., "Ceramic", "Porcelain", "Vitrified"
     color VARCHAR(50),
     usage_type VARCHAR(100),       -- e.g., "Wall", "Floor", "Both"
     applications JSON,             -- e.g., ["Bathroom", "Kitchen", "Living Room"]
     is_featured TINYINT(1) DEFAULT 0,
     is_active TINYINT(1) DEFAULT 1,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
     FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
     FOREIGN KEY (collection_id) REFERENCES collections(id) ON DELETE SET NULL
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 -- Product Images
 CREATE TABLE product_images (
     id INT AUTO_INCREMENT PRIMARY KEY,
     product_id INT NOT NULL,
     image_url VARCHAR(500) NOT NULL,
     thumbnail_url VARCHAR(500),
     is_primary TINYINT(1) DEFAULT 0,
     display_order INT DEFAULT 0,
     FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 -- Dealers
 CREATE TABLE dealers (
     id INT AUTO_INCREMENT PRIMARY KEY,
     name VARCHAR(200) NOT NULL,
     dealer_type VARCHAR(50),       -- "Authorized Dealer", "Showroom", "Distributor"
     address TEXT NOT NULL,
     city VARCHAR(100) NOT NULL,
     state VARCHAR(100),
     pincode VARCHAR(20),
     phone VARCHAR(50),
     email VARCHAR(100),
     latitude DECIMAL(10, 8),
     longitude DECIMAL(11, 8),
     is_active TINYINT(1) DEFAULT 1,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 -- Downloads (Catalogues, Brochures)
 CREATE TABLE downloads (
     id INT AUTO_INCREMENT PRIMARY KEY,
     title VARCHAR(200) NOT NULL,
     description TEXT,
     file_type VARCHAR(20),         -- "PDF", "ZIP"
     file_url VARCHAR(500) NOT NULL,
     file_size VARCHAR(20),
     thumbnail_url VARCHAR(500),
     category VARCHAR(50),          -- "Catalogue", "Technical", "Brochure"
     download_count INT DEFAULT 0,
     is_active TINYINT(1) DEFAULT 1,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 -- Leads (Contact form submissions)
 CREATE TABLE leads (
     id INT AUTO_INCREMENT PRIMARY KEY,
     name VARCHAR(100) NOT NULL,
     email VARCHAR(100) NOT NULL,
     phone VARCHAR(50),
     subject VARCHAR(200),
     message TEXT,
     inquiry_type VARCHAR(50),      -- "Sales", "Support", "Partnership", "General"
     source_page VARCHAR(100),
     is_read TINYINT(1) DEFAULT 0,
     is_resolved TINYINT(1) DEFAULT 0,
     notes TEXT,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 -- Site Settings (Key-value store)
 CREATE TABLE site_settings (
     id INT AUTO_INCREMENT PRIMARY KEY,
     setting_key VARCHAR(100) UNIQUE NOT NULL,
     setting_value TEXT,
     setting_type VARCHAR(20) DEFAULT 'text',
     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 -- Statistics (for homepage counters)
 CREATE TABLE statistics (
     id INT AUTO_INCREMENT PRIMARY KEY,
     stat_key VARCHAR(50) UNIQUE NOT NULL,
     stat_value VARCHAR(50) NOT NULL,
     stat_label VARCHAR(100) NOT NULL,
     display_order INT DEFAULT 0
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 -- Create indexes for better performance
 CREATE INDEX idx_products_category ON products(category_id);
 CREATE INDEX idx_products_collection ON products(collection_id);
 CREATE INDEX idx_products_active ON products(is_active);
 CREATE INDEX idx_dealers_city ON dealers(city);
 CREATE INDEX idx_dealers_pincode ON dealers(pincode);
 CREATE INDEX idx_leads_created ON leads(created_at);

 ---
 REST API Endpoints

 Authentication

 | Method | Endpoint         | Description              |
 |--------|------------------|--------------------------|
 | POST   | /api/auth/login  | Admin login, returns JWT |
 | POST   | /api/auth/logout | Invalidate token         |
 | GET    | /api/auth/me     | Get current admin info   |

 Banners

 | Method | Endpoint                      | Description               |
 |--------|-------------------------------|---------------------------|
 | GET    | /api/banners                  | List all banners (public) |
 | GET    | /api/admin/banners            | List all banners (admin)  |
 | POST   | /api/admin/banners            | Create banner             |
 | PUT    | /api/admin/banners/{id}       | Update banner             |
 | DELETE | /api/admin/banners/{id}       | Delete banner             |
 | PATCH  | /api/admin/banners/{id}/order | Reorder banner            |

 Products

 | Method | Endpoint                 | Description                  |
 |--------|--------------------------|------------------------------|
 | GET    | /api/products            | List products (with filters) |
 | GET    | /api/products/{slug}     | Get single product           |
 | GET    | /api/products/featured   | Featured products            |
 | GET    | /api/admin/products      | Admin product list           |
 | POST   | /api/admin/products      | Create product               |
 | PUT    | /api/admin/products/{id} | Update product               |
 | DELETE | /api/admin/products/{id} | Delete product               |

 Categories

 | Method | Endpoint                   | Description     |
 |--------|----------------------------|-----------------|
 | GET    | /api/categories            | List categories |
 | POST   | /api/admin/categories      | Create category |
 | PUT    | /api/admin/categories/{id} | Update category |
 | DELETE | /api/admin/categories/{id} | Delete category |

 Collections

 | Method | Endpoint                    | Description                  |
 |--------|-----------------------------|------------------------------|
 | GET    | /api/collections            | List collections             |
 | GET    | /api/collections/{slug}     | Get collection with products |
 | POST   | /api/admin/collections      | Create collection            |
 | PUT    | /api/admin/collections/{id} | Update collection            |
 | DELETE | /api/admin/collections/{id} | Delete collection            |

 Dealers

 | Method | Endpoint                | Description                         |
 |--------|-------------------------|-------------------------------------|
 | GET    | /api/dealers            | List dealers (with location filter) |
 | GET    | /api/dealers/search     | Search by pincode/city              |
 | POST   | /api/admin/dealers      | Create dealer                       |
 | PUT    | /api/admin/dealers/{id} | Update dealer                       |
 | DELETE | /api/admin/dealers/{id} | Delete dealer                       |

 Downloads

 | Method | Endpoint                  | Description         |
 |--------|---------------------------|---------------------|
 | GET    | /api/downloads            | List downloads      |
 | GET    | /api/downloads/{id}/file  | Download file       |
 | POST   | /api/admin/downloads      | Upload new download |
 | PUT    | /api/admin/downloads/{id} | Update download     |
 | DELETE | /api/admin/downloads/{id} | Delete download     |

 Leads

 | Method | Endpoint              | Description         |
 |--------|-----------------------|---------------------|
 | POST   | /api/leads            | Submit contact form |
 | GET    | /api/admin/leads      | List all leads      |
 | GET    | /api/admin/leads/{id} | Get lead details    |
 | PATCH  | /api/admin/leads/{id} | Update lead status  |
 | DELETE | /api/admin/leads/{id} | Delete lead         |

 Settings & Stats

 | Method | Endpoint              | Description         |
 |--------|-----------------------|---------------------|
 | GET    | /api/settings         | Get public settings |
 | GET    | /api/statistics       | Get homepage stats  |
 | GET    | /api/admin/settings   | Get all settings    |
 | PUT    | /api/admin/settings   | Update settings     |
 | PUT    | /api/admin/statistics | Update statistics   |

 File Upload

 | Method | Endpoint                   | Description                |
 |--------|----------------------------|----------------------------|
 | POST   | /api/admin/upload/image    | Upload image (returns URL) |
 | POST   | /api/admin/upload/document | Upload PDF/document        |

 ---
 Admin Dashboard Pages

 1. Login Page (admin/login.html)

 - Clean, centered login form
 - Username/password fields
 - Remember me checkbox
 - JWT stored in localStorage

 2. Dashboard Home (admin/index.html)

 - Stats cards: Total Products, Active Dealers, New Leads, Downloads
 - Recent leads table (last 5)
 - Quick actions: Add Product, Add Banner, View Leads

 3. Banner Management (admin/banners.html)

 - Drag-and-drop reordering
 - Table: Image preview, Title, Status, Actions
 - Add/Edit modal with image upload
 - Toggle active/inactive

 4. Product Management (admin/products.html)

 - Filterable data table
 - Columns: Image, Name, Category, Collection, Status
 - Bulk actions: Delete, Activate, Deactivate
 - Link to add/edit form

 5. Product Form (admin/product-form.html)

 - Multi-step or tabbed form:
   - Basic Info (name, SKU, descriptions)
   - Category & Collection selection
   - Specifications (size, finish, material, etc.)
   - Images (drag-drop upload, reorder, set primary)
 - Preview before save

 6. Collections Management (admin/collections.html)

 - Grid view of collections
 - Add/Edit modal
 - Assign products to collection

 7. Dealers Management (admin/dealers.html)

 - Data table with search
 - Map view option
 - Add/Edit form with address autocomplete
 - Bulk import via CSV

 8. Downloads Management (admin/downloads.html)

 - Upload PDF/ZIP with thumbnail
 - Categorize: Catalogue, Technical Spec, Brochure
 - Track download counts

 9. Leads Management (admin/leads.html)

 - Data table with filters (status, date, type)
 - Mark as read/resolved
 - Export to CSV
 - Email reply integration (optional)

 10. Settings (admin/settings.html)

 - Site name, tagline
 - Contact information
 - Social media links
 - Homepage statistics values
 - SEO defaults

 ---
 Design System

 Color Palette

 - Primary: Navy blue (#1e4d8c) - corporate trust
 - Secondary: Gold (#c9995c) - premium accent
 - Neutrals: Warm grays (#1a1a1a to #f7f7f7)
 - Background: White with subtle warm tints

 Typography

 - Headings: Playfair Display (serif) - elegant, premium
 - Body: Inter (sans-serif) - clean, readable
 - Scale: 12px / 14px / 16px / 18px / 24px / 30px / 36px / 48px / 60px

 Spacing

 - Section padding: 80-120px vertical
 - Container max-width: 1440px
 - Grid gutter: 24px

 ---
 Page Breakdown

 1. Homepage (index.html)

 [Header] - Sticky with mega-menu
   ├── Top bar (contact info, social)
   └── Main nav (logo, Products, Collections, About, Contact, CTA)

 [Hero Section] - 85vh min-height carousel
   ├── Full-bleed room images (bathroom, kitchen, living, outdoor)
   ├── Headline + tagline overlay
   └── CTA button + navigation dots

 [Categories Grid] - "Explore By Space"
   └── 6-card grid (Bathroom, Kitchen, Living, Bedroom, Outdoor, Commercial)

 [Featured Collections] - 3 collection cards with alternating layout

 [Statistics Section] - Navy background
   └── 4 animated counters (Capacity, Designs, Showrooms, Years)

 [About Preview] - 60/40 split with factory image

 [Contact CTA] - Split layout with pattern background

 [Footer] - 5-column mega footer

 2. About Page (about.html)

 - Company story with timeline
 - Mission/Vision/Values cards
 - Manufacturing excellence section
 - Leadership team grid
 - Certifications & awards

 3. Products Page (products.html)

 - Sticky filter bar (Application, Finish, Size, Color)
 - Product grid (4-col desktop, 2-col mobile)
 - Quick view modal
 - Load more pagination

 4. Product Detail (product-detail.html)

 - Image gallery with zoom
 - Specifications panel
 - Tabbed content (Description, Specs, Applications, Care)
 - Related products carousel

 5. Collections Page (collections.html)

 - Featured collection hero
 - Masonry-style collection grid
 - Collection detail template

 6. Where to Buy (where-to-buy.html)

 - Search by location/pincode
 - Map + list split view
 - Dealer cards with directions

 7. Contact Page (contact.html)

 - Contact type cards (Sales, Support, Partnership)
 - Contact form + info split
 - Office locations grid
 - FAQ accordion

 8. Downloads Page (downloads.html)

 - Category tabs (Catalogues, Specs, Guides)
 - Download cards with preview
 - Request printed catalogue form

 ---
 JavaScript Modules

 1. navigation.js - Mega-menu hover/click, mobile hamburger, sticky header
 2. slider.js - Hero carousel with autoplay, touch support
 3. product-filter.js - Filter state, URL sync, AJAX-style updates
 4. form-validation.js - Real-time validation, error display
 5. lazy-load.js - Intersection Observer image loading
 6. animations.js - Scroll-triggered fade-in, counter animation

 ---
 Responsive Breakpoints (Desktop-First)

 | Breakpoint | Target                                |
 |------------|---------------------------------------|
 | Base       | 1440px+ (Wide desktop)                |
 | 1279px     | Large desktop                         |
 | 1023px     | Desktop/Tablet landscape              |
 | 991px      | Tablet portrait - mobile nav triggers |
 | 767px      | Mobile landscape                      |
 | 575px      | Mobile portrait                       |

 ---
 Implementation Phases

 Phase 1: Project Setup & Foundation

 - Create complete folder structure (frontend + admin + api)
 - Set up MySQL database via cPanel phpMyAdmin
 - Run database schema SQL
 - Set up CSS variables and design tokens
 - Build typography system and utility classes

 Phase 2: Backend Core (PHP API)

 - Create database connection class (PDO)
 - Build model classes for all entities
 - Implement JWT authentication (login/verify)
 - Create public API controllers (banners, products, etc.)
 - Create admin API controllers with auth middleware
 - Implement file upload handler
 - Configure .htaccess for URL routing and CORS

 Phase 3: Frontend Layout Components

 - Build header with mega-menu navigation
 - Create footer component
 - Develop hero slider component
 - Build card components (category, product, collection)
 - Create button and form components

 Phase 4: Homepage & Public Pages

 - Build Homepage with API integration
 - Create About page
 - Build Contact page with lead submission
 - Develop Downloads page
 - Build Collections page

 Phase 5: Product System

 - Create Products listing with filters
 - Build Product Detail template
 - Integrate with backend API
 - Implement dealer locator with map

 Phase 6: Admin Dashboard

 - Build admin login and authentication
 - Create dashboard home with stats
 - Build Banner management (CRUD + reorder)
 - Build Product management (list + form)
 - Build Collection management
 - Build Dealer management
 - Build Downloads management
 - Build Leads management
 - Create Settings page

 Phase 7: Integration & Polish

 - Connect all frontend pages to API
 - Implement lazy loading and animations
 - Cross-browser testing
 - Mobile responsiveness testing
 - Performance optimization

 Phase 8: Deployment (cPanel)

 - Upload files via cPanel File Manager or FTP
 - Import database via phpMyAdmin
 - Configure database credentials in config.php
 - Set up SSL via cPanel (Let's Encrypt)
 - Test all functionality
 - Set up cron jobs for any scheduled tasks

 ---
 Critical Files to Create First

 Backend (PHP API)

 1. api/config/database.php - MySQL PDO connection
 2. api/config/config.php - App settings and JWT secret
 3. api/utils/JWT.php - JWT token handling
 4. api/models/Database.php - Database wrapper class
 5. api/index.php - API router
 6. api/.htaccess - URL rewriting rules
 7. api/sql/schema.sql - Database schema

 Frontend (Public)

 1. assets/css/base/_variables.css - Design tokens
 2. assets/css/components/_navigation.css - Mega-menu
 3. assets/js/modules/navigation.js - Nav functionality
 4. index.html - Homepage template
 5. assets/js/api.js - API client wrapper

 Admin Dashboard

 1. admin/assets/js/api.js - Admin API client
 2. admin/assets/js/auth.js - JWT auth handling
 3. admin/login.html - Admin login
 4. admin/index.html - Dashboard home
 5. admin/assets/css/admin.css - Admin styles

 ---
 SEO Requirements

 - Semantic HTML5 structure
 - Unique title/meta per page
 - Open Graph tags for social
 - JSON-LD schema (Organization, Product, LocalBusiness)
 - XML sitemap
 - robots.txt
 - Canonical URLs

 ---
 Performance Targets

 - First Contentful Paint: < 1.8s
 - Largest Contentful Paint: < 2.5s
 - Cumulative Layout Shift: < 0.1
 - WebP images with JPG fallback
 - Gzip compression
 - 1-year cache for static assets

 ---
 Deployment Architecture (cPanel)

 ┌─────────────────────────────────────────────────────────────┐
 │                   cPanel Shared Hosting                      │
 ├─────────────────────────────────────────────────────────────┤
 │                                                              │
 │   public_html/                                               │
 │   ├── index.html          (Homepage)                        │
 │   ├── about.html          (Static pages)                    │
 │   ├── products.html                                         │
 │   ├── ...                                                   │
 │   │                                                          │
 │   ├── admin/              (Admin Dashboard)                 │
 │   │   ├── index.html                                        │
 │   │   ├── login.html                                        │
 │   │   └── ...                                               │
 │   │                                                          │
 │   ├── api/                (PHP REST API)                    │
 │   │   ├── index.php       (Router)                          │
 │   │   ├── .htaccess       (URL rewriting)                   │
 │   │   ├── config/                                           │
 │   │   ├── controllers/                                      │
 │   │   ├── models/                                           │
 │   │   └── utils/                                            │
 │   │                                                          │
 │   ├── uploads/            (User uploaded files)             │
 │   │   ├── banners/                                          │
 │   │   ├── products/                                         │
 │   │   └── downloads/                                        │
 │   │                                                          │
 │   └── assets/             (CSS, JS, Images)                 │
 │                                                              │
 │   MySQL Database (via phpMyAdmin)                           │
 │   └── primetiles_db                                         │
 │                                                              │
 └─────────────────────────────────────────────────────────────┘

 API .htaccess Configuration

 RewriteEngine On
 RewriteCond %{REQUEST_FILENAME} !-f
 RewriteCond %{REQUEST_FILENAME} !-d
 RewriteRule ^(.*)$ index.php?url=$1 [QSA,L]

 # CORS Headers
 Header set Access-Control-Allow-Origin "*"
 Header set Access-Control-Allow-Methods "GET, POST, PUT, DELETE, OPTIONS"
 Header set Access-Control-Allow-Headers "Content-Type, Authorization"

 PHP Database Config

 // api/config/database.php
 <?php
 define('DB_HOST', 'localhost');
 define('DB_NAME', 'your_cpanel_user_primetiles');
 define('DB_USER', 'your_cpanel_user_dbuser');
 define('DB_PASS', 'your_secure_password');
 define('JWT_SECRET', 'your-long-random-secret-key');
 define('UPLOAD_PATH', '../uploads/');

 cPanel Deployment Steps

 1. Create MySQL database via cPanel → MySQL Databases
 2. Create database user and assign privileges
 3. Import schema.sql via phpMyAdmin
 4. Upload files via File Manager or FTP
 5. Update database credentials in config
 6. Enable SSL via cPanel → SSL/TLS Status
 7. Test API endpoints and admin login