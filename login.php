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
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if ($email && $password) {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario && password_verify($password, $usuario['password'])) {
            // Guardar datos en sesión
            $_SESSION['id_usuario'] = $usuario['id_usuario'];
            $_SESSION['nombre'] = $usuario['nombre'];

            header("Location: index.php?login=exitoso");
            exit;
        } else {
            $mensaje = "❌ Correo o contraseña incorrectos.";
        }
    } else {
        $mensaje = "⚠️ Ingresa tus datos de acceso.";
    }
}

$pageTitle = "Iniciar sesión";
include("includes/header.php");
?>

<div class="container py-5 login-container">
    <h2 class="text-center mb-4">🔐 Iniciar sesión</h2>

    <?php if ($mensaje): ?>
        <div class="alert alert-danger text-center"><?php echo $mensaje; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Correo electrónico</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Contraseña</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Entrar</button>
    </form>

    <div class="text-center mt-3">
        <a href="register.php">¿No tienes cuenta? Regístrate aquí</a>
    </div>
</div>

<?php include("includes/footer.php"); ?>