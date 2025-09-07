<?php
/**
 * SmartMart - Authentication Controller
 * Handles login, logout, and session management
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../include/session.php';
require_once __DIR__ . '/../include/function.php';
class AuthController {
    private $userModel;
    private $employeeModel;
    
    public function __construct() {
        $this->userModel = new User();
        $this->employeeModel = new Employee();
    }
    
    /**
     * Handle login request
     */
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $userType = $_POST['user_type'] ?? 'employee';
            
            if (empty($username) || empty($password)) {
                setFlashMessage('Please enter both username and password', ALERT_ERROR);
                return $this->showLoginForm();
            }
            
            try {
                if ($userType === 'owner') {
                    $user = $this->userModel->authenticate($username, $password);
                    if ($user) {
                        $this->createSession($user, 'owner');
                        $this->logActivity($user['owner_id'], 'owner', 'User logged in');
                        redirect('/dashboard/');
                    }
                } else {
                    $employee = $this->employeeModel->authenticate($username, $password);
                    if ($employee) {
                        $this->createSession($employee, 'employee');
                        $this->logActivity($employee['employee_id'], 'employee', 'Employee logged in');
                        redirect('/dashboard/');
                    }
                }
                
                setFlashMessage('Invalid username or password', ALERT_ERROR);
                return $this->showLoginForm();
                
            } catch (Exception $e) {
                setFlashMessage('Login failed: ' . $e->getMessage(), ALERT_ERROR);
                return $this->showLoginForm();
            }
        }
        
        return $this->showLoginForm();
    }
    
    /**
     * Handle logout request
     */
    public function logout() {
        if (isLoggedIn()) {
            $userId = $_SESSION['user_id'];
            $userType = $_SESSION['user_type'];
            
            $this->logActivity($userId, $userType, ucfirst($userType) . ' logged out');
        }
        
        $this->destroySession();
        redirect('/auth/login.php');
    }
    
    /**
     * Show login form
     */
    private function showLoginForm() {
        include __DIR__ . '/../views/auth/login.php';
    }
    
    /**
     * Create user session
     */
    private function createSession($user, $type) {
        session_regenerate_id(true);
        
        if ($type === 'owner') {
            $_SESSION['user_id'] = $user['owner_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['user_type'] = 'owner';
            $_SESSION['role'] = ROLE_OWNER;
        } else {
            $_SESSION['user_id'] = $user['employee_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['employee_code'] = $user['employee_code'];
            $_SESSION['user_type'] = 'employee';
            $_SESSION['role'] = $user['role'];
        }
        
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf_token'] = generateCSRFToken();
    }
    
    /**
     * Destroy user session
     */
    private function destroySession() {
        session_start();
        session_unset();
        session_destroy();
        
        // Clear session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
    }
    
    /**
     * Log user activity
     */
    private function logActivity($userId, $userType, $action) {
        try {
            $sql = "INSERT INTO tblSystem_Logs (user_id, user_type, action, ip_address, user_agent) 
                    VALUES (:user_id, :user_type, :action, :ip_address, :user_agent)";
            
            $database = Database::getInstance();
            $db = $database->getConnection();
            $stmt = $db->prepare($sql);
            
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':user_type', $userType);
            $stmt->bindParam(':action', $action);
            $stmt->bindValue(':ip_address', $_SERVER['REMOTE_ADDR'] ?? '');
            $stmt->bindValue(':user_agent', $_SERVER['HTTP_USER_AGENT'] ?? '');
            
            $stmt->execute();
        } catch (Exception $e) {
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }
    
    /**
     * Check if user has permission
     */
    public function hasPermission($requiredRole) {
        if (!isLoggedIn()) {
            return false;
        }
        
        $userRole = $_SESSION['role'];
        
        // Owner has all permissions
        if ($userRole === ROLE_OWNER) {
            return true;
        }
        
        // Define role hierarchy
        $roleHierarchy = [
            ROLE_OWNER => 4,
            ROLE_MANAGER => 3,
            ROLE_CASHIER => 2,
            ROLE_EMPLOYEE => 1
        ];
        
        $userLevel = $roleHierarchy[$userRole] ?? 0;
        $requiredLevel = $roleHierarchy[$requiredRole] ?? 0;
        
        return $userLevel >= $requiredLevel;
    }
}
?>
