const cart = new Map();
const cartItems = document.getElementById('cart-items');
const cartTotal = document.getElementById('cart-total');
const cartData = document.getElementById('cart-data');
const checkoutButton = document.getElementById('checkout-button');

function money(value) {
    return 'KSh ' + Number(value).toFixed(2);
}
function renderCart() {
    let total = 0;
    if (cart.size === 0) {
        cartItems.innerHTML = '<p class="muted">Choose a product to add it to the cart.</p>';
    } else {
        cartItems.innerHTML = '';
        cart.forEach((item, id) => {
            const line = item.price * item.quantity;
            total += line;
            const row = document.createElement('div');
            row.className = 'cart-item';
            const info = document.createElement('div');
            const name = document.createElement('strong');
            name.textContent = item.name;
            const sub = document.createElement('small');
            sub.textContent = `${money(item.price)} each`;
            info.append(name, sub);
            const controls = document.createElement('div');
            controls.className = 'quantity-controls';
            const minus = document.createElement('button');
            minus.type = 'button'; minus.textContent = '−'; minus.setAttribute('aria-label', 'Decrease quantity');
            minus.addEventListener('click', () => changeQuantity(id, -1));
            const quantity = document.createElement('span');
            quantity.textContent = item.quantity;
            const plus = document.createElement('button');
            plus.type = 'button'; plus.textContent = '+'; plus.setAttribute('aria-label', 'Increase quantity');
            plus.addEventListener('click', () => changeQuantity(id, 1));
            const amount = document.createElement('b');
            amount.textContent = money(line);
            controls.append(minus, quantity, plus);
            row.append(info, controls, amount);
            cartItems.append(row);
        });
    }
    cartTotal.textContent = money(total);
    cartData.value = JSON.stringify(Array.from(cart.values()).map(i => ({id:i.id, quantity:i.quantity})));
    checkoutButton.disabled = cart.size === 0;
}
function changeQuantity(id, delta) {
    const item = cart.get(id);
    if (!item) return;
    item.quantity += delta;
    if (item.quantity <= 0) cart.delete(id);
    if (item.quantity > item.stock) item.quantity = item.stock;
    renderCart();
}
function addProductToCart(button) {
    const id = Number(button.dataset.id);
    const existing = cart.get(id);
    if (existing) {
        if (existing.quantity < existing.stock) {
            existing.quantity++;
        } else {
            alert('Available stock limit reached for ' + button.dataset.name + '.');
        }
    } else {
        cart.set(id, {id, name:button.dataset.name, price:Number(button.dataset.price), stock:Number(button.dataset.stock), quantity:1});
    }
    renderCart();
}

document.querySelectorAll('.product-tile').forEach(button => {
    button.addEventListener('click', () => addProductToCart(button));
});

// Barcode scanners type the code like a keyboard; manual entry uses the same field and Add product button.
const barcodeInput = document.getElementById('barcode-input');
const barcodeFeedback = document.getElementById('barcode-feedback');
function addByBarcodeOrSku() {
    const enteredCode = barcodeInput?.value.trim();
    if (!enteredCode) {
        barcodeFeedback.textContent = 'Scan or enter a product barcode / SKU first.';
        barcodeFeedback.className = 'notice error';
        barcodeInput?.focus();
        return;
    }
    const code = enteredCode.toLowerCase();
    const product = Array.from(document.querySelectorAll('.product-tile'))
        .find(tile => (tile.dataset.sku || '').trim().toLowerCase() === code);

    if (product) {
        addProductToCart(product);
        barcodeFeedback.textContent = 'Added: ' + product.dataset.name;
        barcodeFeedback.className = 'notice success';
    } else {
        barcodeFeedback.textContent = 'No in-stock product found for code: ' + enteredCode + '. Check the SKU or use product search below.';
        barcodeFeedback.className = 'notice error';
    }
    barcodeInput.value = '';
    barcodeInput.focus();
}
barcodeInput?.addEventListener('keydown', event => {
    if (event.key === 'Enter') {
        event.preventDefault();
        addByBarcodeOrSku();
    }
});
document.getElementById('add-barcode-button')?.addEventListener('click', addByBarcodeOrSku);

document.getElementById('search')?.addEventListener('input', event => {
    const term = event.target.value.toLowerCase();
    document.querySelectorAll('.product-tile').forEach(tile => {
        tile.hidden = !tile.dataset.search.includes(term);
    });
});
document.getElementById('checkout-form')?.addEventListener('submit', event => {
    if (cart.size === 0) { event.preventDefault(); alert('Add at least one product.'); }
});
renderCart();
