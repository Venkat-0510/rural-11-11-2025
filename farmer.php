<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer App - Agricultural Platform</title>
    <link rel="stylesheet" href="assets.css">
</head>
<body>
    <div class="container">
        <!-- Login/Register Section -->
        <div id="authSection" class="form-section">
            <div class="header">
                <h1>🌾 Farmer Portal</h1>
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
                    <label>Role</label>
                    <select id="regRole">
                        <option value="farmer">Farmer</option>
                    </select>
                </div>
                <button class="btn btn-primary" onclick="handleRegister()">Register</button>
                <button class="btn btn-secondary" onclick="showLogin()">Switch to Login</button>
            </div>
        </div>

        <!-- Main App Section -->
        <div id="appSection" class="hidden">
            <div class="header">
                <h1>🌾 Farmer Portal</h1>
                <div class="header-info">
                    <span id="userInfo"></span> | 
                    <a href="#" onclick="handleLogout()" style="color: white; text-decoration: underline;">Logout</a>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="switchTab('markets')">Markets & Prices</button>
                <button class="tab" onclick="switchTab('orders')">My Orders</button>
            </div>

            <!-- Markets Tab -->
            <div id="marketsTab" class="tab-content active">
                <h2>Available Markets</h2>
                <div id="marketsList" class="loading">Loading markets...</div>
            </div>

            <!-- Orders Tab -->
            <div id="ordersTab" class="tab-content">
                <h2>My Orders</h2>
                <div id="ordersList" class="loading">Loading orders...</div>
            </div>
        </div>
    </div>

    <script>
        const API_URL = 'api.php';
        let currentUser = null;
        let marketsData = [];
        let ordersData = [];
        let locationPollInterval = null;

        // Check if user is logged in
        function checkAuth() {
            const userStr = localStorage.getItem('farmer_user');
            if (userStr) {
                currentUser = JSON.parse(userStr);
                if (currentUser.role === 'farmer') {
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
            loadMarkets();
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
            const role = document.getElementById('regRole').value;

            if (!name || !email || !password) {
                showToast('Please fill all required fields', 'error');
                return;
            }

            const result = await apiCall('register', {
                name, email, password, role, phone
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
                localStorage.setItem('farmer_user', JSON.stringify(currentUser));
                showToast('Login successful!', 'success');
                showApp();
            } else {
                showToast(result.error || 'Login failed', 'error');
            }
        }

        // Logout
        function handleLogout() {
            localStorage.removeItem('farmer_user');
            currentUser = null;
            stopPolling();
            document.getElementById('authSection').classList.remove('hidden');
            document.getElementById('appSection').classList.add('hidden');
            showLogin();
        }

        // Load Markets
        async function loadMarkets() {
            try {
                const response = await fetch(`${API_URL}?action=getMarkets`);
                const result = await response.json();

                if (result.ok) {
                    marketsData = result.data;
                    renderMarkets();
                } else {
                    document.getElementById('marketsList').innerHTML = '<p>Error loading markets</p>';
                }
            } catch (error) {
                document.getElementById('marketsList').innerHTML = '<p>Error loading markets</p>';
            }
        }

        // Render Markets
        function renderMarkets() {
            const container = document.getElementById('marketsList');
            if (marketsData.length === 0) {
                container.innerHTML = '<p>No markets available</p>';
                return;
            }

            let html = '';
            marketsData.forEach(market => {
                html += `<div class="market-card">
                    <h3>${market.name}</h3>
                    <p><strong>Contact:</strong> ${market.contact || 'N/A'}</p>
                    ${market.crops && market.crops.length > 0 ? `
                        <div class="crop-list">
                            ${market.crops.map(crop => `
                                <div class="crop-item">
                                    <strong>${crop.name}</strong>
                                    <span>Price: ₹${crop.price}/unit</span>
                                    <span>Qty: ${crop.quantity}</span>
                                    ${crop.vehicle ? `<span>Vehicle: ${crop.vehicle}</span>` : ''}
                                    <button class="btn btn-primary btn-small" style="margin-top: 8px; width: 100%;" 
                                            onclick="createOrder(${market.id}, '${crop.name}', ${crop.price})">
                                        Create Order
                                    </button>
                                </div>
                            `).join('')}
                        </div>
                    ` : '<p>No crops available</p>'}
                </div>`;
            });
            container.innerHTML = html;
        }

        // Create Order
        async function createOrder(marketId, cropName, basePrice) {
            const quantity = prompt(`Enter quantity for ${cropName}:`);
            if (!quantity || isNaN(quantity) || quantity <= 0) {
                showToast('Invalid quantity', 'error');
                return;
            }

            const requestedPrice = prompt(`Enter your asking price per unit (Base: ₹${basePrice}):`, basePrice);
            if (!requestedPrice || isNaN(requestedPrice) || requestedPrice <= 0) {
                showToast('Invalid price', 'error');
                return;
            }

            let farmerLat = null, farmerLng = null;
            if (navigator.geolocation) {
                const pos = await new Promise((resolve) => {
                    navigator.geolocation.getCurrentPosition(resolve, () => resolve(null));
                });
                if (pos) {
                    farmerLat = pos.coords.latitude;
                    farmerLng = pos.coords.longitude;
                }
            }

            const result = await apiCall('createOrder', {
                uid: currentUser.uid,
                market_id: marketId,
                crop: cropName,
                quantity: parseInt(quantity),
                requested_price: parseInt(requestedPrice),
                farmer_lat: farmerLat,
                farmer_lng: farmerLng
            });

            if (result.ok) {
                showToast('Order created successfully!', 'success');
                loadOrders();
            } else {
                showToast(result.error || 'Failed to create order', 'error');
            }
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
                        showToast('New order update!', 'success');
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
                    <div class="order-info"><strong>Market:</strong> ${order.market_name}</div>
                    <div class="order-info"><strong>Quantity:</strong> ${order.quantity} units</div>
                    <div class="order-info"><strong>Price:</strong> ₹${order.requested_price}/unit</div>
                    <div class="order-info"><strong>Total:</strong> ₹${order.quantity * order.requested_price}</div>
                    <div class="order-info"><strong>Date:</strong> ${new Date(order.timestamp).toLocaleString()}</div>
                    ${order.status === 'accepted' ? `
                        <div id="location-${order.order_uid}" class="gps-status">
                            <strong>Vehicle Location:</strong> <span id="location-text-${order.order_uid}">Loading...</span>
                            <br><a href="#" id="map-link-${order.order_uid}" class="map-link" target="_blank">View on Map</a>
                        </div>
                    ` : ''}
                </div>`;
            });
            container.innerHTML = html;

            // Start location polling for accepted orders
            startLocationPolling();
        }

        // Start Location Polling
        function startLocationPolling() {
            stopLocationPolling();
            const acceptedOrders = ordersData.filter(o => o.status === 'accepted');
            
            acceptedOrders.forEach(order => {
                pollLocation(order.order_uid);
            });

            if (acceptedOrders.length > 0) {
                locationPollInterval = setInterval(() => {
                    acceptedOrders.forEach(order => {
                        pollLocation(order.order_uid);
                    });
                }, 5000);
            }
        }

        function stopLocationPolling() {
            if (locationPollInterval) {
                clearInterval(locationPollInterval);
                locationPollInterval = null;
            }
        }

        // Poll Location
        async function pollLocation(orderUid) {
            try {
                const response = await fetch(`${API_URL}?action=getLocation&order_uid=${orderUid}`);
                const result = await response.json();

                if (result.ok && result.data) {
                    const loc = result.data;
                    const locationText = document.getElementById(`location-text-${orderUid}`);
                    const mapLink = document.getElementById(`map-link-${orderUid}`);
                    
                    if (locationText) {
                        locationText.textContent = `${loc.lat.toFixed(6)}, ${loc.lng.toFixed(6)}`;
                    }
                    if (mapLink) {
                        mapLink.href = `https://www.google.com/maps?q=${loc.lat},${loc.lng}`;
                        mapLink.textContent = 'View Live Location on Map';
                    }
                }
            } catch (error) {
                console.error('Location poll error:', error);
            }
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
                loadMarkets();
                loadOrders();
            }, 5000);
        }

        function stopPolling() {
            stopLocationPolling();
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

