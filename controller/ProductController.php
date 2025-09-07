<?php
/**
 * SmartMart - Product Controller
 * Handles product management operations
 */

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/Supplier.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';

class ProductController {
    private $productModel;
    private $categoryModel;
    private $supplierModel;
    
    public function __construct() {
        $this->productModel = new Product();
        $this->categoryModel = new Category();
        $this->supplierModel = new Supplier();
    }
    
    /**
     * Display product list
     */
    public function index() {
        requireAuth();
        
        $page = $_GET['page'] ?? 1;
        $search = $_GET['search'] ?? '';
        $limit = RECORDS_PER_PAGE;
        $offset = ($page - 1) * $limit;
        
        $products = $this->productModel->getProductsWithDetails($limit, $offset, $search);
        $totalProducts = $this->productModel->count();
        $totalPages = ceil($totalProducts / $limit);
        
        include __DIR__ . '/../views/products/index.php';
    }
    
    /**
     * Show create product form
     */
    public function create() {
        requireRole(ROLE_MANAGER);
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->store();
        }
        
        $categories = $this->categoryModel->getActiveCategories();
        $suppliers = $this->supplierModel->getActiveSuppliers();
        
        include __DIR__ . '/../views/products/create.php';
    }
    
    /**
     * Store new product
     */
    public function store() {
        requireRole(ROLE_MANAGER);
        
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            setFlashMessage('Invalid security token', ALERT_ERROR);
            return $this->create();
        }
        
        try {
            $data = [
                'product_code' => $_POST['product_code'] ?? $this->productModel->generateProductCode(),
                'barcode' => $_POST['barcode'] ?? '',
                'product_name' => $_POST['product_name'] ?? '',
                'description' => $_POST['description'] ?? '',
                'category_id' => !empty($_POST['category_id']) ? $_POST['category_id'] : null,
                'supplier_id' => !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : null,
                'cost_price' => $_POST['cost_price'] ?? 0,
                'selling_price' => $_POST['selling_price'] ?? 0,
                'stock_quantity' => $_POST['stock_quantity'] ?? 0,
                'min_stock_level' => $_POST['min_stock_level'] ?? LOW_STOCK_THRESHOLD,
                'unit' => $_POST['unit'] ?? 'pcs'
            ];
            
            // Handle image upload
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = UPLOAD_PATH . 'products/';
                $fileName = uploadFile($_FILES['product_image'], $uploadDir, ALLOWED_IMAGE_TYPES);
                $data['product_image'] = $fileName;
            }
            
            $productId = $this->productModel->createProduct($data);
            
            setFlashMessage('Product created successfully', ALERT_SUCCESS);
            redirect('/products/view.php?id=' . $productId);
            
        } catch (Exception $e) {
            setFlashMessage('Error creating product: ' . $e->getMessage(), ALERT_ERROR);
            return $this->create();
        }
    }
    
    /**
     * Show product details
     */
    public function view() {
        requireAuth();
        
        $id = $_GET['id'] ?? 0;
        $products = $this->productModel->getProductsWithDetails(1, 0, '');
        $product = null;
        
        foreach ($products as $p) {
            if ($p['product_id'] == $id) {
                $product = $p;
                break;
            }
        }
        
        if (!$product) {
            setFlashMessage('Product not found', ALERT_ERROR);
            redirect('/products/');
        }
        
        include __DIR__ . '/../views/products/view.php';
    }
    
    /**
     * Show edit product form
     */
    public function edit() {
        requireRole(ROLE_MANAGER);
        
        $id = $_GET['id'] ?? 0;
        $product = $this->productModel->find($id);
        
        if (!$product) {
            setFlashMessage('Product not found', ALERT_ERROR);
            redirect('/products/');
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->update($id);
        }
        
        $categories = $this->categoryModel->getActiveCategories();
        $suppliers = $this->supplierModel->getActiveSuppliers();
        
        include __DIR__ . '/../views/products/edit.php';
    }
    
    /**
     * Update product
     */
    public function update($id) {
        requireRole(ROLE_MANAGER);
        
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            setFlashMessage('Invalid security token', ALERT_ERROR);
            return $this->edit();
        }
        
        try {
            $data = [
                'barcode' => $_POST['barcode'] ?? '',
                'product_name' => $_POST['product_name'] ?? '',
                'description' => $_POST['description'] ?? '',
                'category_id' => !empty($_POST['category_id']) ? $_POST['category_id'] : null,
                'supplier_id' => !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : null,
                'cost_price' => $_POST['cost_price'] ?? 0,
                'selling_price' => $_POST['selling_price'] ?? 0,
                'stock_quantity' => $_POST['stock_quantity'] ?? 0,
                'min_stock_level' => $_POST['min_stock_level'] ?? LOW_STOCK_THRESHOLD,
                'unit' => $_POST['unit'] ?? 'pcs',
                'status' => $_POST['status'] ?? PRODUCT_ACTIVE
            ];
            
            // Handle image upload
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = UPLOAD_PATH . 'products/';
                $fileName = uploadFile($_FILES['product_image'], $uploadDir, ALLOWED_IMAGE_TYPES);
                $data['product_image'] = $fileName;
                
                // Delete old image
                $oldProduct = $this->productModel->find($id);
                if ($oldProduct && $oldProduct['product_image']) {
                    deleteFile($uploadDir . $oldProduct['product_image']);
                }
            }
            
            $this->productModel->updateProduct($id, $data);
            
            setFlashMessage('Product updated successfully', ALERT_SUCCESS);
            redirect('/products/view.php?id=' . $id);
            
        } catch (Exception $e) {
            setFlashMessage('Error updating product: ' . $e->getMessage(), ALERT_ERROR);
            return $this->edit();
        }
    }
    
    /**
     * Delete product
     */
    public function delete() {
        requireRole(ROLE_MANAGER);
        
        $id = $_GET['id'] ?? 0;
        
        if (!verifyCSRFToken($_GET['token'] ?? '')) {
            setFlashMessage('Invalid security token', ALERT_ERROR);
            redirect('/products/');
        }
        
        try {
            $product = $this->productModel->find($id);
            if (!$product) {
                throw new Exception('Product not found');
            }
            
            // Delete product image
            if ($product['product_image']) {
                deleteFile(UPLOAD_PATH . 'products/' . $product['product_image']);
            }
            
            $this->productModel->delete($id);
            
            setFlashMessage('Product deleted successfully', ALERT_SUCCESS);
            
        } catch (Exception $e) {
            setFlashMessage('Error deleting product: ' . $e->getMessage(), ALERT_ERROR);
        }
        
        redirect('/products/');
    }
    
    /**
     * Search products (AJAX)
     */
    public function search() {
        requireAuth();
        
        $query = $_GET['q'] ?? '';
        
        if (strlen($query) < 2) {
            echo json_encode([]);
            return;
        }
        
        $products = $this->productModel->getProductsWithDetails(10, 0, $query);
        
        echo json_encode($products);
    }
}
?>
