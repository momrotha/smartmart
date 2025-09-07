-- SmartMart Database Schema
-- Created for SmartMart Retail Management System

CREATE DATABASE IF NOT EXISTS smartmarts_db;
USE smartmarts_db;

-- Owner/Administrator Table
CREATE TABLE tblOwner (
    owner_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    profile_image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Employee Table
CREATE TABLE tblEmployee (
    employee_id INT PRIMARY KEY AUTO_INCREMENT,
    employee_code VARCHAR(20) UNIQUE NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('manager', 'cashier', 'employee') DEFAULT 'employee',
    salary DECIMAL(10,2),
    hire_date DATE,
    profile_image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES tblOwner(owner_id)
);

-- Customer Table
CREATE TABLE tblCustomer (
    customer_id INT PRIMARY KEY AUTO_INCREMENT,
    customer_code VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    loyalty_points INT DEFAULT 0,
    total_purchases DECIMAL(12,2) DEFAULT 0.00,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Product Categories Table
CREATE TABLE tblCategory (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Suppliers Table
CREATE TABLE tblSupplier (
    supplier_id INT PRIMARY KEY AUTO_INCREMENT,
    supplier_name VARCHAR(100) NOT NULL,
    contact_person VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Product Table
CREATE TABLE tblProduct (
    product_id INT PRIMARY KEY AUTO_INCREMENT,
    product_code VARCHAR(50) UNIQUE NOT NULL,
    barcode VARCHAR(100) UNIQUE,
    product_name VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT,
    supplier_id INT,
    cost_price DECIMAL(10,2) NOT NULL,
    selling_price DECIMAL(10,2) NOT NULL,
    stock_quantity INT DEFAULT 0,
    min_stock_level INT DEFAULT 10,
    unit VARCHAR(20) DEFAULT 'pcs',
    product_image VARCHAR(255),
    status ENUM('active', 'inactive', 'out_of_stock') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES tblCategory(category_id),
    FOREIGN KEY (supplier_id) REFERENCES tblSupplier(supplier_id)
);

-- Order Table
CREATE TABLE tblOrder (
    order_id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    customer_id INT,
    employee_id INT,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    subtotal DECIMAL(12,2) NOT NULL,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL,
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    order_status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES tblCustomer(customer_id),
    FOREIGN KEY (employee_id) REFERENCES tblEmployee(employee_id)
);

-- Order Details Table
CREATE TABLE tblOrder_Detail (
    detail_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES tblOrder(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES tblProduct(product_id)
);

-- Payment Table
CREATE TABLE tblPayment (
    payment_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    payment_method ENUM('cash', 'card', 'digital', 'bank_transfer') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    transaction_id VARCHAR(100),
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'completed',
    notes TEXT,
    processed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES tblOrder(order_id),
    FOREIGN KEY (processed_by) REFERENCES tblEmployee(employee_id)
);

-- Purchase Order Table
CREATE TABLE tblPurchase (
    purchase_id INT PRIMARY KEY AUTO_INCREMENT,
    purchase_number VARCHAR(50) UNIQUE NOT NULL,
    supplier_id INT NOT NULL,
    order_date DATE NOT NULL,
    expected_date DATE,
    total_amount DECIMAL(12,2) NOT NULL,
    status ENUM('pending', 'ordered', 'received', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES tblSupplier(supplier_id),
    FOREIGN KEY (created_by) REFERENCES tblEmployee(employee_id)
);

-- Purchase Order Details Table
CREATE TABLE tblPurchase_Detail (
    detail_id INT PRIMARY KEY AUTO_INCREMENT,
    purchase_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_cost DECIMAL(10,2) NOT NULL,
    total_cost DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (purchase_id) REFERENCES tblPurchase(purchase_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES tblProduct(product_id)
);

-- Received Purchase Table
CREATE TABLE tblReceive_Purchase (
    receive_id INT PRIMARY KEY AUTO_INCREMENT,
    purchase_id INT NOT NULL,
    received_date DATE NOT NULL,
    received_by INT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (purchase_id) REFERENCES tblPurchase(purchase_id),
    FOREIGN KEY (received_by) REFERENCES tblEmployee(employee_id)
);

-- Received Purchase Details Table
CREATE TABLE tblReceive_Purchase_Detail (
    detail_id INT PRIMARY KEY AUTO_INCREMENT,
    receive_id INT NOT NULL,
    product_id INT NOT NULL,
    ordered_quantity INT NOT NULL,
    received_quantity INT NOT NULL,
    unit_cost DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (receive_id) REFERENCES tblReceive_Purchase(receive_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES tblProduct(product_id)
);

-- Employee Attendance Table
CREATE TABLE tblAttendance (
    attendance_id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    date DATE NOT NULL,
    time_in TIME,
    time_out TIME,
    hours_worked DECIMAL(4,2),
    status ENUM('present', 'absent', 'late', 'half_day') DEFAULT 'present',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES tblEmployee(employee_id),
    UNIQUE KEY unique_employee_date (employee_id, date)
);

-- System Logs Table
CREATE TABLE tblSystem_Logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    user_type ENUM('owner', 'employee') NOT NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_type_id (user_type, user_id),
    INDEX idx_created_at (created_at)
);

-- Create Indexes for Performance
CREATE INDEX idx_product_code ON tblProduct(product_code);
CREATE INDEX idx_product_barcode ON tblProduct(barcode);
CREATE INDEX idx_order_number ON tblOrder(order_number);
CREATE INDEX idx_order_date ON tblOrder(order_date);
CREATE INDEX idx_customer_code ON tblCustomer(customer_code);
CREATE INDEX idx_employee_code ON tblEmployee(employee_code);
CREATE INDEX idx_purchase_number ON tblPurchase(purchase_number);

-- Create Views for Common Queries
CREATE VIEW vw_product_stock AS
SELECT 
    p.product_id,
    p.product_code,
    p.product_name,
    p.stock_quantity,
    p.min_stock_level,
    p.selling_price,
    c.category_name,
    s.supplier_name,
    CASE 
        WHEN p.stock_quantity <= 0 THEN 'Out of Stock'
        WHEN p.stock_quantity <= p.min_stock_level THEN 'Low Stock'
        ELSE 'In Stock'
    END as stock_status
FROM tblProduct p
LEFT JOIN tblCategory c ON p.category_id = c.category_id
LEFT JOIN tblSupplier s ON p.supplier_id = s.supplier_id
WHERE p.status = 'active';

CREATE VIEW vw_order_summary AS
SELECT 
    o.order_id,
    o.order_number,
    o.order_date,
    c.full_name as customer_name,
    e.full_name as employee_name,
    o.total_amount,
    o.payment_status,
    o.order_status
FROM tblOrder o
LEFT JOIN tblCustomer c ON o.customer_id = c.customer_id
LEFT JOIN tblEmployee e ON o.employee_id = e.employee_id;
