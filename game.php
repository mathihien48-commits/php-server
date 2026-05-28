<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'] ?? 'Khách';
$email = $_SESSION['email'] ?? '';
$avatar = $_SESSION['avatar'] ?? 'nam';
$user_id = $_SESSION['user_id'] ?? '';

$USER_FILE = 'nguoidung.json';
$coins = 0;
$vip_level = 1;
$balance = 0;

if (file_exists($USER_FILE)) {
    $jsonContent = file_get_contents($USER_FILE);
    $all_users = json_decode($jsonContent, true);
    
    if ($all_users !== null && is_array($all_users)) {
        foreach ($all_users as $user) {
            if (isset($user['username']) && $user['username'] === $username) {
                $vip_level = $user['vip_level'] ?? 1;
                $avatar = $user['avatar'] ?? $avatar;
                $user_id = $user['id'] ?? $user_id;
                $coins = $user['coins'] ?? 0;
                $balance = $user['balance'] ?? 0;
                break;
            }
        }
    }
}

// CHỈ tài khoản "tiendat" mới có quyền admin
$is_admin = ($username === 'tiendat');

// Cập nhật session với coins và balance thực tế
$_SESSION['coins'] = $coins;
$_SESSION['vip_level'] = $vip_level;
$_SESSION['balance'] = $balance;

$USER_KEY_FILE = 'user_key.json';
$user_has_active_key = false;
$user_key_info = null;

if (file_exists($USER_KEY_FILE)) {
    $user_key_data = file_get_contents($USER_KEY_FILE);
    $all_user_keys = json_decode($user_key_data, true) ?: [];
    
    foreach ($all_user_keys as $user_key) {
        if (isset($user_key['username']) && $user_key['username'] === $username) {
            if (isset($user_key['expiry_date'])) {
                $expiry_time = strtotime($user_key['expiry_date']);
                if ($expiry_time > time()) {
                    $user_has_active_key = true;
                    $user_key_info = $user_key;
                } else {
                    $user_has_active_key = false;
                }
            } else {
                $user_has_active_key = true;
                $user_key_info = $user_key;
            }
            break;
        }
    }
}

$valid_key = null;
$key_info = null;

if (!$user_has_active_key) {
    $KEY_FILE = 'key.json';
    
    if (file_exists($KEY_FILE)) {
        $key_data = file_get_contents($KEY_FILE);
        $all_keys = json_decode($key_data, true) ?: [];
        
        foreach ($all_keys as $key) {
            if ($key['game_id'] == 'ALL' && $key['status'] == 'active') {
                if (isset($key['expiry_date']) && strtotime($key['expiry_date']) < time()) {
                    continue;
                }
                
                $used_by = $key['used_by'] ?? [];
                if (!is_array($used_by)) {
                    $used_by = $used_by ? [$used_by] : [];
                }
                
                if (in_array($username, $used_by)) {
                    $key_info = $key;
                    break;
                }
                
                $device_limit = $key['device_limit'] ?? 1;
                if (count($used_by) < $device_limit) {
                    $valid_key = $key['key'];
                    $key_info = $key;
                    break;
                }
            }
        }
    }
}

$assets_path = 'assets/';

$show_welcome_popup = !isset($_SESSION['game_welcome_shown']);
$_SESSION['game_welcome_shown'] = true;

