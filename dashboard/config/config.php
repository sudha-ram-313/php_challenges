<?php
/**
 * Salt & Fuessel Dashboard — App Configuration
 */

define('APP_NAME', 'Salt & Fuessel Dashboard');
define('APP_VERSION', '1.0.0');
define('APP_ENV', getenv('APP_ENV') ?: 'development'); // 'production' in prod

// Session config
define('SESSION_LIFETIME', 3600 * 8); // 8 hours
define('SESSION_NAME', 'sf_dashboard_session');

// Roles
define('ROLE_ADMIN',   1);
define('ROLE_MANAGER', 2);
define('ROLE_STAFF',   3);

// Brand colors (for use in dynamic rendering if needed)
define('BRAND_RED',        '#E82C1E');
define('BRAND_NAVY',       '#1B2B4A');
define('BRAND_NAVY_DEEP',  '#0D1D38');

// Zoho OAuth
define('ZOHO_CLIENT_ID',     getenv('ZOHO_CLIENT_ID')     ?: '');
define('ZOHO_CLIENT_SECRET', getenv('ZOHO_CLIENT_SECRET') ?: '');
define('ZOHO_REDIRECT_URI',  getenv('ZOHO_REDIRECT_URI')  ?: '');
define('ZOHO_ACCOUNTS_URL',  'https://accounts.zoho.com.au');
define('ZOHO_CRM_API_URL',   'https://www.zohoapis.com.au/crm/v3');
define('ZOHO_PROJECTS_API_URL', 'https://projectsapi.zoho.com.au/restapi');

// Google Ads API
define('GOOGLE_CLIENT_ID',     getenv('GOOGLE_CLIENT_ID')     ?: '');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI',  getenv('GOOGLE_REDIRECT_URI')  ?: '');
define('GOOGLE_DEVELOPER_TOKEN', getenv('GOOGLE_DEVELOPER_TOKEN') ?: '');

// Meta (Facebook) Ads API
define('META_APP_ID',     getenv('META_APP_ID')     ?: '');
define('META_APP_SECRET', getenv('META_APP_SECRET') ?: '');
define('META_API_VERSION', 'v19.0');

// Error reporting
if (APP_ENV === 'production') {
    error_reporting(0);
    ini_set('display_errors', '0');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

// Timezone
date_default_timezone_set('Australia/Melbourne');
