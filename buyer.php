<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buyer/Market App - Agricultural Platform</title>
    <link rel="stylesheet" href="assets.css">
</head>
<body>
    <div class="container">
        <!-- Login/Register Section -->
        <div id="authSection" class="form-section">
            <div class="header">
                <h1>🏪 Market Portal</h1>
            </div>
            
            <div id="loginForm">
                <h2>Login</h2>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="loginEmail" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="loginPassword" required>
                </div>
                <button class="btn btn-primary" onclick="handleLogin()">Login</button>
                <button class="btn btn-secondary" onclick="showRegister()">Switch to Register</button>
            </div>

            <div id="registerForm" class="hidden">
                <h2>Register</h2>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" id="regName" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="regEmail" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="regPassword" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" id="regPhone">
                </div>
                <div class="form-group">
                    <label>Market Name</label>
                    <input type="text" id="regMarketName" placeholder="Your Market Name">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select id="regRole">
                        <option value="market">Market/Buyer</option>
                    </select>
                </div>
                <button class="btn btn-primary" onclick="handleRegister()">Register</button>
                <button class="btn btn-secondary" onclick="showLogin()">Switch to Login</button>
            </div>
        </div>

        <!-- Main App Section -->
        <div id="appSection" class="hidden">
            <div class="header">
                <h1>🏪 Market Portal</h1>
                <div class="header-info">
                    <span id="userInfo"></span> | 
                    <a href="#" onclick="handleLogout()" style="color: white; text-decoration: underline;">Logout</a>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="switchTab('crops')">Crops & Prices</button>
                <button class="tab" onclick="switchTab('orders')">Incoming Orders</button>
                <button class="tab" onclick="switchTab('tracking')">Live Vehicle Tracking</button>
            </div>

            <!-- Crops Tab -->
            <div id="cropsTab" class="tab-content active">
                <h2>Manage Crops & Prices</h2>
                <div class="form-section">
                    <h3>Add/Update Crop</h3>
                    <form id="cropForm" onsubmit="saveCrop(event)">
                        <input type="hidden" id="cropId">
                        <div class="form-group">
                            <label>Crop Name</label>
                            <input type="text" id="cropName" required>
                        </div>
                        <div class="form-group">
                            <label>Price (per unit)</label>
                            <input type="number" id="cropPrice" required min="1">
                        </div>
                        <div class="form-group">
                            <label>Quantity Available</label>
                            <input type="number" id="cropQuantity" min="0" value="0">
                        </div>
                        <div class="form-group">
                            <label>Vehicle</label>
                            <input type="text" id="cropVehicle" placeholder="e.g., Truck-001">
                        </div>
                        <button type="submit" class="btn btn-primary">Save Crop</button>
                        <button type="button" class="btn btn-secondary" onclick="resetCropForm()">Clear</button>
                    </form>
                </div>

                <h3>Current Crops</h3>
                <div id="cropsList" class="loading">Loading crops...</div>
            </div>

            <!-- Orders Tab -->
            <div id="ordersTab" class="tab-content">
                <h2>Incoming Orders</h2>
                <div id="ordersList" class="loading">Loading orders...</div>
            </div>

            <!-- Tracking Tab -->
            <div id="trackingTab" class="tab-content">
                <h2>Live Vehicle Tracking</h2>
                <div id="trackingInfo">
                    <p>Select an accepted order to start GPS tracking.</p>
                    <div id="trackingStatus" class="gps-status hidden">
                        <strong>Tracking Order:</strong> <span id="trackingOrderUid"></span><br>
                        <strong>Status:</strong> <span id="trackingStatusText">Inactive</span><br>
                        <button class="btn btn-danger" onclick="stopTracking()">Stop Tracking</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const API_URL = 'api.php';
        let currentUser = null;
        let cropsData = [];
        let ordersData = [];
        let trackingInterval = null;
        let currentTrackingOrder = null;

        // Check if user is logged in
        function checkAuth() {
            const userStr = localStorage.getItem('buyer_user');
            if (userStr) {
                currentUser = JSON.parse(userStr);
                if (currentUser.role === 'market') {
                    showApp();
                    return true;
                }
            }
            return false;
        }

        // Show/Hide sections
        function showApp() {
            document.getElementById('authSection').classList.add('hidden');
            document.getElementById('appSection').classList.remove('hidden');
            document.getElementById('userInfo').textContent = `${currentUser.name} (${currentUser.role})`;
            loadCrops();
            loadOrders();
            startPolling();
        }

        function showLogin() {
            document.getElementById('loginForm').classList.remove('hidden');
            document.getElementById('registerForm').classList.add('hidden');
        }

        function showRegister() {
            document.getElementById('loginForm').classList.add('hidden');
            document.getElementById('registerForm').classList.remove('hidden');
        }

        // API Calls
        async function apiCall(action, data = {}) {
            const formData = new FormData();
            formData.append('action', action);
            Object.keys(data).forEach(key => formData.append(key, data[key]));

            try {
                const response = await fetch(API_URL, {
                    method: 'POST',
                    body: formData
                });
                return await response.json();
            } catch (error) {
                showToast('Error: ' + error.message, 'error');
                return { ok: false, error: error.message };
            }
        }

        // Register
        async function handleRegister() {
            const name = document.getElementById('regName').value;
            const email = document.getElementById('regEmail').value;
            const password = document.getElementById('regPassword').value;
            const phone = document.getElementById('regPhone').value;
            const marketName = document.getElementById('regMarketName').value;
            const role = document.getElementById('regRole').value;

            if (!name || !email || !password) {
                showToast('Please fill all required fields', 'error');
                return;
            }

            const result = await apiCall('register', {
                name, email, password, role, phone, marketName
            });

            if (result.ok) {
                showToast('Registration successful! Please login.', 'success');
                showLogin();
            } else {
                showToast(result.error || 'Registration failed', 'error');
            }
        }

        // Login
        async function handleLogin() {
            const email = document.getElementById('loginEmail').value;
            const password = document.getElementById('loginPassword').value;

            if (!email || !password) {
                showToast('Please enter email and password', 'error');
                return;
            }

            const result = await apiCall('login', { email, password });

            if (result.ok) {
                currentUser = result.data;
                localStorage.setItem('buyer_user', JSON.stringify(currentUser));
                showToast('Login successful!', 'success');
                showApp();
            } else {
                showToast(result.error || 'Login failed', 'error');
            }
        }

        // Logout
        function handleLogout() {
            stopTracking();
            localStorage.removeItem('buyer_user');
            currentUser = null;
            document.getElementById('authSection').classList.remove('hidden');
            document.getElementById('appSection').classList.add('hidden');
            showLogin();
        }

        // Load Crops
        async function loadCrops() {
            try {
                const response = await fetch(`${API_URL}?action=getMarket&uid=${currentUser.uid}`);
                const result = await response.json();

                if (result.ok) {
                    cropsData = result.data.crops || [];
                    renderCrops();
                } else {
                    document.getElementById('cropsList').innerHTML = '<p>Error loading crops</p>';
                }
            } catch (error) {
                document.getElementById('cropsList').innerHTML = '<p>Error loading crops</p>';
            }
        }

        // Render Crops
        function renderCrops() {
            const container = document.getElementById('cropsList');
            if (cropsData.length === 0) {
                container.innerHTML = '<p>No crops added yet</p>';
                return;
            }

            let html = '<table><thead><tr><th>Crop Name</th><th>Price</th><th>Quantity</th><th>Vehicle</th><th>Actions</th></tr></thead><tbody>';
            cropsData.forEach(crop => {
                html += `<tr>
                    <td>${crop.crop_name}</td>
                    <td>₹${crop.price}</td>
                    <td>${crop.quantity}</td>
                    <td>${crop.vehicle || 'N/A'}</td>
                    <td>
                        <button class="btn btn-primary btn-small" onclick="editCrop(${crop.id})">Edit</button>
                        <button class="btn btn-danger btn-small" onclick="deleteCrop(${crop.id})">Delete</button>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
            container.innerHTML = html;
        }

        // Save Crop
        async function saveCrop(event) {
            event.preventDefault();
            
            const cropId = document.getElementById('cropId').value;
            const cropName = document.getElementById('cropName').value;
            const price = document.getElementById('cropPrice').value;
            const quantity = document.getElementById('cropQuantity').value;
            const vehicle = document.getElementById('cropVehicle').value;

            const data = {
                uid: currentUser.uid,
                crop_name: cropName,
                price: parseInt(price),
                quantity: parseInt(quantity) || 0,
                vehicle: vehicle
            };

            if (cropId) {
                data.crop_id = parseInt(cropId);
            }

            const result = await apiCall('upsertCrop', data);

            if (result.ok) {
                showToast('Crop saved successfully!', 'success');
                resetCropForm();
                loadCrops();
            } else {
                showToast(result.error || 'Failed to save crop', 'error');
            }
        }

        // Edit Crop
        function editCrop(cropId) {
            const crop = cropsData.find(c => c.id === cropId);
            if (crop) {
                document.getElementById('cropId').value = crop.id;
                document.getElementById('cropName').value = crop.crop_name;
                document.getElementById('cropPrice').value = crop.price;
                document.getElementById('cropQuantity').value = crop.quantity;
                document.getElementById('cropVehicle').value = crop.vehicle || '';
            }
        }

        // Delete Crop
        async function deleteCrop(cropId) {
            if (!confirm('Are you sure you want to delete this crop?')) {
                return;
            }

            const result = await apiCall('deleteCrop', {
                uid: currentUser.uid,
                crop_id: cropId
            });

            if (result.ok) {
                showToast('Crop deleted successfully!', 'success');
                loadCrops();
            } else {
                showToast(result.error || 'Failed to delete crop', 'error');
            }
        }

        // Reset Crop Form
        function resetCropForm() {
            document.getElementById('cropForm').reset();
            document.getElementById('cropId').value = '';
        }

        // Load Orders
        async function loadOrders() {
            try {
                const response = await fetch(`${API_URL}?action=getOrders&uid=${currentUser.uid}`);
                const result = await response.json();

                if (result.ok) {
                    const oldOrderCount = ordersData.length;
                    ordersData = result.data;
                    renderOrders();
                    
                    // Show toast for new orders
                    if (oldOrderCount > 0 && ordersData.length > oldOrderCount) {
                        showToast('New order received!', 'success');
                    }
                } else {
                    document.getElementById('ordersList').innerHTML = '<p>Error loading orders</p>';
                }
            } catch (error) {
                document.getElementById('ordersList').innerHTML = '<p>Error loading orders</p>';
            }
        }

        // Render Orders
        function renderOrders() {
            const container = document.getElementById('ordersList');
            if (ordersData.length === 0) {
                container.innerHTML = '<p>No orders yet</p>';
                return;
            }

            let html = '';
            ordersData.forEach(order => {
                const statusClass = order.status;
                html += `<div class="order-item ${statusClass}">
                    <div class="order-header">
                        <strong>${order.crop}</strong>
                        <span class="status ${order.status}">${order.status.toUpperCase()}</span>
                    </div>
                    <div class="order-info"><strong>Farmer:</strong> ${order.farmer_name}</div>
                    <div class="order-info"><strong>Quantity:</strong> ${order.quantity} units</div>
                    <div class="order-info"><strong>Requested Price:</strong> ₹${order.requested_price}/unit</div>
                    <div class="order-info"><strong>Total:</strong> ₹${order.quantity * order.requested_price}</div>
                    <div class="order-info"><strong>Date:</strong> ${new Date(order.timestamp).toLocaleString()}</div>
                    ${order.status === 'pending' ? `
                        <div class="order-actions">
                            <button class="btn btn-success btn-small" onclick="updateOrderStatus('${order.order_uid}', 'accepted')">Accept</button>
                            <button class="btn btn-danger btn-small" onclick="updateOrderStatus('${order.order_uid}', 'rejected')">Reject</button>
                        </div>
                    ` : order.status === 'accepted' ? `
                        <div class="order-actions">
                            <button class="btn btn-primary btn-small" onclick="startTracking('${order.order_uid}')">Start GPS Tracking</button>
                        </div>
                    ` : ''}
                </div>`;
            });
            container.innerHTML = html;
        }

        // Update Order Status
        async function updateOrderStatus(orderUid, status) {
            const result = await apiCall('updateOrderStatus', {
                uid: currentUser.uid,
                order_uid: orderUid,
                status: status
            });

            if (result.ok) {
                showToast(`Order ${status} successfully!`, 'success');
                loadOrders();
                if (status === 'accepted') {
                    showToast('You can now start GPS tracking for this order', 'success');
                }
            } else {
                showToast(result.error || 'Failed to update order', 'error');
            }
        }

        // Start Tracking
        function startTracking(orderUid) {
            if (!navigator.geolocation) {
                showToast('Geolocation is not supported by your browser', 'error');
                return;
            }

            currentTrackingOrder = orderUid;
            document.getElementById('trackingOrderUid').textContent = orderUid;
            document.getElementById('trackingStatusText').textContent = 'Active';
            document.getElementById('trackingStatus').classList.remove('hidden');
            document.getElementById('trackingStatus').classList.add('active');

            // Start sending location updates
            sendLocationUpdate();
            trackingInterval = setInterval(sendLocationUpdate, 5000);

            showToast('GPS tracking started!', 'success');
        }

        // Send Location Update
        async function sendLocationUpdate() {
            if (!currentTrackingOrder) return;

            navigator.geolocation.getCurrentPosition(
                async (position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    const result = await apiCall('pushLocation', {
                        uid: currentUser.uid,
                        order_uid: currentTrackingOrder,
                        lat: lat,
                        lng: lng
                    });

                    if (result.ok) {
                        document.getElementById('trackingStatusText').textContent = 
                            `Active - Last update: ${new Date().toLocaleTimeString()}`;
                    }
                },
                (error) => {
                    console.error('Geolocation error:', error);
                    showToast('Failed to get location', 'error');
                }
            );
        }

        // Stop Tracking
        function stopTracking() {
            if (trackingInterval) {
                clearInterval(trackingInterval);
                trackingInterval = null;
            }
            currentTrackingOrder = null;
            document.getElementById('trackingStatus').classList.add('hidden');
            document.getElementById('trackingStatusText').textContent = 'Inactive';
            showToast('GPS tracking stopped', 'success');
        }

        // Tab Switching
        function switchTab(tabName) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            
            event.target.classList.add('active');
            document.getElementById(tabName + 'Tab').classList.add('active');
        }

        // Polling
        function startPolling() {
            setInterval(() => {
                loadCrops();
                loadOrders();
            }, 5000);
        }

        // Toast Notification
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.textContent = message;
            document.body.appendChild(toast);

            setTimeout(() => {
                toast.remove();
            }, 3000);
        }

        // Initialize
        if (!checkAuth()) {
            showLogin();
        }
    </script>
</body>
</html>

