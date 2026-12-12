<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>Inventory Management System</title>

<link href="/assets/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f1f5f9;
    color: #1e293b;
    font-family: Arial, sans-serif;
}

.header {
    background: linear-gradient(120deg, #0f172a, #1e40af);
    color: white;
    padding: 35px 0;
}

.card {
    border: none;
    border-radius: 14px;
    box-shadow: 0 4px 20px rgba(0,0,0,.06);
}

.stat-card {
    padding: 24px;
    height: 100%;
}

.stat-label {
    color: #64748b;
    font-size: 14px;
}

.stat-value {
    font-size: 28px;
    font-weight: bold;
    color: #1e40af;
}

.form-control {
    padding: 12px;
    border-radius: 8px;
}

.form-label {
    font-weight: 600;
}

.btn {
    border-radius: 8px;
}

.table th {
    background: #0f172a;
    color: white;
    white-space: nowrap;
    padding: 16px;
}

.table td {
    padding: 16px;
    vertical-align: middle;
}

.total-row td {
    background: #dbeafe;
    font-weight: bold;
}

footer {
    color: #64748b;
    text-align: center;
    padding: 25px;
}
</style>
</head>

<body>

<header class="header">
<div class="container">
    <span class="badge bg-light text-primary mb-3">
        INVENTORY DASHBOARD
    </span>

    <h1 class="fw-bold">Inventory Management System</h1>

    <p class="mb-0 text-white-50">
        Manage products, monitor stock and track inventory value.
    </p>
</div>
</header>

<main class="container py-4">

<div class="row g-3 mb-4">

    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-label">Total Products</div>
            <div class="stat-value" id="productCount">0</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-label">Units in Stock</div>
            <div class="stat-value" id="stockCount">0</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-label">Total Inventory Value</div>
            <div class="stat-value" id="inventoryValue">$0.00</div>
        </div>
    </div>

</div>

<div id="message" role="alert" aria-live="polite"></div>

<div class="card p-4 mb-4">

<h4 class="fw-bold mb-1" id="formTitle">Add Product</h4>

<p class="text-secondary mb-4">
    Enter product details to update your inventory.
</p>

<form id="productForm">

<div class="row g-3">

<div class="col-md-5">
<label for="productName" class="form-label">Product Name</label>
<input type="text"
       id="productName"
       class="form-control"
       placeholder="Enter product name"
       maxlength="150"
       required>
</div>

<div class="col-md-3">
<label for="quantity" class="form-label">Quantity in Stock</label>
<input type="number"
       id="quantity"
       class="form-control"
       placeholder="0"
       min="0"
       max="1000000"
       step="1"
       required>
</div>

<div class="col-md-4">
<label for="price" class="form-label">Price per Item ($)</label>
<input type="number"
       id="price"
       class="form-control"
       placeholder="0.00"
       min="0"
       max="1000000"
       step="0.01"
       required>
</div>

</div>

<div class="mt-4 d-flex gap-2">

<button type="submit"
        class="btn btn-primary px-4 py-2"
        id="submitButton">
    Add Product
</button>

<button type="button"
        class="btn btn-outline-secondary d-none"
        id="cancelButton">
    Cancel Edit
</button>

</div>

</form>
</div>

<div class="card p-4">

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

<div>
<h4 class="fw-bold mb-1">Product Inventory</h4>
<p class="text-secondary mb-0">
    Records ordered by submission date and time.
</p>
</div>

<span class="badge text-bg-success">JSON Storage</span>

</div>

<div class="table-responsive">

<table class="table table-hover align-middle">

<thead>
<tr>
<th>Product Name</th>
<th>Quantity in Stock</th>
<th>Price per Item</th>
<th>Datetime Submitted</th>
<th>Total Value</th>
<th>Action</th>
</tr>
</thead>

<tbody id="productTable">
<tr>
<td colspan="6" class="text-center text-secondary">
Loading inventory...
</td>
</tr>
</tbody>

<tfoot>
<tr class="total-row">
<td colspan="4">Grand Total</td>
<td id="grandTotal">$0.00</td>
<td></td>
</tr>
</tfoot>

</table>

</div>
</div>

</main>

<footer>
Inventory Management System | Laravel & Bootstrap
<br>
Developed by Sri Nikhitha
</footer>

<script>
const endpoint = @json(url('/products'));

const csrfToken = document.querySelector(
    'meta[name="csrf-token"]'
).content;

const form = document.getElementById('productForm');
const submitButton = document.getElementById('submitButton');
const cancelButton = document.getElementById('cancelButton');

let editingId = null;

const money = value => new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD'
}).format(value);

