<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$username = $_SESSION['username'] ?? 'Khách';
$email = $_SESSION['email'] ?? '';
$avatar = $_SESSION['avatar'] ?? 'nam';
$user_id = $_SESSION['user_id'] ?? '';

$USER_FILE = 'nguoidung.json';
$balance = 0;
$vip_level = 1;
$total_deposited = 0;

$all_users = [];
$current_user = null;

if (file_exists($USER_FILE)) {
    $jsonContent = file_get_contents($USER_FILE);
    $all_users = json_decode($jsonContent, true);
    
    if ($all_users !== null && is_array($all_users)) {
        foreach ($all_users as $user) {
            if (isset($user['username']) && $user['username'] === $username) {
                $current_user = $user;
                $vip_level = $user['vip_level'] ?? 1;
                $total_deposited = $user['total_deposited'] ?? 0;
                $email = $user['email'] ?? $email;
                $avatar = $user['avatar'] ?? $avatar;
                $user_id = $user['id'] ?? $user_id;
                $balance = $user['balance'] ?? 0;
                break;
            }
        }
    }
}

$is_admin = ($username === 'tiendat');
$_SESSION['balance'] = $balance;
$_SESSION['vip_level'] = $vip_level;

function format_currency($amount) {
    return number_format(floatval($amount), 0, ',', '.');
}

// Kiểm tra trạng thái kích hoạt từ file user_key.json
$is_activated = false;
$user_key_file = 'user_key.json';
$activated_games = [];
$current_key_info = null;

