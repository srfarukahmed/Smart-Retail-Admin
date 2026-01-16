-- ============================================
-- SRIS (Smart Retail Intelligence System)
-- MySQL Database Schema
-- Version: 1.0
-- Created: 2023-10-15
-- ============================================

-- Create database
CREATE DATABASE IF NOT EXISTS sris_db;
USE sris_db;

-- ============================================
-- 1. ADMIN TABLES
-- ============================================

-- Admin users table
CREATE TABLE admins (
    admin_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Admin sessions table
CREATE TABLE admin_sessions (
    session_id VARCHAR(128) PRIMARY KEY,
    admin_id INT NOT NULL,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent TEXT,
    FOREIGN KEY (admin_id) REFERENCES admins(admin_id) ON DELETE CASCADE
);

-- ============================================
-- 2. PRODUCT CATEGORIES
-- ============================================

-- Product categories table
CREATE TABLE categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    color_code VARCHAR(7) DEFAULT '#3498db',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_category_name (category_name)
);

-- ============================================
-- 3. PRODUCTS & INVENTORY
-- ============================================

-- Products table
CREATE TABLE products (
    product_id INT PRIMARY KEY AUTO_INCREMENT,
    product_name VARCHAR(200) NOT NULL,
    product_code VARCHAR(50) UNIQUE,
    category_id INT,
    description TEXT,
    cost_price DECIMAL(10, 2) NOT NULL,
    selling_price DECIMAL(10, 2) NOT NULL,
    current_stock INT DEFAULT 0,
    min_stock_threshold INT DEFAULT 10,
    max_stock_threshold INT DEFAULT 100,
    unit VARCHAR(20) DEFAULT 'pcs',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL
);

