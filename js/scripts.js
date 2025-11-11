// Funciones generales del e-commerce
document.addEventListener('DOMContentLoaded', function() {
    // Confirmación para acciones destructivas
    initConfirmations();
    
    // Animaciones de productos
    initProductAnimations();
    
    // Validación de formularios
    initFormValidations();
    
    // Efectos visuales
    initVisualEffects();
});

function initConfirmations() {
    // Confirmación para vaciar carrito
    const emptyCartBtn = document.querySelector('a[href*="empty=1"]');
    if (emptyCartBtn) {
        emptyCartBtn.addEventListener('click', function(e) {
            if (!confirm('¿Estás seguro de que quieres vaciar el carrito?')) {
                e.preventDefault();
            }
        });
    }

    // Confirmación para eliminar producto del carrito
    const removeButtons = document.querySelectorAll('a[href*="remove="]');
    removeButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('¿Eliminar este producto del carrito?')) {
                e.preventDefault();
            }
        });
    });
}

function initProductAnimations() {
    const productCards = document.querySelectorAll('.product-preview, .card');
    productCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.transition = 'all 0.3s ease';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
}

function initFormValidations() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let valid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.classList.add('is-invalid');
                    
                    // Crear mensaje de error si no existe
                    if (!field.nextElementSibling || !field.nextElementSibling.classList.contains('invalid-feedback')) {
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'invalid-feedback';
                        errorDiv.textContent = 'Este campo es obligatorio';
                        field.parentNode.appendChild(errorDiv);
                    }
                } else {
                    field.classList.remove('is-invalid');
                    field.classList.add('is-valid');
                }
            });
            
            if (!valid) {
                e.preventDefault();
                // Mostrar alerta general
                if (!document.querySelector('.form-error-alert')) {
                    const alert = document.createElement('div');
                    alert.className = 'alert alert-danger form-error-alert mt-3';
                    alert.textContent = 'Por favor, completa todos los campos requeridos.';
                    this.prepend(alert);
                }
            }
        });

        // Limpiar validación al escribir
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid', 'is-valid');
                const errorAlert = document.querySelector('.form-error-alert');
                if (errorAlert) {
                    errorAlert.remove();
                }
            });
        });
    });
}

function initVisualEffects() {
    // Efecto de carga para imágenes
    const images = document.querySelectorAll('img');
    images.forEach(img => {
        img.addEventListener('load', function() {
            this.style.opacity = '1';
        });
        img.style.opacity = '0';
        img.style.transition = 'opacity 0.3s ease';
    });

    // Smooth scroll para enlaces internos
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// Función para mostrar notificaciones
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = `
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
    `;
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// Función para actualizar contador del carrito
function updateCartCounter(count) {
    const counter = document.querySelector('.carrito-badge');
    if (counter) {
        counter.textContent = count;
        counter.style.display = count > 0 ? 'inline-block' : 'none';
    }
}