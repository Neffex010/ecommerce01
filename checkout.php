<?php
session_start();
include("db.php");

// Headers para evitar caché
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Si el carrito está vacío, redirige
if (empty($_SESSION['carrito'])) {
    header("Location: catalogo.php");
    exit;
}

// Verificar si el usuario está logueado
if (!isset($_SESSION['id_usuario'])) {
    $_SESSION['redirect_to'] = 'checkout.php';
    header("Location: login.php");
    exit;
}

// Obtener datos del usuario
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
$stmt->execute([$_SESSION['id_usuario']]);
$usuario = $stmt->fetch();

// Calcular totales
$subtotal = 0;
foreach ($_SESSION['carrito'] as $producto) {
    $subtotal += $producto['precio'] * $producto['cantidad'];
}

$iva_porcentaje = 16; // IVA del 16%
$iva_monto = $subtotal * ($iva_porcentaje / 100);
$total = $subtotal + $iva_monto;

// Función para simular procesamiento de tarjeta - SIEMPRE APROBADA
function simularProcesamientoTarjeta($numero_tarjeta, $monto) {
    // Simular delay de procesamiento (1.5 segundos)
    usleep(1500000);
    
    // SIEMPRE retornar true (aprobado)
    return true;
}

// Procesar el pedido si se envía el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validar datos de tarjeta si se seleccionó ese método
        if ($_POST['metodo_pago'] === 'tarjeta') {
            $numero_tarjeta = str_replace(' ', '', $_POST['numero_tarjeta']);
            $fecha_expiracion = $_POST['fecha_expiracion'];
            $cvv = $_POST['cvv'];
            $nombre_titular = $_POST['nombre_titular'];
            
            // Validaciones básicas
            if (strlen($numero_tarjeta) !== 16 || !is_numeric($numero_tarjeta)) {
                throw new Exception("Número de tarjeta inválido. Debe tener 16 dígitos.");
            }
            
            if (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $fecha_expiracion)) {
                throw new Exception("Fecha de expiración inválida (use formato MM/AA)");
            }
            
            if (strlen($cvv) !== 3 || !is_numeric($cvv)) {
                throw new Exception("CVV inválido (debe tener 3 dígitos)");
            }
            
            if (empty($nombre_titular) || strlen(trim($nombre_titular)) < 3) {
                throw new Exception("Nombre del titular es requerido");
            }
            
            // Simular procesamiento de pago - SIEMPRE EXITOSO
            $procesamiento_exitoso = simularProcesamientoTarjeta($numero_tarjeta, $total);
            
            // Esta condición siempre será true, pero la mantenemos por estructura
            if (!$procesamiento_exitoso) {
                throw new Exception("El pago fue rechazado por el banco. Verifique sus datos o use otro método de pago.");
            }
        }

        // Iniciar transacción - SOLO después de las validaciones
        $pdo->beginTransaction();

        // Insertar pedido
        $stmt = $pdo->prepare("INSERT INTO pedidos (id_usuario, total, estado, direccion_envio) VALUES (?, ?, 'pagado', ?)");
        $stmt->execute([$_SESSION['id_usuario'], $total, $usuario['direccion']]);
        $id_pedido = $pdo->lastInsertId();

        // Insertar detalles
        $stmtDetalle = $pdo->prepare("
            INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario, subtotal)
            VALUES (?, ?, ?, ?, ?)
        ");

        foreach ($_SESSION['carrito'] as $id_producto => $producto) {
            $subtotal_producto = $producto['precio'] * $producto['cantidad'];
            $stmtDetalle->execute([
                $id_pedido, 
                $id_producto, 
                $producto['cantidad'], 
                $producto['precio'], 
                $subtotal_producto
            ]);
        }

        // Insertar pago - USANDO LAS COLUMNAS CORRECTAS DE TU BD
        $stmtPago = $pdo->prepare("
            INSERT INTO pagos (id_pedido, metodo, metodo_pago, monto, estado)
            VALUES (?, ?, ?, ?, 'completado')
        ");
        
        $metodo_pago = $_POST['metodo_pago'];
        $stmtPago->execute([$id_pedido, $metodo_pago, $metodo_pago, $total]);

        // Confirmar transacción
        $pdo->commit();

        // Generar referencia para mostrar al usuario (pero no guardarla en BD)
        $referencia_pago = 'PAY-' . time() . '-' . rand(1000, 9999);
        
        // Guardar mensaje de éxito en sesión - MEJORADO
        $_SESSION['mensaje_exito'] = "✅ Tu pedido #<strong>$id_pedido</strong> ha sido procesado exitosamente.<br>
                              💳 Método de pago: " . ucfirst($metodo_pago) . "<br>
                              📦 Estado: <span class='badge bg-success'>Pagado</span><br>
                              📧 Recibirás un correo de confirmación shortly.";
        
        // Vaciar carrito y redirigir con éxito
        unset($_SESSION['carrito']);
        header("Location: pedidos.php");
        exit;

    } catch (Exception $e) {
        // Solo hacer rollback si hay una transacción activa
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "❌ " . $e->getMessage();
    }
}

