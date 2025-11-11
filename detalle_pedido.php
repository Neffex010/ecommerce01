<?php
session_start();
include("db.php");

// Verificar si el usuario está logueado
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

// Verificar que se haya proporcionado un ID de pedido
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: pedidos.php");
    exit;
}

$id_pedido = $_GET['id'];
$id_usuario = $_SESSION['id_usuario'];

// Obtener información del pedido - SIN COMENTARIOS HTML EN SQL
$stmt = $pdo->prepare("
    SELECT p.*, u.nombre, u.email 
    FROM pedidos p 
    INNER JOIN usuarios u ON p.id_usuario = u.id_usuario
    WHERE p.id_pedido = ? AND p.id_usuario = ?
");
$stmt->execute([$id_pedido, $id_usuario]);
$pedido = $stmt->fetch();

// Verificar que el pedido existe y pertenece al usuario
if (!$pedido) {
    header("Location: pedidos.php");
    exit;
}

// Obtener items del pedido - SIN COMENTARIOS HTML EN SQL
$stmt_items = $pdo->prepare("
    SELECT 
        dp.*, 
        p.nombre,
        p.imagen,
        dp.precio_unitario,
        dp.cantidad,
        dp.subtotal
    FROM detalle_pedido dp 
    INNER JOIN productos p ON dp.id_producto = p.id
    WHERE dp.id_pedido = ?
");
$stmt_items->execute([$id_pedido]);
$items = $stmt_items->fetchAll();

$pageTitle = "Detalle del Pedido #" . $pedido['id_pedido'];
include("includes/header.php");
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <h2 class="text-center mb-4">📋 Detalle del Pedido</h2>
            
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Pedido #<?php echo $pedido['id_pedido']; ?></h5>
                </div>
                <div class="card-body">
                    <!-- Información del pedido -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6>Información del Pedido</h6>
                            <p><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])); ?></p>
                            <p><strong>Estado:</strong> 
                                <span class="badge 
                                    <?php 
                                    switch($pedido['estado']) {
                                        case 'pendiente': echo 'bg-warning'; break;
                                        case 'pagado': echo 'bg-success'; break;
                                        case 'cancelado': echo 'bg-danger'; break;
                                        default: echo 'bg-secondary';
                                    }
                                    ?>">
                                    <?php echo ucfirst($pedido['estado']); ?>
                                </span>
                            </p>
                            <p><strong>Total:</strong> $<?php echo number_format($pedido['total'], 2); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Información del Cliente</h6>
                            <p><strong>Nombre:</strong> <?php echo htmlspecialchars($pedido['nombre']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($pedido['email']); ?></p>
                            
                            <h6 class="mt-3">Dirección de Envío</h6>
                            <p><?php echo nl2br(htmlspecialchars($pedido['direccion_envio'])); ?></p>
                            
                            <?php if (!empty($pedido['card_brand'])): ?>
                            <h6 class="mt-3">Información de Pago</h6>
                            <p><strong>Tarjeta:</strong> <?php echo htmlspecialchars($pedido['card_brand']); ?> ****<?php echo htmlspecialchars($pedido['card_last4']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Items del pedido -->
                    <?php if (!empty($items)): ?>
                    <h6>Productos del Pedido</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Producto</th>
                                    <th>Precio Unitario</th>
                                    <th>Cantidad</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if (!empty($item['imagen'])): ?>
                                            <img src="<?php echo htmlspecialchars($item['imagen']); ?>" 
                                                 alt="<?php echo htmlspecialchars($item['nombre']); ?>" 
                                                 class="img-thumbnail me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                            <?php endif; ?>
                                            <div>
                                                <div><?php echo htmlspecialchars($item['nombre']); ?></div>
                                                <small class="text-muted">ID: <?php echo $item['id_producto']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>$<?php echo number_format($item['precio_unitario'], 2); ?></td>
                                    <td><?php echo $item['cantidad']; ?></td>
                                    <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="table-active">
                                    <td colspan="3" class="text-end"><strong>Total del Pedido:</strong></td>
                                    <td><strong>$<?php echo number_format($pedido['total'], 2); ?></strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-warning text-center">
                        <h6>No se encontraron productos en este pedido</h6>
                        <p class="mb-0">Si crees que esto es un error, por favor contacta con soporte.</p>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="pedidos.php" class="btn btn-secondary">← Volver a Mis Pedidos</a>
                        
                        <?php if ($pedido['estado'] === 'pendiente'): ?>
                        <div>
                            <a href="procesar_pago.php?pedido=<?php echo $pedido['id_pedido']; ?>" class="btn btn-success">Pagar Ahora</a>
                            <a href="cancelar_pedido.php?id=<?php echo $pedido['id_pedido']; ?>" class="btn btn-outline-danger" 
                               onclick="return confirm('¿Estás seguro de que quieres cancelar este pedido?')">Cancelar Pedido</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>