const CART_KEY = 'heivandre_cart';

export function getCart() {
    return JSON.parse(localStorage.getItem(CART_KEY)) || [];
}

function saveCart(cart) {
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
}

export function addToCart(product, variant, quantity = 1) {
    const cart = getCart();
    const existing = cart.find(item => item.variant_id === variant.variant_id);
    
    if (existing) {
        if (existing.qty + quantity > variant.available) {
            return { success: false, message: 'Достигнут лимит наличия' };
        }
        existing.qty += quantity;
    } else {
        cart.push({
            id: product.id,
            title: product.title,
            price: variant.price,
            variant_title: variant.title,
            variant_id: variant.variant_id,
            max_stock: variant.available,
            qty: quantity
        });
    }
    saveCart(cart);
    return { success: true };
}

export function changeQty(variantId, delta) {
    let cart = getCart();
    const item = cart.find(i => i.variant_id === variantId);
    if (item) {
        item.qty += delta;
        if (item.qty < 1) item.qty = 1;
        if (item.qty > item.max_stock) item.qty = item.max_stock;
        saveCart(cart);
    }
}

export function removeFromCart(variantId) {
    let cart = getCart();
    cart = cart.filter(i => i.variant_id !== variantId);
    saveCart(cart);
}

export function clearCart() {
    saveCart([]);
}

export function getCartTotals() {
    const cart = getCart();
    return {
        totalPrice: cart.reduce((sum, item) => sum + (item.price * item.qty), 0),
        totalQty: cart.reduce((sum, item) => sum + item.qty, 0)
    };
}