-- Product images table
CREATE TABLE product_images (
    image_id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    image_url VARCHAR(500),
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- Stock movement history table
CREATE TABLE stock_movements (
    movement_id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    movement_type ENUM('IN', 'OUT', 'ADJUST') NOT NULL,
    quantity INT NOT NULL,
    previous_stock INT NOT NULL,
    new_stock INT NOT NULL,
    reason VARCHAR(200),
    reference_id INT, -- For sale_id, purchase_id, etc.
    reference_type VARCHAR(50), -- 'sale', 'purchase', 'adjustment'
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES admins(admin_id) ON DELETE SET NULL
);

-- ============================================
-- 4. CUSTOMERS (Optional for walk-in customers)
-- ============================================

CREATE TABLE customers (
    customer_id INT PRIMARY KEY AUTO_INCREMENT,
    customer_name VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    is_regular BOOLEAN DEFAULT FALSE,
    total_purchases INT DEFAULT 0,
    total_spent DECIMAL(15, 2) DEFAULT 0.00,
    last_purchase_date TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- 5. SALES & TRANSACTIONS
-- ============================================

-- Sales (Transactions) table
CREATE TABLE sales (
    sale_id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    customer_id INT NULL,
    customer_name VARCHAR(100),
    customer_phone VARCHAR(20),
    subtotal DECIMAL(10, 2) NOT NULL,
    tax_amount DECIMAL(10, 2) DEFAULT 0.00,
    discount_amount DECIMAL(10, 2) DEFAULT 0.00,
    total_amount DECIMAL(10, 2) NOT NULL,
    total_cost DECIMAL(10, 2) NOT NULL,
    total_profit DECIMAL(10, 2) GENERATED ALWAYS AS (total_amount - total_cost) STORED,
    payment_method ENUM('cash', 'card', 'transfer', 'mixed') DEFAULT 'cash',
    payment_status ENUM('pending', 'paid', 'cancelled') DEFAULT 'paid',
    sale_status ENUM('completed', 'pending', 'cancelled') DEFAULT 'completed',
    admin_id INT NOT NULL,
    notes TEXT,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (admin_id) REFERENCES admins(admin_id) ON DELETE CASCADE
);

-- Sale items table
CREATE TABLE sale_items (
    sale_item_id INT PRIMARY KEY AUTO_INCREMENT,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    unit_cost DECIMAL(10, 2) NOT NULL,
    total_price DECIMAL(10, 2) GENERATED ALWAYS AS (quantity * unit_price) STORED,
    total_cost DECIMAL(10, 2) GENERATED ALWAYS AS (quantity * unit_cost) STORED,
    profit DECIMAL(10, 2) GENERATED ALWAYS AS ((quantity * unit_price) - (quantity * unit_cost)) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sale_id) REFERENCES sales(sale_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- ============================================
-- 6. INVOICES
-- ============================================

-- Invoices table (could be merged with sales, but separate for flexibility)
CREATE TABLE invoices (
    invoice_id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    sale_id INT NOT NULL,
    invoice_date DATE NOT NULL,
    due_date DATE,
    tax_rate DECIMAL(5, 2) DEFAULT 10.00,
    subtotal DECIMAL(10, 2) NOT NULL,
    tax_amount DECIMAL(10, 2) NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    amount_paid DECIMAL(10, 2) DEFAULT 0.00,
    balance_due DECIMAL(10, 2) GENERATED ALWAYS AS (total_amount - amount_paid) STORED,
    status ENUM('draft', 'sent', 'paid', 'overdue', 'cancelled') DEFAULT 'paid',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sale_id) REFERENCES sales(sale_id) ON DELETE CASCADE
);

-- ============================================
-- 7. FINANCIAL CALCULATIONS & ANALYTICS
-- ============================================

-- Daily financial summary table (for performance)
CREATE TABLE daily_financials (
    date_id DATE PRIMARY KEY,
    total_revenue DECIMAL(15, 2) DEFAULT 0.00,
    total_cost DECIMAL(15, 2) DEFAULT 0.00,
    total_profit DECIMAL(15, 2) DEFAULT 0.00,
    total_sales INT DEFAULT 0,
    total_items_sold INT DEFAULT 0,
    average_transaction_value DECIMAL(10, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Monthly financial summary table
CREATE TABLE monthly_financials (
    month_id CHAR(7) PRIMARY KEY, -- Format: YYYY-MM
    year INT NOT NULL,
    month INT NOT NULL,
    total_revenue DECIMAL(15, 2) DEFAULT 0.00,
    total_cost DECIMAL(15, 2) DEFAULT 0.00,
    total_profit DECIMAL(15, 2) DEFAULT 0.00,
    total_sales INT DEFAULT 0,
    profit_margin DECIMAL(5, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- 8. INVENTORY INTELLIGENCE
-- ============================================

-- Inventory alerts table
CREATE TABLE inventory_alerts (
    alert_id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    alert_type ENUM('low_stock', 'overstock', 'dead_stock', 'expiring') NOT NULL,
    alert_level ENUM('info', 'warning', 'critical') DEFAULT 'warning',
    current_value INT NOT NULL,
    threshold_value INT NOT NULL,
    message TEXT,
    is_resolved BOOLEAN DEFAULT FALSE,
    resolved_at TIMESTAMP NULL,
    resolved_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (resolved_by) REFERENCES admins(admin_id) ON DELETE SET NULL
);

-- Reorder suggestions table
CREATE TABLE reorder_suggestions (
    suggestion_id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    suggested_quantity INT NOT NULL,
    current_stock INT NOT NULL,
    average_monthly_sales INT NOT NULL,
    lead_time_days INT DEFAULT 7,
    urgency_level ENUM('low', 'medium', 'high') DEFAULT 'medium',
    is_approved BOOLEAN DEFAULT FALSE,
    approved_by INT NULL,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES admins(admin_id) ON DELETE SET NULL
);

-- ============================================
-- 9. BUSINESS INSIGHTS & ANALYTICS
-- ============================================

-- Product performance table
CREATE TABLE product_performance (
    product_id INT NOT NULL,
    period_type ENUM('daily', 'weekly', 'monthly', 'yearly') NOT NULL,
    period_date DATE NOT NULL,
    total_sold INT DEFAULT 0,
    total_revenue DECIMAL(15, 2) DEFAULT 0.00,
    total_cost DECIMAL(15, 2) DEFAULT 0.00,
    total_profit DECIMAL(15, 2) DEFAULT 0.00,
    profit_margin DECIMAL(5, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (product_id, period_type, period_date),
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- Category performance table
CREATE TABLE category_performance (
    category_id INT NOT NULL,
    period_type ENUM('daily', 'weekly', 'monthly', 'yearly') NOT NULL,
    period_date DATE NOT NULL,
    total_products INT DEFAULT 0,
    total_sold INT DEFAULT 0,
    total_revenue DECIMAL(15, 2) DEFAULT 0.00,
    total_cost DECIMAL(15, 2) DEFAULT 0.00,
    total_profit DECIMAL(15, 2) DEFAULT 0.00,
    profit_margin DECIMAL(5, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (category_id, period_type, period_date),
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE
);

-- ============================================
-- 10. SYSTEM LOGS & AUDIT
-- ============================================

-- Activity logs table
CREATE TABLE activity_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    action_type VARCHAR(50) NOT NULL,
    action_description TEXT NOT NULL,
    table_affected VARCHAR(50),
    record_id INT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(admin_id) ON DELETE CASCADE
);

-- System settings table
CREATE TABLE system_settings (
    setting_id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    category VARCHAR(50) DEFAULT 'general',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- INDEXES FOR PERFORMANCE
-- ============================================

-- Indexes for products table
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_active ON products(is_active);
CREATE INDEX idx_products_stock ON products(current_stock);

-- Indexes for sales table
CREATE INDEX idx_sales_date ON sales(sale_date);
CREATE INDEX idx_sales_customer ON sales(customer_id);
CREATE INDEX idx_sales_admin ON sales(admin_id);
CREATE INDEX idx_sales_status ON sales(sale_status);
CREATE INDEX idx_sales_invoice ON sales(invoice_number);

-- Indexes for sale_items table
CREATE INDEX idx_sale_items_sale ON sale_items(sale_id);
CREATE INDEX idx_sale_items_product ON sale_items(product_id);

-- Indexes for invoices table
CREATE INDEX idx_invoices_sale ON invoices(sale_id);
CREATE INDEX idx_invoices_status ON invoices(status);
CREATE INDEX idx_invoices_number ON invoices(invoice_number);

-- Indexes for financial tables
CREATE INDEX idx_daily_financials_date ON daily_financials(date_id);
CREATE INDEX idx_monthly_financials_month ON monthly_financials(month_id);

-- Indexes for inventory alerts
CREATE INDEX idx_inventory_alerts_product ON inventory_alerts(product_id);
CREATE INDEX idx_inventory_alerts_type ON inventory_alerts(alert_type);
CREATE INDEX idx_inventory_alerts_resolved ON inventory_alerts(is_resolved);

-- Indexes for performance tables
CREATE INDEX idx_product_performance_period ON product_performance(period_type, period_date);
CREATE INDEX idx_category_performance_period ON category_performance(period_type, period_date);

-- Indexes for activity logs
CREATE INDEX idx_activity_logs_admin ON activity_logs(admin_id);
CREATE INDEX idx_activity_logs_date ON activity_logs(created_at);

-- ============================================
-- STORED PROCEDURES
-- ============================================

-- Procedure to update product stock
DELIMITER $$
CREATE PROCEDURE UpdateProductStock(
    IN p_product_id INT,
    IN p_quantity_change INT,
    IN p_movement_type VARCHAR(10),
    IN p_reason VARCHAR(200),
    IN p_reference_id INT,
    IN p_reference_type VARCHAR(50),
    IN p_admin_id INT
)
BEGIN
    DECLARE v_old_stock INT;
    DECLARE v_new_stock INT;
    
    -- Get current stock
    SELECT current_stock INTO v_old_stock 
    FROM products 
    WHERE product_id = p_product_id;
    
    -- Calculate new stock
    IF p_movement_type = 'IN' THEN
        SET v_new_stock = v_old_stock + p_quantity_change;
    ELSEIF p_movement_type = 'OUT' THEN
        SET v_new_stock = v_old_stock - p_quantity_change;
        -- Ensure stock doesn't go negative
        IF v_new_stock < 0 THEN
            SET v_new_stock = 0;
        END IF;
    ELSE -- ADJUST
        SET v_new_stock = p_quantity_change;
    END IF;
    
    -- Update product stock
    UPDATE products 
    SET current_stock = v_new_stock,
        updated_at = CURRENT_TIMESTAMP
    WHERE product_id = p_product_id;
    
    -- Insert into stock movements
    INSERT INTO stock_movements (
        product_id, 
        movement_type, 
        quantity, 
        previous_stock, 
        new_stock,
        reason,
        reference_id,
        reference_type,
        created_by
    ) VALUES (
        p_product_id,
        p_movement_type,
        ABS(p_quantity_change),
        v_old_stock,
        v_new_stock,
        p_reason,
        p_reference_id,
        p_reference_type,
        p_admin_id
    );
    
    -- Check for low stock alerts
    IF v_new_stock <= (SELECT min_stock_threshold FROM products WHERE product_id = p_product_id) THEN
        INSERT INTO inventory_alerts (
            product_id,
            alert_type,
            alert_level,
            current_value,
            threshold_value,
            message
        ) VALUES (
            p_product_id,
            'low_stock',
            CASE 
                WHEN v_new_stock = 0 THEN 'critical'
                WHEN v_new_stock <= 5 THEN 'warning'
                ELSE 'info'
            END,
            v_new_stock,
            (SELECT min_stock_threshold FROM products WHERE product_id = p_product_id),
            CONCAT('Product stock is low: ', v_new_stock, ' units remaining')
        );
    END IF;
    
    -- Check for overstock alerts
    IF v_new_stock >= (SELECT max_stock_threshold FROM products WHERE product_id = p_product_id) THEN
        INSERT INTO inventory_alerts (
            product_id,
            alert_type,
            alert_level,
            current_value,
            threshold_value,
            message
        ) VALUES (
            p_product_id,
            'overstock',
            'warning',
            v_new_stock,
            (SELECT max_stock_threshold FROM products WHERE product_id = p_product_id),
            CONCAT('Product is overstocked: ', v_new_stock, ' units in stock')
        );
    END IF;
END$$
DELIMITER ;

-- Procedure to process a sale
DELIMITER $$
CREATE PROCEDURE ProcessSale(
    IN p_customer_id INT,
    IN p_customer_name VARCHAR(100),
    IN p_customer_phone VARCHAR(20),
    IN p_payment_method VARCHAR(10),
    IN p_admin_id INT,
    IN p_items JSON -- JSON array of items: [{"product_id": 1, "quantity": 2}, ...]
)
BEGIN
    DECLARE v_invoice_number VARCHAR(50);
    DECLARE v_sale_id INT;
    DECLARE v_subtotal DECIMAL(10,2) DEFAULT 0;
    DECLARE v_total_cost DECIMAL(10,2) DEFAULT 0;
    DECLARE v_item_count INT DEFAULT 0;
    DECLARE i INT DEFAULT 0;
    DECLARE v_product_id INT;
    DECLARE v_quantity INT;
    DECLARE v_unit_price DECIMAL(10,2);
    DECLARE v_unit_cost DECIMAL(10,2);
    DECLARE v_tax_rate DECIMAL(5,2) DEFAULT 10.0;
    DECLARE v_tax_amount DECIMAL(10,2);
    DECLARE v_total_amount DECIMAL(10,2);
    
    -- Generate invoice number
    SET v_invoice_number = CONCAT('INV-', YEAR(CURDATE()), '-', 
        LPAD((SELECT COUNT(*) FROM sales WHERE YEAR(sale_date) = YEAR(CURDATE())) + 1, 4, '0'));
    
    -- Calculate totals from items
    WHILE i < JSON_LENGTH(p_items) DO
        SET v_product_id = JSON_EXTRACT(p_items, CONCAT('$[', i, '].product_id'));
        SET v_quantity = JSON_EXTRACT(p_items, CONCAT('$[', i, '].quantity'));
        
        -- Get product price and cost
        SELECT selling_price, cost_price INTO v_unit_price, v_unit_cost
        FROM products WHERE product_id = v_product_id;
        
        SET v_subtotal = v_subtotal + (v_unit_price * v_quantity);
        SET v_total_cost = v_total_cost + (v_unit_cost * v_quantity);
        SET v_item_count = v_item_count + v_quantity;
        SET i = i + 1;
    END WHILE;
    
    -- Calculate tax and total
    SET v_tax_amount = v_subtotal * (v_tax_rate / 100);
    SET v_total_amount = v_subtotal + v_tax_amount;
    
    -- Create sale record
    INSERT INTO sales (
        invoice_number,
        customer_id,
        customer_name,
        customer_phone,
        subtotal,
        tax_amount,
        total_amount,
        total_cost,
        payment_method,
        admin_id
    ) VALUES (
        v_invoice_number,
        p_customer_id,
        p_customer_name,
        p_customer_phone,
        v_subtotal,
        v_tax_amount,
        v_total_amount,
        v_total_cost,
        p_payment_method,
        p_admin_id
    );
    
    SET v_sale_id = LAST_INSERT_ID();
    
    -- Process each item
    SET i = 0;
    WHILE i < JSON_LENGTH(p_items) DO
        SET v_product_id = JSON_EXTRACT(p_items, CONCAT('$[', i, '].product_id'));
        SET v_quantity = JSON_EXTRACT(p_items, CONCAT('$[', i, '].quantity'));
        
        -- Get product price and cost
        SELECT selling_price, cost_price INTO v_unit_price, v_unit_cost
        FROM products WHERE product_id = v_product_id;
        
        -- Insert sale item
        INSERT INTO sale_items (
            sale_id,
            product_id,
            quantity,
            unit_price,
            unit_cost
        ) VALUES (
            v_sale_id,
            v_product_id,
            v_quantity,
            v_unit_price,
            v_unit_cost
        );
        
        -- Update product stock (OUT movement)
        CALL UpdateProductStock(
            v_product_id,
            v_quantity,
            'OUT',
            'Sale',
            v_sale_id,
            'sale',
            p_admin_id
        );
        
        SET i = i + 1;
    END WHILE;
    
    -- Create invoice
    INSERT INTO invoices (
        invoice_number,
        sale_id,
        invoice_date,
        due_date,
        tax_rate,
        subtotal,
        tax_amount,
        total_amount,
        amount_paid
    ) VALUES (
        v_invoice_number,
        v_sale_id,
        CURDATE(),
        DATE_ADD(CURDATE(), INTERVAL 30 DAY),
        v_tax_rate,
        v_subtotal,
        v_tax_amount,
        v_total_amount,
        v_total_amount
    );
    
    -- Update daily financials
    INSERT INTO daily_financials (date_id, total_revenue, total_cost, total_profit, total_sales, total_items_sold)
    VALUES (CURDATE(), v_total_amount, v_total_cost, (v_total_amount - v_total_cost), 1, v_item_count)
    ON DUPLICATE KEY UPDATE
        total_revenue = total_revenue + v_total_amount,
        total_cost = total_cost + v_total_cost,
        total_profit = total_profit + (v_total_amount - v_total_cost),
        total_sales = total_sales + 1,
        total_items_sold = total_items_sold + v_item_count,
        average_transaction_value = (total_revenue + v_total_amount) / (total_sales + 1),
        updated_at = CURRENT_TIMESTAMP;
    
    -- Update customer statistics if customer exists
    IF p_customer_id IS NOT NULL THEN
        UPDATE customers 
        SET total_purchases = total_purchases + 1,
            total_spent = total_spent + v_total_amount,
            last_purchase_date = CURRENT_TIMESTAMP
        WHERE customer_id = p_customer_id;
    END IF;
    
    -- Return sale info
    SELECT v_sale_id AS sale_id, v_invoice_number AS invoice_number, v_total_amount AS total_amount;
END$$
DELIMITER ;

-- Procedure to generate reorder suggestions
DELIMITER $$
CREATE PROCEDURE GenerateReorderSuggestions()
BEGIN
    -- Clear old unresolved suggestions
    DELETE FROM reorder_suggestions WHERE is_approved = FALSE;
    
    -- Generate new suggestions based on stock levels and sales history
    INSERT INTO reorder_suggestions (
        product_id,
        suggested_quantity,
        current_stock,
        average_monthly_sales,
        urgency_level
    )
    SELECT 
        p.product_id,
        -- Suggested quantity: (avg monthly sales * 2) - current stock, with minimum of 10
        GREATEST((COALESCE(avg_sales.avg_monthly_sales, 5) * 2) - p.current_stock, 10) as suggested_qty,
        p.current_stock,
        COALESCE(avg_sales.avg_monthly_sales, 5) as avg_monthly_sales,
        CASE 
            WHEN p.current_stock <= p.min_stock_threshold THEN 'high'
            WHEN p.current_stock <= (p.min_stock_threshold * 2) THEN 'medium'
            ELSE 'low'
        END as urgency_level
    FROM products p
    LEFT JOIN (
        SELECT 
            product_id,
            CEILING(AVG(quantity_sold)) as avg_monthly_sales
        FROM (
            SELECT 
                product_id,
                MONTH(sale_date) as month,
                SUM(quantity) as quantity_sold
            FROM sale_items si
            JOIN sales s ON si.sale_id = s.sale_id
            WHERE s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY product_id, MONTH(sale_date)
        ) monthly_sales
        GROUP BY product_id
    ) avg_sales ON p.product_id = avg_sales.product_id
    WHERE p.is_active = TRUE
    AND p.current_stock <= (p.min_stock_threshold * 3)
    AND (avg_sales.avg_monthly_sales > 0 OR p.current_stock <= p.min_stock_threshold);
END$$
DELIMITER ;

-- ============================================
-- TRIGGERS
-- ============================================

-- Trigger to update product performance on sale
DELIMITER $$
CREATE TRIGGER after_sale_item_insert
AFTER INSERT ON sale_items
FOR EACH ROW
BEGIN
    -- Update product performance for current month
    INSERT INTO product_performance (
        product_id,
        period_type,
        period_date,
        total_sold,
        total_revenue,
        total_cost,
        total_profit,
        profit_margin
    ) VALUES (
        NEW.product_id,
        'monthly',
        DATE_FORMAT(CURDATE(), '%Y-%m-01'),
        NEW.quantity,
        NEW.total_price,
        NEW.total_cost,
        NEW.profit,
        (NEW.profit / NEW.total_price) * 100
    )
    ON DUPLICATE KEY UPDATE
        total_sold = total_sold + NEW.quantity,
        total_revenue = total_revenue + NEW.total_price,
        total_cost = total_cost + NEW.total_cost,
        total_profit = total_profit + NEW.profit,
        profit_margin = (total_profit + NEW.profit) / (total_revenue + NEW.total_price) * 100,
        updated_at = CURRENT_TIMESTAMP;
    
    -- Update category performance
    INSERT INTO category_performance (
        category_id,
        period_type,
        period_date,
        total_sold,
        total_revenue,
        total_cost,
        total_profit,
        profit_margin
    )
    SELECT 
        p.category_id,
        'monthly',
        DATE_FORMAT(CURDATE(), '%Y-%m-01'),
        NEW.quantity,
        NEW.total_price,
        NEW.total_cost,
        NEW.profit,
        (NEW.profit / NEW.total_price) * 100
    FROM products p
    WHERE p.product_id = NEW.product_id
    AND p.category_id IS NOT NULL
    ON DUPLICATE KEY UPDATE
        total_sold = total_sold + NEW.quantity,
        total_revenue = total_revenue + NEW.total_price,
        total_cost = total_cost + NEW.total_cost,
        total_profit = total_profit + NEW.profit,
        profit_margin = (total_profit + NEW.profit) / (total_revenue + NEW.total_price) * 100,
        updated_at = CURRENT_TIMESTAMP;
END$$
DELIMITER ;

-- Trigger to update monthly financials
DELIMITER $$
CREATE TRIGGER after_daily_financials_update
AFTER UPDATE ON daily_financials
FOR EACH ROW
BEGIN
    DECLARE v_month_id CHAR(7);
    SET v_month_id = DATE_FORMAT(NEW.date_id, '%Y-%m');
    
    INSERT INTO monthly_financials (
        month_id,
        year,
        month,
        total_revenue,
        total_cost,
        total_profit,
        total_sales,
        profit_margin
    ) VALUES (
        v_month_id,
        YEAR(NEW.date_id),
        MONTH(NEW.date_id),
        NEW.total_revenue,
        NEW.total_cost,
        NEW.total_profit,
        NEW.total_sales,
        CASE 
            WHEN NEW.total_revenue > 0 THEN (NEW.total_profit / NEW.total_revenue) * 100
            ELSE 0
        END
    )
    ON DUPLICATE KEY UPDATE
        total_revenue = total_revenue + (NEW.total_revenue - OLD.total_revenue),
        total_cost = total_cost + (NEW.total_cost - OLD.total_cost),
        total_profit = total_profit + (NEW.total_profit - OLD.total_profit),
        total_sales = total_sales + (NEW.total_sales - OLD.total_sales),
        profit_margin = CASE 
            WHEN total_revenue > 0 THEN (total_profit / total_revenue) * 100
            ELSE 0
        END,
        updated_at = CURRENT_TIMESTAMP;
END$$
DELIMITER ;

-- ============================================
-- DEFAULT DATA
-- ============================================

-- Insert default admin (password: Password123)
INSERT INTO admins (username, email, password_hash, full_name, phone) VALUES
('admin', 'admin@sris.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin Owner', '+1234567890');

-- Insert default categories
INSERT INTO categories (category_name, description, color_code) VALUES
('Electronics', 'Electronic devices and gadgets', '#3498db'),
('Clothing', 'Apparel and fashion items', '#2ecc71'),
('Home & Kitchen', 'Home appliances and kitchenware', '#9b59b6'),
('Books', 'Books and educational materials', '#e67e22'),
('Sports', 'Sports equipment and accessories', '#e74c3c'),
('Others', 'Miscellaneous products', '#f1c40f');

-- Insert default products
INSERT INTO products (product_name, product_code, category_id, description, cost_price, selling_price, current_stock, min_stock_threshold, max_stock_threshold) VALUES
('Smartphone X', 'PROD-001', 1, 'Latest smartphone with advanced features', 450.00, 699.00, 25, 30, 50),
('Wireless Earbuds Pro', 'PROD-002', 1, 'Noise cancelling wireless earbuds', 35.00, 79.00, 120, 20, 80),
('Designer T-Shirt', 'PROD-003', 2, 'Premium cotton t-shirt', 12.00, 29.00, 85, 35, 100),
('Coffee Maker', 'PROD-004', 3, 'Automatic drip coffee maker', 40.00, 89.00, 18, 20, 40),
('Fitness Tracker', 'PROD-005', 1, 'Waterproof fitness tracker with heart monitor', 28.00, 59.00, 42, 15, 60),
('JavaScript Guide Book', 'PROD-006', 4, 'Complete guide to modern JavaScript', 8.00, 19.00, 67, 10, 30),
('Gaming Mouse', 'PROD-007', 1, 'RGB gaming mouse with high DPI', 18.00, 39.00, 3, 10, 30),
('Blender', 'PROD-008', 3, 'High-speed kitchen blender', 32.00, 69.00, 31, 20, 40),
('Running Shoes', 'PROD-009', 2, 'Professional running shoes', 45.00, 89.00, 15, 25, 50),
('Laptop', 'PROD-010', 1, 'High-performance laptop', 650.00, 999.00, 8, 15, 30);

-- Insert default customers
INSERT INTO customers (customer_name, email, phone, is_regular) VALUES
('John Smith', 'john@example.com', '+1234567891', TRUE),
('Sarah Johnson', 'sarah@example.com', '+1234567892', TRUE),
('Michael Brown', 'michael@example.com', '+1234567893', FALSE),
('Emily Davis', 'emily@example.com', '+1234567894', TRUE);

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, category, description) VALUES
('company_name', 'SRIS Retail Store', 'string', 'general', 'Business name'),
('company_address', '123 Business Street, City, Country', 'string', 'general', 'Business address'),
('company_phone', '(123) 456-7890', 'string', 'general', 'Business phone number'),
('company_email', 'info@sris.com', 'string', 'general', 'Business email'),
('tax_rate', '10', 'number', 'financial', 'Default tax rate percentage'),
('currency', 'USD', 'string', 'financial', 'Default currency'),
('invoice_prefix', 'INV', 'string', 'invoice', 'Invoice number prefix'),
('invoice_start_number', '1001', 'string', 'invoice', 'Starting invoice number'),
('low_stock_threshold', '10', 'number', 'inventory', 'Default low stock threshold'),
('overstock_threshold', '100', 'number', 'inventory', 'Default overstock threshold'),
('profit_margin_target', '40', 'number', 'financial', 'Target profit margin percentage');

-- ============================================
-- VIEWS FOR REPORTING
-- ============================================

-- View for product inventory summary
CREATE VIEW vw_product_inventory AS
SELECT 
    p.product_id,
    p.product_name,
    p.product_code,
    c.category_name,
    p.current_stock,
    p.min_stock_threshold,
    p.max_stock_threshold,
    p.cost_price,
    p.selling_price,
    (p.selling_price - p.cost_price) AS profit_per_unit,
    ROUND(((p.selling_price - p.cost_price) / p.selling_price) * 100, 2) AS profit_margin_percent,
    CASE 
        WHEN p.current_stock <= p.min_stock_threshold THEN 'Low Stock'
        WHEN p.current_stock >= p.max_stock_threshold THEN 'Overstock'
        ELSE 'Normal'
    END AS stock_status,
    p.is_active
FROM products p
LEFT JOIN categories c ON p.category_id = c.category_id;

-- View for sales summary
CREATE VIEW vw_sales_summary AS
SELECT 
    s.sale_id,
    s.invoice_number,
    s.sale_date,
    COALESCE(s.customer_name, 'Walk-in Customer') AS customer_name,
    s.subtotal,
    s.tax_amount,
    s.total_amount,
    s.total_cost,
    s.total_profit,
    ROUND((s.total_profit / s.total_amount) * 100, 2) AS profit_margin_percent,
    s.payment_method,
    s.sale_status,
    a.username AS admin_username,
    COUNT(si.sale_item_id) AS items_count
FROM sales s
LEFT JOIN admins a ON s.admin_id = a.admin_id
LEFT JOIN sale_items si ON s.sale_id = si.sale_id
GROUP BY s.sale_id, s.invoice_number, s.sale_date, s.customer_name, s.subtotal, 
         s.tax_amount, s.total_amount, s.total_cost, s.total_profit, 
         s.payment_method, s.sale_status, a.username;

-- View for daily sales report
CREATE VIEW vw_daily_sales AS
SELECT 
    DATE(s.sale_date) AS sale_day,
    COUNT(s.sale_id) AS total_transactions,
    SUM(s.total_amount) AS total_revenue,
    SUM(s.total_cost) AS total_cost,
    SUM(s.total_profit) AS total_profit,
    ROUND(AVG(s.total_amount), 2) AS avg_transaction_value,
    SUM(si.quantity) AS total_items_sold
FROM sales s
JOIN sale_items si ON s.sale_id = si.sale_id
WHERE s.sale_status = 'completed'
GROUP BY DATE(s.sale_date)
ORDER BY sale_day DESC;

-- View for product performance
CREATE VIEW vw_product_performance AS
SELECT 
    p.product_id,
    p.product_name,
    c.category_name,
    SUM(COALESCE(si.quantity, 0)) AS total_sold,
    SUM(COALESCE(si.total_price, 0)) AS total_revenue,
    SUM(COALESCE(si.total_cost, 0)) AS total_cost,
    SUM(COALESCE(si.profit, 0)) AS total_profit,
    ROUND(AVG(COALESCE(si.profit / NULLIF(si.total_price, 0), 0) * 100), 2) AS avg_profit_margin
FROM products p
LEFT JOIN categories c ON p.category_id = c.category_id
LEFT JOIN sale_items si ON p.product_id = si.product_id
LEFT JOIN sales s ON si.sale_id = s.sale_id AND s.sale_status = 'completed'
GROUP BY p.product_id, p.product_name, c.category_name;

-- View for category performance
CREATE VIEW vw_category_performance AS
SELECT 
    c.category_id,
    c.category_name,
    COUNT(DISTINCT p.product_id) AS total_products,
    SUM(COALESCE(si.quantity, 0)) AS total_sold,
    SUM(COALESCE(si.total_price, 0)) AS total_revenue,
    SUM(COALESCE(si.total_cost, 0)) AS total_cost,
    SUM(COALESCE(si.profit, 0)) AS total_profit,
    ROUND(AVG(COALESCE(si.profit / NULLIF(si.total_price, 0), 0) * 100), 2) AS avg_profit_margin
FROM categories c
LEFT JOIN products p ON c.category_id = p.category_id
LEFT JOIN sale_items si ON p.product_id = si.product_id
LEFT JOIN sales s ON si.sale_id = s.sale_id AND s.sale_status = 'completed'
GROUP BY c.category_id, c.category_name;

-- View for inventory alerts
CREATE VIEW vw_inventory_alerts AS
SELECT 
    ia.alert_id,
    p.product_id,
    p.product_name,
    ia.alert_type,
    ia.alert_level,
    ia.current_value,
    ia.threshold_value,
    ia.message,
    ia.is_resolved,
    ia.created_at,
    a.username AS resolved_by_username
FROM inventory_alerts ia
JOIN products p ON ia.product_id = p.product_id
LEFT JOIN admins a ON ia.resolved_by = a.admin_id
WHERE ia.is_resolved = FALSE
ORDER BY 
    CASE ia.alert_level
        WHEN 'critical' THEN 1
        WHEN 'warning' THEN 2
        WHEN 'info' THEN 3
    END,
    ia.created_at DESC;

-- View for financial dashboard
CREATE VIEW vw_financial_dashboard AS
SELECT 
    'Today' AS period,
    COALESCE(SUM(total_revenue), 0) AS revenue,
    COALESCE(SUM(total_cost), 0) AS cost,
    COALESCE(SUM(total_profit), 0) AS profit,
    COALESCE(SUM(total_sales), 0) AS sales_count
FROM daily_financials
WHERE date_id = CURDATE()
UNION ALL
SELECT 
    'This Month' AS period,
    COALESCE(SUM(total_revenue), 0) AS revenue,
    COALESCE(SUM(total_cost), 0) AS cost,
    COALESCE(SUM(total_profit), 0) AS profit,
    COALESCE(SUM(total_sales), 0) AS sales_count
FROM daily_financials
WHERE YEAR(date_id) = YEAR(CURDATE()) AND MONTH(date_id) = MONTH(CURDATE())
UNION ALL
SELECT 
    'Last Month' AS period,
    COALESCE(SUM(total_revenue), 0) AS revenue,
    COALESCE(SUM(total_cost), 0) AS cost,
    COALESCE(SUM(total_profit), 0) AS profit,
    COALESCE(SUM(total_sales), 0) AS sales_count
FROM daily_financials
WHERE YEAR(date_id) = YEAR(CURDATE() - INTERVAL 1 MONTH) 
    AND MONTH(date_id) = MONTH(CURDATE() - INTERVAL 1 MONTH)
UNION ALL
SELECT 
    'This Year' AS period,
    COALESCE(SUM(total_revenue), 0) AS revenue,
    COALESCE(SUM(total_cost), 0) AS cost,
    COALESCE(SUM(total_profit), 0) AS profit,
    COALESCE(SUM(total_sales), 0) AS sales_count
FROM daily_financials
WHERE YEAR(date_id) = YEAR(CURDATE());

-- ============================================
-- GRANT PERMISSIONS (Example for MySQL user)
-- ============================================

-- Uncomment and modify the following lines for your MySQL user:
-- CREATE USER 'sris_user'@'localhost' IDENTIFIED BY 'SecurePassword123!';
-- GRANT ALL PRIVILEGES ON sris_db.* TO 'sris_user'@'localhost';
-- FLUSH PRIVILEGES;

-- ============================================
-- COMMENTS
-- ============================================

/*
SRIS Database Structure Summary:

1. Core Tables:
   - admins: Admin user accounts
   - categories: Product categories
   - products: Product inventory
   - customers: Customer information (optional)
   
2. Transaction Tables:
   - sales: Sales transactions
   - sale_items: Items in each sale
   - invoices: Generated invoices
   
3. Financial Tables:
   - daily_financials: Daily aggregated financial data
   - monthly_financials: Monthly aggregated financial data
   
4. Intelligence Tables:
   - inventory_alerts: Automated inventory alerts
   - reorder_suggestions: Reorder recommendations
   
5. Analytics Tables:
   - product_performance: Product sales performance
   - category_performance: Category sales performance
   
6. System Tables:
   - activity_logs: System activity tracking
   - system_settings: Configuration settings
   
7. Support Tables:
   - admin_sessions: Admin login sessions
   - product_images: Product images
   - stock_movements: Stock change history

Key Features:
- Full audit trail with activity logs
- Automated stock tracking with triggers
- Financial calculations with generated columns
- Performance optimization with indexes
- Business intelligence with views
- Automated reorder suggestions
- Inventory alert system

Security:
- Password hashing required for admin accounts
- Session management
- Activity logging for accountability

Performance:
- Indexes on frequently queried columns
- Aggregated tables for reports
- Views for complex queries
- Stored procedures for common operations
*/

-- ============================================
-- END OF SRIS DATABASE SCHEMA
-- ============================================