function showMessage(text, type = 'success') {
    const message = document.getElementById('message');

    message.className = `alert alert-${type}`;
    message.textContent = text;
}

async function request(url, method = 'GET', data = null) {

    const options = {
        method,
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        }
    };

    if (data !== null) {
        options.body = JSON.stringify(data);
    }

    const response = await fetch(url, options);
    const result = await response.json();

    if (!response.ok) {
        const errors = result.errors
            ? Object.values(result.errors).flat().join(' ')
            : result.message;

        throw new Error(errors || 'Request failed.');
    }

    return result;
}

function renderProducts(data) {

    const table = document.getElementById('productTable');
    table.replaceChildren();

    let totalStock = 0;

    data.products.forEach(product => {

        totalStock += Number(product.quantity);

        const row = document.createElement('tr');

        const values = [
            product.product_name,
            product.quantity,
            money(product.price),
            new Date(product.submitted_at).toLocaleString(),
            money(product.total_value)
        ];

        values.forEach(value => {
            const cell = document.createElement('td');
            cell.textContent = value;
            row.appendChild(cell);
        });

        const action = document.createElement('td');
        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'btn btn-outline-primary btn-sm';
        button.textContent = 'Edit';

        button.addEventListener('click', () => {
            editProduct(product);
        });

        action.appendChild(button);
        row.appendChild(action);
        table.appendChild(row);
    });

    if (data.products.length === 0) {

        const row = document.createElement('tr');
        const cell = document.createElement('td');

        cell.colSpan = 6;
        cell.className = 'text-center text-secondary py-4';
        cell.textContent = 'No products yet. Add your first product.';

        row.appendChild(cell);
        table.appendChild(row);
    }

    document.getElementById('productCount').textContent =
        data.products.length;

    document.getElementById('stockCount').textContent =
        totalStock;

    document.getElementById('inventoryValue').textContent =
        money(data.grand_total);

    document.getElementById('grandTotal').textContent =
        money(data.grand_total);
}

function editProduct(product) {

    editingId = product.id;

    document.getElementById('productName').value =
        product.product_name;

    document.getElementById('quantity').value =
        product.quantity;

    document.getElementById('price').value =
        product.price;

    document.getElementById('formTitle').textContent =
        'Edit Product';

    submitButton.textContent = 'Update Product';

    cancelButton.classList.remove('d-none');

    form.scrollIntoView({ behavior: 'smooth' });

    document.getElementById('productName').focus();
}

function resetForm() {

    editingId = null;
    form.reset();

    document.getElementById('formTitle').textContent =
        'Add Product';

    submitButton.textContent = 'Add Product';

    cancelButton.classList.add('d-none');
}

cancelButton.addEventListener('click', resetForm);

form.addEventListener('submit', async event => {

    event.preventDefault();

    const data = {
        product_name:
            document.getElementById('productName').value.trim(),

        quantity:
            document.getElementById('quantity').value,

        price:
            document.getElementById('price').value
    };

    const isEditing = editingId !== null;

    submitButton.disabled = true;
    cancelButton.disabled = true;

    try {

        const result = await request(
            isEditing ? `${endpoint}/${editingId}` : endpoint,
            isEditing ? 'PUT' : 'POST',
            data
        );

        renderProducts(result);

        resetForm();

        showMessage(
            isEditing
                ? 'Product updated successfully.'
                : 'Product added successfully.'
        );

    } catch (error) {

        showMessage(error.message, 'danger');

    } finally {

        submitButton.disabled = false;
        cancelButton.disabled = false;
    }
});

async function loadProducts() {

    try {

        renderProducts(await request(endpoint));

    } catch (error) {

        showMessage(error.message, 'danger');
    }
}

loadProducts();
</script>

</body>
</html>
