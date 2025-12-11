// Form validation
document.addEventListener('DOMContentLoaded', function() {
    // Validate login forms
    const loginForms = document.querySelectorAll('form');
    
    loginForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            let firstInvalidField = null;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    if (!firstInvalidField) {
                        firstInvalidField = field;
                    }
                    field.style.borderColor = '#dc3545';
                } else {
                    field.style.borderColor = '#ddd';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                if (firstInvalidField) {
                    firstInvalidField.focus();
                }
            }
        });
    });
    
    // Password confirmation validation
    const passwordFields = document.querySelectorAll('input[type="password"]');
    passwordFields.forEach(field => {
        field.addEventListener('blur', function() {
            const confirmPassword = document.getElementById('confirm_password');
            if (confirmPassword && this.id === 'password') {
                if (confirmPassword.value && this.value !== confirmPassword.value) {
                    alert('Passwords do not match!');
                }
            }
        });
    });
    
    // Cart quantity validation
    const quantityInputs = document.querySelectorAll('input[name="quantity"]');
    quantityInputs.forEach(input => {
        input.addEventListener('change', function() {
            const max = parseInt(this.getAttribute('max'));
            const min = parseInt(this.getAttribute('min'));
            const value = parseInt(this.value);
            
            if (value > max) {
                this.value = max;
                alert(`Maximum quantity is ${max}`);
            } else if (value < min) {
                this.value = min;
                alert(`Minimum quantity is ${min}`);
            }
        });
    });
    
    // Payment method selection
    const paymentMethods = document.querySelectorAll('input[name="payment_method"]');
    paymentMethods.forEach(method => {
        method.addEventListener('change', function() {
            // You can add specific logic for each payment method here
            console.log('Selected payment method:', this.value);
        });
    });
    
    // Auto-format phone number
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 10) {
                value = value.substring(0, 10);
            }
            
            if (value.length > 6) {
                value = value.substring(0, 3) + '-' + 
                        value.substring(3, 6) + '-' + 
                        value.substring(6);
            } else if (value.length > 3) {
                value = value.substring(0, 3) + '-' + 
                        value.substring(3);
            }
            
            this.value = value;
        });
    });
});

// Alert functions
function showAlert(message, type = 'error') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert ${type}`;
    alertDiv.textContent = message;
    
    // Insert at the beginning of the body
    document.body.insertBefore(alertDiv, document.body.firstChild);
    
    // Remove after 5 seconds
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// Cart functions
function updateCartQuantity(cartId, newQuantity) {
    // Send AJAX request to update cart quantity
    const formData = new FormData();
    formData.append('cart_id', cartId);
    formData.append('quantity', newQuantity);
    
    fetch('update_cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            showAlert('Failed to update cart');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Network error');
    });
}

// Checkout validation
function validateCheckout() {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
    if (!paymentMethod) {
        showAlert('Please select a payment method');
        return false;
    }
    
    // Simulate payment processing animation
    const submitBtn = document.querySelector('.btn-pay');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Processing...';
    submitBtn.disabled = true;
    
    return true;
}