document.addEventListener('DOMContentLoaded', () => {
    loadCart();
});

async function loadCart() {
    try {
        const response = await fetch('/api/cart');
        
        if (response.status === 401) {
            alert("Please login first!");
            // window.location.href = '/login.html';
            return;
        }

        if (response.status === 503) {
            document.getElementById('banner').style.display = 'block';
            return;
        }

        const result = await response.json();
        renderCart(result.data, result.total);

    } catch (error) {
        console.error("Error loading cart:", error);
    }
}

function renderCart(items, total) {
    const tbody = document.getElementById('cart-body');
    tbody.innerHTML = ''; 

    if (!items || items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Your cart is empty.</td></tr>';
        document.getElementById('cart-total').innerText = "0.00";
        return;
    }

    items.forEach(item => {
        const tr = document.createElement('tr');
        tr.innerHTML = 
            '<td>' + item.product_id + '</td>' +
            '<td><input type="number" value="' + item.qty + '" min="1" onchange="updateQty(' + item.id + ', this.value)" style="width: 60px;"></td>' +
            '<td>$' + item.unit_price.toFixed(2) + '</td>' +
            '<td>$' + item.subtotal.toFixed(2) + '</td>' +
            '<td><button onclick="deleteItem(' + item.id + ')" style="color: red; border: 1px solid red; background: white; border-radius: 4px;">Remove</button></td>';
        tbody.appendChild(tr);
    });

    document.getElementById('cart-total').innerText = total.toFixed(2);
}

async function updateQty(cartItemId, newQty) {
    if (newQty < 1) return;
    
    try {
        const response = await fetch('/api/cart/' + cartItemId, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ qty: parseInt(newQty) })
        });
        
        if (response.ok) {
            loadCart(); 
        } else {
            alert("Failed to update quantity.");
            loadCart(); 
        }
    } catch (error) {
        console.error(error);
    }
}

async function deleteItem(cartItemId) {
    if (!confirm("Are you sure you want to remove this item?")) return;

    try {
        const response = await fetch('/api/cart/' + cartItemId, {
            method: 'DELETE'
        });
        
        if (response.ok) {
            loadCart(); 
        } else {
            alert("Failed to delete item.");
        }
    } catch (error) {
        console.error(error);
    }
}