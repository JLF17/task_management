CREATE DATABASE IF NOT EXISTS tasking_app;
USE tasking_app;

CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    role ENUM('superadmin','admin','employee') NOT NULL,
    department_id INT,
    FOREIGN KEY (department_id) REFERENCES departments(id)
);

CREATE TABLE tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    task_date DATE,
    time_block VARCHAR(20),
    description TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Default superadmin (password = 123456)
INSERT INTO users (name, email, password, role, department_id)
VALUES (
  'Super Admin',
  'admin@example.com',
  '$2y$10$EIXxF3D7JzvhYtTzIVmH0eY7p4j8gYB1i5LJEVbzvP2aAq7PLeAZe',
  'superadmin',
  NULL
);