// Đếm số game thực tế sẽ hiển thị
$total_games_display = 16;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chơi Game - Xuân Bính Ngọ 2026</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #FFF9F5;
            color: #1A1A1A;
            min-height: 100vh;
            position: relative;
        }

        /* Minimal Background (giống home.php) */
        .minimal-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
            opacity: 0.05;
        }

        .minimal-bg::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 30%, #E63946 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, #FF6B35 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, #FFD700 0%, transparent 50%);
        }

        /* Modern Navbar (giống home.php) */
        .modern-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(230, 57, 70, 0.15);
            padding: 16px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .logo-minimal {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .logo-dot {
            width: 8px;
            height: 8px;
            background: linear-gradient(135deg, #E63946 0%, #FF6B35 100%);
            border-radius: 50%;
            position: relative;
        }

        .logo-dot::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 16px;
            height: 16px;
            border: 2px solid #E63946;
            border-radius: 50%;
            opacity: 0.3;
        }

        .logo-text-minimal {
            font-family: 'Poppins', sans-serif;
            font-size: 20px;
            font-weight: 700;
            background: linear-gradient(135deg, #E63946, #FF6B35);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* User Dropdown Container (giống home.php) */
        .user-dropdown-container {
            position: relative;
        }

        /* User Pill (giống home.php) với HIỆU ỨNG HOVER */
        .user-pill {
            display: flex;
            align-items: center;
            gap: 12px;
            background: linear-gradient(135deg, rgba(230, 57, 70, 0.12) 0%, rgba(255, 107, 53, 0.12) 100%);
            padding: 10px 20px;
            border-radius: 50px;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            border: 2px solid rgba(230, 57, 70, 0.2);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            min-width: 200px;
        }

        .user-pill:hover {
            background: linear-gradient(135deg, rgba(230, 57, 70, 0.18) 0%, rgba(255, 107, 53, 0.18) 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(230, 57, 70, 0.12);
            border-color: rgba(230, 57, 70, 0.3);
        }

        .user-pill.active {
            background: linear-gradient(135deg, rgba(230, 57, 70, 0.2) 0%, rgba(255, 107, 53, 0.2) 100%);
            border-color: #E63946;
        }

        .user-avatar-minimal {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #E63946 0%, #FF6B35 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
            border: 3px solid white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .user-info-minimal {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            flex: 1;
        }

        .user-name-minimal {
            font-size: 15px;
            font-weight: 700;
            color: #1A1A1A;
            line-height: 1.2;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .user-balance-minimal {
            font-size: 13px;
            color: #FF6B35;
            font-weight: 700;
            margin-top: 2px;
        }

        .user-dropdown-arrow {
            color: #E63946;
            font-size: 12px;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .user-pill.active .user-dropdown-arrow {
            transform: rotate(180deg);
        }

        /* Dropdown Menu (giống home.php) */
        .user-dropdown-menu {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-radius: 12px;
            padding: 16px 0;
            box-shadow: 0 12px 32px rgba(230, 57, 70, 0.15);
            border: 1px solid rgba(230, 57, 70, 0.15);
            z-index: 1001;
            min-width: 250px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .user-dropdown-menu.active {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .user-dropdown-menu::before {
            content: '';
            position: absolute;
            top: -8px;
            right: 30px;
            width: 16px;
            height: 16px;
            background: white;
            transform: rotate(45deg);
            border-top: 1px solid rgba(230, 57, 70, 0.15);
            border-left: 1px solid rgba(230, 57, 70, 0.15);
        }

        .dropdown-header {
            padding: 0 20px 12px 20px;
            border-bottom: 1px solid rgba(230, 57, 70, 0.15);
            margin-bottom: 8px;
        }

        .dropdown-title {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        /* HIỆU ỨNG HOVER CHO MENU ITEMS - QUAN TRỌNG */
        .dropdown-menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            color: #1A1A1A;
            text-decoration: none;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            background: transparent;
        }

        .dropdown-menu-item:hover {
            background: rgba(230, 57, 70, 0.08);
            color: #E63946;
            padding-left: 24px;
        }

        .dropdown-menu-item.active {
            background: linear-gradient(135deg, rgba(230, 57, 70, 0.1) 0%, rgba(255, 107, 53, 0.1) 100%);
            color: #E63946;
            border-left: 3px solid #E63946;
        }

        .dropdown-menu-icon {
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: #E63946;
        }

        .dropdown-menu-text {
            font-size: 14px;
            font-weight: 500;
            flex: 1;
        }

        .dropdown-menu-badge {
            background: #E63946;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
        }

        .dropdown-divider {
            height: 1px;
            background: rgba(230, 57, 70, 0.15);
            margin: 8px 20px;
        }

        /* Dropdown overlay */
        .dropdown-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: transparent;
            z-index: 1000;
            display: none;
        }

        .dropdown-overlay.active {
            display: block;
        }

        /* Admin badge */
        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            color: #000;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 700;
            margin-left: 8px;
        }

        /* Main Content */
        .container {
            padding-top: 100px;
            padding-left: 16px;
            padding-right: 16px;
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        /* Hero Section */
        .hero {
            background: white;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid rgba(230, 57, 70, 0.15);
            box-shadow: 0 4px 12px rgba(230, 57, 70, 0.1);
        }

        .hero-title {
            font-family: 'Poppins', sans-serif;
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .hero-subtitle {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
        }

        .stats {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(230, 57, 70, 0.08);
            padding: 8px 12px;
            border-radius: 12px;
            font-size: 13px;
        }

        .stat-value {
            font-weight: 700;
            color: #E63946;
        }

        /* Key Status */
        .key-status {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(5, 150, 105, 0.1));
            border: 1px solid rgba(16, 185, 129, 0.2);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .key-status.inactive {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.1));
            border-color: rgba(239, 68, 68, 0.2);
        }

        .key-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .key-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #10B981, #059669);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }

        .key-icon.inactive {
            background: linear-gradient(135deg, #EF4444, #DC2626);
        }

        .key-text h4 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .key-text p {
            font-size: 13px;
            color: #666;
        }

        /* Mode Switch */
        .mode-switch {
            display: flex;
            background: white;
            border: 2px solid rgba(230, 57, 70, 0.15);
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 20px;
        }

        .mode-btn {
            flex: 1;
            background: transparent;
            border: none;
            padding: 10px;
            border-radius: 8px;
            font-size: 14px;
            color: #666;
            cursor: pointer;
            font-weight: 500;
        }

        .mode-btn.active {
            background: linear-gradient(135deg, #E63946 0%, #FF6B35 100%);
            color: white;
        }

        /* Games Grid VIP */
        .game-grid-vip {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 50px;
        }
        
        @media (max-width: 768px) {
            .game-grid-vip {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
                gap: 15px;
            }
        }

        .card-vip {
            background: white;
            border-radius: 24px;
            border: 1px solid rgba(230, 57, 70, 0.15);
            overflow: hidden;
            position: relative;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            backdrop-filter: blur(10px);
            height: 100%;
            display: flex;
            flex-direction: column;
            box-shadow: 0 8px 30px rgba(230, 57, 70, 0.1);
        }

        .card-vip:hover {
            transform: translateY(-8px) scale(1.02);
            border-color: rgba(230, 57, 70, 0.5);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15), 0 0 20px rgba(230, 57, 70, 0.2);
        }

        .card-vip::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(180deg, rgba(255,255,255,0.05) 0%, transparent 100%);
            pointer-events: none;
        }

        .badge-vip {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 800;
            z-index: 2;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        
        .badge-hot { 
            background: linear-gradient(135deg, #FFD700, #FFA500); 
            color: #000; 
        }
        
        .badge-new { 
            background: linear-gradient(135deg, #ff4d4d, #f9cb28); 
            color: #fff; 
        }
        
        .badge-online { 
            background: linear-gradient(135deg, #10B981, #059669); 
            color: #fff; 
        }
        
        .badge-vip-level { 
            background: linear-gradient(135deg, #E63946, #FF6B35); 
            color: #fff; 
        }

        .card-img-wrapper-vip {
            width: 100%;
            height: 160px;
            padding: 25px;
            background: radial-gradient(circle, rgba(230, 57, 70, 0.05) 0%, rgba(255, 255, 255, 0.2) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .card-img-vip {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 5px 15px rgba(0,0,0,0.2));
            transition: transform 0.3s;
        }
        
        .card-vip:hover .card-img-vip { 
            transform: scale(1.1); 
        }

        .card-body-vip { 
            padding: 20px; 
            position: relative; 
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .card-title-vip {
            font-size: 18px; 
            font-weight: 700; 
            margin-bottom: 6px;
            white-space: nowrap; 
            overflow: hidden; 
            text-overflow: ellipsis;
            color: #1A1A1A;
        }
        
        .card-desc-vip { 
            font-size: 13px; 
            color: #666; 
            margin-bottom: 20px; 
            font-weight: 300; 
            line-height: 1.5;
            flex-grow: 1;
        }

        .btn-play-vip {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 16px;
            background: linear-gradient(90deg, #E63946, #FF6B35);
            background-size: 200% auto;
            color: #fff;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(230, 57, 70, 0.3);
            margin-top: auto;
        }
        
        .btn-play-vip:hover {
            background-position: right center;
            box-shadow: 0 8px 25px rgba(230, 57, 70, 0.5);
            transform: translateY(-2px);
        }
        
        .btn-play-vip:active {
            transform: translateY(0);
        }

        /* Command Mode */
        .command-mode {
            display: none;
            margin-bottom: 30px;
        }

        .command-mode.active {
            display: block;
        }

        .terminal {
            background: #0f1419;
            border-radius: 12px;
            padding: 16px;
            color: #e6e6e6;
            font-family: 'Courier New', monospace;
            border: 2px solid rgba(230, 57, 70, 0.4);
            box-shadow: 0 4px 12px rgba(230, 57, 70, 0.15);
        }

        .terminal-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid rgba(230, 57, 70, 0.3);
        }

        .terminal-dots {
            display: flex;
            gap: 6px;
        }

        .terminal-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }

        .terminal-dot.red { background: #ff5f56; }
        .terminal-dot.yellow { background: #ffbd2e; }
        .terminal-dot.green { background: #27c93f; }

        .terminal-title {
            font-size: 13px;
            font-weight: 600;
            color: #e6e6e6;
        }

        .terminal-output {
            height: 200px;
            overflow-y: auto;
            margin-bottom: 12px;
            padding: 12px;
            background: rgba(15, 20, 25, 0.8);
            border-radius: 8px;
            font-size: 12px;
            line-height: 1.5;
            border: 1px solid rgba(230, 57, 70, 0.2);
        }

        .terminal-line {
            margin-bottom: 6px;
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
        }

        .terminal-line.command { 
            color: #ff9966;
            font-weight: 600;
        }
        .terminal-line.success { 
            color: #4ade80;
        }
        .terminal-line.error { 
            color: #ff6b6b;
        }
        .terminal-line.info { 
            color: #64b5f6;
        }
        .terminal-line.warning { 
            color: #ffb74d;
        }

        .terminal-input {
            display: flex;
            align-items: center;
            background: rgba(15, 20, 25, 0.9);
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid rgba(230, 57, 70, 0.4);
        }

        .prompt {
            color: #ff6b35;
            margin-right: 8px;
            font-weight: 600;
            font-family: 'Consolas', monospace;
        }

        .cmd-input {
            flex: 1;
            background: transparent;
            border: none;
            color: #e6e6e6;
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            font-size: 13px;
            outline: none;
            caret-color: #ff6b35;
        }

        .cmd-input::placeholder {
            color: #888;
        }

        /* Footer */
        .footer {
            margin-top: 40px;
            padding: 20px 0;
            text-align: center;
            border-top: 1px solid rgba(230, 57, 70, 0.15);
        }

        .footer-message {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(230, 57, 70, 0.08);
            padding: 8px 16px;
            border-radius: 30px;
            color: #E63946;
            font-weight: 600;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .copyright {
            font-size: 11px;
            color: #888;
        }

        /* FAB (giống home.php) */
        .fab {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #E63946 0%, #FF6B35 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 12px 32px rgba(230, 57, 70, 0.15);
            cursor: pointer;
            z-index: 100;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .fab:hover {
            transform: scale(1.1) rotate(90deg);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            padding: 20px;
            width: 100%;
            max-width: 400px;
            position: relative;
        }

        .modal-close {
            position: absolute;
            top: 12px;
            right: 12px;
            background: none;
            border: none;
            font-size: 20px;
            color: #666;
            cursor: pointer;
        }

        .modal-header {
            text-align: center;
            margin-bottom: 16px;
        }

        .modal-img {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            margin: 0 auto 12px;
            object-fit: cover;
        }

        .modal-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .modal-subtitle {
            font-size: 13px;
            color: #666;
        }

        .key-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid rgba(230, 57, 70, 0.15);
            border-radius: 12px;
            font-size: 14px;
            margin-bottom: 12px;
            background: #FFF9F5;
        }

        .key-input:focus {
            outline: none;
            border-color: #E63946;
        }

        .modal-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #E63946 0%, #FF6B35 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        /* Modal Chi tiết Key */
        .key-detail-modal .modal-content {
            max-width: 450px;
        }
        
        .key-detail-box {
            background: rgba(230, 57, 70, 0.05);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #E63946;
        }
        
        .key-detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .key-detail-label {
            color: #666;
            font-weight: 500;
        }
        
        .key-detail-value {
            color: #1A1A1A;
            font-weight: 600;
        }
        
        .key-detail-value.expired {
            color: #EF4444;
        }
        
        .key-detail-value.active {
            color: #10B981;
        }
        
        .key-detail-value.warning {
            color: #F59E0B;
        }
        
        /* Progress bar for expiry */
        .expiry-progress {
            height: 6px;
            background: rgba(230, 57, 70, 0.1);
            border-radius: 3px;
            margin: 15px 0;
            overflow: hidden;
        }
        
        .expiry-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #10B981, #059669);
            border-radius: 3px;
            transition: width 0.5s ease;
        }
        
        .expiry-progress-bar.warning {
            background: linear-gradient(90deg, #FBBF24, #F59E0B);
        }
        
        .expiry-progress-bar.danger {
            background: linear-gradient(90deg, #EF4444, #DC2626);
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(230, 57, 70, 0.3);
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(230, 57, 70, 0.5);
        }

        /* HIỆU ỨNG HOVER DESKTOP */
        @media (min-width: 769px) {
            .user-dropdown-container:hover .user-dropdown-menu {
                opacity: 1;
                visibility: visible;
                transform: translateY(0);
            }
            .user-dropdown-container:hover .user-pill {
                background: linear-gradient(135deg, rgba(230, 57, 70, 0.18) 0%, rgba(255, 107, 53, 0.18) 100%);
                border-color: rgba(230, 57, 70, 0.3);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .modern-navbar {
                padding: 12px 16px;
            }
            
            .logo-text-minimal {
                font-size: 16px;
            }
            
            .user-pill {
                min-width: auto;
                padding: 8px 14px;
            }
            
            .user-name-minimal span:last-child {
                display: none;
            }
            
            .user-dropdown-menu {
                position: fixed;
                top: 70px;
                left: 16px;
                right: 16px;
                width: auto;
                min-width: auto;
            }
            
            .user-dropdown-menu::before {
                right: auto;
                left: 30px;
            }
            
            .container {
                padding-top: 80px;
            }
            
            .game-grid-vip {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 12px;
            }
            
            .card-img-wrapper-vip {
                height: 130px;
                padding: 15px;
            }
            
            .card-body-vip {
                padding: 15px;
            }
            
            .card-title-vip {
                font-size: 16px;
            }
            
            .card-desc-vip {
                font-size: 12px;
            }
            
            .btn-play-vip {
                padding: 12px;
                font-size: 13px;
            }
        }
    </style>
</head>
<body>
    <!-- Minimal Background (giống home.php) -->
    <div class="minimal-bg"></div>

    <!-- Modern Navbar (giống home.php) -->
    <nav class="modern-navbar">
        <a href="home.php" class="logo-minimal">
            <div class="logo-dot"></div>
            <div class="logo-text-minimal">Game Zone</div>
        </a>

        <!-- User Dropdown Container (giống home.php) -->
        <div class="user-dropdown-container">
            <div class="user-pill" id="userPill">
                <div class="user-avatar-minimal">
                    <?php echo $is_admin ? '👑' : ($avatar === 'nu' ? '👩' : '👨'); ?>
                </div>
                <div class="user-info-minimal">
                    <div class="user-name-minimal">
                        <span><?php echo htmlspecialchars($username); ?></span>
                        <?php if ($is_admin): ?>
                        <span class="admin-badge"><i class="fas fa-crown"></i>ADMIN</span>
                        <?php endif; ?>
                    </div>
                    <div class="user-balance-minimal">
                        <?php echo number_format($balance); ?> đ
                    </div>
                </div>
                <div class="user-dropdown-arrow">
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>

            <!-- Dropdown Menu ĐÃ CẬP NHẬT (BỎ MỤC HỒ SƠ) -->
            <div class="user-dropdown-menu" id="dropdownMenu">
                <!-- Bỏ phần dropdown-header -->
                
                <a href="home.php" class="dropdown-menu-item">
                    <div class="dropdown-menu-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <div class="dropdown-menu-text">Trang chủ</div>
                </a>

                <a href="game.php" class="dropdown-menu-item active">
                    <div class="dropdown-menu-icon">
                        <i class="fas fa-gamepad"></i>
                    </div>
                    <div class="dropdown-menu-text">Chơi game</div>
                    <span class="dropdown-menu-badge">Mới</span>
                </a>

                <a href="naptien.php" class="dropdown-menu-item">
                    <div class="dropdown-menu-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="dropdown-menu-text">Nạp tiền</div>
                </a>

                <a href="muakey.php" class="dropdown-menu-item">
                    <div class="dropdown-menu-icon">
                        <i class="fas fa-key"></i>
                    </div>
                    <div class="dropdown-menu-text">Mua key</div>
                </a>

                <!-- Thêm mục Nhập Code -->
                <a href="nhapcode.php" class="dropdown-menu-item">
                    <div class="dropdown-menu-icon">
                        <i class="fas fa-code"></i>
                    </div>
                    <div class="dropdown-menu-text">Nhập code</div>
                </a>

                <?php if ($is_admin): ?>
                <div class="dropdown-divider"></div>
                <a href="admin.php" class="dropdown-menu-item">
                    <div class="dropdown-menu-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="dropdown-menu-text">Quản trị</div>
                    <span class="dropdown-menu-badge">Admin</span>
                </a>
                <?php endif; ?>

                <div class="dropdown-divider"></div>
                <a href="logout.php" class="dropdown-menu-item">
                    <div class="dropdown-menu-icon">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                    <div class="dropdown-menu-text">Đăng xuất</div>
                </a>
            </div>
        </div>
    </nav>

    <!-- Dropdown Overlay (giống home.php) -->
    <div class="dropdown-overlay" id="dropdownOverlay"></div>

    <!-- Main Content -->
    <main class="container">
        <!-- Hero Section -->
        <section class="hero">
            <h1 class="hero-title">Kho Game Premium</h1>
            <p class="hero-subtitle">
                Chào mừng <strong><?php echo htmlspecialchars($username); ?></strong> đến với kho game VIP!
            </p>
            <div class="stats">
                <div class="stat-item">
                    <i class="fas fa-gamepad"></i>
                    <span><?php echo $total_games_display; ?> Game</span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-wallet"></i>
                    <span class="stat-value"><?php echo number_format($balance); ?> đ</span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-crown"></i>
                    <span>VIP <?php echo $vip_level; ?></span>
                </div>
            </div>
        </section>

        <!-- Key Status -->
        <?php if ($user_has_active_key && $user_key_info): ?>
        <div class="key-status">
            <div class="key-info">
                <div class="key-icon">
                    <i class="fas fa-check"></i>
                </div>
                <div class="key-text">
                    <h4>Key đã kích hoạt</h4>
                    <p>Có thể chơi tất cả game</p>
                </div>
            </div>
            <button class="modal-btn" onclick="showKeyDetail()" style="width: auto; padding: 8px 16px;">
                <i class="fas fa-info-circle"></i> Chi tiết key
            </button>
        </div>
        <?php elseif ($valid_key || $key_info): ?>
        <div class="key-status <?php echo ($key_info && in_array($username, is_array($key_info['used_by'] ?? []) ? $key_info['used_by'] : [$key_info['used_by'] ?? ''])) ? '' : 'inactive'; ?>">
            <div class="key-info">
                <div class="key-icon <?php echo ($key_info && in_array($username, is_array($key_info['used_by'] ?? []) ? $key_info['used_by'] : [$key_info['used_by'] ?? ''])) ? '' : 'inactive'; ?>">
                    <i class="fas fa-key"></i>
                </div>
                <div class="key-text">
                    <?php if ($key_info && in_array($username, is_array($key_info['used_by'] ?? []) ? $key_info['used_by'] : [$key_info['used_by'] ?? ''])): ?>
                    <h4>Key đang hoạt động</h4>
                    <p>Có thể chơi tất cả game</p>
                    <?php elseif ($valid_key): ?>
                    <h4>Có thể kích hoạt key</h4>
                    <p>Nhấn vào game để nhập key</p>
                    <?php endif; ?>
                </div>
            </div>
            <button class="modal-btn" onclick="showTetGreeting()" style="width: auto; padding: 8px 16px;">
                <i class="fas fa-gift"></i> Lì xì
            </button>
        </div>
        <?php endif; ?>

        <!-- Mode Switch -->
        <div class="mode-switch">
            <button class="mode-btn active" onclick="showMode('normal')">Thường</button>
            <button class="mode-btn" onclick="showMode('command')">Lệnh</button>
        </div>

        <!-- Games Grid VIP (Normal Mode) -->
        <section class="game-grid-vip" id="normalMode">
            <!-- Game 1 -->
            <div class="card-vip" data-game-id="1" data-game-name="Sunwin" data-game-image="<?php echo $assets_path; ?>sunwin.png" data-game-file="sunwin.php">
                <span class="badge-vip badge-hot">HOT</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>sunwin.png" class="card-img-vip" alt="Sunwin" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAwIDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">Sunwin</h3>
                    <p class="card-desc-vip">Game bài đổi thưởng phổ biến</p>
                    <button class="btn-play-vip" onclick="openGame(1, 'Sunwin', '<?php echo $assets_path; ?>sunwin.png', 'sunwin.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 2 -->
            <div class="card-vip" data-game-id="2" data-game-name="789Club" data-game-image="<?php echo $assets_path; ?>789club.png" data-game-file="789.php">
                <span class="badge-vip badge-hot">HOT</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>789club.png" class="card-img-vip" alt="789Club" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAwIDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">789Club</h3>
                    <p class="card-desc-vip">Nổ hũ - Slot game hấp dẫn</p>
                    <button class="btn-play-vip" onclick="openGame(2, '789Club', '<?php echo $assets_path; ?>789club.png', '789.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 3 -->
            <div class="card-vip" data-game-id="3" data-game-name="B52" data-game-image="<?php echo $assets_path; ?>b52.png" data-game-file="b52.php">
                <span class="badge-vip badge-online">ONLINE</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>b52.png" class="card-img-vip" alt="B52" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAwIDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">B52</h3>
                    <p class="card-desc-vip">Game bài nhiều thể loại</p>
                    <button class="btn-play-vip" onclick="openGame(3, 'B52', '<?php echo $assets_path; ?>b52.png', 'b52.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 4 -->
            <div class="card-vip" data-game-id="4" data-game-name="HitClub" data-game-image="<?php echo $assets_path; ?>hitclub.png" data-game-file="hitclub.php">
                <span class="badge-vip badge-hot">HOT</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>hitclub.png" class="card-img-vip" alt="HitClub" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAwIDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">HitClub</h3>
                    <p class="card-desc-vip">Game bài đổi thưởng uy tín</p>
                    <button class="btn-play-vip" onclick="openGame(4, 'HitClub', '<?php echo $assets_path; ?>hitclub.png', 'hitclub.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 5 - THAY THẾ RIKVIP BẰNG LUCK8 -->
            <div class="card-vip" data-game-id="5" data-game-name="Luck8" data-game-image="<?php echo $assets_path; ?>luck8.jpg" data-game-file="luck8.php">
                <span class="badge-vip badge-vip-level">VIP</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>luck8.jpg" class="card-img-vip" alt="Luck8" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAwIDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">Luck8</h3>
                    <p class="card-desc-vip">Game may mắn thắng lớn</p>
                    <button class="btn-play-vip" onclick="openGame(5, 'Luck8', '<?php echo $assets_path; ?>luck8.jpg', 'luck8.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 6 -->
            <div class="card-vip" data-game-id="6" data-game-name="LC79" data-game-image="<?php echo $assets_path; ?>lc79.jpg" data-game-file="lc.php">
                <span class="badge-vip badge-new">NEW</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>lc79.jpg" class="card-img-vip" alt="LC79" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAwIDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">LC79</h3>
                    <p class="card-desc-vip">Game nổ hũ hấp dẫn</p>
                    <button class="btn-play-vip" onclick="openGame(6, 'LC79', '<?php echo $assets_path; ?>lc79.jpg', 'lc.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 7 -->
            <div class="card-vip" data-game-id="7" data-game-name="Xocdia88" data-game-image="<?php echo $assets_path; ?>xocdia88.jpg" data-game-file="xd88.php">
                <span class="badge-vip badge-online">ONLINE</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>xocdia88.jpg" class="card-img-vip" alt="Xocdia88" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAw IDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">Xocdia88</h3>
                    <p class="card-desc-vip">Xóc đĩa online</p>
                    <button class="btn-play-vip" onclick="openGame(7, 'Xocdia88', '<?php echo $assets_path; ?>xocdia88.jpg', 'xd88.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 8 -->
            <div class="card-vip" data-game-id="8" data-game-name="68GB" data-game-image="<?php echo $assets_path; ?>68gb.jpeg" data-game-file="68gb.php">
                <span class="badge-vip badge-online">ONLINE</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>68gb.jpeg" class="card-img-vip" alt="68GB" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZhtoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAw IDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">68GB</h3>
                    <p class="card-desc-vip">Game bài đa dạng</p>
                    <button class="btn-play-vip" onclick="openGame(8, '68GB', '<?php echo $assets_path; ?>68gb.jpeg', '68gb.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 9 -->
            <div class="card-vip" data-game-id="9" data-game-name="BetVip" data-game-image="<?php echo $assets_path; ?>betvip.jpeg" data-game-file="bet.php">
                <span class="badge-vip badge-hot">HOT</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>betvip.jpeg" class="card-img-vip" alt="BetVip" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAw IDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBc1JpYWwiIGZvbnQtc2l6ZT0iMTYiIGZpbGw9IiMzNjYiPvCfjq4mbHQ7L3RleHQ+PC9zdmc+'>
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">BetVip</h3>
                    <p class="card-desc-vip">Cá cược thể thao</p>
                    <button class="btn-play-vip" onclick="openGame(9, 'BetVip', '<?php echo $assets_path; ?>betvip.jpeg', 'bet.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 10 -->
            <div class="card-vip" data-game-id="10" data-game-name="Sao789" data-game-image="<?php echo $assets_path; ?>sao789.jpg" data-game-file="sao.php">
                <span class="badge-vip badge-online">ONLINE</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>sao789.jpg" class="card-img-vip" alt="Sao789" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAw IDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">Sao789</h3>
                    <p class="card-desc-vip">Game bài đổi thưởng</p>
                    <button class="btn-play-vip" onclick="openGame(10, 'Sao789', '<?php echo $assets_path; ?>sao789.jpg', 'sao.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 11 -->
            <div class="card-vip" data-game-id="11" data-game-name="Bit789" data-game-image="<?php echo $assets_path; ?>bit789.jpg" data-game-file="bit.php">
                <span class="badge-vip badge-new">NEW</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>bit789.jpg" class="card-img-vip" alt="Bit789" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAw IDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">Bit789</h3>
                    <p class="card-desc-vip">Game Bitcoin</p>
                    <button class="btn-play-vip" onclick="openGame(11, 'Bit789', '<?php echo $assets_path; ?>bit789.jpg', 'bit.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 12 -->
            <div class="card-vip" data-game-id="12" data-game-name="79club" data-game-image="<?php echo $assets_path; ?>79club.jpg" data-game-file="79.php">
                <span class="badge-vip badge-hot">HOT</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>79club.jpg" class="card-img-vip" alt="79club" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAw IDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">79club</h3>
                    <p class="card-desc-vip">Club game bài hot</p>
                    <button class="btn-play-vip" onclick="openGame(12, '79club', '<?php echo $assets_path; ?>79club.jpg', '79.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 13 -->
            <div class="card-vip" data-game-id="13" data-game-name="Sun789" data-game-image="<?php echo $assets_path; ?>sun789.jpg" data-game-file="sun789.php">
                <span class="badge-vip badge-online">ONLINE</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>sun789.jpg" class="card-img-vip" alt="Sun789" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAw IDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">Sun789</h3>
                    <p class="card-desc-vip">Game bài Sun mới</p>
                    <button class="btn-play-vip" onclick="openGame(13, 'Sun789', '<?php echo $assets_path; ?>sun789.jpg', 'sun789.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 14 -->
            <div class="card-vip" data-game-id="14" data-game-name="Xoc88" data-game-image="<?php echo $assets_path; ?>xoc88.jpg" data-game-file="xoc88.php">
                <span class="badge-vip badge-hot">HOT</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>xoc88.jpg" class="card-img-vip" alt="Xoc88" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAw IDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">Xoc88</h3>
                    <p class="card-desc-vip">Xóc đĩa 88 hấp dẫn</p>
                    <button class="btn-play-vip" onclick="openGame(14, 'Xoc88', '<?php echo $assets_path; ?>xoc88.jpg', 'xoc88.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 15 -->
            <div class="card-vip" data-game-id="15" data-game-name="Ta28" data-game-image="<?php echo $assets_path; ?>ta28.png" data-game-file="ta28.php">
                <span class="badge-vip badge-online">ONLINE</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>ta28.png" class="card-img-vip" alt="Ta28" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAw IDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzY2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">Ta28</h3>
                    <p class="card-desc-vip">Game tài xỉu đổi thưởng</p>
                    <button class="btn-play-vip" onclick="openGame(15, 'Ta28', '<?php echo $assets_path; ?>ta28.png', 'ta28.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>

            <!-- Game 16 -->
            <div class="card-vip" data-game-id="16" data-game-name="Tik88" data-game-image="<?php echo $assets_path; ?>tik88.jpg" data-game-file="tik.php">
                <span class="badge-vip badge-new">NEW</span>
                <div class="card-img-wrapper-vip">
                    <img src="<?php echo $assets_path; ?>tik88.jpg" class="card-img-vip" alt="Tik88" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAw IDEwMCI+PHJlY3Qgd2lkdGg9IjEwMCIgaGVpZ2h0PSIxMDAiIGZpbGw9IiNmNWY1ZjUiLz48dGV4dCB4PSI1MCIgeT0iNTUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzM2NiI+8J+OriZsdDsvdGV4dD48L3N2Zz4='">
                </div>
                <div class="card-body-vip">
                    <h3 class="card-title-vip">Tik88</h3>
                    <p class="card-desc-vip">Game Tik Tok đổi thưởng</p>
                    <button class="btn-play-vip" onclick="openGame(16, 'Tik88', '<?php echo $assets_path; ?>tik88.jpg', 'tik.php')">
                        <i class="fas fa-play"></i> Chơi ngay
                    </button>
                </div>
            </div>
        </section>

        <!-- Command Mode -->
        <section class="command-mode" id="commandMode">
            <div class="terminal">
                <div class="terminal-header">
                    <div class="terminal-dots">
                        <div class="terminal-dot red"></div>
                        <div class="terminal-dot yellow"></div>
                        <div class="terminal-dot green"></div>
                    </div>
                    <div class="terminal-title">Game Zone Terminal v1.0</div>
                </div>
                
                <div class="terminal-output" id="terminalOutput">
                    <div class="terminal-line success">█ Game Zone Command Terminal v1.0</div>
                    <div class="terminal-line success">█ Copyright (c) 2026 Xuân Bính Ngọ</div>
                    <div class="terminal-line success">█ Type /help for available commands</div>
                    <div class="terminal-line info"><br>Danh sách lệnh:</div>
                    <div class="terminal-line">  /sun     - Mở game Sunwin</div>
                    <div class="terminal-line">  /789     - Mở game 789Club</div>
                    <div class="terminal-line">  /b52     - Mở game B52</div>
                    <div class="terminal-line">  /hit     - Mở game HitClub</div>
                    <div class="terminal-line">  /luck8   - Mở game Luck8</div>
                    <div class="terminal-line">  /lc      - Mở game LC79</div>
                    <div class="terminal-line">  /xd      - Mở game Xocdia88</div>
                    <div class="terminal-line">  /68gb    - Mở game 68GB</div>
                    <div class="terminal-line">  /bet     - Mở game BetVip</div>
                    <div class="terminal-line">  /sao     - Mở game Sao789</div>
                    <div class="terminal-line">  /bit     - Mở game Bit789</div>
                    <div class="terminal-line">  /79      - Mở game 79club</div>
                    <div class="terminal-line">  /sun789  - Mở game Sun789</div>
                    <div class="terminal-line">  /xoc88   - Mở game Xoc88</div>
                    <div class="terminal-line">  /ta28    - Mở game Ta28</div>
                    <div class="terminal-line">  /tik     - Mở game Tik88</div>
                    <div class="terminal-line">  /help    - Hiện danh sách lệnh</div>
                    <div class="terminal-line">  /clear   - Xóa terminal</div>
                    <div class="terminal-line info"><br>Sẵn sàng. Gõ lệnh dưới đây:</div>
                </div>
                
                <div class="terminal-input">
                    <span class="prompt">C:\GameZone\></span>
                    <input type="text" class="cmd-input" id="cmdInput" autocomplete="off" placeholder="Gõ lệnh (ví dụ: /sun, /789)...">
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="footer">
            <div class="footer-message">
                <i class="fas fa-horse-head"></i>
                XUÂN BÍNH NGỌ 2026 - AN KHANG THỊNH VƯỢNG
                <i class="fas fa-horse-head"></i>
            </div>
            <p class="copyright">© 2026 Xuân Bính Ngọ. Tất cả các quyền được bảo lưu.</p>
        </footer>
    </main>

    <!-- FAB -->
    <div class="fab" onclick="showTetGreeting()">
        <i class="fas fa-gift"></i>
    </div>

    <!-- Modal Key Nhập -->
    <div id="keyModal" class="modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeKeyModal()">&times;</button>
            <div class="modal-header">
                <img id="modalImg" class="modal-img" src="" alt="">
                <h3 id="modalName" class="modal-title"></h3>
                <p class="modal-subtitle">Nhập key để bắt đầu chơi</p>
            </div>
            <form id="keyForm" onsubmit="return checkKey(event)">
                <input type="hidden" id="gameId" name="game_id">
                <input type="hidden" id="gameFile" name="game_file">
                <input type="text" name="key" id="gameKey" class="key-input" autocomplete="off" placeholder="Nhập key duy nhất cho tất cả game..." required>
                <button type="submit" class="modal-btn" id="submitBtn">
                    <i class="fas fa-key"></i> Kích hoạt & Chơi ngay
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Chi tiết Key -->
    <div id="keyDetailModal" class="modal key-detail-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeKeyDetailModal()">&times;</button>
            <div class="modal-header">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #10B981, #059669); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; color: white; font-size: 24px;">
                    <i class="fas fa-key"></i>
                </div>
                <h3 class="modal-title">Thông tin Key</h3>
                <p class="modal-subtitle">Chi tiết key đang kích hoạt</p>
            </div>
            <div class="modal-body">
                <div id="keyDetailContent">
                    <!-- Nội dung sẽ được điền bằng JavaScript -->
                </div>
                <button class="modal-btn" onclick="closeKeyDetailModal()">
                    <i class="fas fa-times"></i> Đóng
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Biến toàn cục
        let currentGameId = null;
        let currentGameName = '';
        let currentGameImage = '';
        let currentGameFile = '';
        let userHasActiveKey = <?php echo $user_has_active_key ? 'true' : 'false'; ?>;
        let commandHistory = [];
        let historyIndex = -1;

        // Tet greeting
        function showTetGreeting() {
            Swal.fire({
                title: '🎊 CHÚC MỪNG NĂM MỚI!',
                html: `
                    <div style="text-align: center; padding: 20px;">
                        <div style="font-size: 60px; margin-bottom: 20px;">🐎</div>
                        <h3 style="color: #E63946; margin-bottom: 15px;">Xuân Bính Ngọ 2026</h3>
                        <div style="background: #FFF0EB; padding: 15px; border-radius: 16px; margin: 15px 0;">
                            <p style="margin: 10px 0; color: #1A1A1A;">🎉 An khang - Thịnh vượng</p>
                            <p style="margin: 10px 0; color: #1A1A1A;">💰 Tài lộc - Phú quý</p>
                            <p style="margin: 10px 0; color: #1A1A1A;">💝 Hạnh phúc - Bình an</p>
                        </div>
                    </div>
                `,
                icon: 'success',
                confirmButtonText: 'Cảm ơn',
                confirmButtonColor: '#E63946',
                width: '400px',
                background: '#FFF9F5',
            });
        }

        // User Dropdown Functions với HIỆU ỨNG HOVER
        const userPill = document.getElementById('userPill');
        const dropdownMenu = document.getElementById('dropdownMenu');
        const dropdownOverlay = document.getElementById('dropdownOverlay');

        // Đã có hiệu ứng hover trong CSS cho desktop
        // Thêm sự kiện click cho mobile và hover cho desktop

        function toggleDropdown() {
            // Nếu là desktop (min-width: 769) thì không toggle bằng click
            if (window.innerWidth > 768) {
                return;
            }
            userPill.classList.toggle('active');
            dropdownMenu.classList.toggle('active');
            dropdownOverlay.classList.toggle('active');
            
            if (dropdownMenu.classList.contains('active')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        }

        // Toggle dropdown khi click user pill (chỉ mobile)
        userPill.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleDropdown();
        });

        // Đóng dropdown khi click overlay
        dropdownOverlay.addEventListener('click', function() {
            userPill.classList.remove('active');
            dropdownMenu.classList.remove('active');
            dropdownOverlay.classList.remove('active');
            document.body.style.overflow = '';
        });

        // Đóng dropdown khi click ra ngoài
        document.addEventListener('click', function(e) {
            if (!userPill.contains(e.target) && !dropdownMenu.contains(e.target)) {
                userPill.classList.remove('active');
                dropdownMenu.classList.remove('active');
                dropdownOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });

        // Switch mode
        function showMode(mode) {
            const normalMode = document.getElementById('normalMode');
            const commandMode = document.getElementById('commandMode');
            const modeBtns = document.querySelectorAll('.mode-btn');
            
            modeBtns.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            if (mode === 'normal') {
                normalMode.style.display = 'grid';
                commandMode.classList.remove('active');
            } else {
                normalMode.style.display = 'none';
                commandMode.classList.add('active');
                setTimeout(() => {
                    document.getElementById('cmdInput').focus();
                }, 100);
            }
        }

        // Hàm mở game
        function openGame(gameId, gameName, gameImage, gameFile) {
            if (userHasActiveKey) {
                Swal.fire({
                    title: '🎮 Đang chuyển hướng...',
                    text: `Bắt đầu chơi ${gameName}`,
                    icon: 'success',
                    timer: 1000,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = gameFile;
                });
                return;
            }
            
            currentGameId = gameId;
            currentGameName = gameName;
            currentGameImage = gameImage;
            currentGameFile = gameFile;
            
            document.getElementById('gameId').value = gameId;
            document.getElementById('gameFile').value = gameFile;
            document.getElementById('modalName').textContent = gameName;
            document.getElementById('modalImg').src = gameImage;
            document.getElementById('keyModal').style.display = 'flex';
        }

        // Close modal
        function closeKeyModal() {
            document.getElementById('keyModal').style.display = 'none';
        }

        // Hàm hiển thị chi tiết key
        function showKeyDetail() {
            const keyInfo = <?php echo json_encode($user_key_info); ?>;
            
            if (!keyInfo) {
                Swal.fire({
                    title: 'Không có thông tin',
                    text: 'Không tìm thấy thông tin key đang kích hoạt',
                    icon: 'warning'
                });
                return;
            }
            
            let content = `
                <div class="key-detail-box">
                    <div class="key-detail-row">
                        <span class="key-detail-label">Trạng thái:</span>
                        <span class="key-detail-value active">Đang hoạt động</span>
                    </div>
            `;
            
            // Hiển thị key (ẩn bớt)
            if (keyInfo.key) {
                const keyDisplay = keyInfo.key.length > 20 ? 
                    keyInfo.key.substring(0, 10) + '...' + keyInfo.key.substring(keyInfo.key.length - 10) : 
                    keyInfo.key;
                content += `
                    <div class="key-detail-row">
                        <span class="key-detail-label">Key:</span>
                        <span class="key-detail-value">${keyDisplay}</span>
                    </div>
                `;
            }
            
            // Hiển thị thông tin hạn sử dụng
            if (keyInfo.expiry_date) {
                const expiryDate = new Date(keyInfo.expiry_date);
                const now = new Date();
                const timeDiff = expiryDate.getTime() - now.getTime();
                const daysLeft = Math.ceil(timeDiff / (1000 * 3600 * 24));
                
                const totalDays = 30;
                const percentLeft = Math.max(0, Math.min(100, (daysLeft / totalDays) * 100));
                
                let progressClass = 'expiry-progress-bar';
                let statusClass = 'active';
                let statusText = `Còn ${daysLeft} ngày`;
                
                if (daysLeft <= 0) {
                    progressClass += ' danger';
                    statusClass = 'expired';
                    statusText = 'Đã hết hạn';
                } else if (daysLeft <= 7) {
                    progressClass += ' danger';
                    statusClass = 'warning';
                } else if (daysLeft <= 15) {
                    progressClass += ' warning';
                    statusClass = 'warning';
                }
                
                content += `
                    <div class="key-detail-row">
                        <span class="key-detail-label">Hết hạn:</span>
                        <span class="key-detail-value ${statusClass}">${expiryDate.toLocaleDateString('vi-VN')}</span>
                    </div>
                    <div class="key-detail-row">
                        <span class="key-detail-label">Thời gian còn lại:</span>
                        <span class="key-detail-value ${statusClass}">${statusText}</span>
                    </div>
                    <div class="expiry-progress">
                        <div class="${progressClass}" style="width: ${percentLeft}%"></div>
                    </div>
                `;
            } else {
                content += `
                    <div class="key-detail-row">
                        <span class="key-detail-label">Thời hạn:</span>
                        <span class="key-detail-value active">Vĩnh viễn</span>
                    </div>
                `;
            }
            
            // Hiển thị thông tin khác
            if (keyInfo.created_at) {
                const createdDate = new Date(keyInfo.created_at);
                content += `
                    <div class="key-detail-row">
                        <span class="key-detail-label">Ngày kích hoạt:</span>
                        <span class="key-detail-value">${createdDate.toLocaleDateString('vi-VN')}</span>
                    </div>
                `;
            }
            
            content += `
                    <div class="key-detail-row">
                        <span class="key-detail-label">Áp dụng cho:</span>
                        <span class="key-detail-value">Tất cả game</span>
                    </div>
                </div>
            `;
            
            document.getElementById('keyDetailContent').innerHTML = content;
            document.getElementById('keyDetailModal').style.display = 'flex';
        }

        function closeKeyDetailModal() {
            document.getElementById('keyDetailModal').style.display = 'none';
        }

        // Check key
        async function checkKey(e) {
            e.preventDefault();
            
            const key = document.getElementById('gameKey').value.trim();
            
            if (!key) {
                Swal.fire({
                    title: '⚠️ Vui lòng nhập Key',
                    text: 'Key không được để trống!',
                    icon: 'warning',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#E63946'
                });
                return false;
            }
            
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang kiểm tra...';
            
            try {
                const formData = new FormData();
                formData.append('game_id', currentGameId);
                formData.append('key', key);
                formData.append('username', '<?php echo $username; ?>');
                formData.append('activate_all_games', 'true');
                formData.append('redirect_file', currentGameFile);
                
                const response = await fetch('activate_key.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                closeKeyModal();
                
                if (data.success) {
                    Swal.fire({
                        title: '✅ Thành công!',
                        html: 'Key đã được kích hoạt thành công!',
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        if (data.redirect_file) {
                            window.location.href = data.redirect_file;
                        }
                    });
                } else {
                    Swal.fire({
                        title: '❌ Lỗi',
                        text: data.msg || 'Key không hợp lệ!',
                        icon: 'error',
                        confirmButtonText: 'Thử lại',
                        confirmButtonColor: '#E63946'
                    });
                }
            } catch(error) {
                console.error('Lỗi:', error);
                Swal.fire({
                    title: '⚠️ Lỗi kết nối',
                    text: 'Không thể kết nối đến máy chủ',
                    icon: 'warning',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#E63946'
                });
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-key"></i> Kích hoạt & Chơi ngay';
            }
        }

        // Command Mode Functions
        const terminalOutput = document.getElementById('terminalOutput');
        const cmdInput = document.getElementById('cmdInput');
        
        const commandMap = {
            '/sun': { id: '1', name: 'Sunwin', file: 'sunwin.php' },
            '/789': { id: '2', name: '789Club', file: '789.php' },
            '/b52': { id: '3', name: 'B52', file: 'b52.php' },
            '/hit': { id: '4', name: 'HitClub', file: 'hitclub.php' },
            '/luck8': { id: '5', name: 'Luck8', file: 'luck8.php' },
            '/lc': { id: '6', name: 'LC79', file: 'lc.php' },
            '/xd': { id: '7', name: 'Xocdia88', file: 'xd88.php' },
            '/68gb': { id: '8', name: '68GB', file: '68gb.php' },
            '/bet': { id: '9', name: 'BetVip', file: 'bet.php' },
            '/sao': { id: '10', name: 'Sao789', file: 'sao.php' },
            '/bit': { id: '11', name: 'Bit789', file: 'bit.php' },
            '/79': { id: '12', name: '79club', file: '79.php' },
            '/sun789': { id: '13', name: 'Sun789', file: 'sun789.php' },
            '/xoc88': { id: '14', name: 'Xoc88', file: 'xoc88.php' },
            '/ta28': { id: '15', name: 'Ta28', file: 'ta28.php' },
            '/tik': { id: '16', name: 'Tik88', file: 'tik.php' },
            '/help': { command: 'help' },
            '/clear': { command: 'clear' }
        };

        function addTerminalLine(text, className = '') {
            const line = document.createElement('div');
            line.className = 'terminal-line ' + className;
            line.textContent = text;
            terminalOutput.appendChild(line);
            terminalOutput.scrollTop = terminalOutput.scrollHeight;
        }

        function clearTerminal() {
            terminalOutput.innerHTML = '';
            addTerminalLine('█ Game Zone Terminal v1.0', 'success');
            addTerminalLine('█ Copyright (c) 2026 Xuân Bính Ngọ', 'success');
            addTerminalLine('█ Terminal cleared', 'warning');
            addTerminalLine('█ Ready for commands', 'info');
        }

        function showHelp() {
            addTerminalLine('Danh sách lệnh:', 'info');
            addTerminalLine('  /sun     - Mở game Sunwin');
            addTerminalLine('  /789     - Mở game 789Club');
            addTerminalLine('  /b52     - Mở game B52');
            addTerminalLine('  /hit     - Mở game HitClub');
            addTerminalLine('  /luck8   - Mở game Luck8');
            addTerminalLine('  /lc      - Mở game LC79');
            addTerminalLine('  /xd      - Mở game Xocdia88');
            addTerminalLine('  /68gb    - Mở game 68GB');
            addTerminalLine('  /bet     - Mở game BetVip');
            addTerminalLine('  /sao     - Mở game Sao789');
            addTerminalLine('  /bit     - Mở game Bit789');
            addTerminalLine('  /79      - Mở game 79club');
            addTerminalLine('  /sun789  - Mở game Sun789');
            addTerminalLine('  /xoc88   - Mở game Xoc88');
            addTerminalLine('  /ta28    - Mở game Ta28');
            addTerminalLine('  /tik     - Mở game Tik88');
            addTerminalLine('  /help    - Hiện danh sách lệnh');
            addTerminalLine('  /clear   - Xóa terminal');
        }

        async function animateProgressBar(gameName) {
            return new Promise((resolve) => {
                const html = `
                    <div>Đang khởi động game ${gameName}...</div>
                    <div class="progress-container">
                        <div class="progress-bar" id="progressBar"></div>
                    </div>
                    <span class="progress-text" id="progressText">0%</span>
                `;
                
                const line = document.createElement('div');
                line.className = 'terminal-line info';
                line.innerHTML = html;
                terminalOutput.appendChild(line);
                terminalOutput.scrollTop = terminalOutput.scrollHeight;
                
                const progressBar = document.getElementById('progressBar');
                const progressText = document.getElementById('progressText');
                let width = 0;
                
                const interval = setInterval(() => {
                    if (width >= 100) {
                        clearInterval(interval);
                        setTimeout(resolve, 300);
                    } else {
                        width += 2;
                        progressBar.style.width = width + '%';
                        progressText.textContent = width + '%';
                    }
                }, 30);
            });
        }

        async function handleCommand(command) {
            commandHistory.push(command);
            historyIndex = commandHistory.length;
            
            addTerminalLine(`C:\\GameZone\\> ${command}`, 'command');
            
            if (command === '/help') {
                showHelp();
                return;
            }
            
            if (command === '/clear') {
                clearTerminal();
                return;
            }
            
            const gameInfo = commandMap[command];
            if (!gameInfo) {
                addTerminalLine(`❌ Lệnh '${command}' không tồn tại. Gõ /help để xem danh sách lệnh.`, 'error');
                return;
            }
            
            if (gameInfo.id) {
                const { id, name, file } = gameInfo;
                currentGameId = id;
                currentGameName = name;
                currentGameFile = file;
                
                if (userHasActiveKey) {
                    await animateProgressBar(name);
                    addTerminalLine(`✅ Game ${name} đã được mở thành công!`, 'success');
                    addTerminalLine('Đang chuyển hướng...', 'info');
                    setTimeout(() => {
                        window.location.href = file;
                    }, 1000);
                } else {
                    await animateProgressBar(name);
                    addTerminalLine(`⚠️ BẠN CHƯA CÓ KEY KÍCH HOẠT!`, 'warning');
                    addTerminalLine(`Không thể mở game ${name}.`, 'warning');
                    addTerminalLine('Vui lòng nhập key để kích hoạt tất cả game.', 'warning');
                    addTerminalLine('Mở cửa sổ nhập key...', 'info');
                    
                    setTimeout(() => {
                        const gameCard = document.querySelector(`[data-game-id="${id}"]`);
                        if (gameCard) {
                            const gameImage = gameCard.getAttribute('data-game-image');
                            document.getElementById('modalName').textContent = name;
                            document.getElementById('modalImg').src = gameImage || '';
                            document.getElementById('keyModal').style.display = 'flex';
                        }
                    }, 1000);
                }
            }
        }

        // Event Listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Modal close
            document.getElementById('keyModal').addEventListener('click', function(e) {
                if (e.target === this) closeKeyModal();
            });
            
            document.getElementById('keyDetailModal').addEventListener('click', function(e) {
                if (e.target === this) closeKeyDetailModal();
            });
            
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeKeyModal();
                    closeKeyDetailModal();
                    if (dropdownMenu.classList.contains('active')) {
                        toggleDropdown();
                    }
                }
            });
            
            // Command input
            cmdInput.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (commandHistory.length > 0 && historyIndex > 0) {
                        historyIndex--;
                        this.value = commandHistory[historyIndex];
                    }
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (historyIndex < commandHistory.length - 1) {
                        historyIndex++;
                        this.value = commandHistory[historyIndex];
                    } else {
                        historyIndex = commandHistory.length;
                        this.value = '';
                    }
                } else if (e.key === 'Enter') {
                    const command = this.value.trim().toLowerCase();
                    if (command) {
                        handleCommand(command);
                        this.value = '';
                        historyIndex = commandHistory.length;
                    }
                }
            });
            
            // Welcome popup
            <?php if ($show_welcome_popup): ?>
            setTimeout(() => {
                Swal.fire({
                    title: '🎮 Chào mừng đến Kho Game Premium',
                    html: `
                        <div style="text-align: center; padding: 12px;">
                            <div style="font-size: 30px; margin-bottom: 8px;">🎮</div>
                            <p style="font-size: 13px; color: #1A1A1A;">Chọn game yêu thích để bắt đầu chơi!</p>
                            <div style="background: rgba(230, 57, 70, 0.1); padding: 10px; border-radius: 8px; margin: 10px 0;">
                                <p style="margin: 4px 0; color: #1A1A1A; font-size: 12px;">🔑 Key duy nhất cho tất cả game</p>
                                <p style="margin: 4px 0; color: #666; font-size: 11px;">Chỉ cần nhập key 1 lần</p>
                            </div>
                            <div style="background: rgba(0, 255, 0, 0.1); padding: 10px; border-radius: 8px; margin: 10px 0;">
                                <p style="margin: 4px 0; color: #1A1A1A; font-size: 12px;">💻 Chế độ Lệnh</p>
                                <p style="margin: 4px 0; color: #666; font-size: 11px;">Gõ lệnh để mở game nhanh</p>
                            </div>
                        </div>
                    `,
                    icon: 'info',
                    confirmButtonText: 'Bắt đầu',
                    confirmButtonColor: '#E63946',
                    width: '300px'
                });
            }, 800);
            <?php endif; ?>
            
            // Page load animation
            document.body.style.opacity = '0';
            document.body.style.transition = 'opacity 0.3s ease';
            setTimeout(() => {
                document.body.style.opacity = '1';
            }, 50);
        });
    </script>
</body>
</html>