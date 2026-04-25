-- Create Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    role ENUM('user','admin') DEFAULT 'user'
);

-- Create Books Table
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255),
    author VARCHAR(255),
    category VARCHAR(100),
    price DECIMAL(10,2),
    stock INT,
    image VARCHAR(255),
    description TEXT
);

-- Create Cart Table
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT
);

-- Create Cart Items Table
CREATE TABLE IF NOT EXISTS cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cart_id INT,
    book_id INT,
    quantity INT
);

-- Create Orders Table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    total DECIMAL(10,2),
    status VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create Order Items Table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    book_id INT,
    quantity INT,
    price DECIMAL(10,2)
);

-- Insert Sample Admin User (password: admin123)
INSERT IGNORE INTO users (name, email, password, role) VALUES 
('Admin User', 'admin@bookstore.com', '$2y$10$77X.esoyuYsgThmyQx9xVeZSQORHpo5HjTRSu2CvLQsfWFD8sL0Fe', 'admin');

-- Insert Sample Books
INSERT IGNORE INTO books (title, author, category, description, price, stock, image) VALUES
('The Great Gatsby', 'F. Scott Fitzgerald', 'Classic', 'A classic novel about the wealthy Jay Gatsby and his obsessive quest for Daisy Buchanan', 12.99, 50, 'https://via.placeholder.com/300x400?text=The+Great+Gatsby'),
('To Kill a Mockingbird', 'Harper Lee', 'Classic', 'A gripping tale of racial injustice and childhood innocence in the American South', 14.99, 45, 'https://via.placeholder.com/300x400?text=To+Kill+a+Mockingbird'),
('1984', 'George Orwell', 'Dystopian', 'A dystopian novel depicting a totalitarian society under constant surveillance', 13.99, 60, 'https://via.placeholder.com/300x400?text=1984'),
('Pride and Prejudice', 'Jane Austen', 'Romance', 'A romantic novel exploring themes of manners, morality, and marriage in Georgian England', 11.99, 55, 'https://via.placeholder.com/300x400?text=Pride+and+Prejudice'),
('The Catcher in the Rye', 'J.D. Salinger', 'Classic', 'A narrative following the life of teenage protagonist Holden Caulfield', 10.99, 40, 'https://via.placeholder.com/300x400?text=The+Catcher+in+the+Rye');
