<?php
require_once 'classes/Biblioteca.php';

// Instanciar la clase Biblioteca
$biblioteca = new Biblioteca();

// Obtener la acción
$action = $_GET['action'] ?? 'libros';

// =========================
// ACCIONES POST
// =========================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Crear libro
    if ($action === 'crear_libro') {

        $libro = new Libro(
            $_POST['titulo'],
            $_POST['autor'],
            $_POST['isbn'],
            $_POST['cantidad']
        );

        $biblioteca->agregarLibro($libro);

        header('Location: index.php');
        exit;
    }

    // Editar libro
    if ($action === 'editar_libro') {

        $id = $_POST['id'];

        $datos = [
            'titulo' => $_POST['titulo'],
            'autor' => $_POST['autor'],
            'isbn' => $_POST['isbn'],
            'cantidad' => $_POST['cantidad']
        ];

        $biblioteca->editarLibro($id, $datos);

        header('Location: index.php');
        exit;
    }

    // Crear usuario
    if ($action === 'crear_usuario') {

        $usuario = new Usuario(
            $_POST['nombre'],
            $_POST['email'],
            $_POST['telefono']
        );

        $biblioteca->agregarUsuario($usuario);

        header('Location: index.php?action=usuarios');
        exit;
    }

    // Editar usuario
    if ($action === 'editar_usuario') {

        $id = $_POST['id'];

        $datos = [
            'nombre' => $_POST['nombre'],
            'email' => $_POST['email'],
            'telefono' => $_POST['telefono']
        ];

        $biblioteca->editarUsuario($id, $datos);

        header('Location: index.php?action=usuarios');
        exit;
    }
}


// =========================
// ACCIONES GET
// =========================

// Eliminar libro
if ($action === 'eliminar_libro') {

    $biblioteca->eliminarLibro($_GET['id']);

    header('Location: index.php');
    exit;
}

// Eliminar usuario
if ($action === 'eliminar_usuario') {

    $biblioteca->eliminarUsuario($_GET['id']);

    header('Location: index.php?action=usuarios');
    exit;
}

// Prestar libro
if ($action === 'prestar') {

    $biblioteca->prestarLibro(
        $_GET['libro_id'],
        $_GET['usuario_id']
    );

    header('Location: index.php?action=prestamos');
    exit;
}

// Devolver libro
if ($action === 'devolver') {

    $biblioteca->devolverLibro($_GET['id']);

    header('Location: index.php?action=prestamos');
    exit;
}


// =========================
// OBTENER DATOS
// =========================

$libros = $biblioteca->obtenerLibros();
$usuarios = $biblioteca->obtenerUsuarios();
$prestamos = $biblioteca->obtenerPrestamosActivos();


// =========================
// DATOS PARA EDITAR
// =========================

$libroEditar = null;
$usuarioEditar = null;

if ($action === 'editar_libro_form') {
    $libroEditar = $biblioteca->buscarLibro($_GET['id']);
}

