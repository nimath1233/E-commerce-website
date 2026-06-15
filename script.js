// Enhanced search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('.search-box input');
    const productBoxes = document.querySelectorAll('.product-container .box, .products-grid .product-card');
    const searchBox = document.querySelector('.search-box');
    const searchIcon = document.querySelector('#search-icon');
    
    // Toggle search box visibility
    searchIcon.addEventListener('click', () => {
        searchBox.classList.toggle('active');
        if (searchBox.classList.contains('active')) {
            searchInput.focus();
        }
    });
    
    // Close search when clicking outside
    document.addEventListener('click', (event) => {
        if (!searchBox.contains(event.target) && event.target !== searchIcon) {
            searchBox.classList.remove('active');
        }
    });
    
    // Perform search on input
    searchInput.addEventListener('input', performSearch);
    
    // Search function
    function performSearch() {
        const searchTerm = searchInput.value.toLowerCase().trim();
        let resultsFound = false;
        
        // If search is empty, show all products
        if (searchTerm === '') {
            productBoxes.forEach(box => {
                box.style.display = 'block';
            });
            return;
        }
        
        // Filter products based on search term
        productBoxes.forEach(box => {
            const titleEl = box.querySelector('h3, .product-title');
            const priceEl = box.querySelector('.content span, .product-price');
            const descEl = box.querySelector('.product-description');
            
            const productName = titleEl ? titleEl.textContent.toLowerCase() : '';
            const productPrice = priceEl ? priceEl.textContent.toLowerCase() : '';
            const productDesc = descEl ? descEl.textContent.toLowerCase() : '';
            
            // Check if product name, price or description contains search term
            if (productName.includes(searchTerm) || productPrice.includes(searchTerm) || productDesc.includes(searchTerm)) {
                box.style.display = 'block';
                resultsFound = true;
            } else {
                box.style.display = 'none';
            }
        });
        
        // Display message if no results found
        let noResultsMessage = document.querySelector('.no-results-message');
        const container = document.querySelector('.product-container, .products-grid');
        
        if (!resultsFound) {
            if (!noResultsMessage && container) {
                noResultsMessage = document.createElement('div');
                noResultsMessage.className = 'no-results-message';
                noResultsMessage.textContent = 'No products found matching your search.';
                noResultsMessage.style.cssText = 'grid-column: 1/-1; text-align: center; padding: 40px; font-size: 1.2rem; color: #888; width: 100%;';
                container.appendChild(noResultsMessage);
            }
        } else if (noResultsMessage) {
            noResultsMessage.remove();
        }
    }
    
    // Search on Enter key press
    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            performSearch();
        }
    });
    
    // Clear search when X button is clicked (optional)
    const searchClearButton = document.createElement('span');
    searchClearButton.className = 'search-clear';
    searchClearButton.innerHTML = '&times;';
    searchClearButton.style.display = 'none';
    searchBox.appendChild(searchClearButton);
    
    searchInput.addEventListener('input', function() {
        searchClearButton.style.display = this.value ? 'block' : 'none';
    });
    
    searchClearButton.addEventListener('click', function() {
        searchInput.value = '';
        searchClearButton.style.display = 'none';
        performSearch();
        searchInput.focus();
    });

    // ****** NAVBAR TOGGLE - IMPROVED VERSION ******
    const menuIcon = document.querySelector('#menu-icon');
    const navbar = document.querySelector('.navbar');

    // Toggle navbar when menu icon is clicked
    menuIcon.addEventListener('click', function() {
        navbar.classList.toggle('active');
        // Close search box when menu is opened
        searchBox.classList.remove('active');
    });

    // Close navbar when clicking outside
    document.addEventListener('click', function(event) {
        const isClickInsideNavbar = navbar.contains(event.target);
        const isClickOnMenuIcon = event.target === menuIcon;
        
        if (!isClickInsideNavbar && !isClickOnMenuIcon && navbar.classList.contains('active')) {
            navbar.classList.remove('active');
        }
    });

    // Close navbar when a nav link is clicked (mobile view)
    const navLinks = document.querySelectorAll('.navbar a');
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            // Only close if in mobile view (menu icon is visible)
            if (window.getComputedStyle(menuIcon).display !== 'none') {
                navbar.classList.remove('active');
            }
        });
    });

    // Set active nav link based on current page
    const currentPage = window.location.pathname.split('/').pop();
    navLinks.forEach(link => {
        const linkPage = link.getAttribute('href');
        if (linkPage === currentPage || 
            (currentPage === '' && linkPage === '#home') || 
            (currentPage === 'index.php' && linkPage === '#home')) {
            link.classList.add('active');
        }
    });
});

