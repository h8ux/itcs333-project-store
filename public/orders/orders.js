const API_URL = "/api/orders";
function redirectToLogin() {
    window.location.href = "/auth/login.html";
}
function showMessage(message, type = "info") {
    const box = document.getElementById("message");
    box.textContent = message;
    box.className = `message ${type}`;
}

async function loadOrders() {
    const container = document.getElementById("orders-list");
    container.textContent = "Loading orders...";

    try {
        const response = await fetch(API_URL, {
            method: "GET",
            credentials: "same-origin"
        });

        const result = await response.json();

        if (response.status === 401) {
            container.textContent = "Please log in to view your orders.";
            showMessage("You must log in first.", "error");
            return;
        }

        if (!response.ok) {
            throw new Error(result.error || "Could not load orders.");
        }

        const orders = result.data || [];

        if (orders.length === 0) {
            container.textContent = "You have no orders yet.";
            return;
        }

        container.replaceChildren();

        orders.forEach(order => {
            const card = document.createElement("div");
            card.className = "order-card";

            const heading = document.createElement("h3");
            heading.textContent = `Order #${order.id}`;

            const total = document.createElement("p");
            total.textContent = `Total: $${Number(order.total).toFixed(2)}`;

            const date = document.createElement("p");
            date.textContent = `Date: ${order.created_at}`;

            const button = document.createElement("button");
            button.textContent = "View Details";
            button.addEventListener("click", () => loadOrderDetails(order.id));

            card.append(heading, total, date, button);
            container.appendChild(card);
        });

    } catch (error) {
        container.textContent = "Unable to load orders.";
        showMessage(error.message, "error");
    }
}

async function loadOrderDetails(orderId) {
    const section = document.getElementById("order-details");
    const content = document.getElementById("details-content");

    section.hidden = false;
    content.textContent = "Loading order details...";

    try {
        const response = await fetch(`${API_URL}/${encodeURIComponent(orderId)}`, {
            method: "GET",
            credentials: "same-origin"
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.error || "Could not load order details.");
        }

        content.replaceChildren();

        const heading = document.createElement("h3");
        heading.textContent = `Order #${result.id}`;

        const total = document.createElement("p");
        total.textContent = `Total: $${Number(result.total).toFixed(2)}`;

        const date = document.createElement("p");
        date.textContent = `Date: ${result.created_at}`;

        const itemsHeading = document.createElement("h4");
        itemsHeading.textContent = "Items";

        const list = document.createElement("ul");

        (result.items || []).forEach(item => {
            const li = document.createElement("li");
            li.textContent =
                `Product #${item.product_id} - Quantity: ${item.qty} - ` +
                `Unit price: $${Number(item.unit_price).toFixed(2)}`;
            list.appendChild(li);
        });

        content.append(heading, total, date, itemsHeading, list);

    } catch (error) {
        content.textContent = error.message;
    }
}

async function checkout() {
    if (!confirm("Are you sure you want to place this order?")) {
        return;
    }

    try {
        const response = await fetch(API_URL, {
            method: "POST",
            credentials: "same-origin"
        });

        const result = await response.json();

        if (response.status === 401) {
            showMessage("Please log in before checkout.", "error");
            return;
        }

        if (response.status === 400) {
            showMessage("Your cart is empty. Add items before checkout.", "error");
            return;
        }

        if (response.status === 409) {
            showMessage("Checkout failed: insufficient stock for one of the products.", "error");
            return;
        }

        if (!response.ok) {
            throw new Error(result.error || "Checkout failed.");
        }

        showMessage(`Order #${result.id} was placed successfully!`, "success");
        await loadOrders();

    } catch (error) {
        showMessage(error.message, "error");
    }
}

function closeDetails() {
    document.getElementById("order-details").hidden = true;
}

document.addEventListener("DOMContentLoaded", loadOrders);