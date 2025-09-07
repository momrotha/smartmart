<?php
// API Router for SmartMart
require_once '../config/config.php';
require_once '../include/session.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Get the request URI and method
$request_uri = $_SERVER['REQUEST_URI'];
$request_method = $_SERVER['REQUEST_METHOD'];

// Remove query string and decode URI
$path = parse_url($request_uri, PHP_URL_PATH);
$path = str_replace('/api', '', $path);
$path = trim($path, '/');

// Split path into segments
$segments = explode('/', $path);
$resource = $segments[0] ?? '';
$id = $segments[1] ?? null;

try {
    switch ($resource) {
        case 'products':
            require_once '../controller/ProductController.php';
            $controller = new ProductController();
            handleProductAPI($controller, $request_method, $id);
            break;
            
        case 'orders':
            require_once '../controller/OrderController.php';
            $controller = new OrderController();
            handleOrderAPI($controller, $request_method, $id);
            break;
            
        case 'payments':
            require_once '../controller/PaymentController.php';
            $controller = new PaymentController();
            handlePaymentAPI($controller, $request_method, $segments);
            break;
            
        case 'auth':
            require_once '../controller/AuthController.php';
            $controller = new AuthController();
            handleAuthAPI($controller, $request_method, $segments);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error', 'message' => $e->getMessage()]);
}

function handleProductAPI($controller, $method, $id) {
    switch ($method) {
        case 'GET':
            if ($id) {
                $result = $controller->getProduct($id);
            } else {
                $result = $controller->getAllProducts();
            }
            echo json_encode($result);
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $controller->createProduct($data);
            echo json_encode($result);
            break;
            
        case 'PUT':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Product ID required']);
                return;
            }
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $controller->updateProduct($id, $data);
            echo json_encode($result);
            break;
            
        case 'DELETE':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Product ID required']);
                return;
            }
            $result = $controller->deleteProduct($id);
            echo json_encode($result);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
}

function handleOrderAPI($controller, $method, $id) {
    switch ($method) {
        case 'GET':
            if ($id) {
                $result = $controller->getOrder($id);
            } else {
                $result = $controller->getAllOrders();
            }
            echo json_encode($result);
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $controller->createOrder($data);
            echo json_encode($result);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
}

function handlePaymentAPI($controller, $method, $segments) {
    $action = $segments[1] ?? '';
    
    switch ($method) {
        case 'POST':
            switch ($action) {
                case 'process':
                    $data = json_decode(file_get_contents('php://input'), true);
                    $result = $controller->processPayment($data);
                    echo json_encode($result);
                    break;
                    
                case 'refund':
                    $data = json_decode(file_get_contents('php://input'), true);
                    $result = $controller->processRefund($data);
                    echo json_encode($result);
                    break;
                    
                default:
                    http_response_code(404);
                    echo json_encode(['error' => 'Payment action not found']);
                    break;
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
}

function handleAuthAPI($controller, $method, $segments) {
    $action = $segments[1] ?? '';
    
    switch ($method) {
        case 'POST':
            switch ($action) {
                case 'login':
                    $data = json_decode(file_get_contents('php://input'), true);
                    $result = $controller->apiLogin($data);
                    echo json_encode($result);
                    break;
                    
                case 'logout':
                    $result = $controller->apiLogout();
                    echo json_encode($result);
                    break;
                    
                default:
                    http_response_code(404);
                    echo json_encode(['error' => 'Auth action not found']);
                    break;
            }
            break;
            
        case 'GET':
            if ($action === 'user') {
                $result = $controller->getCurrentUser();
                echo json_encode($result);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Auth endpoint not found']);
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
}
?>