$pageTitle = "Finalizar compra";
include("includes/header.php");
?>

<div class="container py-5 text-light">
    <h2 class="text-center mb-4">💳 Finalizar compra</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger text-center"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="row">
        <!-- Resumen del pedido -->
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">📦 Resumen del pedido</h5>
                </div>
                <div class="card-body text-light">
                    <?php foreach ($_SESSION['carrito'] as $id => $producto): 
                        $subtotal_producto = $producto['precio'] * $producto['cantidad'];
                        $timestamp = time(); // Timestamp único para evitar caché
                        $ruta_imagen = $producto['imagen'] . '?t=' . $timestamp;
                    ?>
                    <div class="row align-items-center mb-3">
                        <div class="col-2">
                            <img src="<?php echo htmlspecialchars($ruta_imagen); ?>" 
                                 alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                                 class="img-fluid rounded" 
                                 style="width: 60px; height: 60px; object-fit: cover;"
                                 onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjYwIiBoZWlnaHQ9IjYwIiBmaWxsPSIjMkQzNzQ4Ii8+CjxwYXRoIGQ9Ik0zMCAzMEMzMi4yMDkxIDMwIDM0IDMxLjc5MDkgMzQgMzRDMzQgMzYuMjA5MSAzMi4yMDkxIDM4IDMwIDM4QzI3Ljc5MDkgMzggMjYgMzYuMjA5MSAyNiAzNEMyNiAzMS43OTA5IDI3Ljc5MDkgMzAgMzAgMzBaTTM2IDE4VjI3TDQwIDMxTDQwIDQySDIwVjMxTDI0IDI3TDI4IDE4SDhWNDhINTJWMThINloiIGZpbGw9IiM0QTU1NjgiLz4KPC9zdmc+Cg=='; this.alt='Imagen no disponible';">
                        </div>
                        <div class="col-6">
                            <h6 class="mb-1 text-light"><?php echo htmlspecialchars($producto['nombre']); ?></h6>
                            <small class="text-light">Cantidad: <?php echo $producto['cantidad']; ?></small>
                            <br>
                            <small class="text-light">Precio unitario: $<?php echo number_format($producto['precio'], 2); ?></small>
                        </div>
                        <div class="col-4 text-end">
                            <span class="text-warning fw-bold">$<?php echo number_format($subtotal_producto, 2); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <hr class="bg-light">
                    <!-- Desglose de precios -->
                    <div class="row mb-2">
                        <div class="col-6">
                            <strong class="text-light">Subtotal:</strong>
                        </div>
                        <div class="col-6 text-end">
                            <span class="text-light">$<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-6">
                            <strong class="text-light">IVA (<?php echo $iva_porcentaje; ?>%):</strong>
                        </div>
                        <div class="col-6 text-end">
                            <span class="text-light">$<?php echo number_format($iva_monto, 2); ?></span>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-6">
                            <strong class="text-light">Envío:</strong>
                        </div>
                        <div class="col-6 text-end">
                            <span class="text-success">Gratis</span>
                        </div>
                    </div>
                    <hr class="bg-light">
                    <div class="row">
                        <div class="col-6">
                            <strong class="h5 text-light">Total:</strong>
                        </div>
                        <div class="col-6 text-end">
                            <h4 class="text-warning mb-0">$<?php echo number_format($total, 2); ?></h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Información de envío -->
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">🏠 Dirección de envío</h5>
                </div>
                <div class="card-body text-light">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong class="text-light">Nombre:</strong>
                            <p class="text-light"><?php echo htmlspecialchars($usuario['nombre']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong class="text-light">Email:</strong>
                            <p class="text-light"><?php echo htmlspecialchars($usuario['email']); ?></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <strong class="text-light">Dirección:</strong>
                            <p class="text-light"><?php echo htmlspecialchars($usuario['direccion']); ?></p>
                        </div>
                    </div>
                    <div class="alert alert-secondary">
                        <small class="text-dark">ℹ️ Los productos serán enviados a esta dirección. Si necesitas cambiarla, actualiza tu perfil.</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Método de pago -->
        <div class="col-lg-4">
            <form method="POST" id="checkoutForm">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">💳 Método de pago</h5>
                    </div>
                    <div class="card-body text-light">
                        <div class="mb-4">
                            <!-- Tarjeta de crédito/débito -->
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="metodo_pago" id="tarjeta" value="tarjeta" checked>
                                <label class="form-check-label text-light" for="tarjeta">
                                    <i class="fas fa-credit-card me-2"></i>Tarjeta de crédito/débito
                                </label>
                            </div>
                            <div id="tarjeta-info" class="ps-4 mb-3 border-start border-3 border-primary">
                                <div class="mb-3">
                                    <label class="form-label small text-light">Nombre del titular</label>
                                    <input type="text" name="nombre_titular" class="form-control form-control-sm bg-dark text-light" 
                                           placeholder="Como aparece en la tarjeta" value="Juan Pérez García" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small text-light">Número de tarjeta</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="numero_tarjeta" class="form-control bg-dark text-light" 
                                               placeholder="1234 5678 9012 3456" maxlength="19" value="4111 1111 1111 1111" required>
                                        <span class="input-group-text bg-dark text-light">
                                            <i class="fab fa-cc-visa text-primary"></i>
                                        </span>
                                    </div>
                                    <small class="text-muted">Todas las tarjetas serán aprobadas en modo prueba</small>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <label class="form-label small text-light">Fecha expiración</label>
                                        <input type="text" name="fecha_expiracion" class="form-control form-control-sm bg-dark text-light" 
                                               placeholder="MM/AA" maxlength="5" value="12/28" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-light">CVV</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="cvv" class="form-control bg-dark text-light" 
                                                   placeholder="123" maxlength="3" value="123" required>
                                            <span class="input-group-text bg-dark text-light" data-bs-toggle="tooltip" 
                                                  title="Los 3 dígitos en el reverso de tu tarjeta">
                                                <i class="fas fa-question-circle"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Mensaje actualizado -->
                                <div class="alert alert-success small">
                                    <strong class="text-dark">✅ Modo prueba activado</strong>
                                    <div class="mt-1">
                                        <small class="text-dark">Todas las transacciones serán aprobadas automáticamente.</small>
                                    </div>
                                </div>
                            </div>

                            <!-- PayPal -->
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="metodo_pago" id="paypal" value="paypal">
                                <label class="form-check-label text-light" for="paypal">
                                    <i class="fab fa-paypal me-2 text-primary"></i>PayPal
                                </label>
                            </div>
                            <div id="paypal-info" class="ps-4 mb-3 border-start border-3 border-primary" style="display: none;">
                                <div class="alert alert-secondary small">
                                    <span class="text-dark">Serás redirigido a PayPal para completar tu pago de manera segura.</span>
                                </div>
                            </div>

                            <!-- Transferencia bancaria -->
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="metodo_pago" id="transferencia" value="transferencia">
                                <label class="form-check-label text-light" for="transferencia">
                                    <i class="fas fa-university me-2"></i>Transferencia bancaria
                                </label>
                            </div>
                            <div id="transferencia-info" class="ps-4 mb-3 border-start border-3 border-primary" style="display: none;">
                                <div class="small text-light">
                                    <strong>Datos para transferencia:</strong><br>
                                    Banco: Geekerath Bank<br>
                                    CLABE: 1234 5678 9012 3456 78<br>
                                    Beneficiario: Geekerath Store S.A. de C.V.<br>
                                    <small class="text-light">Envía el comprobante a: pagos@geekerath.com</small>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-warning small">
                            <strong class="text-dark">🔒 Pago 100% seguro</strong>
                            <ul class="mb-0 mt-2 text-dark">
                                <li>Tus datos están protegidos con encriptación SSL</li>
                                <li>No almacenamos información de tu tarjeta</li>
                                <li>Procesado por nuestro sistema seguro de pagos</li>
                            </ul>
                        </div>

                        <button type="submit" class="btn btn-success w-100 btn-lg mt-3" id="confirmarPago">
                            <i class="fas fa-lock me-2"></i>
                            Pagar $<?php echo number_format($total, 2); ?>
                        </button>
                        
                        <div class="text-center mt-2">
                            <small class="text-muted">
                                <i class="fas fa-shield-alt me-1"></i>
                                Transacción segura • SSL encriptado
                            </small>
                        </div>
                        
                        <a href="carrito.php" class="btn btn-outline-light w-100 mt-3">
                            <i class="fas fa-arrow-left me-2"></i>Volver al carrito
                        </a>
                    </div>
                </div>
            </form>

            <!-- Información de contacto -->
            <div class="card shadow-sm mt-4">
                <div class="card-body text-center bg-dark text-light">
                    <h6 class="text-light"><i class="fas fa-headset me-2"></i>¿Necesitas ayuda?</h6>
                    <p class="text-light small mb-2">Estamos aquí para ayudarte</p>
                    <div class="d-flex justify-content-center gap-3">
                        <small class="text-light"><i class="fas fa-envelope me-1"></i>info@geekerath.com</small>
                        <small class="text-light"><i class="fas fa-phone me-1"></i>+1 (555) 123-4567</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mostrar/ocultar información de métodos de pago
    const metodosPago = document.querySelectorAll('input[name="metodo_pago"]');
    const tarjetaInfo = document.getElementById('tarjeta-info');
    const paypalInfo = document.getElementById('paypal-info');
    const transferenciaInfo = document.getElementById('transferencia-info');
    
    function mostrarInfoMetodoPago() {
        // Ocultar todos primero
        tarjetaInfo.style.display = 'none';
        paypalInfo.style.display = 'none';
        transferenciaInfo.style.display = 'none';
        
        // Mostrar el seleccionado
        const metodoSeleccionado = document.querySelector('input[name="metodo_pago"]:checked').value;
        
        switch(metodoSeleccionado) {
            case 'tarjeta':
                tarjetaInfo.style.display = 'block';
                break;
            case 'paypal':
                paypalInfo.style.display = 'block';
                break;
            case 'transferencia':
                transferenciaInfo.style.display = 'block';
                break;
        }
    }
    
    // Event listeners para cambios en métodos de pago
    metodosPago.forEach(metodo => {
        metodo.addEventListener('change', mostrarInfoMetodoPago);
    });
    
    // Mostrar información inicial
    mostrarInfoMetodoPago();
    
    // Formatear número de tarjeta
    const numeroTarjeta = document.querySelector('input[name="numero_tarjeta"]');
    if (numeroTarjeta) {
        numeroTarjeta.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formattedValue = value.match(/.{1,4}/g)?.join(' ');
            if (formattedValue) {
                e.target.value = formattedValue;
            }
        });
    }
    
    // Formatear fecha de expiración
    const fechaExpiracion = document.querySelector('input[name="fecha_expiracion"]');
    if (fechaExpiracion) {
        fechaExpiracion.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });
    }
    
    // Solo números para CVV
    const cvv = document.querySelector('input[name="cvv"]');
    if (cvv) {
        cvv.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/\D/g, '');
        });
    }
    
    // Simular procesamiento de pago con animación
    const checkoutForm = document.getElementById('checkoutForm');
    const confirmarPago = document.getElementById('confirmarPago');
    
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            const metodoPago = document.querySelector('input[name="metodo_pago"]:checked').value;
            const total = <?php echo $total; ?>;
            
            if (metodoPago === 'tarjeta') {
                // Validaciones básicas en frontend
                const numeroTarjeta = document.querySelector('input[name="numero_tarjeta"]').value.replace(/\s/g, '');
                const fechaExpiracion = document.querySelector('input[name="fecha_expiracion"]').value;
                const cvv = document.querySelector('input[name="cvv"]').value;
                const nombreTitular = document.querySelector('input[name="nombre_titular"]').value;
                
                if (numeroTarjeta.length !== 16) {
                    alert('❌ El número de tarjeta debe tener 16 dígitos');
                    e.preventDefault();
                    return;
                }
                
                if (!/^(0[1-9]|1[0-2])\/([0-9]{2})$/.test(fechaExpiracion)) {
                    alert('❌ Formato de fecha inválido. Use MM/AA');
                    e.preventDefault();
                    return;
                }
                
                if (cvv.length !== 3) {
                    alert('❌ El CVV debe tener 3 dígitos');
                    e.preventDefault();
                    return;
                }
                
                if (nombreTitular.trim().length < 3) {
                    alert('❌ Ingrese el nombre del titular de la tarjeta');
                    e.preventDefault();
                    return;
                }
            }
            
            let mensaje = `¿Confirmar pago de $${total.toFixed(2)}?\n\n`;
            
            switch(metodoPago) {
                case 'tarjeta':
                    mensaje += '💳 Tarjeta de crédito/débito\n';
                    mensaje += '✅ Transacción en modo prueba - Siempre aprobada';
                    break;
                case 'paypal':
                    mensaje += '📧 PayPal\n';
                    mensaje += 'Serás redirigido a PayPal para completar el pago.';
                    break;
                case 'transferencia':
                    mensaje += '🏦 Transferencia bancaria\n';
                    mensaje += 'Recuerda enviar el comprobante de transferencia.';
                    break;
            }
            
            if (!confirm(mensaje)) {
                e.preventDefault();
            } else {
                // Mostrar loading
                confirmarPago.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Procesando pago...';
                confirmarPago.disabled = true;
                
                // Mostrar mensaje de confirmación adicional
                setTimeout(() => {
                    alert('🎉 ¡Pago procesado exitosamente! Serás redirigido a tus pedidos.');
                }, 2000);
            }
        });
    }

    // Forzar recarga de imágenes
    setTimeout(function() {
        document.querySelectorAll('img').forEach(img => {
            if (img.src && !img.src.includes('?')) {
                img.src = img.src + '&force=' + new Date().getTime();
            } else if (img.src) {
                const baseSrc = img.src.split('?')[0];
                img.src = baseSrc + '?force=' + new Date().getTime();
            }
        });
    }, 100);

    // Tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php include("includes/footer.php"); ?>