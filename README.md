# 🌾 Farmer & Buyer Web Application System

A fully functional, secure, real-time agricultural trading platform built with **Pure PHP + MySQL + CSS + Vanilla JavaScript** (no frameworks, no Node.js, no Firebase).

## 🚀 Features

### 🌾 Farmer Application (`farmer.php`)
- ✅ Secure registration and login with bcrypt.js
- ✅ View all markets with live crop prices and vehicle information
- ✅ Create and manage sell orders
- ✅ Real-time order status updates (pending, accepted, rejected)
- ✅ Live GPS tracking of buyer vehicle when order is accepted
- ✅ Color-coded order statuses
- ✅ Toast notifications for updates

### 🏪 Buyer/Market Application (`buyer.php`)
- ✅ Secure registration and login (role=market)
- ✅ Auto-create market record on registration
- ✅ Manage crops, prices, quantities, and vehicles
- ✅ View incoming orders from farmers
- ✅ Accept or reject orders instantly
- ✅ Live GPS vehicle tracking after accepting orders
- ✅ Real-time order updates
- ✅ Toast notifications for new orders

## 📋 Prerequisites

- **XAMPP** or **WAMP** (PHP 8+ and MySQL 8+)
- Modern web browser with JavaScript enabled
- Internet connection (for bcrypt.js CDN)

## 🛠️ Installation

### Step 1: Setup Database

1. Start XAMPP/WAMP and ensure MySQL is running
2. Open phpMyAdmin (usually at `http://localhost/phpmyadmin`)
3. Import the `schema.sql` file to create the database and tables:
   - Click "Import" tab
   - Choose `schema.sql` file
   - Click "Go"

Alternatively, run the SQL file directly:
```sql
-- Copy and paste contents of schema.sql into phpMyAdmin SQL tab
```

### Step 2: Configure Database

Edit `db_config.php` if needed:
```php
$db_host = 'localhost';
$db_name = 'agri_db';
$db_user = 'root';
$db_pass = '';  // Change if you have a password
```

### Step 3: Place Files

Place all project files in your web server directory:
- **XAMPP**: `C:\xampp\htdocs\agri-platform\`
- **WAMP**: `C:\wamp64\www\agri-platform\`

### Step 4: Access Applications

- **Farmer App**: `http://localhost/agri-platform/farmer.php`
- **Buyer App**: `http://localhost/agri-platform/buyer.php`

## 📁 File Structure

```
agri-platform/
├── farmer.php          # Farmer web application
├── buyer.php           # Buyer/Market web application
├── api.php             # REST API backend
├── db_config.php       # Database configuration
├── assets.css          # Stylesheet
├── schema.sql          # Database schema
└── README.md           # This file
```

## 🔐 Authentication

### Registration
1. Fill in name, email, password, phone, and role
2. Password is hashed client-side using bcrypt.js
3. For buyers, optionally provide market name
4. System auto-creates market record for buyers

### Login
1. Enter email and password
2. Password is hashed and compared with stored hash
3. Session stored in localStorage

## 🔄 Real-time Updates

The system uses **AJAX polling** (every 5 seconds) to:
- Update market prices and crop availability
- Refresh order statuses
- Update GPS locations for accepted orders

## 🗺️ GPS Tracking Flow

1. **Buyer accepts order** → Status changes to "accepted"
2. **Buyer clicks "Start GPS Tracking"** → Browser requests location permission
3. **System sends location updates** → Every 5 seconds to server
4. **Farmer sees live location** → Auto-updates map link every 5 seconds
5. **Buyer stops tracking** → Click "Stop Tracking" button

## 📡 API Endpoints

All endpoints are in `api.php`:

| Action | Method | Description |
|--------|--------|-------------|
| `register` | POST | Register new user |
| `login` | POST | Authenticate user |
| `getMarkets` | GET | Get all markets with crops |
| `getMarket` | GET | Get single market data |
| `upsertCrop` | POST | Add/update crop |
| `deleteCrop` | POST | Delete crop |
| `createOrder` | POST | Create farmer order |
| `getOrders` | GET | Get orders (farmer or market) |
| `updateOrderStatus` | POST | Accept/reject order |
| `pushLocation` | POST | Update GPS location |
| `getLocation` | GET | Get latest GPS location |

## 🎨 UI Features

- **Responsive Design**: Works on desktop and mobile
- **Color-coded Statuses**:
  - 🟡 Pending (yellow)
  - 🟢 Accepted (green)
  - 🔴 Rejected (red)
- **Toast Notifications**: Bottom-right corner alerts
- **Tab Navigation**: Easy section switching
- **Clean Interface**: Modern, minimal design

## 🔒 Security Features

- ✅ Password hashing with bcrypt.js (client-side)
- ✅ PDO prepared statements (SQL injection prevention)
- ✅ UID-based authentication
- ✅ Role-based access control
- ✅ Input validation

## 🧪 Testing

### Test as Farmer:
1. Register/Login as farmer
2. View markets and crops
3. Create an order
4. Wait for buyer to accept
5. View live GPS tracking

### Test as Buyer:
1. Register/Login as market
2. Add crops with prices
3. View incoming orders
4. Accept an order
5. Start GPS tracking
6. Farmer should see live location

## 🐛 Troubleshooting

### Database Connection Error
- Check MySQL is running
- Verify `db_config.php` credentials
- Ensure database `agri_db` exists

### GPS Not Working
- Check browser location permissions
- Ensure HTTPS in production (required for geolocation)
- Test in different browsers

### Real-time Updates Not Working
- Check browser console for errors
- Verify API endpoints are accessible
- Check network tab for failed requests

### bcrypt.js Not Loading
- Check internet connection
- Verify CDN link in HTML
- Try alternative CDN: `https://cdnjs.cloudflare.com/ajax/libs/bcryptjs/2.4.3/bcrypt.min.js`

## 📝 Notes

- **Local Development**: Works perfectly on localhost
- **Production**: Use HTTPS for geolocation API
- **Database**: All tables use InnoDB with proper indexes
- **No Frameworks**: Pure PHP, MySQL, CSS, JavaScript
- **Browser Support**: Modern browsers (Chrome, Firefox, Edge, Safari)

## 🚀 Future Enhancements

- Server-Sent Events (SSE) for true real-time
- Email notifications
- Order history and analytics
- Multiple vehicle tracking
- Chat/messaging system
- Payment integration

## 📄 License

This project is provided as-is for educational and commercial use.

## 👨‍💻 Support

For issues or questions:
1. Check database connection
2. Verify all files are in correct location
3. Check browser console for errors
4. Ensure PHP version is 8.0+

---

**Built with ❤️ using Pure PHP + MySQL + CSS + JavaScript**

