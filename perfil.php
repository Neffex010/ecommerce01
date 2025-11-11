<?php
session_start();
include("db.php");

// Verificar si el usuario está logueado
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$pageTitle = "Mi Perfil";
include("includes/header.php");

// Obtener datos del usuario
$stmt = $pdo->prepare("SELECT nombre, email, direccion FROM usuarios WHERE id_usuario = ?");
$stmt->execute([$_SESSION['id_usuario']]);
$usuario = $stmt->fetch();
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h2 class="text-center mb-4">👤 Mi Perfil</h2>
            
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Información Personal</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-sm-3">
                            <strong>Nombre:</strong>
                        </div>
                        <div class="col-sm-9">
                            <?php echo htmlspecialchars($usuario['nombre']); ?>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-sm-3">
                            <strong>Email:</strong>
                        </div>
                        <div class="col-sm-9">
                            <?php echo htmlspecialchars($usuario['email']); ?>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-sm-3">
                            <strong>Dirección:</strong>
                        </div>
                        <div class="col-sm-9">
                            <?php echo htmlspecialchars($usuario['direccion']); ?>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <a href="catalogo.php" class="btn btn-primary me-2">Seguir Comprando</a>
                        <a href="logout.php" class="btn btn-outline-danger">Cerrar Sesión</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>