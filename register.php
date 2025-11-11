<?php
session_start();
include("db.php");

// Si ya está logueado, redirigir
if (isset($_SESSION['id_usuario'])) {
    header("Location: catalogo.php");
    exit;
}

$mensaje = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $direccion = trim($_POST['direccion']);

    if ($nombre && $email && $password && $direccion) {
        // Verificar si el correo ya está registrado
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $mensaje = "⚠️ El correo ya está registrado.";
        } else {
            // Registrar usuario nuevo
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, direccion) VALUES (?, ?, ?, ?)");
            
            if ($stmt->execute([$nombre, $email, $hash, $direccion])) {
                header("Location: index.php?registro=exitoso");
                exit;
            } else {
                $mensaje = "❌ Error al registrar el usuario.";
            }
        }
    } else {
        $mensaje = "❌ Por favor completa todos los campos.";
    }
}

$pageTitle = "Registro de usuario";
include("includes/header.php");
?>

<div class="container py-5" style="max-width: 500px;">
    <h2 class="text-center mb-4">🧾 Crear cuenta</h2>

    <?php if ($mensaje): ?>
        <div class="alert alert-info text-center"><?php echo $mensaje; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Nombre completo</label>
            <input type="text" name="nombre" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Correo electrónico</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Contraseña</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Dirección</label>
            <textarea name="direccion" class="form-control" required></textarea>
        </div>
        <button type="submit" class="btn btn-success w-100">Registrarme</button>
    </form>

    <div class="text-center mt-3">
        <a href="login.php">¿Ya tienes cuenta? Inicia sesión aquí</a>
    </div>
</div>

<?php include("includes/footer.php"); ?>