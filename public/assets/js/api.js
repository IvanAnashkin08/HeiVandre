export async function fetchProducts() {
    await new Promise(resolve => setTimeout(resolve, 500));
    const response = await fetch('/data/products.json');
    if (!response.ok) throw new Error('Ошибка сети');
    return await response.json();
}