CREATE DATABASE IF NOT EXISTS hotel_sumaq
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE hotel_sumaq;

CREATE TABLE roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    clave VARCHAR(255) NOT NULL,
    id_rol INT NOT NULL,
    estado ENUM('Activo','Inactivo') DEFAULT 'Activo',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_rol) REFERENCES roles(id_rol)
);

CREATE TABLE clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    dni VARCHAR(20) NOT NULL UNIQUE,
    telefono VARCHAR(20),
    email VARCHAR(120),
    puntos INT DEFAULT 0,
    estado ENUM('Activo','Inactivo') DEFAULT 'Activo',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE habitaciones (
    id_habitacion INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(10) NOT NULL UNIQUE,
    tipo VARCHAR(50) NOT NULL,
    capacidad INT NOT NULL,
    precio_noche DECIMAL(10,2) NOT NULL,
    estado ENUM('Disponible','Ocupada','Reservada','Limpieza','Mantenimiento') DEFAULT 'Disponible'
);

CREATE TABLE reservas (
    id_reserva INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    id_habitacion INT NOT NULL,
    fecha_ingreso DATE NOT NULL,
    fecha_salida DATE NOT NULL,
    cantidad_personas INT NOT NULL,
    estado ENUM('Reservada','Check-in','Finalizada','Cancelada') DEFAULT 'Reservada',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente),
    FOREIGN KEY (id_habitacion) REFERENCES habitaciones(id_habitacion)
);

CREATE TABLE pagos (
    id_pago INT AUTO_INCREMENT PRIMARY KEY,
    id_reserva INT NOT NULL,
    monto_total DECIMAL(10,2) NOT NULL,
    descuento DECIMAL(10,2) DEFAULT 0,
    monto_final DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('Efectivo','Tarjeta','Yape','Plin','Transferencia') NOT NULL,
    estado ENUM('Pagado','Pendiente','Reembolsado') DEFAULT 'Pagado',
    fecha_pago TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_reserva) REFERENCES reservas(id_reserva)
);

CREATE TABLE boletas (
    id_boleta INT AUTO_INCREMENT PRIMARY KEY,
    id_pago INT NOT NULL,
    numero_boleta VARCHAR(30) NOT NULL UNIQUE,
    fecha_emision TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_pago) REFERENCES pagos(id_pago)
);

CREATE TABLE mantenimientos (
    id_mantenimiento INT AUTO_INCREMENT PRIMARY KEY,
    id_habitacion INT NOT NULL,
    descripcion TEXT NOT NULL,
    fecha_programada DATE NOT NULL,
    fecha_fin DATE,
    estado ENUM('Pendiente','En proceso','Finalizado') DEFAULT 'Pendiente',
    FOREIGN KEY (id_habitacion) REFERENCES habitaciones(id_habitacion)
);

CREATE TABLE reembolsos (
    id_reembolso INT AUTO_INCREMENT PRIMARY KEY,
    id_pago INT NOT NULL,
    motivo TEXT NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    estado ENUM('Pendiente','Aprobado','Rechazado') DEFAULT 'Pendiente',
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pago) REFERENCES pagos(id_pago)
);

CREATE TABLE empleados (
    id_empleado INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    dni VARCHAR(20) NOT NULL UNIQUE,
    cargo VARCHAR(80) NOT NULL,
    telefono VARCHAR(20),
    email VARCHAR(120),
    estado ENUM('Activo','Inactivo') DEFAULT 'Activo',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO roles(nombre) VALUES
('Administrador'),
('Recepcionista'),
('Cliente');

INSERT INTO habitaciones(numero, tipo, capacidad, precio_noche, estado) VALUES
('101', 'Simple', 1, 60.00, 'Disponible'),
('102', 'Doble', 2, 100.00, 'Disponible'),
('103', 'Matrimonial', 2, 130.00, 'Ocupada'),
('104', 'Simple', 1, 60.00, 'Disponible'),
('201', 'Simple', 1, 60.00, 'Disponible'),
('202', 'Simple', 1, 60.00, 'Ocupada'),
('203', 'Simple', 1, 60.00, 'Disponible'),
('204', 'Simple', 1, 60.00, 'Limpieza'),
('301', 'Simple', 1, 60.00, 'Mantenimiento'),
('302', 'Simple', 1, 60.00, 'Disponible'),
('303', 'Simple', 1, 60.00, 'Ocupada'),
('304', 'Matrimonial', 2, 130.00, 'Ocupada');

USE hotel_sumaq;

CREATE TABLE IF NOT EXISTS parametros_hotel (
    id_parametro INT AUTO_INCREMENT PRIMARY KEY,
    nombre_hotel VARCHAR(150) NOT NULL DEFAULT 'Hotel Sumaq',
    moneda VARCHAR(10) NOT NULL DEFAULT 'PEN',
    impuesto DECIMAL(5,2) NOT NULL DEFAULT 18.00,
    hora_checkin TIME NOT NULL DEFAULT '14:00:00',
    hora_checkout TIME NOT NULL DEFAULT '12:00:00',
    politica_cancelacion TEXT,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO parametros_hotel (
    id_parametro,
    nombre_hotel,
    moneda,
    impuesto,
    hora_checkin,
    hora_checkout,
    politica_cancelacion
)
VALUES (
    1,
    'Hotel Sumaq',
    'PEN',
    18.00,
    '14:00:00',
    '12:00:00',
    'Las cancelaciones deben realizarse con al menos 24 horas de anticipación.'
)
ON DUPLICATE KEY UPDATE
    nombre_hotel = nombre_hotel;