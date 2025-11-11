<?php
session_start();
include("db.php");

// Verificar si el usuario está logueado
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$pageTitle = "Mis Pedidos";
include("includes/header.php");

// Mostrar mensaje de éxito si existe
if (isset($_SESSION['mensaje_exito'])) {
    echo '<div class="alert alert-success alert-dismissible fade show text-center" role="alert">
            <h4 class="alert-heading">🎉 ¡Pedido Completado!</h4>
            <p class="mb-0">' . $_SESSION['mensaje_exito'] . '</p>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>';
    unset($_SESSION['mensaje_exito']);
}

// Obtener pedidos del usuario
$stmt = $pdo->prepare("
    SELECT p.id_pedido, p.fecha_pedido as fecha, p.total, p.estado 
    FROM pedidos p 
    WHERE p.id_usuario = ? 
    ORDER BY p.fecha_pedido DESC
");
$stmt->execute([$_SESSION['id_usuario']]);
$pedidos = $stmt->fetchAll();
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <h2 class="text-center mb-4">📦 Mis Pedidos</h2>
            
            <?php if (empty($pedidos)): ?>
                <div class="alert alert-info text-center">
                    <h5>No tienes pedidos realizados</h5>
                    <p>¡Explora nuestro catálogo y realiza tu primer pedido!</p>
                    <a href="catalogo.php" class="btn btn-primary">Ver Catálogo</a>
                </div>
            <?php else: ?>
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">Historial de Pedidos</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th># Pedido</th>
                                        <th>Fecha</th>
                                        <th>Total</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pedidos as $pedido): ?>
                                    <tr>
                                        <td>#<?php echo $pedido['id_pedido']; ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($pedido['fecha'])); ?></td>
                                        <td>$<?php echo number_format($pedido['total'], 2); ?></td>
                                        <td>
                                            <span class="badge 
                                                <?php 
                                                switch($pedido['estado']) {
                                                    case 'pendiente': 
                                                        echo 'bg-warning'; 
                                                        break;
                                                    case 'pagado': 
                                                        echo 'bg-success'; 
                                                        break;
                                                    case 'cancelado': 
                                                        echo 'bg-danger'; 
                                                        break;
                                                    default: 
                                                        echo 'bg-secondary';
                                                }
                                                ?>">
                                                <?php echo ucfirst($pedido['estado']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="detalle_pedido.php?id=<?php echo $pedido['id_pedido']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye me-1"></i>Ver Detalle
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Estadísticas rápidas -->
                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="card text-center bg-primary text-white">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo count($pedidos); ?></h5>
                                <p class="card-text">Total Pedidos</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center bg-success text-white">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <?php 
                                    $pedidos_pagados = array_filter($pedidos, function($pedido) {
                                        return $pedido['estado'] === 'pagado';
                                    });
                                    echo count($pedidos_pagados); 
                                    ?>
                                </h5>
                                <p class="card-text">Pedidos Pagados</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center bg-info text-white">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <?php 
                                    $total_gastado = array_sum(array_column($pedidos, 'total'));
                                    echo '$' . number_format($total_gastado, 2); 
                                    ?>
                                </h5>
                                <p class="card-text">Total Gastado</p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>