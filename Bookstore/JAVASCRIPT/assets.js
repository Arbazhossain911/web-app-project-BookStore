// Bookstore Application JavaScript

document.addEventListener("DOMContentLoaded", function() {
    console.log("Bookstore App Loaded");
    
    // Initialize tooltips if using Bootstrap
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Add smooth scrolling
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });

    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});

// Function to add item to cart via AJAX (optional enhancement)
function addToCartAjax(bookId) {
    const qty = document.querySelector(`input[name="qty[${bookId}]"]`)?.value || 1;
    
    fetch('/User/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `book_id=${bookId}&qty=${qty}`
    })
    .then(response => {
        if (response.ok) {
            alert('Book added to cart!');
            // Optionally refresh cart count
        }
    })
    .catch(error => console.error('Error:', error));
}

// Confirm before deleting items
function confirmDelete(message = 'Are you sure?') {
    return confirm(message);
}

// Format price display
function formatPrice(price) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(price);
}
