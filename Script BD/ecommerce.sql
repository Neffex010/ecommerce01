-- Crear base de datos
CREATE DATABASE IF NOT EXISTS Geekerath;
USE Geekerath;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    direccion TEXT,
    activo TINYINT(1) DEFAULT 1
);

-- Tabla de productos
CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100),
    descripcion TEXT,
    precio DECIMAL(10,2),
    imagen VARCHAR(255),
    categoria VARCHAR(50),
    stock INT DEFAULT 0,
    activo TINYINT(1) DEFAULT 1
);

-- Tabla de carrito
CREATE TABLE carrito (
    id_carrito INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT,
    id_producto INT,
    cantidad INT DEFAULT 1,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id) ON DELETE CASCADE
);

-- Tabla de pedidos
CREATE TABLE pedidos (
    id_pedido INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT,
    direccion_envio TEXT,
    fecha_pedido DATETIME DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL,
    estado ENUM('pendiente','pagado','cancelado') DEFAULT 'pendiente',
    card_brand VARCHAR(50) DEFAULT NULL,
    card_last4 CHAR(4) DEFAULT NULL,
    payment_token VARCHAR(255) DEFAULT NULL,
    activo TINYINT(1) DEFAULT 1,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
);

-- Tabla de detalle de pedido
CREATE TABLE detalle_pedido (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido INT,
    id_producto INT,
    precio_unitario DECIMAL(10,2),
    cantidad INT,
    subtotal DECIMAL(10,2),
    FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id) ON DELETE CASCADE
);

-- Tabla pedido_items
CREATE TABLE pedido_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    producto_id INT DEFAULT NULL,
    nombre VARCHAR(255) NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    cantidad INT NOT NULL,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id_pedido) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
);

-- Tabla de pagos
CREATE TABLE pagos (
    id_pago INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido INT,
    metodo ENUM('tarjeta','paypal','transferencia'),
    metodo_pago VARCHAR(50),
    monto DECIMAL(10,2),
    fecha_pago DATETIME DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('exitoso','fallido','completado') DEFAULT 'exitoso',
    FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido) ON DELETE CASCADE
);

-- Datos de ejemplo para usuarios
INSERT INTO usuarios (nombre, email, password, direccion, activo) VALUES
('Juan Pérez', 'juanperez@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Av. Reforma 100, Ciudad de México', 1),
('María García', 'mariagarcia@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Calle 20, Monterrey', 1),
('Carlos López', 'carloslopez@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Col. Centro, Guadalajara', 1);

-- Datos de ejemplo para productos con rutas correctas de imágenes
INSERT INTO productos (nombre, descripcion, precio, imagen, categoria, stock, activo) VALUES
('Funko Pop Spider-Man', 'Figura coleccionable Spider-Man edición especial', 450.00, 'img/productos/funko-spiderman.jpg', 'funko', 15, 1),
('Lego Batman Batmobile', 'Set de Lego Batmobile 1989 con figuras exclusivas', 3200.00, 'img/productos/lego-batmobile.jpg', 'lego', 8, 1),
('Comic Batman: The Killing Joke', 'Edición premium tapa dura del clásico de DC', 680.50, 'img/productos/comic-batman.jpg', 'comic', 12, 1),
('Funko Pop Iron Man', 'Figura coleccionable Iron Man con base especial', 500.00, 'img/productos/funko-ironman.jpg', 'funko', 10, 1),
('Lego Star Wars Millennium Falcon', 'Set Ultimate Collector Series edición especial', 8500.00, 'img/productos/lego-millennium.jpg', 'lego', 3, 1),
('Funko Pop Joker', 'Figura coleccionable del Joker con variante de traje', 480.00, 'img/productos/funko-joker.jpg', 'funko', 18, 1),
('Funko Pop Harry Potter', 'Figura coleccionable Harry Potter con varita mágica', 520.00, 'img/productos/funko-harrypotter.jpg', 'funko', 14, 1),
('Figura Goku Super Saiyan', 'Figura coleccionable Goku Super Saiyan edición anime', 890.00, 'img/productos/figura-goku.jpg', 'figura', 6, 1),
('Figura Darth Vader', 'Figura coleccionable Darth Vader Star Wars premium', 750.00, 'img/productos/darth-vader.jpg', 'figura', 9, 1),
('PlayStation 5', 'Consola PlayStation 5 edición estándar 825GB', 12000.00, 'img/productos/ps5.jpg', 'videojuegos', 5, 1),
('Xbox Series X', 'Consola Xbox Series X 1TB negro', 11000.00, 'img/productos/xbox-series-x.jpg', 'videojuegos', 7, 1),
('Nintendo Switch OLED', 'Consola Nintendo Switch OLED modelo 2023', 8500.00, 'img/productos/nintendo-switch.jpg', 'videojuegos', 10, 1);