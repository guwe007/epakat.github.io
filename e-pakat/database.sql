CREATE DATABASE IF NOT EXISTS epakat;
USE epakat;

-- users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'viewer') DEFAULT 'viewer',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- cooperations
CREATE TABLE IF NOT EXISTS cooperations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    registration_number VARCHAR(50) NOT NULL UNIQUE,
    document_number VARCHAR(100),
    title VARCHAR(255) NOT NULL,
    type ENUM('MoU', 'PKS') NOT NULL,
    status ENUM('Baru Diusulkan', 'Proses Pembahasan', 'Peninjauan', 'Menunggu Penandatanganan', 'Aktif', 'Akan Berakhir', 'Berakhir', 'Dihentikan') DEFAULT 'Baru Diusulkan',
    field VARCHAR(100),
    document_date DATE,
    signing_date DATE,
    signing_location VARCHAR(100),
    start_date DATE,
    end_date DATE,
    objectives TEXT,
    scope TEXT,
    strategic_value TEXT,
    description TEXT,
    reference_id INT DEFAULT NULL,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (reference_id) REFERENCES cooperations(id) ON DELETE SET NULL
);

-- parties
CREATE TABLE IF NOT EXISTS parties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    instance_name VARCHAR(150) NOT NULL,
    instance_type VARCHAR(100),
    official_name VARCHAR(100),
    position VARCHAR(100),
    address TEXT,
    phone VARCHAR(50),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- cooperation_parties
CREATE TABLE IF NOT EXISTS cooperation_parties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cooperation_id INT NOT NULL,
    party_id INT NOT NULL,
    party_type ENUM('Pihak Pertama', 'Pihak Kedua') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cooperation_id) REFERENCES cooperations(id) ON DELETE CASCADE,
    FOREIGN KEY (party_id) REFERENCES parties(id) ON DELETE CASCADE
);

-- documents
CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cooperation_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(100),
    file_size INT,
    uploaded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cooperation_id) REFERENCES cooperations(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
);

-- workflow_histories
CREATE TABLE IF NOT EXISTS workflow_histories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cooperation_id INT NOT NULL,
    status VARCHAR(50) NOT NULL,
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cooperation_id) REFERENCES cooperations(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- activity_logs
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert Default Admin (password: password)
-- The hash is for 'password'
INSERT INTO users (name, username, email, password, role) 
VALUES ('Administrator', 'admin', 'admin@epakat.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin')
ON DUPLICATE KEY UPDATE name='Administrator';
