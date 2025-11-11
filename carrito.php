<?php
session_start();
include("db.php");

// Headers para evitar caché
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Inicializar carrito en sesión si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// --- AGREGAR PRODUCTO AL CARRITO ---
if (isset($_GET['add'])) {
    $id_producto = (int) $_GET['add'];

    // Verificar si el producto existe y tiene stock
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ? AND stock > 0");
    $stmt->execute([$id_producto]);
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($producto) {
        // Verificar stock disponible
        $cantidad_actual = $_SESSION['carrito'][$id_producto]['cantidad'] ?? 0;
        
        if ($cantidad_actual < $producto['stock']) {
            // Si ya está en el carrito, aumenta la cantidad
            if (isset($_SESSION['carrito'][$id_producto])) {
                $_SESSION['carrito'][$id_producto]['cantidad']++;
            } else {
                $_SESSION['carrito'][$id_producto] = [
                    'nombre' => $producto['nombre'],
                    'precio' => $producto['precio'],
                    'imagen' => $producto['imagen'],
                    'categoria' => $producto['categoria'],
                    'cantidad' => 1,
                    'stock' => $producto['stock'] // Guardar stock para validaciones
                ];
            }
            
            $_SESSION['mensaje_carrito'] = "✅ " . $producto['nombre'] . " agregado al carrito";
            $_SESSION['tipo_mensaje'] = 'success';
        } else {
            $_SESSION['mensaje_carrito'] = "❌ No hay suficiente stock de " . $producto['nombre'];
            $_SESSION['tipo_mensaje'] = 'danger';
        }
    } else {
        $_SESSION['mensaje_carrito'] = "❌ Producto no disponible";
        $_SESSION['tipo_mensaje'] = 'danger';
    }

    header("Location: " . ($_GET['from'] ?? 'carrito.php'));
    exit;
}

// --- ELIMINAR PRODUCTO INDIVIDUAL ---
if (isset($_GET['remove'])) {
    $id_producto = (int) $_GET['remove'];
    if (isset($_SESSION['carrito'][$id_producto])) {
        $nombre_producto = $_SESSION['carrito'][$id_producto]['nombre'];
        unset($_SESSION['carrito'][$id_producto]);
        $_SESSION['mensaje_carrito'] = "🗑️ " . $nombre_producto . " eliminado del carrito";
        $_SESSION['tipo_mensaje'] = 'warning';
    }
    header("Location: carrito.php");
    exit;
}

// --- ACTUALIZAR CANTIDAD ---
if (isset($_POST['actualizar_cantidad'])) {
    $id_producto = (int) $_POST['id_producto'];
    $nueva_cantidad = (int) $_POST['cantidad'];
    
    if (isset($_SESSION['carrito'][$id_producto])) {
        // Verificar stock antes de actualizar
        $stmt = $pdo->prepare("SELECT stock FROM productos WHERE id = ?");
        $stmt->execute([$id_producto]);
        $stock_disponible = $stmt->fetchColumn();
        
        if ($nueva_cantidad > 0 && $nueva_cantidad <= $stock_disponible) {
            $_SESSION['carrito'][$id_producto]['cantidad'] = $nueva_cantidad;
            $_SESSION['mensaje_carrito'] = "✅ Cantidad actualizada";
            $_SESSION['tipo_mensaje'] = 'success';
        } elseif ($nueva_cantidad > $stock_disponible) {
            $_SESSION['mensaje_carrito'] = "❌ No hay suficiente stock. Máximo disponible: " . $stock_disponible;
            $_SESSION['tipo_mensaje'] = 'danger';
            // Ajustar al máximo disponible
            $_SESSION['carrito'][$id_producto]['cantidad'] = $stock_disponible;
        } else {
            unset($_SESSION['carrito'][$id_producto]);
            $_SESSION['mensaje_carrito'] = "🗑️ Producto eliminado del carrito";
            $_SESSION['tipo_mensaje'] = 'warning';
        }
    }
    header("Location: carrito.php");
    exit;
}

// --- VACIAR CARRITO ---
if (isset($_GET['empty'])) {
    if (!empty($_SESSION['carrito'])) {
        $_SESSION['mensaje_carrito'] = "🗑️ Carrito vaciado";
        $_SESSION['tipo_mensaje'] = 'warning';
    }
    unset($_SESSION['carrito']);
    header("Location: carrito.php");
    exit;
}