if (file_exists($user_key_file)) {
    $user_keys = json_decode(file_get_contents($user_key_file), true);
    if ($user_keys && is_array($user_keys)) {
        foreach ($user_keys as $uk) {
            if (isset($uk['username']) && $uk['username'] === $username) {
                // Kiểm tra ngày hết hạn
                if (isset($uk['expiry_date'])) {
                    if ($uk['expiry_date'] === 0 || $uk['expiry_date'] === '0') {
                        // Key vĩnh viễn
                        $is_activated = true;
                        $activated_games = $uk['games'] ?? ['all' => true];
                        $current_key_info = $uk;
                        break;
                    } else if (!empty($uk['expiry_date'])) {
                        $expiry_date = strtotime($uk['expiry_date']);
                        $current_time = time();
                        if ($expiry_date > $current_time) {
                            $is_activated = true;
                            $activated_games = $uk['games'] ?? ['all' => true];
                            $current_key_info = $uk;
                            break;
                        }
                    }
                } else {
                    // Nếu không có expiry_date thì coi như vĩnh viễn
                    $is_activated = true;
                    $activated_games = $uk['games'] ?? ['all' => true];
                    $current_key_info = $uk;
                    break;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>VIP TẾT 2026 | TRANG CHỦ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --gold: #FFD700;
            --red: #ff3e3e;
            --orange: #FF6B35;
            --dark: #0a0a0a;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-tap-highlight-color: transparent;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            color: #fff;
            overflow-x: hidden;
            background: #000;
            min-height: 100vh;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(139, 0, 0, 0.3) 0%, transparent 40%),
                radial-gradient(circle at 80% 70%, rgba(255, 107, 53, 0.2) 0%, transparent 40%);
        }
        
        /* Header */
        .header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(10, 10, 10, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 2px solid var(--gold);
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .logo-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, var(--red), var(--orange));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--gold);
            border: 2px solid var(--gold);
        }
        
        .logo-text {
            font-weight: 900;
            font-size: 22px;
            background: linear-gradient(45deg, var(--gold), var(--orange));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        /* Menu Button */
        .menu-btn {
            background: linear-gradient(135deg, var(--red), var(--orange));
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(255, 62, 62, 0.3);
        }
        
        .menu-btn span {
            display: block;
            width: 24px;
            height: 3px;
            background: white;
            border-radius: 3px;
            transition: all 0.3s ease;
        }
        
        .menu-btn:hover {
            transform: rotate(90deg);
            box-shadow: 0 8px 20px rgba(255, 62, 62, 0.5);
        }
        
        /* Main Content */
        .main-content {
            max-width: 1400px;
            margin: 100px auto 30px;
            padding: 0 20px;
        }
        
        /* User Info Card */
        .user-card {
            background: rgba(20, 20, 20, 0.9);
            border-radius: 25px;
            padding: 25px;
            margin-bottom: 25px;
            border: 2px solid var(--gold);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
        }
        
        .user-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .user-avatar {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--red), var(--orange));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            border: 3px solid var(--gold);
        }
        
        .user-info {
            flex: 1;
        }
        
        .username {
            font-size: 24px;
            font-weight: 900;
            color: var(--gold);
            margin-bottom: 5px;
        }
        
        .user-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #aaa;
        }
        
        .status-dot {
            width: 8px;
            height: 8px;
            background: #0f0;
            border-radius: 50%;
        }
        
        .balance-section {
            background: rgba(255, 215, 0, 0.1);
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            border: 1px solid rgba(255, 215, 0, 0.3);
        }
        
        .balance-label {
            font-size: 14px;
            color: var(--gold);
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }
        
        .balance-amount {
            font-size: 36px;
            font-weight: 900;
            color: white;
        }
        
        /* Key Info */
        .key-info {
            background: rgba(20, 20, 20, 0.9);
            border-radius: 25px;
            padding: 25px;
            margin-bottom: 25px;
            border: 2px solid var(--gold);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
        }
        
        .key-info h3 {
            color: var(--gold);
            margin-bottom: 15px;
            font-size: 20px;
        }
        
        .key-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .key-detail {
            background: rgba(255, 215, 0, 0.1);
            padding: 15px;
            border-radius: 15px;
            border: 1px solid rgba(255, 215, 0, 0.3);
        }
        
        .key-detail-label {
            font-size: 12px;
            color: var(--gold);
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .key-detail-value {
            font-size: 18px;
            font-weight: 900;
            color: white;
        }
        
        /* VIP Badge */
        .vip-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, var(--gold), var(--orange));
            color: #000;
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 900;
            font-size: 16px;
            margin-top: 15px;
        }
        
        /* Tet Banner */
        .tet-banner {
            background: linear-gradient(135deg, rgba(255, 62, 62, 0.9), rgba(255, 107, 53, 0.9));
            border-radius: 25px;
            padding: 25px;
            margin-bottom: 25px;
            text-align: center;
            border: 2px solid var(--gold);
        }
        
        .tet-title {
            font-size: 28px;
            font-weight: 900;
            color: white;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .tet-subtitle {
            font-size: 16px;
            color: var(--gold);
            font-weight: 700;
        }
        
        /* Game Grid */
        .game-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        @media (max-width: 768px) {
            .game-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
        }
        
        /* Game Card - ĐƠN GIẢN HÓA */
        .game-card {
            background: rgba(20, 20, 20, 0.85);
            border-radius: 20px;
            padding: 15px;
            text-align: center;
            position: relative;
            border: 1px solid rgba(255, 215, 0, 0.3);
            transition: transform 0.2s ease;
        }
        
        .game-card:hover {
            transform: translateY(-5px);
            border-color: var(--gold);
        }
        
        /* Hot tag */
        .hot-tag {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--red);
            font-size: 8px;
            padding: 3px 7px;
            border-radius: 20px;
            font-weight: 900;
            color: #fff;
            z-index: 2;
            text-transform: uppercase;
            letter-spacing: 1px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        /* Game image */
        .game-img {
            width: 85px;
            height: 85px;
            border-radius: 20px;
            object-fit: cover;
            margin-bottom: 12px;
            border: 2px solid rgba(255, 215, 0, 0.2);
        }
        
        /* Game title */
        .game-title {
            font-weight: 900;
            margin-bottom: 12px;
            color: #fff;
            font-size: 14px;
        }
        
        /* Play button */
        .play-btn {
            width: 100%;
            padding: 10px;
            border-radius: 12px;
            border: none;
            font-weight: 900;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            color: #000;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.2s ease;
        }
        
        .play-btn:hover {
            opacity: 0.9;
        }
        
        /* VIP tag */
        .vip-game-tag {
            position: absolute;
            top: 10px;
            left: 10px;
            background: linear-gradient(135deg, var(--gold), #FFA500);
            color: #000;
            padding: 3px 7px;
            border-radius: 12px;
            font-size: 8px;
            font-weight: 900;
            z-index: 2;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        /* New tag */
        .new-game-tag {
            position: absolute;
            top: 10px;
            left: 10px;
            background: linear-gradient(135deg, #00c6ff, #0072ff);
            color: white;
            padding: 3px 7px;
            border-radius: 12px;
            font-size: 8px;
            font-weight: 900;
            z-index: 2;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        /* Telegram Button */
        .telegram-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            background: #229ED9;
            border-radius: 50%;
            color: white;
            font-size: 28px;
            cursor: pointer;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .telegram-btn:hover {
            transform: scale(1.1);
        }
        
        /* Key Modal */
        .key-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.95);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .key-modal-box {
            background: rgba(20, 20, 20, 0.98);
            border-radius: 25px;
            border: 3px solid var(--gold);
            padding: 30px;
            width: 90%;
            max-width: 400px;
            text-align: center;
            position: relative;
        }
        
        .key-input {
            width: 100%;
            padding: 20px;
            border-radius: 15px;
            border: 2px solid var(--gold);
            background: rgba(0, 0, 0, 0.8);
            color: var(--gold);
            font-size: 20px;
            font-weight: 900;
            letter-spacing: 1px;
            text-align: center;
            margin: 20px 0;
            outline: none;
            text-transform: uppercase;
        }
        
        .key-modal-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .key-modal-btn {
            flex: 1;
            padding: 15px;
            border-radius: 15px;
            font-weight: 900;
            border: none;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.2s ease;
        }
        
        .key-modal-close {
            background: #444;
            color: #fff;
        }
        
        .key-modal-confirm {
            background: linear-gradient(135deg, var(--red), var(--orange));
            color: white;
        }
        
        .key-modal-btn:hover {
            opacity: 0.9;
        }
        
        /* Status Message */
        .key-status-message {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.95);
            border-radius: 25px;
            display: none;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 20px;
            z-index: 10;
        }
        
        .status-icon {
            font-size: 60px;
            margin-bottom: 10px;
        }
        
        .status-success {
            color: #00ff00;
        }
        
        .status-error {
            color: var(--red);
        }
        
        .status-message {
            font-size: 22px;
            font-weight: 900;
            color: white;
            text-align: center;
            padding: 0 20px;
        }
        
        /* Menu Sidebar */
        .menu-sidebar {
            position: fixed;
            top: 0;
            left: -300px;
            width: 300px;
            height: 100vh;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(20px);
            z-index: 1500;
            padding: 30px 20px;
            transition: left 0.3s ease;
            border-right: 3px solid var(--gold);
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        
        .menu-sidebar.active {
            left: 0;
        }
        
        .menu-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            z-index: 1499;
            display: none;
        }
        
        .menu-overlay.active {
            display: block;
        }
        
        .menu-header {
            display: flex;
            align-items: center;
            gap: 15px;
            padding-bottom: 25px;
            border-bottom: 2px solid rgba(255, 215, 0, 0.4);
            margin-bottom: 30px;
        }
        
        .menu-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--red), var(--orange));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            border: 3px solid var(--gold);
        }
        
        .menu-user h3 {
            color: var(--gold);
            font-size: 22px;
            font-weight: 900;
            margin-bottom: 8px;
        }
        
        .menu-user p {
            color: #ccc;
            font-size: 14px;
        }
        
        /* Menu items */
        .menu-items {
            display: flex;
            flex-direction: column;
            gap: 15px;
            flex: 1;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 15px;
            color: white;
            text-decoration: none;
            transition: all 0.2s ease;
            font-size: 18px;
            border: 2px solid transparent;
        }
        
        .menu-item:hover {
            background: linear-gradient(135deg, rgba(255, 62, 62, 0.25), rgba(255, 107, 53, 0.25));
            transform: translateX(5px);
            border-color: var(--gold);
        }
        
        .menu-item.active {
            background: linear-gradient(135deg, rgba(255, 62, 62, 0.35), rgba(255, 107, 53, 0.35));
            border: 2px solid var(--orange);
            transform: translateX(5px);
        }
        
        .menu-item i {
            font-size: 24px;
            color: var(--gold);
            width: 30px;
            text-align: center;
        }
        
        .menu-item span {
            font-weight: 900;
            font-size: 18px;
            letter-spacing: 0.5px;
        }
        
        /* Section Title */
        .section-title {
            font-size: 22px;
            font-weight: 900;
            color: var(--gold);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header {
                padding: 12px 15px;
            }
            
            .logo-text {
                font-size: 18px;
            }
            
            .main-content {
                margin-top: 80px;
                padding: 0 15px;
            }
            
            .user-card {
                padding: 20px;
            }
            
            .username {
                font-size: 20px;
            }
            
            .balance-amount {
                font-size: 28px;
            }
            
            .tet-title {
                font-size: 22px;
            }
            
            .telegram-btn {
                width: 55px;
                height: 55px;
                font-size: 24px;
                bottom: 15px;
                right: 15px;
            }
            
            .key-modal-box {
                padding: 25px 20px;
            }
            
            /* Menu Sidebar trên mobile */
            .menu-sidebar {
                width: 280px;
                left: -280px;
            }
            
            .menu-item {
                padding: 18px;
                font-size: 16px;
            }
            
            .menu-item span {
                font-size: 17px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">
            <div class="logo-icon">🎴</div>
            <div class="logo-text">VIP TẾT 2026</div>
        </div>
        
        <button class="menu-btn" id="menuBtn">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </header>
    
    <!-- Menu Sidebar -->
    <div class="menu-overlay" id="menuOverlay"></div>
    <div class="menu-sidebar" id="menuSidebar">
        <div class="menu-header">
            <div class="menu-avatar">
                <?php echo $is_admin ? '👑' : ($avatar === 'nu' ? '👩' : '👨'); ?>
            </div>
            <div class="menu-user">
                <h3><?php echo htmlspecialchars($username); ?></h3>
                <p><?php echo htmlspecialchars($email); ?></p>
            </div>
        </div>
        
        <nav class="menu-items">
            <a href="home.php" class="menu-item active">
                <i class="fas fa-home"></i>
                <span>Trang chủ</span>
            </a>
            
            <a href="muakey.php" class="menu-item">
                <i class="fas fa-key"></i>
                <span>Mua key</span>
            </a>
            
            <a href="naptien.php" class="menu-item">
                <i class="fas fa-coins"></i>
                <span>Nạp tiền</span>
            </a>
            
            <!-- Thêm mục Nhập code vào đây -->
            <a href="code.php" class="menu-item">
                <i class="fas fa-ticket-alt"></i>
                <span>Nhập code</span>
            </a>
            
            <?php if ($is_admin): ?>
            <a href="admin.php" class="menu-item">
                <i class="fas fa-shield-alt"></i>
                <span>Quản trị</span>
            </a>
            <?php endif; ?>
            
            <a href="logout.php" class="menu-item">
                <i class="fas fa-sign-out-alt"></i>
                <span>Đăng xuất</span>
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- User Card -->
        <div class="user-card">
            <div class="user-header">
                <div class="user-avatar">
                    <?php echo $is_admin ? '👑' : ($avatar === 'nu' ? '👩' : '👨'); ?>
                </div>
                <div class="user-info">
                    <div class="username"><?php echo htmlspecialchars($username); ?></div>
                    <div class="user-status">
                        <div class="status-dot"></div>
                        <?php echo $is_activated ? 'Đã kích hoạt' : 'Chưa kích hoạt'; ?>
                    </div>
                    <div class="vip-badge">
                        <i class="fas fa-crown"></i>
                        VIP <?php echo $vip_level; ?>
                    </div>
                </div>
            </div>
            
            <div class="balance-section">
                <div class="balance-label">Số dư tài khoản</div>
                <div class="balance-amount"><?php echo format_currency($balance); ?> VNĐ</div>
            </div>
        </div>
        
        <?php if ($is_activated && $current_key_info): ?>
        <!-- Key Info -->
        <div class="key-info">
            <h3><i class="fas fa-key"></i> THÔNG TIN KEY ĐANG KÍCH HOẠT</h3>
            <div class="key-details">
                <div class="key-detail">
                    <div class="key-detail-label">Key</div>
                    <div class="key-detail-value"><?php echo htmlspecialchars($current_key_info['key'] ?? ''); ?></div>
                </div>
                <div class="key-detail">
                    <div class="key-detail-label">Kích hoạt lúc</div>
                    <div class="key-detail-value"><?php echo isset($current_key_info['activated_at']) ? date('d/m/Y H:i', strtotime($current_key_info['activated_at'])) : 'N/A'; ?></div>
                </div>
                <div class="key-detail">
                    <div class="key-detail-label">Hết hạn</div>
                    <div class="key-detail-value">
                        <?php 
                        if (isset($current_key_info['expiry_date'])) {
                            if ($current_key_info['expiry_date'] === 0 || $current_key_info['expiry_date'] === '0') {
                                echo 'VĨNH VIỄN';
                            } else {
                                echo date('d/m/Y H:i', strtotime($current_key_info['expiry_date']));
                            }
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </div>
                </div>
                <div class="key-detail">
                    <div class="key-detail-label">Trạng thái</div>
                    <div class="key-detail-value" style="color: #0f0;">ĐANG HOẠT ĐỘNG</div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Tet Banner -->
        <div class="tet-banner">
            <h2 class="tet-title">🎉 CHÚC MỪNG NĂM MỚI 🎉</h2>
            <p class="tet-subtitle">Xuân Bính Ngọ 2026 - An khang thịnh vượng</p>
        </div>
        
        <!-- Games Grid -->
        <h2 class="section-title">
            <i class="fas fa-gamepad"></i> GAME NỔI BẬT
        </h2>
        
        <div class="game-grid">
            <!-- Sunwin -->
            <div class="game-card">
                <div class="hot-tag">HOT</div>
                <div class="vip-game-tag">VIP</div>
                
                <img src="assets/sunwin.png" class="game-img" alt="Sunwin" onerror="this.onerror=null; this.src='https://i.postimg.cc/y6wrZ8xx/IMG-7874.jpg'">
                
                <div class="game-title">Sunwin</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='sunwin.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- 789Club -->
            <div class="game-card">
                <div class="vip-game-tag">VIP</div>
                
                <img src="assets/789club.png" class="game-img" alt="789Club" onerror="this.onerror=null; this.src='https://raw.githubusercontent.com/csgopravo/csgopravo.github.io/main/789-logo.png'">
                
                <div class="game-title">789Club</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='789.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- B52 -->
            <div class="game-card">
                <div class="vip-game-tag">VIP</div>
                
                <img src="assets/b52.png" class="game-img" alt="B52" onerror="this.onerror=null; this.src='https://i.postimg.cc/ZKdxtPTK/IMG-7873.jpg'">
                
                <div class="game-title">B52</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='b52.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- Hitclub -->
            <div class="game-card">
                <div class="hot-tag">HOT</div>
                <div class="vip-game-tag">VIP</div>
                
                <img src="assets/hitclub.png" class="game-img" alt="Hitclub" onerror="this.onerror=null; this.src='https://i.postimg.cc/L6LQBFgT/IMG-7875.jpg'">
                
                <div class="game-title">Hitclub</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='hit.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- 68GB -->
            <div class="game-card">
                <div class="vip-game-tag">VIP</div>
                
                <img src="assets/68gb.jpeg" class="game-img" alt="68GB" onerror="this.onerror=null; this.src='https://i.postimg.cc/3NW0zn3D/avatars-JDQY6m-Ls5bgz-XYhz-z-LSEKA-t1080x1080.jpg'">
                
                <div class="game-title">68GB</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='68gb.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- 79CLUB -->
            <div class="game-card">
                <div class="new-game-tag">NEW</div>
                
                <img src="assets/79club.jpg" class="game-img" alt="79CLUB" onerror="this.onerror=null; this.src='https://via.placeholder.com/150'">
                
                <div class="game-title">79CLUB</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='79club.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- Betvip -->
            <div class="game-card">
                <div class="vip-game-tag">VIP</div>
                
                <img src="assets/betvip.jpeg" class="game-img" alt="Betvip" onerror="this.onerror=null; this.src='https://i.postimg.cc/Nj4NDCNW/betvip.webp'">
                
                <div class="game-title">Betvip</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='bet.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- Bit789 -->
            <div class="game-card">
                <div class="new-game-tag">NEW</div>
                
                <img src="assets/bit789.jpg" class="game-img" alt="Bit789" onerror="this.onerror=null; this.src='https://via.placeholder.com/150'">
                
                <div class="game-title">Bit789</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='bit.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- LC79 -->
            <div class="game-card">
                <div class="hot-tag">HOT</div>
                <div class="vip-game-tag">VIP</div>
                
                <img src="assets/lc79.jpg" class="game-img" alt="LC79" onerror="this.onerror=null; this.src='https://i.postimg.cc/NGKy82K4/lc79.webp'">
                
                <div class="game-title">LC79</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='lc.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- LUCK8 -->
            <div class="game-card">
                <div class="new-game-tag">NEW</div>
                
                <img src="assets/luck8.jpg" class="game-img" alt="LUCK8" onerror="this.onerror=null; this.src='https://via.placeholder.com/150'">
                
                <div class="game-title">LUCK8</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='luck8.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- SAO789 -->
            <div class="game-card">
                <div class="hot-tag">HOT</div>
                <div class="vip-game-tag">VIP</div>
                
                <img src="assets/sao789.jpg" class="game-img" alt="SAO789" onerror="this.onerror=null; this.src='https://i.postimg.cc/SxW1T86D/images.jpg'">
                
                <div class="game-title">SAO789</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='sao.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- XOC88 -->
            <div class="game-card">
                <div class="new-game-tag">NEW</div>
                
                <img src="assets/xoc88.jpg" class="game-img" alt="XOC88" onerror="this.onerror=null; this.src='https://via.placeholder.com/150'">
                
                <div class="game-title">XOC88</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='xoc88.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- TA28 -->
            <div class="game-card">
                <div class="new-game-tag">NEW</div>
                
                <img src="assets/ta28.png" class="game-img" alt="TA28" onerror="this.onerror=null; this.src='https://via.placeholder.com/150'">
                
                <div class="game-title">TA28</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='ta28.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- TIK88 -->
            <div class="game-card">
                <div class="new-game-tag">NEW</div>
                
                <img src="assets/tik88.jpg" class="game-img" alt="TIK88" onerror="this.onerror=null; this.src='https://via.placeholder.com/150'">
                
                <div class="game-title">TIK88</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='tik88.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
            
            <!-- XOCDIA88 -->
            <div class="game-card">
                <div class="hot-tag">HOT</div>
                <div class="vip-game-tag">VIP</div>
                
                <img src="assets/xocdia88.jpg" class="game-img" alt="XOCDIA88" onerror="this.onerror=null; this.src='https://i.postimg.cc/wMCkTgVs/xocdia88.png'">
                
                <div class="game-title">XOCDIA88</div>
                
                <?php if ($is_activated): ?>
                <button class="play-btn" onclick="window.location.href='xd88.php'">
                    CHƠI NGAY
                </button>
                <?php else: ?>
                <button class="play-btn" onclick="openKeyModal()">
                    KÍCH HOẠT
                </button>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <!-- Telegram Button -->
    <a href="https://t.me/tiendataox" target="_blank" class="telegram-btn">
        <i class="fab fa-telegram-plane"></i>
    </a>
    
    <!-- Key Modal -->
    <div class="key-modal" id="keyModal">
        <div class="key-modal-box">
            <!-- Status Message -->
            <div class="key-status-message" id="statusMessage">
                <div class="status-icon" id="statusIcon"></div>
                <div class="status-message" id="statusText"></div>
            </div>
            
            <h2 style="color:var(--gold)">🔑 NHẬP KEY KÍCH HOẠT</h2>
            <input type="text" id="keyInput" class="key-input" placeholder="NTD-841-278" maxlength="11">
            <div class="key-modal-buttons">
                <button class="key-modal-btn key-modal-close" onclick="closeKeyModal()">ĐÓNG</button>
                <button class="key-modal-btn key-modal-confirm" id="confirmBtn">XÁC NHẬN</button>
            </div>
        </div>
    </div>
    
    <script>
        // Menu Toggle
        const menuBtn = document.getElementById('menuBtn');
        const menuSidebar = document.getElementById('menuSidebar');
        const menuOverlay = document.getElementById('menuOverlay');
        
        menuBtn.addEventListener('click', () => {
            menuSidebar.classList.add('active');
            menuOverlay.classList.add('active');
        });
        
        menuOverlay.addEventListener('click', () => {
            menuSidebar.classList.remove('active');
            menuOverlay.classList.remove('active');
        });
        
        // Key Modal
        const keyModal = document.getElementById('keyModal');
        const keyInput = document.getElementById('keyInput');
        const statusMessage = document.getElementById('statusMessage');
        const statusIcon = document.getElementById('statusIcon');
        const statusText = document.getElementById('statusText');
        
        function openKeyModal() {
            keyModal.style.display = 'flex';
            statusMessage.style.display = 'none';
            keyInput.value = '';
            setTimeout(() => keyInput.focus(), 100);
            
            // Format key input cho định dạng XXX-XXX-XXX
            keyInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/-/g, '').toUpperCase();
                if (value.length > 0) {
                    // Tự động thêm dấu gạch ngang sau 3 và 6 ký tự
                    if (value.length > 6) {
                        value = value.substring(0, 3) + '-' + value.substring(3, 6) + '-' + value.substring(6, 9);
                    } else if (value.length > 3) {
                        value = value.substring(0, 3) + '-' + value.substring(3, 6);
                    }
                }
                e.target.value = value;
            });
        }
        
        function closeKeyModal() {
            keyModal.style.display = 'none';
        }
        
        // Click outside modal to close
        keyModal.addEventListener('click', function(e) {
            if (e.target === keyModal) {
                closeKeyModal();
            }
        });
        
        // Escape key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeKeyModal();
                menuSidebar.classList.remove('active');
                menuOverlay.classList.remove('active');
            }
        });
        
        // Confirm button click
        document.getElementById('confirmBtn').onclick = function() {
            const key = keyInput.value.trim().toUpperCase();
            if (!key) {
                showStatus('error', 'Vui lòng nhập key!');
                return;
            }
            
            // Kiểm tra định dạng key: XXX-XXX-XXX
            const keyPattern = /^[A-Z0-9]{3}-[A-Z0-9]{3}-[A-Z0-9]{3}$/;
            if (!keyPattern.test(key)) {
                showStatus('error', 'Key không đúng định dạng!<br>Ví dụ: NTD-841-278');
                return;
            }
            
            // Show loading
            showStatus('loading', 'Đang kiểm tra key...');
            
            // Send request to check key
            fetch('check_key.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'key=' + encodeURIComponent(key) + '&username=' + encodeURIComponent('<?php echo $username; ?>')
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showStatus('success', data.message);
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                } else {
                    showStatus('error', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showStatus('error', 'Lỗi kết nối!');
            });
        };
        
        function showStatus(type, message) {
            statusMessage.style.display = 'flex';
            
            if (type === 'success') {
                statusIcon.className = 'status-icon status-success';
                statusIcon.innerHTML = '✓';
                statusText.innerHTML = message;
                statusText.style.color = '#00ff00';
            } else if (type === 'error') {
                statusIcon.className = 'status-icon status-error';
                statusIcon.innerHTML = '✗';
                statusText.innerHTML = message;
                statusText.style.color = '#ff3e3e';
            } else if (type === 'loading') {
                statusIcon.className = 'status-icon';
                statusIcon.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                statusText.innerHTML = message;
                statusText.style.color = '#FFD700';
            }
        }
        
        // Page load
        window.addEventListener('load', () => {
            document.body.style.opacity = '0';
            document.body.style.transition = 'opacity 0.2s ease';
            
            setTimeout(() => {
                document.body.style.opacity = '1';
            }, 100);
        });
    </script>
</body>
</html>