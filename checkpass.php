<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$username = $_SESSION['username'] ?? 'Khách';
$balance = $_SESSION['balance'] ?? 0;

// Format balance for display
function format_currency($amount) {
    return number_format(floatval($amount), 0, ',', '.');
}

// Kiểm tra file user_key.json
$user_key_file = 'user_key.json';
$user_key = '';

if (file_exists($user_key_file)) {
    $json_content = file_get_contents($user_key_file);
    $keys_data = json_decode($json_content, true);
    
    if ($keys_data !== null && isset($keys_data[$username])) {
        $user_key = $keys_data[$username];
    }
}

// Danh sách game với file tương ứng
$games = [
    'Sunwin' => 'sunwin.php',
    '789Club' => '789club.php',
    'Hitclub' => 'hitclub.php',
    'B52' => 'b52.php',
    'Luck8' => 'luck8.php',
    '79Club' => '79club.php',
    'Bit789' => 'bit789.php',
    'Xoc88' => 'xoc88.php',
    'Xocdia88' => 'xd88.php',
    'Ta28' => 'ta28.php',
    'Tik88' => 'tik88.php'
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no">
    <title>VIP TẾT 2026 - Xuân Bính Ngọ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&family=Dancing+Script:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        :root {
            --gold: #FFD700;
            --gold-light: #FFE55C;
            --red: #E63946;
            --red-light: #FF6B6B;
            --green: #2E8B57;
            --green-light: #32CD32;
            --bg-primary: #FFF9F9;
            --bg-gradient: linear-gradient(135deg, #FFF9F9 0%, #FFF3E0 50%, #FFE5E5 100%);
            --text-primary: #8B0000;
            --text-secondary: #8B4513;
            --card-bg: rgba(255, 255, 255, 0.95);
            --card-border: rgba(230, 57, 70, 0.2);
            --shadow-glow: 0 0 25px rgba(230, 57, 70, 0.3);
            --shadow-card: 0 10px 30px rgba(230, 57, 70, 0.15);
        }

        * {
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            color: var(--text-primary);
            overflow-x: hidden;
            background: var(--bg-gradient);
            min-height: 100vh;
            position: relative;
        }

        /* Nền Tết sáng */
        .tet-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(230, 57, 70, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(46, 139, 87, 0.08) 0%, transparent 50%);
            z-index: 1;
            pointer-events: none;
        }

        /* Pháo hoa nền */
        .fireworks {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 2;
        }

        .container {
            max-width: 480px;
            margin: auto;
            padding: 15px;
            position: relative;
            z-index: 10;
        }

        /* Header với menu */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 10px;
            margin-bottom: 15px;
        }

        .logo-text {
            font-family: 'Dancing Script', cursive;
            font-weight: 900;
            color: var(--red);
            font-size: 24px;
            background: linear-gradient(135deg, var(--red) 0%, var(--gold) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 2px 10px rgba(230, 57, 70, 0.2);
        }

        /* Menu button (3 gạch) */
        .menu-btn {
            width: 44px;
            height: 44px;
            background: var(--red);
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-glow);
            border: 2px solid var(--gold);
        }

        .menu-btn:hover {
            transform: rotate(90deg) scale(1.1);
        }

        .menu-line {
            width: 20px;
            height: 3px;
            background: white;
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        .menu-btn.active .menu-line:nth-child(1) {
            transform: rotate(45deg) translate(5px, 5px);
        }

        .menu-btn.active .menu-line:nth-child(2) {
            opacity: 0;
        }

        .menu-btn.active .menu-line:nth-child(3) {
            transform: rotate(-45deg) translate(7px, -6px);
        }

        /* Sidebar Menu */
        .sidebar-menu {
            position: fixed;
            top: 0;
            right: -320px;
            width: 300px;
            height: 100vh;
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-left: 2px solid var(--card-border);
            box-shadow: var(--shadow-glow);
            z-index: 1001;
            transition: all 0.3s ease;
            padding: 80px 20px 30px;
            overflow-y: auto;
        }

        .sidebar-menu.active {
            right: 0;
        }

        .sidebar-menu::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--red), var(--gold));
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            gap: 15px;
            padding-bottom: 20px;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--card-border);
        }

        .sidebar-avatar {
            width: 60px;
            height: 60px;
            background: var(--red);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            border: 3px solid var(--gold);
        }

        .sidebar-user-info h3 {
            font-size: 18px;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .sidebar-user-info p {
            font-size: 14px;
            color: var(--text-light);
        }

        .menu-items {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            color: var(--text-primary);
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 12px;
            border-left: 4px solid transparent;
        }

        .menu-item:hover {
            background: rgba(230, 57, 70, 0.1);
            border-left-color: var(--red);
            padding-left: 20px;
        }

        .menu-item i {
            width: 24px;
            text-align: center;
            color: var(--text-light);
            font-size: 20px;
        }

        .menu-item:hover i {
            color: inherit;
        }

        .logout-menu-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 15px;
            background: rgba(230, 57, 70, 0.1);
            color: var(--red);
            border: 2px solid var(--red);
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .logout-menu-btn:hover {
            background: var(--red);
            color: white;
        }

        /* Overlay */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .sidebar-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        /* Wallet Card */
        .wallet-card {
            background: var(--card-bg);
            border-radius: 25px;
            padding: 25px;
            text-align: center;
            border: 2px solid var(--card-border);
            margin-bottom: 25px;
            box-shadow: var(--shadow-card);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }

        .wallet-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--red), var(--gold));
            border-radius: 25px 25px 0 0;
        }

        .vip-badge {
            font-size: 12px;
            color: var(--gold);
            font-weight: 700;
            letter-spacing: 1px;
            background: rgba(230, 57, 70, 0.1);
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            margin-bottom: 15px;
            border: 1px solid var(--gold);
        }

        .balance-val {
            font-size: 42px;
            font-weight: 900;
            margin: 10px 0;
            color: var(--text-primary);
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .user-welcome {
            font-size: 14px;
            color: var(--text-secondary);
            margin-top: 10px;
        }

        .user-welcome b {
            color: var(--red);
        }

        /* Navigation Grid */
        .nav-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 30px;
        }

        .nav-item {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 18px 10px;
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            border: 2px solid var(--card-border);
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .nav-item:hover {
            transform: translateY(-5px);
            border-color: var(--red);
            box-shadow: var(--shadow-glow);
        }

        .nav-item i {
            font-size: 26px;
            color: var(--red);
            margin-bottom: 8px;
            display: block;
            transition: all 0.3s ease;
        }

        .nav-item:hover i {
            color: var(--gold);
            transform: scale(1.1);
        }

        /* Games Grid */
        .game-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .game-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            position: relative;
            border: 2px solid var(--card-border);
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        }

        .game-card:hover {
            transform: translateY(-8px);
            border-color: var(--red);
            box-shadow: var(--shadow-glow);
        }

        .hot-tag {
            position: absolute;
            top: 12px;
            right: 12px;
            background: linear-gradient(135deg, var(--red), var(--red-light));
            color: white;
            font-size: 9px;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 900;
            z-index: 2;
            box-shadow: 0 3px 10px rgba(230, 57, 70, 0.3);
        }

        .game-img {
            width: 90px;
            height: 90px;
            border-radius: 18px;
            object-fit: contain;
            margin-bottom: 15px;
            background: rgba(230, 57, 70, 0.05);
            padding: 10px;
            border: 2px solid var(--card-border);
            transition: all 0.3s ease;
        }

        .game-card:hover .game-img {
            transform: scale(1.05);
            border-color: var(--red);
        }

        .game-title {
            font-weight: 900;
            margin-bottom: 15px;
            color: var(--text-primary);
            font-size: 16px;
        }

        .play-btn {
            width: 100%;
            padding: 12px;
            border-radius: 15px;
            border: none;
            font-weight: 900;
            background: linear-gradient(135deg, var(--red), var(--red-light));
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid var(--gold);
            font-size: 14px;
            letter-spacing: 0.5px;
        }

        .play-btn.activated {
            background: linear-gradient(135deg, var(--green), var(--green-light)) !important;
            border: 2px solid var(--gold);
        }

        .play-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 20px rgba(230, 57, 70, 0.4);
        }

        .play-btn.activated:hover {
            box-shadow: 0 8px 20px rgba(46, 139, 87, 0.4);
        }

        /* Modal nhập key */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(10px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-box {
            background: var(--card-bg);
            border-radius: 30px;
            border: 3px solid var(--red);
            padding: 35px 30px;
            width: 90%;
            max-width: 350px;
            text-align: center;
            box-shadow: var(--shadow-glow);
            position: relative;
            animation: slideUp 0.4s ease;
        }

        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--red), var(--gold));
            border-radius: 30px 30px 0 0;
        }

        .modal-box h2 {
            color: var(--red);
            margin-bottom: 25px;
            font-size: 24px;
            font-weight: 900;
        }

        .input-key {
            width: 100%;
            padding: 18px;
            border-radius: 18px;
            border: 2px solid var(--card-border);
            background: rgba(255, 255, 255, 0.9);
            color: var(--text-primary);
            font-size: 22px;
            font-weight: 900;
            letter-spacing: 3px;
            text-align: center;
            margin-bottom: 25px;
            transition: all 0.3s ease;
            font-family: 'Montserrat', monospace;
        }

        .input-key:focus {
            outline: none;
            border-color: var(--red);
            box-shadow: 0 0 0 4px rgba(230, 57, 70, 0.2);
            background: white;
        }

        .modal-buttons {
            display: flex;
            gap: 12px;
            margin-top: 10px;
        }

        .modal-buttons button {
            flex: 1;
            padding: 14px;
            border-radius: 15px;
            font-weight: 900;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .modal-btn-close {
            background: rgba(230, 57, 70, 0.1);
            color: var(--red);
            border: 2px solid var(--red);
        }

        .modal-btn-close:hover {
            background: var(--red);
            color: white;
        }

        .modal-btn-confirm {
            background: linear-gradient(135deg, var(--red), var(--red-light));
            color: white;
            border: 2px solid var(--gold);
        }

        .modal-btn-confirm:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 20px rgba(230, 57, 70, 0.4);
        }

        /* Telegram Bubble */
        .tg-bubble {
            position: fixed;
            right: 20px;
            bottom: 20px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0088cc, #00acee);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            z-index: 100;
            box-shadow: 0 10px 25px rgba(0, 136, 204, 0.4);
            animation: float 2.5s ease-in-out infinite;
            cursor: pointer;
            border: 2px solid white;
            transition: all 0.3s ease;
        }

        .tg-bubble:hover {
            transform: scale(1.1);
            box-shadow: 0 15px 30px rgba(0, 136, 204, 0.6);
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        /* Hiệu ứng pháo hoa khi kích hoạt */
        .firework {
            position: fixed;
            width: 5px;
            height: 5px;
            border-radius: 50%;
            pointer-events: none;
            z-index: 9999;
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(230, 57, 70, 0.1);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--red);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--red-light);
        }

        /* Responsive */
        @media (max-width: 480px) {
            .container {
                padding: 12px;
            }
            
            .logo-text {
                font-size: 20px;
            }
            
            .balance-val {
                font-size: 36px;
            }
            
            .game-img {
                width: 80px;
                height: 80px;
            }
            
            .nav-grid {
                gap: 10px;
            }
            
            .nav-item {
                padding: 15px 8px;
                font-size: 10px;
            }
            
            .nav-item i {
                font-size: 22px;
            }
            
            .sidebar-menu {
                width: 280px;
                padding: 70px 15px 20px;
            }
        }

        @media (max-width: 360px) {
            .game-grid {
                grid-template-columns: 1fr;
            }
            
            .nav-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
    </style>
</head>
<body>
    <!-- Nền Tết -->
    <div class="tet-bg"></div>
    
    <!-- Pháo hoa nền -->
    <canvas class="fireworks" id="fireworksCanvas"></canvas>
    
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    
    <!-- Sidebar Menu -->
    <div class="sidebar-menu" id="sidebarMenu">
        <div class="sidebar-header">
            <div class="sidebar-avatar">
                <?php echo isset($_SESSION['avatar']) && $_SESSION['avatar'] === 'nu' ? '👩' : '👨'; ?>
            </div>
            <div class="sidebar-user-info">
                <h3><?php echo htmlspecialchars($username); ?></h3>
                <p>VIP Member</p>
            </div>
        </div>
        
        <div class="menu-items">
            <a href="home.php" class="menu-item">
                <i class="fas fa-home"></i>
                <span>Trang chủ</span>
            </a>
            <a href="muakey.php" class="menu-item">
                <i class="fas fa-key"></i>
                <span>Mua key VIP</span>
                <span class="menu-badge" style="background: var(--red); color: white; padding: 2px 8px; border-radius: 10px; font-size: 10px;">Mới</span>
            </a>
            <a href="naptien.php" class="menu-item">
                <i class="fas fa-coins"></i>
                <span>Nạp tiền</span>
            </a>
            <a href="lichsu.php" class="menu-item">
                <i class="fas fa-history"></i>
                <span>Lịch sử giao dịch</span>
            </a>
            
            <!-- Nút đăng xuất -->
            <button class="logout-menu-btn" onclick="window.location.href='logout.php'">
                <i class="fas fa-sign-out-alt"></i>
                <span>Đăng xuất</span>
            </button>
        </div>
    </div>

    <!-- Telegram Bubble -->
    <div class="tg-bubble" onclick="window.location.href='https://t.me/tiendataox'">
        <i class="fab fa-telegram-plane"></i>
    </div>

    <!-- Modal nhập key -->
    <div class="modal" id="keyModal">
        <div class="modal-box">
            <h2>🔑 NHẬP KEY VIP</h2>
            <div style="margin-bottom: 15px; text-align: center;">
                <p style="color: var(--text-secondary); font-size: 14px; margin-bottom: 10px;">
                    Nhập key VIP để kích hoạt tất cả game
                </p>
                <div style="background: rgba(255, 215, 0, 0.1); padding: 10px; border-radius: 10px; border: 1px solid var(--gold);">
                    <i class="fas fa-crown" style="color: var(--gold); margin-right: 5px;"></i>
                    <span style="color: var(--text-primary); font-size: 12px;">
                        Một key kích hoạt tất cả <?php echo count($games); ?> game
                    </span>
                </div>
            </div>
            
            <input id="key_code" class="input-key" placeholder="Nhập KEY VIP" maxlength="20">
            
            <div style="margin: 15px 0; text-align: left;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                    <i class="fas fa-check-circle" style="color: var(--green);"></i>
                    <span style="font-size: 13px; color: var(--text-secondary);">
                        Kích hoạt <?php echo count($games); ?> game
                    </span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-infinity" style="color: var(--gold);"></i>
                    <span style="font-size: 13px; color: var(--text-secondary);">
                        Thời hạn: Vĩnh viễn
                    </span>
                </div>
            </div>
            
            <div class="modal-buttons">
                <button class="modal-btn-close" onclick="closeModal()">
                    <i class="fas fa-times"></i> ĐÓNG
                </button>
                <button class="modal-btn-confirm" id="confirmBtn">
                    <i class="fas fa-key"></i> KÍCH HOẠT
                </button>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Header với menu button -->
        <div class="header">
            <div class="logo-text">🐎 VIP TẾT 2026</div>
            <div class="menu-btn" id="menuBtn" onclick="toggleSidebar()">
                <div class="menu-line"></div>
                <div class="menu-line"></div>
                <div class="menu-line"></div>
            </div>
        </div>

        <!-- Wallet Card -->
        <div class="wallet-card">
            <div class="vip-badge">PREMIUM MEMBER</div>
            <div class="balance-val"><?php echo format_currency($balance); ?> VNĐ</div>
            <div class="user-welcome">Chào mừng <b><?php echo htmlspecialchars($username); ?></b></div>
            <?php if(!empty($user_key)): ?>
            <div style="margin-top: 15px; padding: 8px 15px; background: rgba(46, 139, 87, 0.1); border-radius: 15px; border: 1px solid var(--green);">
                <span style="color: var(--green); font-size: 12px;">
                    <i class="fas fa-check-circle"></i> ĐÃ KÍCH HOẠT VIP
                </span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Navigation -->
        <div class="nav-grid">
            <div class="nav-item" onclick="window.location.href='muakey.php'">
                <i class="fas fa-bolt"></i>
                MUA KEY
            </div>
            <div class="nav-item" onclick="window.location.href='naptien.php'">
                <i class="fas fa-piggy-bank"></i>
                NẠP TIỀN
            </div>
            <div class="nav-item" onclick="window.location.href='lichsu.php'">
                <i class="fas fa-receipt"></i>
                LỊCH SỬ
            </div>
        </div>

        <!-- Games Grid -->
        <div class="game-grid">
            <?php foreach($games as $game_name => $game_file): ?>
            <div class="game-card">
                <?php if(in_array($game_name, ['Sunwin', 'Hitclub', 'Bit789', 'Ta28', 'Tik88'])): ?>
                <div class="hot-tag">HOT</div>
                <?php endif; ?>
                <img src="assets/<?php echo strtolower($game_name); ?>.<?php echo $game_name === 'Ta28' ? 'png' : 'jpg'; ?>" 
                     class="game-img" 
                     alt="<?php echo $game_name; ?>"
                     onerror="this.src='https://via.placeholder.com/90?text=<?php echo $game_name; ?>'">
                <div class="game-title"><?php echo $game_name; ?></div>
                <button class="play-btn <?php echo !empty($user_key) ? 'activated' : ''; ?>" 
                        onclick="playGame('<?php echo $game_file; ?>', '<?php echo $game_name; ?>')">
                    <?php if(empty($user_key)): ?>
                        <i class="fas fa-play"></i> CHƠI NGAY
                    <?php else: ?>
                        <i class="fas fa-play-circle"></i> ĐÃ KÍCH HOẠT
                    <?php endif; ?>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Biến lưu game hiện tại
        let currentGameFile = '';
        let currentGameName = '';
        
        // Toggle sidebar menu
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebarMenu');
            const overlay = document.getElementById('sidebarOverlay');
            const menuBtn = document.getElementById('menuBtn');
            
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            menuBtn.classList.toggle('active');
            
            // Prevent body scroll when sidebar is open
            document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
        }

        // Close sidebar when clicking outside
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebarMenu');
            const menuBtn = document.getElementById('menuBtn');
            const overlay = document.getElementById('sidebarOverlay');
            
            if (sidebar.classList.contains('active') && 
                !sidebar.contains(e.target) && 
                !menuBtn.contains(e.target)) {
                toggleSidebar();
            }
        });

        // Close sidebar with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const sidebar = document.getElementById('sidebarMenu');
                if (sidebar.classList.contains('active')) {
                    toggleSidebar();
                }
            }
        });

        // Play game function
        function playGame(gameFile, gameName) {
            currentGameFile = gameFile;
            currentGameName = gameName;
            
            // Gửi AJAX để kiểm tra xem user đã có key chưa
            fetch('check_user_key.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `username=<?php echo urlencode($username); ?>`
            })
            .then(response => response.json())
            .then(data => {
                if (data.has_key) {
                    // Đã có key, chơi game ngay
                    launchGame();
                } else {
                    // Chưa có key, hiển thị modal nhập key
                    showKeyModal();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Fallback: hiển thị modal nhập key
                showKeyModal();
            });
        }

        // Hiển thị modal nhập key
        function showKeyModal() {
            document.getElementById('keyModal').style.display = 'flex';
            document.getElementById('key_code').value = '';
            setTimeout(() => document.getElementById('key_code').focus(), 200);
        }

        // Đóng modal
        function closeModal() {
            document.getElementById('keyModal').style.display = 'none';
        }

        // Xác nhận key
        document.getElementById('confirmBtn').onclick = function() {
            const key = document.getElementById('key_code').value.trim();
            
            if (!key) {
                Swal.fire({
                    title: '⚠️ Thiếu thông tin',
                    text: 'Vui lòng nhập key VIP!',
                    icon: 'warning',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#E63946',
                    background: 'rgba(255, 255, 255, 0.95)',
                    color: '#8B0000'
                });
                return;
            }
            
            // Hiệu ứng loading
            const btn = this;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang kích hoạt...';
            btn.disabled = true;
            
            // Gửi key lên server để kích hoạt
            fetch('activate_key.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `key=${encodeURIComponent(key)}&username=<?php echo urlencode($username); ?>`
            })
            .then(response => response.json())
            .then(data => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                
                if (data.success) {
                    // Đóng modal
                    closeModal();
                    
                    // Hiển thị thông báo thành công
                    showSuccessAnimation();
                    
                    // Cập nhật trạng thái nút
                    updateGameButtons();
                    
                    // Tự động mở game sau 2 giây
                    setTimeout(() => {
                        launchGame();
                    }, 2000);
                } else {
                    Swal.fire({
                        title: '❌ Key không hợp lệ',
                        text: data.message || 'Key không hợp lệ hoặc đã hết hạn!',
                        icon: 'error',
                        confirmButtonText: 'Thử lại',
                        confirmButtonColor: '#E63946',
                        background: 'rgba(255, 255, 255, 0.95)',
                        color: '#8B0000'
                    });
                }
            })
            .catch(error => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                
                Swal.fire({
                    title: '⚠️ Lỗi kết nối',
                    text: 'Không thể kết nối đến máy chủ. Vui lòng thử lại sau!',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#E63946',
                    background: 'rgba(255, 255, 255, 0.95)',
                    color: '#8B0000'
                });
            });
        };

        // Khởi chạy game
        function launchGame() {
            // Gửi AJAX để lấy key của user
            fetch('get_user_key.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `username=<?php echo urlencode($username); ?>`
            })
            .then(response => response.json())
            .then(data => {
                if (data.key) {
                    // Chuyển hướng đến game với key
                    window.location.href = currentGameFile + '?key=' + data.key + '&user=<?php echo urlencode($username); ?>';
                } else {
                    // Fallback: chuyển hướng không có key
                    window.location.href = currentGameFile;
                }
            })
            .catch(error => {
                // Fallback: chuyển hướng không có key
                window.location.href = currentGameFile;
            });
        }

        // Hiệu ứng thành công với pháo hoa
        function showSuccessAnimation() {
            // Hiển thị thông báo
            Swal.fire({
                title: '🎉 KÍCH HOẠT THÀNH CÔNG!',
                html: `
                    <div style="text-align: center; padding: 15px;">
                        <div style="font-size: 50px; color: #FFD700; margin-bottom: 15px;">🎮</div>
                        <h3 style="color: #E63946; margin-bottom: 10px;">ĐÃ KÍCH HOẠT VIP!</h3>
                        <p style="color: #8B4513; margin-bottom: 20px;">
                            Tất cả game đã được kích hoạt thành công!
                        </p>
                        <div style="background: rgba(46, 139, 87, 0.1); padding: 15px; border-radius: 12px; border: 2px solid #2E8B57; margin: 15px 0;">
                            <p style="margin: 10px 0; color: #2E8B57; font-size: 14px;">
                                <i class="fas fa-check-circle"></i> Tất cả <?php echo count($games); ?> game đã mở khóa
                            </p>
                            <p style="margin: 10px 0; color: #2E8B57; font-size: 14px;">
                                <i class="fas fa-infinity"></i> Thời hạn: Vĩnh viễn
                            </p>
                        </div>
                    </div>
                `,
                icon: 'success',
                timer: 2000,
                showConfirmButton: false,
                background: 'rgba(255, 255, 255, 0.95)',
                color: '#8B0000'
            });

            // Tạo hiệu ứng pháo hoa
            createFireworks();
        }

        // Tạo hiệu ứng pháo hoa
        function createFireworks() {
            const colors = ['#FFD700', '#FF6B6B', '#E63946', '#2E8B57', '#32CD32', '#0088CC'];
            
            for (let i = 0; i < 50; i++) {
                setTimeout(() => {
                    const firework = document.createElement('div');
                    firework.className = 'firework';
                    
                    // Random màu
                    const color = colors[Math.floor(Math.random() * colors.length)];
                    
                    // Random vị trí
                    const left = Math.random() * 100;
                    const top = Math.random() * 100;
                    
                    // Random kích thước
                    const size = Math.random() * 6 + 3;
                    
                    firework.style.left = left + '%';
                    firework.style.top = top + '%';
                    firework.style.width = size + 'px';
                    firework.style.height = size + 'px';
                    firework.style.background = color;
                    firework.style.boxShadow = `0 0 ${size * 2}px ${color}`;
                    
                    document.body.appendChild(firework);
                    
                    // Animation
                    firework.animate([
                        { transform: 'scale(0.1)', opacity: 1 },
                        { transform: `scale(${size * 2})`, opacity: 0 }
                    ], {
                        duration: 1000,
                        easing: 'ease-out'
                    });
                    
                    // Xóa sau khi animation kết thúc
                    setTimeout(() => {
                        firework.remove();
                    }, 1000);
                }, i * 50);
            }
        }

        // Cập nhật tất cả nút game
        function updateGameButtons() {
            const buttons = document.querySelectorAll('.play-btn');
            buttons.forEach(btn => {
                btn.classList.add('activated');
                btn.innerHTML = '<i class="fas fa-play-circle"></i> ĐÃ KÍCH HOẠT';
            });
        }

        // Xử lý input key
        document.getElementById('key_code').addEventListener('input', function(e) {
            let value = e.target.value.toUpperCase();
            // Chỉ cho phép chữ, số và dấu gạch ngang
            value = value.replace(/[^A-Z0-9\-]/g, '');
            e.target.value = value;
        });

        // Đóng modal bằng ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
                const sidebar = document.getElementById('sidebarMenu');
                if (sidebar.classList.contains('active')) {
                    toggleSidebar();
                }
            }
        });

        // Pháo hoa nền
        const canvas = document.getElementById('fireworksCanvas');
        const ctx = canvas.getContext('2d');
        
        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }
        
        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);
        
        const particles = [];
        const colors = ['#FFD700', '#FF6B6B', '#E63946', '#FFA500', '#FF1493'];
        
        class Particle {
            constructor() {
                this.x = Math.random() * canvas.width;
                this.y = Math.random() * canvas.height;
                this.size = Math.random() * 3 + 1;
                this.speedX = Math.random() * 2 - 1;
                this.speedY = Math.random() * 2 - 1;
                this.color = colors[Math.floor(Math.random() * colors.length)];
                this.opacity = Math.random() * 0.5 + 0.3;
            }
            
            update() {
                this.x += this.speedX;
                this.y += this.speedY;
                
                if (this.x > canvas.width) this.x = 0;
                if (this.x < 0) this.x = canvas.width;
                if (this.y > canvas.height) this.y = 0;
                if (this.y < 0) this.y = canvas.height;
            }
            
            draw() {
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fillStyle = this.color;
                ctx.globalAlpha = this.opacity;
                ctx.fill();
                ctx.globalAlpha = 1;
            }
        }
        
        function initParticles() {
            for (let i = 0; i < 80; i++) {
                particles.push(new Particle());
            }
        }
        
        function animateParticles() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            
            particles.forEach(particle => {
                particle.update();
                particle.draw();
            });
            
            requestAnimationFrame(animateParticles);
        }
        
        initParticles();
        animateParticles();
        
        // Thêm hiệu ứng Tết
        function createTetEffect() {
            const tetTexts = ['🎉', '🐎', '🧧', '🎊', '💰', '🎁', '🎮', '🌟'];
            const tetElement = document.createElement('div');
            tetElement.innerHTML = tetTexts[Math.floor(Math.random() * tetTexts.length)];
            tetElement.style.position = 'fixed';
            tetElement.style.left = Math.random() * 100 + '%';
            tetElement.style.top = '-50px';
            tetElement.style.fontSize = (Math.random() * 30 + 20) + 'px';
            tetElement.style.zIndex = '3';
            tetElement.style.pointerEvents = 'none';
            tetElement.style.animation = `fall ${Math.random() * 3 + 2}s linear forwards`;
            
            document.body.appendChild(tetElement);
            
            setTimeout(() => {
                tetElement.remove();
            }, 5000);
        }
        
        // Thêm style animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fall {
                to {
                    transform: translateY(calc(100vh + 50px)) rotate(360deg);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
        
        // Tạo hiệu ứng Tết mỗi 3-5 giây
        setInterval(createTetEffect, 3000);
        
        // Tạo một vài hiệu ứng ban đầu
        for (let i = 0; i < 5; i++) {
            setTimeout(createTetEffect, i * 500);
        }
        
        // Kiểm tra trạng thái kích hoạt khi load trang
        window.addEventListener('load', function() {
            <?php if(!empty($user_key)): ?>
            // Nếu đã có key, cập nhật nút
            updateGameButtons();
            
            // Hiển thị thông báo nhỏ
            setTimeout(() => {
                Swal.fire({
                    title: '✅ VIP ĐÃ KÍCH HOẠT',
                    text: 'Bạn có thể chơi tất cả các game!',
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end',
                    background: 'rgba(255, 255, 255, 0.95)',
                    color: '#8B0000'
                });
            }, 1000);
            <?php endif; ?>
        });
    </script>
</body>
</html>