$pageTitle = "Carrito de Compras";
include("includes/header.php");

// Mostrar mensajes del carrito
if (isset($_SESSION['mensaje_carrito'])) {
    $tipo = $_SESSION['tipo_mensaje'] ?? 'info';
    echo '<div class="alert alert-' . $tipo . ' alert-dismissible fade show text-center" role="alert">
            ' . $_SESSION['mensaje_carrito'] . '
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>';
    unset($_SESSION['mensaje_carrito'], $_SESSION['tipo_mensaje']);
}
?>

<div class="container py-5 text-light cart-container">
    <h2 class="text-center mb-4">🛒 Carrito de Compras</h2>

    <?php if (empty($_SESSION['carrito'])): ?>
        <div class="alert alert-warning text-center">
            <h5 class="text-dark">Tu carrito está vacío</h5>
            <p class="text-dark">¡Descubre nuestros increíbles productos geek!</p>
        </div>
        <div class="text-center">
            <a href="catalogo.php" class="btn btn-primary btn-lg">Explorar Catálogo</a>
        </div>

    <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Productos en el carrito</h5>
                        <span class="badge bg-warning text-dark"><?php echo count($_SESSION['carrito']); ?> productos</span>
                    </div>
                    <div class="card-body text-light">
                        <?php 
                        $total = 0;
                        foreach ($_SESSION['carrito'] as $id => $producto): 
                            $subtotal = $producto['precio'] * $producto['cantidad'];
                            $total += $subtotal;
                            
                            // Verificar stock actual
                            $stmt = $pdo->prepare("SELECT stock FROM productos WHERE id = ?");
                            $stmt->execute([$id]);
                            $stock_actual = $stmt->fetchColumn();
                        ?>
                        <div class="row align-items-center mb-4 pb-4 border-bottom">
                            <div class="col-md-2">
                                <?php
                                // Timestamp único para evitar caché
                                $timestamp = time();
                                $ruta_imagen = $producto['imagen'] . '?t=' . $timestamp;
                                ?>
                                <img src="<?php echo htmlspecialchars($ruta_imagen); ?>" 
                                     alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                                     class="img-fluid rounded" 
                                     style="width: 80px; height: 80px; object-fit: cover;"
                                     onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAiIGhlaWdodD0iODAiIHZpZXdCb3g9IjAgMCA4MCA4MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjgwIiBoZWlnaHQ9IjgwIiBmaWxsPSIjMkQzNzQ4Ii8+CjxwYXRoIGQ9Ik00MCA0MEM0Mi4yMDkxIDQwIDQ0IDQxLjc5MDkgNDQgNDRDNDQgNDYuMjA5MSA0Mi4yMDkxIDQ4IDQwIDQ4QzM3Ljc5MDkgNDggMzYgNDYuMjA5MSAzNiA0NEMzNiA0MS43OTA5IDM3Ljc5MDkgNDAgNDAgNDBaTTQ4IDI0VjM2TDUyIDQwTDUyIDU2SDI4VjQwTDMyIDM2TDM2IDI0SDE2VjY0SDY0VjI0SDRaIiBmaWxsPSIjNEE1NTY4Ii8+Cjwvc3ZnPgo='; this.alt='Imagen no disponible';">
                            </div>
                            <div class="col-md-4">
                                <h6 class="mb-1 text-light"><?php echo htmlspecialchars($producto['nombre']); ?></h6>
                                <small class="text-light">Categoría: <?php echo htmlspecialchars($producto['categoria']); ?></small>
                                <p class="mb-0 text-warning fw-bold">$<?php echo number_format($producto['precio'], 2); ?></p>
                                <?php if ($producto['cantidad'] > $stock_actual): ?>
                                    <small class="text-danger">Stock disponible: <?php echo $stock_actual; ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <div class="producto-actions">
                                    <div class="cantidad-controls">
                                        <form method="POST" class="d-flex align-items-center">
                                            <input type="hidden" name="id_producto" value="<?php echo $id; ?>">
                                            <div class="cantidad-input-container">
                                                <button type="button" class="btn btn-outline-light btn-sm decrementar" 
                                                        data-id="<?php echo $id; ?>">-</button>
                                                <input type="number" name="cantidad" 
                                                       value="<?php echo $producto['cantidad']; ?>" 
                                                       min="1" max="<?php echo min(10, $stock_actual); ?>"
                                                       class="form-control form-control-sm text-center bg-dark text-light">
                                                <button type="button" class="btn btn-outline-light btn-sm incrementar" 
                                                        data-id="<?php echo $id; ?>" 
                                                        data-max="<?php echo min(10, $stock_actual); ?>">+</button>
                                            </div>
                                            <button type="submit" name="actualizar_cantidad" 
                                                    class="btn btn-success btn-sm btn-actualizar ms-2"
                                                    title="Actualizar cantidad">
                                                ✓
                                            </button>
                                        </form>
                                    </div>
                                    <div class="eliminar-container">
                                        <a href="carrito.php?remove=<?php echo $id; ?>" 
                                           class="btn btn-outline-danger btn-sm btn-eliminar" 
                                           title="Eliminar producto"
                                           onclick="return confirm('¿Eliminar este producto del carrito?')">
                                            ×
                                        </a>
                                    </div>
                                </div>
                                <small class="text-light d-block mt-1 text-center">Máx: <?php echo min(10, $stock_actual); ?></small>
                            </div>
                            <div class="col-md-2 text-center">
                                <h6 class="text-warning">$<?php echo number_format($subtotal, 2); ?></h6>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm sticky-top">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Resumen del pedido</h5>
                    </div>
                    <div class="card-body text-light">
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-light">Subtotal:</span>
                            <span class="text-light">$<?php echo number_format($total, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-light">Envío:</span>
                            <span class="text-success">Gratis</span>
                        </div>
                        <hr class="bg-light">
                        <div class="d-flex justify-content-between mb-4">
                            <strong class="text-light">Total:</strong>
                            <strong class="text-warning h5">$<?php echo number_format($total, 2); ?></strong>
                        </div>
                        
                        <?php if (isset($_SESSION['id_usuario'])): ?>
                            <a href="checkout.php" class="btn btn-success w-100 btn-lg mb-3">
                                🚀 Proceder al pago
                            </a>
                        <?php else: ?>
                            <div class="alert alert-warning text-center">
                                <small class="text-dark">💡 Inicia sesión para completar tu compra</small>
                            </div>
                            <a href="login.php?redirect=carrito" class="btn btn-primary w-100 mb-2">Iniciar sesión</a>
                            <a href="register.php" class="btn btn-outline-light w-100">Crear cuenta</a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card shadow-sm mt-4">
                    <div class="card-body text-center bg-dark text-light">
                        <h6 class="text-light">Acciones</h6>
                        <div class="d-grid gap-2">
                            <a href="catalogo.php" class="btn btn-outline-light">
                                ← Seguir comprando
                            </a>
                            <a href="carrito.php?empty=1" class="btn btn-outline-danger" 
                               onclick="return confirm('¿Estás seguro de vaciar todo el carrito?')">
                                🗑️ Vaciar carrito
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Incrementar cantidad
    document.querySelectorAll('.incrementar').forEach(button => {
        button.addEventListener('click', function() {
            const input = this.parentElement.querySelector('input[name="cantidad"]');
            const max = parseInt(this.dataset.max);
            if (parseInt(input.value) < max) {
                input.value = parseInt(input.value) + 1;
            } else {
                alert('Has alcanzado el máximo disponible');
            }
        });
    });

    // Decrementar cantidad
    document.querySelectorAll('.decrementar').forEach(button => {
        button.addEventListener('click', function() {
            const input = this.parentElement.querySelector('input[name="cantidad"]');
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
            }
        });
    });

    // Validación de cantidad
    document.querySelectorAll('input[name="cantidad"]').forEach(input => {
        input.addEventListener('change', function() {
            const max = parseInt(this.max);
            if (this.value < 1) this.value = 1;
            if (this.value > max) {
                this.value = max;
                alert('No puedes agregar más de ' + max + ' unidades');
            }
        });
    });

    // Forzar recarga de imágenes (solución adicional)
    setTimeout(function() {
        document.querySelectorAll('img').forEach(img => {
            if (img.src && !img.src.includes('?')) {
                img.src = img.src + '&force=' + new Date().getTime();
            } else if (img.src) {
                img.src = img.src.split('?')[0] + '?force=' + new Date().getTime();
            }
        });
    }, 100);
});
</script>

<?php include("includes/footer.php"); ?>