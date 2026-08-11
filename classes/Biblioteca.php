<?php

require_once 'Database.php';
require_once 'Libro.php';
require_once 'Usuario.php';
require_once 'Prestamo.php';

class Biblioteca {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    // =========================
    // Gestión de Libros
    // =========================

    public function agregarLibro(Libro $libro) {
        $sql = "INSERT INTO libros (titulo, autor, isbn, cantidad)
                VALUES (:titulo, :autor, :isbn, :cantidad)";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':titulo', $libro->getTitulo());
        $stmt->bindValue(':autor', $libro->getAutor());
        $stmt->bindValue(':isbn', $libro->getIsbn());
        $stmt->bindValue(':cantidad', $libro->getCantidad(), PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function editarLibro($id, $nuevosDatos) {
        $sql = "UPDATE libros
                SET titulo = :titulo,
                    autor = :autor,
                    isbn = :isbn,
                    cantidad = :cantidad
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':titulo', $nuevosDatos['titulo']);
        $stmt->bindValue(':autor', $nuevosDatos['autor']);
        $stmt->bindValue(':isbn', $nuevosDatos['isbn']);
        $stmt->bindValue(':cantidad', $nuevosDatos['cantidad'], PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function eliminarLibro($id) {
        $sql = "DELETE FROM libros WHERE id = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function obtenerLibros() {
        $sql = "SELECT * FROM libros ORDER BY id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarLibro($id) {
        $sql = "SELECT * FROM libros WHERE id = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    // =========================
    // Gestión de Usuarios
    // =========================

    public function agregarUsuario(Usuario $usuario) {
        $sql = "INSERT INTO usuarios (nombre, email, telefono)
                VALUES (:nombre, :email, :telefono)";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':nombre', $usuario->getNombre());
        $stmt->bindValue(':email', $usuario->getEmail());
        $stmt->bindValue(':telefono', $usuario->getTelefono());

        return $stmt->execute();
    }

    public function editarUsuario($id, $nuevosDatos) {
        $sql = "UPDATE usuarios
                SET nombre = :nombre,
                    email = :email,
                    telefono = :telefono
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':nombre', $nuevosDatos['nombre']);
        $stmt->bindValue(':email', $nuevosDatos['email']);
        $stmt->bindValue(':telefono', $nuevosDatos['telefono']);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function eliminarUsuario($id) {
        $sql = "DELETE FROM usuarios WHERE id = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function obtenerUsuarios() {
        $sql = "SELECT * FROM usuarios ORDER BY id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // =========================
    // Gestión de Préstamos
    // =========================

    public function prestarLibro($libro_id, $usuario_id) {

        try {
            // Comenzamos una transacción
            $this->conn->beginTransaction();

            // Verificar que el libro exista y tenga disponibilidad
            $sql = "SELECT cantidad
                    FROM libros
                    WHERE id = :libro_id
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':libro_id', $libro_id, PDO::PARAM_INT);
            $stmt->execute();

            $libro = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$libro) {
                throw new Exception("El libro no existe.");
            }

            if ($libro['cantidad'] <= 0) {
                throw new Exception("No hay ejemplares disponibles.");
            }

            // Verificar que el usuario exista
            $sql = "SELECT id
                    FROM usuarios
                    WHERE id = :usuario_id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':usuario_id', $usuario_id, PDO::PARAM_INT);
            $stmt->execute();

            if (!$stmt->fetch()) {
                throw new Exception("El usuario no existe.");
            }

            // Crear el préstamo
            $sql = "INSERT INTO prestamos
                    (libro_id, usuario_id, fecha_prestamo, estado)
                    VALUES (:libro_id, :usuario_id, CURDATE(), 'activo')";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':libro_id', $libro_id, PDO::PARAM_INT);
            $stmt->bindValue(':usuario_id', $usuario_id, PDO::PARAM_INT);
            $stmt->execute();

            // Disminuir cantidad disponible
            $sql = "UPDATE libros
                    SET cantidad = cantidad - 1
                    WHERE id = :libro_id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':libro_id', $libro_id, PDO::PARAM_INT);
            $stmt->execute();

            // Confirmar todos los cambios
            $this->conn->commit();

            return true;

        } catch (Exception $e) {

            // Si algo falla, deshacer todos los cambios
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            return false;
        }
    }


    public function devolverLibro($prestamo_id) {

        try {
            $this->conn->beginTransaction();

            // Buscar el préstamo activo
            $sql = "SELECT libro_id
                    FROM prestamos
                    WHERE id = :prestamo_id
                    AND estado = 'activo'
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':prestamo_id', $prestamo_id, PDO::PARAM_INT);
            $stmt->execute();

            $prestamo = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$prestamo) {
                throw new Exception("El préstamo no existe o ya fue devuelto.");
            }

            // Actualizar préstamo
            $sql = "UPDATE prestamos
                    SET fecha_devolucion = CURDATE(),
                        estado = 'devuelto'
                    WHERE id = :prestamo_id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':prestamo_id', $prestamo_id, PDO::PARAM_INT);
            $stmt->execute();

            // Aumentar cantidad del libro
            $sql = "UPDATE libros
                    SET cantidad = cantidad + 1
                    WHERE id = :libro_id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':libro_id', $prestamo['libro_id'], PDO::PARAM_INT);
            $stmt->execute();

            $this->conn->commit();

            return true;

        } catch (Exception $e) {

            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            return false;
        }
    }


    public function obtenerPrestamosActivos() {
        $sql = "SELECT
                    prestamos.id,
                    prestamos.libro_id,
                    prestamos.usuario_id,
                    prestamos.fecha_prestamo,
                    prestamos.fecha_devolucion,
                    prestamos.estado,
                    libros.titulo,
                    usuarios.nombre
                FROM prestamos
                INNER JOIN libros
                    ON prestamos.libro_id = libros.id
                INNER JOIN usuarios
                    ON prestamos.usuario_id = usuarios.id
                WHERE prestamos.estado = 'activo'
                ORDER BY prestamos.id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}