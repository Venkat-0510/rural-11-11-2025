<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agricultural Platform - Home</title>
    <link rel="stylesheet" href="assets.css">
    <style>
        .landing-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 20px;
        }

        .landing-page h1 {
            font-size: 48px;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .landing-page p {
            font-size: 20px;
            margin-bottom: 40px;
            opacity: 0.9;
        }

        .app-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            max-width: 800px;
            width: 100%;
        }

        .app-card {
            background: white;
            color: #333;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            text-decoration: none;
            display: block;
        }

        .app-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.4);
        }

        .app-card h2 {
            font-size: 32px;
            margin-bottom: 15px;
            color: #2c3e50;
        }

        .app-card p {
            font-size: 16px;
            color: #666;
            margin-bottom: 0;
        }

        .app-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .landing-page h1 {
                font-size: 36px;
            }

            .app-cards {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="landing-page">
        <h1>🌾 Agricultural Platform</h1>
        <p>Connect Farmers with Markets - Real-time Trading System</p>
        
        <div class="app-cards">
            <a href="farmer.php" class="app-card">
                <div class="app-icon">🌾</div>
                <h2>Farmer Portal</h2>
                <p>View markets, create orders, and track deliveries in real-time</p>
            </a>
            
            <a href="buyer.php" class="app-card">
                <div class="app-icon">🏪</div>
                <h2>Market Portal</h2>
                <p>Manage crops, handle orders, and share live GPS tracking</p>
            </a>
        </div>
    </div>
</body>
</html>

