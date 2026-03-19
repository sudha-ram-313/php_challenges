-- Salt & Fuessel Company Dashboard
-- Database Schema

CREATE DATABASE IF NOT EXISTS sf_dashboard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sf_dashboard;

-- Roles: 1=Admin, 2=Manager, 3=Staff
CREATE TABLE roles (
    id TINYINT UNSIGNED PRIMARY KEY,
    name VARCHAR(20) NOT NULL,
    description VARCHAR(100) NOT NULL
);

INSERT INTO roles VALUES
(1, 'Admin',   'Full access to all data and settings'),
(2, 'Manager', 'Access to department/client portfolio data'),
(3, 'Staff',   'Access to own tasks and assigned clients');

-- Departments
CREATE TABLE departments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO departments (name) VALUES
('Leadership'),
('Paid Media'),
('SEO & Content'),
('Social Media'),
('Operations');

-- Users
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role_id TINYINT UNSIGNED NOT NULL DEFAULT 3,
    department_id INT UNSIGNED,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id),
    FOREIGN KEY (department_id) REFERENCES departments(id)
);

-- Default admin user (password: Admin@123 — CHANGE IN PRODUCTION)
INSERT INTO users (name, email, password_hash, role_id, department_id) VALUES
('Admin User', 'admin@saltandfuessel.com.au', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1);

-- Clients
CREATE TABLE clients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    industry VARCHAR(100),
    contact_name VARCHAR(100),
    contact_email VARCHAR(150),
    contract_value DECIMAL(12,2) DEFAULT 0.00,
    contract_start DATE,
    contract_end DATE,
    status ENUM('active','at_risk','churned','prospect') NOT NULL DEFAULT 'active',
    health_score TINYINT UNSIGNED DEFAULT 100 COMMENT '0-100 score',
    zoho_crm_id VARCHAR(50),
    assigned_manager_id INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_manager_id) REFERENCES users(id)
);

-- Client-Staff assignments
CREATE TABLE client_staff (
    client_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (client_id, user_id),
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Revenue records (monthly)
CREATE TABLE revenue_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NOT NULL,
    month DATE NOT NULL COMMENT 'First day of the month',
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    type ENUM('retainer','project','adhoc') NOT NULL DEFAULT 'retainer',
    invoiced TINYINT(1) DEFAULT 0,
    paid TINYINT(1) DEFAULT 0,
    zoho_invoice_id VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id)
);

-- Campaigns (synced from Google Ads / Meta)
CREATE TABLE campaigns (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NOT NULL,
    platform ENUM('google_ads','meta','google_analytics') NOT NULL,
    campaign_name VARCHAR(200) NOT NULL,
    external_id VARCHAR(100),
    status ENUM('active','paused','ended') DEFAULT 'active',
    budget DECIMAL(12,2) DEFAULT 0.00,
    spend DECIMAL(12,2) DEFAULT 0.00,
    impressions BIGINT DEFAULT 0,
    clicks BIGINT DEFAULT 0,
    conversions INT DEFAULT 0,
    revenue DECIMAL(12,2) DEFAULT 0.00,
    roas DECIMAL(8,2) DEFAULT 0.00,
    period_start DATE,
    period_end DATE,
    synced_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id)
);

-- Projects (synced from Zoho Projects)
CREATE TABLE projects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED,
    name VARCHAR(200) NOT NULL,
    zoho_project_id VARCHAR(50),
    status ENUM('active','completed','on_hold','overdue') DEFAULT 'active',
    start_date DATE,
    end_date DATE,
    completion_percent TINYINT UNSIGNED DEFAULT 0,
    owner_id INT UNSIGNED,
    synced_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (owner_id) REFERENCES users(id)
);

-- Tasks (synced from Zoho Projects)
CREATE TABLE tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id INT UNSIGNED NOT NULL,
    assigned_to INT UNSIGNED,
    name VARCHAR(200) NOT NULL,
    zoho_task_id VARCHAR(50),
    status ENUM('open','in_progress','completed','overdue') DEFAULT 'open',
    priority ENUM('low','medium','high','critical') DEFAULT 'medium',
    due_date DATE,
    completed_at TIMESTAMP NULL,
    hours_logged DECIMAL(6,2) DEFAULT 0.00,
    synced_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id),
    FOREIGN KEY (assigned_to) REFERENCES users(id)
);

-- API integration tokens (encrypted at app layer)
CREATE TABLE integrations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service ENUM('zoho_crm','zoho_projects','google_ads','google_analytics','meta') NOT NULL UNIQUE,
    access_token TEXT,
    refresh_token TEXT,
    token_expiry TIMESTAMP NULL,
    is_connected TINYINT(1) DEFAULT 0,
    last_sync TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO integrations (service) VALUES
('zoho_crm'),
('zoho_projects'),
('google_ads'),
('google_analytics'),
('meta');

-- Audit log
CREATE TABLE audit_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT UNSIGNED,
    detail TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