if ($action === 'editar_usuario_form') {

    foreach ($usuarios as $usuario) {

        if ($usuario['id'] == $_GET['id']) {
            $usuarioEditar = $usuario;
            break;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sistema de Gestión de Biblioteca</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f4f6f8;
            color: #333;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 20px;
        }

        h1 {
            text-align: center;
            color: #2c3e50;
        }

        h2 {
            color: #34495e;
            margin-top: 30px;
        }

        nav {
            background: #2c3e50;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            text-align: center;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin: 0 10px;
            font-weight: bold;
        }

        nav a:hover {
            text-decoration: underline;
        }

        .form-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        input,
        select {
            width: 100%;
            padding: 10px;
            margin: 8px 0 15px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            background: #3498db;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #2980b9;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            margin-bottom: 30px;
        }

        th,
        td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #34495e;
            color: white;
        }

        tr:nth-child(even) {
            background: #f8f9fa;
        }

        .acciones a {
            margin-right: 8px;
            text-decoration: none;
        }

        .editar {
            color: #2980b9;
        }

        .eliminar {
            color: #e74c3c;
        }

        .prestar {
            color: #27ae60;
        }

        .devolver {
            color: #e67e22;
        }

        .mensaje {
            background: #d4edda;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>📚 Biblioteca Mini-App</h1>

    <nav>

        <a href="index.php">📖 Libros</a>

        <a href="index.php?action=usuarios">👤 Usuarios</a>

        <a href="index.php?action=prestamos">🔄 Préstamos</a>

    </nav>


    <!-- ========================= -->
    <!-- LIBROS -->
    <!-- ========================= -->

    <?php if ($action === 'libros' || $action === 'crear_libro' || $action === 'editar_libro_form'): ?>

        <h2>📚 Gestión de Libros</h2>

        <div class="form-container">

            <h3>
                <?= $libroEditar ? 'Editar libro' : 'Agregar nuevo libro' ?>
            </h3>

            <form method="POST"
                  action="index.php?action=<?= $libroEditar ? 'editar_libro' : 'crear_libro' ?>">

                <?php if ($libroEditar): ?>

                    <input type="hidden"
                           name="id"
                           value="<?= $libroEditar['id'] ?>">

                <?php endif; ?>


                <label>Título:</label>

                <input
                    type="text"
                    name="titulo"
                    required
                    value="<?= htmlspecialchars($libroEditar['titulo'] ?? '') ?>"
                >


                <label>Autor:</label>

                <input
                    type="text"
                    name="autor"
                    required
                    value="<?= htmlspecialchars($libroEditar['autor'] ?? '') ?>"
                >


                <label>ISBN:</label>

                <input
                    type="text"
                    name="isbn"
                    required
                    value="<?= htmlspecialchars($libroEditar['isbn'] ?? '') ?>"
                >


                <label>Cantidad:</label>

                <input
                    type="number"
                    name="cantidad"
                    min="0"
                    required
                    value="<?= $libroEditar['cantidad'] ?? 1 ?>"
                >


                <button type="submit">

                    <?= $libroEditar ? 'Actualizar libro' : 'Agregar libro' ?>

                </button>

            </form>

        </div>


        <h2>Lista de libros</h2>

        <table>

            <thead>

                <tr>

                    <th>ID</th>
                    <th>Título</th>
                    <th>Autor</th>
                    <th>ISBN</th>
                    <th>Cantidad</th>
                    <th>Acciones</th>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($libros as $libro): ?>

                    <tr>

                        <td><?= $libro['id'] ?></td>

                        <td><?= htmlspecialchars($libro['titulo']) ?></td>

                        <td><?= htmlspecialchars($libro['autor']) ?></td>

                        <td><?= htmlspecialchars($libro['isbn']) ?></td>

                        <td><?= $libro['cantidad'] ?></td>

                        <td class="acciones">

                            <a class="editar"
                               href="index.php?action=editar_libro_form&id=<?= $libro['id'] ?>">
                                Editar
                            </a>

                            <a class="eliminar"
                               href="index.php?action=eliminar_libro&id=<?= $libro['id'] ?>"
                               onclick="return confirm('¿Eliminar este libro?')">
                                Eliminar
                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>


    <!-- ========================= -->
    <!-- USUARIOS -->
    <!-- ========================= -->

    <?php if ($action === 'usuarios' || $action === 'crear_usuario' || $action === 'editar_usuario_form'): ?>

        <h2>👤 Gestión de Usuarios</h2>

        <div class="form-container">

            <h3>
                <?= $usuarioEditar ? 'Editar usuario' : 'Agregar usuario' ?>
            </h3>

            <form method="POST"
                  action="index.php?action=<?= $usuarioEditar ? 'editar_usuario' : 'crear_usuario' ?>">

                <?php if ($usuarioEditar): ?>

                    <input type="hidden"
                           name="id"
                           value="<?= $usuarioEditar['id'] ?>">

                <?php endif; ?>


                <label>Nombre:</label>

                <input
                    type="text"
                    name="nombre"
                    required
                    value="<?= htmlspecialchars($usuarioEditar['nombre'] ?? '') ?>"
                >


                <label>Email:</label>

                <input
                    type="email"
                    name="email"
                    required
                    value="<?= htmlspecialchars($usuarioEditar['email'] ?? '') ?>"
                >


                <label>Teléfono:</label>

                <input
                    type="text"
                    name="telefono"
                    required
                    value="<?= htmlspecialchars($usuarioEditar['telefono'] ?? '') ?>"
                >


                <button type="submit">

                    <?= $usuarioEditar ? 'Actualizar usuario' : 'Agregar usuario' ?>

                </button>

            </form>

        </div>


        <h2>Lista de usuarios</h2>

        <table>

            <thead>

                <tr>

                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Acciones</th>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($usuarios as $usuario): ?>

                    <tr>

                        <td><?= $usuario['id'] ?></td>

                        <td><?= htmlspecialchars($usuario['nombre']) ?></td>

                        <td><?= htmlspecialchars($usuario['email']) ?></td>

                        <td><?= htmlspecialchars($usuario['telefono']) ?></td>

                        <td class="acciones">

                            <a class="editar"
                               href="index.php?action=editar_usuario_form&id=<?= $usuario['id'] ?>">
                                Editar
                            </a>

                            <a class="eliminar"
                               href="index.php?action=eliminar_usuario&id=<?= $usuario['id'] ?>"
                               onclick="return confirm('¿Eliminar este usuario?')">
                                Eliminar
                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>


    <!-- ========================= -->
    <!-- PRÉSTAMOS -->
    <!-- ========================= -->

    <?php if ($action === 'prestamos'): ?>

        <h2>🔄 Préstamos activos</h2>


        <div class="form-container">

            <h3>Registrar préstamo</h3>

            <form method="GET" action="index.php">

                <input type="hidden"
                       name="action"
                       value="prestar">


                <label>Libro:</label>

                <select name="libro_id" required>

                    <option value="">Seleccione un libro</option>

                    <?php foreach ($libros as $libro): ?>

                        <?php if ($libro['cantidad'] > 0): ?>

                            <option value="<?= $libro['id'] ?>">

                                <?= htmlspecialchars($libro['titulo']) ?>

                                (Disponible: <?= $libro['cantidad'] ?>)

                            </option>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </select>


                <label>Usuario:</label>

                <select name="usuario_id" required>

                    <option value="">Seleccione un usuario</option>

                    <?php foreach ($usuarios as $usuario): ?>

                        <option value="<?= $usuario['id'] ?>">

                            <?= htmlspecialchars($usuario['nombre']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>


                <button type="submit">
                    Prestar libro
                </button>

            </form>

        </div>


        <h2>Préstamos activos</h2>

        <table>

            <thead>

                <tr>

                    <th>ID</th>
                    <th>Libro</th>
                    <th>Usuario</th>
                    <th>Fecha préstamo</th>
                    <th>Estado</th>
                    <th>Acción</th>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($prestamos as $prestamo): ?>

                    <tr>

                        <td><?= $prestamo['id'] ?></td>

                        <td><?= htmlspecialchars($prestamo['titulo']) ?></td>

                        <td><?= htmlspecialchars($prestamo['nombre']) ?></td>

                        <td><?= $prestamo['fecha_prestamo'] ?></td>

                        <td><?= htmlspecialchars($prestamo['estado']) ?></td>

                        <td>

                            <a class="devolver"
                               href="index.php?action=devolver&id=<?= $prestamo['id'] ?>"
                               onclick="return confirm('¿Registrar devolución?')">

                                Devolver

                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</div>

</body>
</html>