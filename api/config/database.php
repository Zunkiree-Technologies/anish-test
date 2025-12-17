<?php
/**
 * Prime Tiles Database Configuration
 *
 * IMPORTANT: Update these values for your cPanel MySQL database
 *
 * In cPanel:
 * 1. Go to MySQL Databases
 * 2. Create a database (e.g., cpaneluser_primetiles)
 * 3. Create a user
 * 4. Add user to database with ALL PRIVILEGES
 * 5. Update the values below
 */

// Database Credentials - UPDATE THESE!
define('DB_HOST', 'localhost');
define('DB_NAME', 'cpaneluser_primetiles'); // Replace 'cpaneluser' with your cPanel username
define('DB_USER', 'cpaneluser_dbuser');     // Replace with your database user
define('DB_PASS', 'your_secure_password');   // Replace with your database password
define('DB_CHARSET', 'utf8mb4');

// PDO Options
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
]);
