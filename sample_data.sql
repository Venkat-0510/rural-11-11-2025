-- Sample Data for Testing
-- Run this after creating the schema to populate with test data

USE agri_db;

-- Sample Markets
INSERT INTO markets (market_uid, name, owner_uid, contact, lat, lng) VALUES
('market001', 'Green Valley Market', 'owner001', '+91-9876543210', 28.6139, 77.2090),
('market002', 'Fresh Farm Market', 'owner002', '+91-9876543211', 28.7041, 77.1025),
('market003', 'Organic Harvest Market', 'owner003', '+91-9876543212', 28.5355, 77.3910);

-- Note: To use these markets, you need to:
-- 1. Register as a market user first (which will create a market automatically)
-- 2. Or manually create users with matching owner_uid values
-- 3. Then add crops using the buyer.php interface

-- Sample Crops (for market_id = 1, adjust based on your actual market_id)
-- INSERT INTO crops (market_id, crop_name, price, vehicle, quantity, updated_at) VALUES
-- (1, 'Wheat', 2500, 'Truck-001', 1000, UNIX_TIMESTAMP() * 1000),
-- (1, 'Rice', 3000, 'Truck-002', 800, UNIX_TIMESTAMP() * 1000),
-- (1, 'Corn', 2000, 'Truck-003', 1200, UNIX_TIMESTAMP() * 1000);

-- Instructions:
-- 1. First, register users through the web interface
-- 2. Then use the buyer.php interface to add crops
-- 3. Or manually insert crops after noting the market_id from the users table

