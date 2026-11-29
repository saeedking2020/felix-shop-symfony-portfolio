import './stimulus_bootstrap.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import './styles/app.css';

document.addEventListener('click', async event => {
    const button = event.target.closest('.add-to-cart-btn');
    if (!button) {
        return;
    }

    event.preventDefault();
    if (button.disabled) {
        return;
    }
    button.disabled = true;

    try {
        const response = await fetch(`/cart/add/${button.dataset.id}`, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok) {
            throw new Error(`Cart request failed: ${response.status}`);
        }
        const data = await response.json();
        if (!data.success) {
            throw new Error('Failed to add product');
        }
        window.location.reload();
    } catch (error) {
        console.error('Failed to add product', error);
        alert('Failed to add product');
    } finally {
        button.disabled = false;
    }
});

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');