// Cart functionality
const cartIcon = document.querySelector('.bx-cart-alt');
const cart = document.querySelector('.cart');
const cartItemsContainer = document.querySelector('.cart-items');
const totalPriceElement = document.querySelector('.total-price');
const checkoutBtn = document.querySelector('.checkout-btn');

// Toggle cart display
cartIcon.addEventListener('click', () => {
    cart.classList.toggle('active');
    if (cart.classList.contains('active')) {
        loadCartItems();
    }
});

// Load cart items from server
function loadCartItems() {
    fetch('cart_api.php', {
        method: 'GET',
        headers: { 'Content-Type': 'application/json' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartBadge(data.count);
            renderCartItems(data.items, data.total);
        } else {
            console.error('Error loading cart:', data.message);
        }
    })
    .catch(error => console.error('Error loading cart:', error));
}

// Render cart items into DOM
function renderCartItems(items, total) {
    cartItemsContainer.innerHTML = '';

    if (items.length === 0) {
        cartItemsContainer.innerHTML = '<li class="empty-cart">Your cart is empty</li>';
        totalPriceElement.innerText = 'Rs. 0';
        return;
    }

    items.forEach(item => {
        const cartItem = document.createElement('li');
        cartItem.classList.add('cart-item');
        cartItem.innerHTML = `
            <img src="${item.image_url}" alt="${item.name}" class="cart-item-img">
            <div class="cart-item-details">
                <h4>${item.name}</h4>
                <p>Rs. ${item.price} x ${item.quantity}</p>
            </div>
            <div class="cart-item-actions">
                <button class="quantity-btn minus" data-id="${item.id}">-</button>
                <span class="quantity">${item.quantity}</span>
                <button class="quantity-btn plus" data-id="${item.id}">+</button>
                <button class="remove-btn" data-id="${item.id}">X</button>
            </div>
        `;
        cartItemsContainer.appendChild(cartItem);
    });

    totalPriceElement.innerText = `Rs. ${total}`;
}

// Event delegation for cart item buttons
cartItemsContainer.addEventListener('click', (event) => {
    const target = event.target;
    const cartItemId = target.dataset.id;

    if (!cartItemId) return;

    if (target.classList.contains('plus')) {
        const quantityElement = target.previousElementSibling;
        let quantity = parseInt(quantityElement.innerText) + 1;
        updateCartItemQuantity(cartItemId, quantity);
    }

    if (target.classList.contains('minus')) {
        const quantityElement = target.nextElementSibling;
        let quantity = parseInt(quantityElement.innerText) - 1;
        if (quantity >= 1) {
            updateCartItemQuantity(cartItemId, quantity);
        }
    }

    if (target.classList.contains('remove-btn')) {
        removeCartItem(cartItemId);
    }
});

// Update cart item quantity
function updateCartItemQuantity(cartItemId, quantity) {
    fetch('cart_api.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ cart_item_id: cartItemId, quantity })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadCartItems();
        } else {
            console.error('Error updating cart:', data.message);
        }
    })
    .catch(error => console.error('Error updating cart:', error));
}

// Remove item from cart
function removeCartItem(cartItemId) {
    fetch('cart_api.php', {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ cart_item_id: cartItemId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadCartItems();
        } else {
            console.error('Error removing item:', data.message);
        }
    })
    .catch(error => console.error('Error removing item:', error));
}

// Add to cart functionality
document.addEventListener('DOMContentLoaded', () => {
    const addToCartButtons = document.querySelectorAll('.add-to-cart');
    addToCartButtons.forEach(button => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const productId = button.dataset.id;

            fetch('cart_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, quantity: 1 })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Item added to cart!', 'success');
                    updateCartBadge(data.count);
                    if (cart.classList.contains('active')) {
                        loadCartItems();
                    }
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error adding to cart:', error);
                showNotification('Error adding to cart', 'error');
            });
        });
    });
});

