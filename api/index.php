<?php
/**
 * Prime Tiles API Router
 *
 * Main entry point for all API requests
 */

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Load configuration
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// Load utilities
require_once __DIR__ . '/utils/Response.php';
require_once __DIR__ . '/utils/JWT.php';

// Load models
require_once __DIR__ . '/models/Database.php';

// Handle CORS
handleCors();

// Get request method and URL
$method = $_SERVER['REQUEST_METHOD'];
$url = $_GET['url'] ?? '';
$url = trim($url, '/');
$segments = $url ? explode('/', $url) : [];

// Handle OPTIONS preflight
if ($method === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Route the request
try {
    routeRequest($method, $segments);
} catch (Exception $e) {
    error_log('API Error: ' . $e->getMessage());
    Response::serverError('An error occurred');
}

/**
 * Handle CORS headers
 */
function handleCors(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    // Allow all origins in development, restrict in production
    if (in_array($origin, CORS_ALLOWED_ORIGINS) || empty(CORS_ALLOWED_ORIGINS)) {
        header("Access-Control-Allow-Origin: {$origin}");
    } else {
        header("Access-Control-Allow-Origin: *");
    }

    header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Max-Age: 86400");
}

/**
 * Route the request to appropriate controller
 */
function routeRequest(string $method, array $segments): void
{
    // Get first segment (resource)
    $resource = $segments[0] ?? '';

    // Public routes (no auth required)
    $publicRoutes = [
        'GET' => [
            'banners' => 'BannerController@index',
            'products' => 'ProductController@index',
            'products/featured' => 'ProductController@featured',
            'products/{slug}' => 'ProductController@show',
            'categories' => 'CategoryController@index',
            'collections' => 'CollectionController@index',
            'collections/featured' => 'CollectionController@featured',
            'collections/{slug}' => 'CollectionController@show',
            'dealers' => 'DealerController@index',
            'dealers/search' => 'DealerController@search',
            'dealers/cities' => 'DealerController@byCity',
            'dealers/states' => 'DealerController@states',
            'downloads' => 'DownloadController@index',
            'downloads/categories' => 'DownloadController@byCategory',
            'downloads/{id}/file' => 'DownloadController@download',
            'settings' => 'SettingsController@index',
            'statistics' => 'SettingsController@statistics',
        ],
        'POST' => [
            'auth/login' => 'AuthController@login',
            'leads' => 'LeadController@store',
        ]
    ];

    // Admin routes (auth required)
    $adminRoutes = [
        'GET' => [
            'admin/banners' => 'BannerController@adminIndex',
            'admin/products' => 'ProductController@adminIndex',
            'admin/products/{id}' => 'ProductController@adminShow',
            'admin/categories' => 'CategoryController@adminIndex',
            'admin/collections' => 'CollectionController@adminIndex',
            'admin/dealers' => 'DealerController@adminIndex',
            'admin/downloads' => 'DownloadController@adminIndex',
            'admin/leads' => 'LeadController@index',
            'admin/leads/{id}' => 'LeadController@show',
            'admin/settings' => 'SettingsController@adminIndex',
            'admin/dashboard' => 'DashboardController@index',
        ],
        'POST' => [
            'admin/banners' => 'BannerController@store',
            'admin/products' => 'ProductController@store',
            'admin/categories' => 'CategoryController@store',
            'admin/collections' => 'CollectionController@store',
            'admin/dealers' => 'DealerController@store',
            'admin/downloads' => 'DownloadController@store',
            'admin/upload/image' => 'UploadController@uploadImage',
            'admin/upload/document' => 'UploadController@uploadDocument',
            'admin/dealers/import' => 'DealerController@bulkImport',
            'admin/collections/reorder' => 'CollectionController@reorder',
        ],
        'PUT' => [
            'admin/banners/{id}' => 'BannerController@update',
            'admin/products/{id}' => 'ProductController@update',
            'admin/categories/{id}' => 'CategoryController@update',
            'admin/collections/{id}' => 'CollectionController@update',
            'admin/dealers/{id}' => 'DealerController@update',
            'admin/downloads/{id}' => 'DownloadController@update',
            'admin/settings' => 'SettingsController@update',
            'admin/statistics' => 'SettingsController@updateStatistics',
        ],
        'PATCH' => [
            'admin/banners/{id}/order' => 'BannerController@updateOrder',
            'admin/leads/{id}' => 'LeadController@update',
        ],
        'DELETE' => [
            'admin/banners/{id}' => 'BannerController@destroy',
            'admin/products/{id}' => 'ProductController@destroy',
            'admin/categories/{id}' => 'CategoryController@destroy',
            'admin/collections/{id}' => 'CollectionController@destroy',
            'admin/dealers/{id}' => 'DealerController@destroy',
            'admin/downloads/{id}' => 'DownloadController@destroy',
            'admin/leads/{id}' => 'LeadController@destroy',
        ]
    ];

    // Build URL path for matching
    $urlPath = implode('/', $segments);

    // Check public routes first
    if (isset($publicRoutes[$method])) {
        $route = matchRoute($urlPath, $publicRoutes[$method]);
        if ($route) {
            executeRoute($route['handler'], $route['params']);
            return;
        }
    }

    // Check admin routes (require authentication)
    if (isset($adminRoutes[$method])) {
        $route = matchRoute($urlPath, $adminRoutes[$method]);
        if ($route) {
            // Verify authentication
            $user = JWT::authenticate();
            if (!$user) {
                Response::unauthorized('Please login to access this resource');
            }

            executeRoute($route['handler'], $route['params']);
            return;
        }
    }

    // Auth check route
    if ($method === 'GET' && $urlPath === 'auth/me') {
        $user = JWT::authenticate();
        if (!$user) {
            Response::unauthorized('Invalid or expired token');
        }
        Response::success($user, 'Authenticated');
    }

    // Auth logout route
    if ($method === 'POST' && $urlPath === 'auth/logout') {
        Response::success(null, 'Logged out successfully');
    }

    // No route found
    Response::notFound('Endpoint not found');
}

/**
 * Match URL against route patterns
 */
function matchRoute(string $url, array $routes): ?array
{
    foreach ($routes as $pattern => $handler) {
        // Convert {param} to regex
        $regex = preg_replace('/\{([^}]+)\}/', '([^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (preg_match($regex, $url, $matches)) {
            array_shift($matches); // Remove full match

            // Extract param names
            preg_match_all('/\{([^}]+)\}/', $pattern, $paramNames);
            $params = [];

            if (!empty($paramNames[1])) {
                $params = array_combine($paramNames[1], $matches);
            }

            return [
                'handler' => $handler,
                'params' => $params
            ];
        }
    }

    return null;
}

/**
 * Execute controller action
 */
function executeRoute(string $handler, array $params): void
{
    [$controllerName, $action] = explode('@', $handler);

    $controllerFile = __DIR__ . '/controllers/' . $controllerName . '.php';

    if (!file_exists($controllerFile)) {
        Response::serverError("Controller not found: {$controllerName}");
    }

    require_once $controllerFile;

    if (!class_exists($controllerName)) {
        Response::serverError("Controller class not found: {$controllerName}");
    }

    $controller = new $controllerName();

    if (!method_exists($controller, $action)) {
        Response::serverError("Action not found: {$action}");
    }

    // Get request body for POST/PUT/PATCH
    $body = [];
    $method = $_SERVER['REQUEST_METHOD'];
    if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (strpos($contentType, 'application/json') !== false) {
            $body = json_decode(file_get_contents('php://input'), true) ?? [];
        } elseif (strpos($contentType, 'multipart/form-data') !== false) {
            $body = $_POST;
        } else {
            $body = $_POST;
        }
    }

    // Prepare arguments based on route params and body
    $args = [];

    // Get param values (id, slug, etc.)
    $paramValue = reset($params); // Get first param value

    // Determine call pattern based on method and params
    if (in_array($method, ['POST']) && empty($params)) {
        // POST without params (create) - pass body
        $args = [$body];
    } elseif (in_array($method, ['PUT', 'PATCH']) && !empty($params)) {
        // PUT/PATCH with params (update) - pass id/slug and body
        $args = [$paramValue, $body];
    } elseif ($method === 'DELETE' && !empty($params)) {
        // DELETE with params - pass id/slug
        $args = [$paramValue];
    } elseif ($method === 'GET' && !empty($params)) {
        // GET with params (show) - pass id/slug
        $args = [$paramValue];
    }
    // GET without params (index) - no args needed

    // Call controller action with prepared arguments
    call_user_func_array([$controller, $action], $args);
}