// Open checkout page when clicking checkout button in cart
if (checkoutBtn) {
    checkoutBtn.addEventListener('click', () => {
        const total = totalPriceElement.innerText.replace('Rs.', '').trim();
        if (parseInt(total) === 0 || total === '0') {
            showNotification('Your cart is empty', 'error');
            return;
        }
        
        // Redirect to checkout page
        window.location.href = 'checkout_page.php';
    });
}

// Show notification
function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    document.body.appendChild(notification);

    setTimeout(() => { notification.classList.add('show'); }, 100);
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => { notification.remove(); }, 300);
    }, 3000);
}

// Update cart badge count
function updateCartBadge(count) {
    let badge = document.querySelector('.cart-badge');
    if (!badge && count > 0) {
        badge = document.createElement('span');
        badge.className = 'cart-badge';
        cartIcon.appendChild(badge);
    }

    if (badge) {
        if (count > 0) {
            badge.textContent = count;
        } else {
            badge.remove();
        }
    }
}

// Add to cart with AJAX
document.addEventListener('DOMContentLoaded', function() {
    // Select all add-to-cart buttons
    const addToCartButtons = document.querySelectorAll('.add-to-cart');

    addToCartButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault();  // Prevent page reload

            const productId = this.getAttribute('data-id');

            // Optional: You could store price/name in data attributes too, or fetch them dynamically.
            const productBox = this.closest('.box');
            const name = productBox.querySelector('h3').textContent;
            const priceText = productBox.querySelector('.content span').textContent;
            const price = priceText.replace('Rs.', '').trim(); // Remove Rs.

            // Send AJAX request
            fetch('index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `cart_action=add&product_id=${productId}&name=${encodeURIComponent(name)}&price=${price}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
                    // Optionally refresh cart count
                    updateCartCount();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        });
    });

    function updateCartCount() {
        fetch('index.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'cart_action=get'
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const cartLink = document.querySelector('a[href="checkout.php"]');
                const totalQuantity = Object.values(data.cart).reduce((sum, item) => sum + parseInt(item.quantity), 0);
                cartLink.innerHTML = `🛒 Cart (${totalQuantity})`;
            }
        });
    }
});

// Image slider functionality with pause on tab inactive and manual controls
let slideIndex = 1;
let slideTimeout;

function plusSlides(n) {
    clearTimeout(slideTimeout);
    showSlides(slideIndex += n);
}

function currentSlide(n) {
    clearTimeout(slideTimeout);
    showSlides(slideIndex = n);
}

function showSlides(n) {
    const slides = document.getElementsByClassName("mySlides");
    const dots = document.getElementsByClassName("dot");
    if (slides.length === 0) return;
    
    // Determine new slide index
    if (n === undefined) {
        slideIndex++;
    } else {
        slideIndex = n;
    }
    
    if (slideIndex > slides.length) { slideIndex = 1; }
    if (slideIndex < 1) { slideIndex = slides.length; }
    
    // Hide all slides
    for (let i = 0; i < slides.length; i++) {
        slides[i].style.display = "none";
    }
    
    // Clear active status on all dots
    for (let i = 0; i < dots.length; i++) {
        dots[i].classList.remove("active-dot");
    }
    
    // Display current slide and active dot
    slides[slideIndex - 1].style.display = "block";
    if (dots.length > 0) {
        dots[slideIndex - 1].classList.add("active-dot");
    }
    
    // Set auto slide timer
    slideTimeout = setTimeout(() => { showSlides(); }, 4000);
}

// Bind to window for global access
window.plusSlides = plusSlides;
window.currentSlide = currentSlide;

document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        clearTimeout(slideTimeout);
    } else {
        showSlides(slideIndex);
    }
});

// Initialize year in footer
document.getElementById('year').textContent = new Date().getFullYear();

// Initialize slider and cart on page load
window.onload = function() {
    showSlides(1);
    loadCartItems();
};