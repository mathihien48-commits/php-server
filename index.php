<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php");
    exit();
}
$username = $_SESSION['username'] ?? '';
$USER_KEY_FILE = 'user_key.json';
$user_has_active_key = false;
if (file_exists($USER_KEY_FILE)) {
    $user_key_data = file_get_contents($USER_KEY_FILE);
    $all_user_keys = json_decode($user_key_data, true) ?: [];
    foreach ($all_user_keys as $user_key) {
        if (isset($user_key['username']) && $user_key['username'] === $username) {
            if (isset($user_key['expiry_date'])) {
                $expiry_time = strtotime($user_key['expiry_date']);
                if ($expiry_time > time()) { $user_has_active_key = true; }
            } else { $user_has_active_key = true; }
            break;
        }
    }
}
if (!$user_has_active_key) {
    header("Location: game.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>LC79 NHÁY - TOOL DỰ ĐOÁN</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { 
            --primary: #FF6B35;
            --primary-dark: #FF3D00;
            --secondary: #FF9A3D;
            --success: #00D26A;
            --danger: #FF3E3E;
            --warning: #FFC107;
            --dark: #0F172A;
            --darker: #1E293B;
            --glass: rgba(30, 41, 59, 0.65); /* Giảm độ đục */
            --glass-light: rgba(255, 255, 255, 0.1);
            --border: rgba(255, 255, 255, 0.1); /* Viền trong suốt hơn */
            --text: #FFFFFF;
            --text-light: #CBD5E1;
            --shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            --shadow-lg: 0 15px 35px rgba(255, 107, 53, 0.15); /* Shadow nhẹ hơn */
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            user-select: none; 
            -webkit-tap-highlight-color: transparent; 
            font-family: 'Segoe UI', 'Poppins', sans-serif;
        }
        
        body { 
            background: #000; 
            color: var(--text); 
            overflow: hidden; 
            margin: 0; 
            touch-action: none;
            font-weight: 400;
        }

        /* === NÚT MENU GAME === */
        .game-menu-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 5px;
            z-index: 1001;
            cursor: pointer;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .game-menu-toggle:hover {
            transform: scale(1.05);
            box-shadow: 0 0 20px rgba(255, 107, 53, 0.4);
        }
        
        .game-menu-toggle span {
            width: 24px;
            height: 2.5px;
            background: white;
            border-radius: 2px;
            transition: var(--transition);
        }

        /* === DANH SÁCH GAME === */
        .game-list {
            position: fixed;
            top: 80px;
            right: 20px;
            background: rgba(30, 41, 59, 0.9); /* Nền đục hơn để dễ đọc */
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 10px;
            display: none;
            flex-direction: column;
            z-index: 1001;
            min-width: 180px;
            backdrop-filter: blur(20px);
            box-shadow: var(--shadow-lg);
        }
        
        .game-btn {
            padding: 14px 18px;
            background: transparent;
            border: none;
            color: var(--text-light);
            font-size: 14px;
            border-radius: 12px;
            cursor: pointer;
            text-align: left;
            font-weight: 600;
            margin: 3px 0;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .game-btn:hover {
            background: rgba(255, 107, 53, 0.15);
            color: white;
            transform: translateX(5px);
        }
        
        .game-btn i {
            font-size: 16px;
            width: 20px;
        }

        /* === CẢNH BÁO === */
        .alert-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.95);
            z-index: 20000;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(15px);
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .alert-box {
            background: linear-gradient(145deg, var(--darker), var(--dark));
            border: 1px solid var(--border);
            border-radius: 25px;
            padding: 40px 30px;
            width: 90%;
            max-width: 420px;
            text-align: center;
            animation: slideUp 0.5s ease;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
        }
        
        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .success-box {
            background: linear-gradient(145deg, #00D26A, #00B357);
            border: none;
        }
        
        .alert-box h2 {
            color: var(--primary);
            margin-bottom: 15px;
            font-size: 24px;
            font-weight: 700;
        }
        
        .alert-box p {
            color: var(--text-light);
            font-size: 15px;
            line-height: 1.5;
            margin-bottom: 30px;
        }
        
        .btn-main {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            padding: 16px 50px;
            border-radius: 50px;
            font-weight: 700;
            cursor: pointer;
            font-size: 16px;
            transition: var(--transition);
            letter-spacing: 0.5px;
            box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3);
        }
        
        .btn-main:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 107, 53, 0.4);
        }

        /* === PANEL NHÁY CHÍNH === */
        .floating-panel {
            position: fixed;
            background: var(--glass);
            border: 1px solid var(--border);
            border-radius: 25px;
            padding: 15px 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            z-index: 1000;
            backdrop-filter: blur(20px); /* Giảm blur để trong suốt hơn */
            box-shadow: var(--shadow-lg);
            transition: transform 0.2s ease, box-shadow 0.3s ease, opacity 0.3s ease;
            transform: scale(var(--zoom, 1)) rotate(var(--rot, 0deg));
            left: 50%;
            bottom: 100px;
            transform: translateX(-50%) scale(var(--zoom, 1)) rotate(var(--rot, 0deg));
        }
        
        .floating-panel:hover {
            box-shadow: 0 20px 40px rgba(255, 107, 53, 0.15);
            background: rgba(30, 41, 59, 0.75); /* Hover thì đục hơn một chút */
        }

        /* === NÚT CÀI ĐẶT === */
        .settings-btn {
            position: absolute;
            top: -15px;
            right: -15px;
            width: 40px;
            height: 40px;
            background: rgba(30, 41, 59, 0.8);
            border: 2px solid var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 18px;
            z-index: 1002;
            transition: var(--transition);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }
        
        .settings-btn:hover {
            transform: rotate(90deg);
            background: var(--primary);
            color: white;
        }

        /* === MENU CÀI ĐẶT === */
        .settings-menu {
            position: absolute;
            bottom: 140%;
            right: 0;
            background: rgba(30, 41, 59, 0.9);
            padding: 25px;
            border-radius: 20px;
            border: 1px solid var(--primary);
            display: none;
            flex-direction: column;
            gap: 20px;
            min-width: 250px;
            backdrop-filter: blur(25px);
            z-index: 1005;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            animation: fadeIn 0.3s ease;
        }
        
        .settings-group {
            margin-bottom: 10px;
        }
        
        .settings-label {
            color: var(--text);
            font-size: 13px;
            font-weight: 600;
            display: block;
            margin-bottom: 10px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        
        .settings-range {
            width: 100%;
            height: 8px;
            -webkit-appearance: none;
            appearance: none;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            outline: none;
        }
        
        .settings-range::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: var(--primary);
            cursor: pointer;
            border: 3px solid white;
            box-shadow: 0 0 10px rgba(255, 107, 53, 0.8);
        }
        
        .action-btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            font-size: 13px;
            transition: var(--transition);
            margin-top: 5px;
            letter-spacing: 0.5px;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3);
        }

        /* === ĐÈN NHÁY === */
        .prediction-light {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.15); /* Viền mờ hơn */
            background: rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            transition: var(--transition);
        }
        
        .prediction-light::after {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            box-shadow: inset 0 0 20px rgba(0, 0, 0, 0.5);
        }
        
        .light-green {
            background: linear-gradient(135deg, #00D26A, #00B357);
            box-shadow: 0 0 30px rgba(0, 210, 106, 0.6); /* Ánh sáng mờ hơn */
            border-color: rgba(255, 255, 255, 0.3);
            animation: pulse var(--speed, 0.5s) infinite;
        }
        
        .light-red {
            background: linear-gradient(135deg, #FF3E3E, #D32F2F);
            box-shadow: 0 0 30px rgba(255, 62, 62, 0.6); /* Ánh sáng mờ hơn */
            border-color: rgba(255, 255, 255, 0.3);
            animation: pulse var(--speed, 0.5s) infinite;
        }
        
        @keyframes pulse {
            0%, 100% { 
                transform: scale(1); 
                opacity: 0.9; /* Giảm opacity */
                box-shadow: 0 0 25px currentColor;
            }
            50% { 
                transform: scale(1.05); 
                opacity: 0.8; /* Giảm opacity */
                box-shadow: 0 0 35px currentColor;
            }
        }

        /* === LOGO GAME === */
        .game-info {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            min-width: 100px;
        }
        
        .game-logo {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            border: 2px solid var(--primary);
            object-fit: cover;
            box-shadow: 0 0 15px rgba(255, 107, 53, 0.2); /* Shadow mờ hơn */
            transition: var(--transition);
            opacity: 0.9;
        }
        
        .game-logo:hover {
            transform: scale(1.05);
            opacity: 1;
        }
        
        .round-display {
            color: white;
            font-size: 13px;
            font-weight: 700;
            background: rgba(0, 0, 0, 0.25);
            padding: 6px 15px;
            border-radius: 20px;
            border: 1px solid var(--border);
            min-width: 80px;
            text-align: center;
            letter-spacing: 1px;
        }

        /* === IFRAME GAME === */
        .game-iframe {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            border: none;
            z-index: 1;
        }

        /* === NÚT ĐÓNG PANEL === */
        .close-panel-btn {
            position: absolute;
            top: -10px;
            left: -10px;
            width: 30px;
            height: 30px;
            background: var(--danger);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            z-index: 1003;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            opacity: 0.8;
        }
        
        .close-panel-btn:hover {
            opacity: 1;
            transform: scale(1.1);
        }

        /* === BADGE HIỂN THỊ BÀN ĐANG CHƠI === */
        .game-badge {
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--primary);
            color: white;
            font-size: 10px;
            font-weight: bold;
            padding: 3px 10px;
            border-radius: 10px;
            white-space: nowrap;
            z-index: 1001;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* === RESPONSIVE === */
        @media (max-width: 768px) {
            .floating-panel {
                padding: 12px 20px;
                gap: 15px;
                border-radius: 20px;
            }
            
            .prediction-light {
                width: 45px;
                height: 45px;
            }
            
            .game-logo {
                width: 50px;
                height: 50px;
            }
            
            .settings-menu {
                min-width: 220px;
                right: -50%;
                transform: translateX(50%);
            }
            
            .close-panel-btn {
                width: 25px;
                height: 25px;
                font-size: 14px;
                top: -8px;
                left: -8px;
            }
        }
        
        @media (max-width: 480px) {
            .floating-panel {
                flex-direction: column;
                gap: 12px;
                padding: 20px 15px;
                min-width: 140px;
            }
            
            .game-info {
                order: -1;
            }
            
            .prediction-light {
                width: 40px;
                height: 40px;
            }
        }
    </style>
</head>
<body style="--speed: 0.5s; --zoom: 1; --rot: 0deg;">

    <!-- CẢNH BÁO BƯỚC 1 -->
    <div class="alert-overlay" id="step1">
        <div class="alert-box">
            <div style="font-size: 70px; margin-bottom: 20px; color: var(--primary);">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h2>CẢNH BÁO QUAN TRỌNG</h2>
            <p>Tool chỉ mang tính chất tham khảo. Hãy cân nhắc kỹ lưỡng và chơi có trách nhiệm. Bảo toàn vốn là ưu tiên hàng đầu.</p>
            <button class="btn-main" id="btnNext">
                <i class="fas fa-check-circle"></i> TÔI ĐÃ HIỂU
            </button>
        </div>
    </div>

    <!-- CẢNH BÁO BƯỚC 2 -->
    <div class="alert-overlay" id="step2" style="display:none;">
        <div class="alert-box success-box">
            <div style="font-size: 80px; margin-bottom: 20px; color: white;">
                <i class="fas fa-rocket"></i>
            </div>
            <h2 style="color:white">CHIẾN THÔI!</h2>
            <p style="color:rgba(255,255,255,0.9)">Chúc bạn may mắn! Thắng lớn nhớ chia sẻ niềm vui nhé! 🎉</p>
        </div>
    </div>

    <!-- IFRAME GAME -->
    <iframe class="game-iframe" src="https://play.lc79.bet/"></iframe>

    <!-- MENU GAME -->
    <div class="game-menu-toggle" id="toggleGameBtn">
        <span></span>
        <span></span>
        <span></span>
    </div>
    
    <div class="game-list" id="gameList">
        <button class="game-btn" onclick="toggleGamePanel('taixiu')">
            <i class="fas fa-dice"></i> TÀI XỈU LC79
        </button>
        <button class="game-btn" onclick="toggleGamePanel('taixiu_md5')">
            <i class="fas fa-dice-d6"></i> TÀI XỈU MD5
        </button>
        <button class="game-btn" onclick="closeAllPanels()" style="color: var(--danger);">
            <i class="fas fa-times"></i> ĐÓNG TẤT CẢ
        </button>
    </div>

    <!-- PANEL NHÁY TÀI XỈU LC79 -->
    <div class="floating-panel" id="dragPanel_taixiu" style="left: 20px; bottom: 100px;">
        <div class="close-panel-btn" onclick="toggleGamePanel('taixiu')">×</div>
        <div class="settings-btn" onclick="openSettings('taixiu')">
            <i class="fas fa-cog"></i>
        </div>
        
        <!-- MENU CÀI ĐẶT -->
        <div class="settings-menu" id="setupMenu_taixiu">
            <div class="settings-group">
                <label class="settings-label">
                    <i class="fas fa-tachometer-alt"></i> TỐC ĐỘ NHÁY
                </label>
                <input type="range" class="settings-range" min="0.1" max="1.0" step="0.1" value="0.5" 
                       oninput="updateSpeed('taixiu', this.value)"
                       ontouchmove="event.stopPropagation()">
            </div>
            
            <div class="settings-group">
                <label class="settings-label">
                    <i class="fas fa-expand-alt"></i> KÍCH THƯỚC MENU
                </label>
                <input type="range" class="settings-range" min="0.5" max="1.5" step="0.1" value="1" 
                       oninput="updateZoom('taixiu', this.value)"
                       ontouchmove="event.stopPropagation()">
            </div>
            
            <button class="action-btn" onclick="rotateMenu('taixiu')" 
                    onmousedown="event.stopPropagation()" ontouchstart="event.stopPropagation()">
                <i class="fas fa-sync-alt"></i> XOAY MENU 90°
            </button>
        </div>

        <!-- ĐÈN XANH (TÀI) -->
        <div id="boxXanh_taixiu" class="prediction-light">
            <span style="font-size: 11px; font-weight: bold; color: white; text-shadow: 0 1px 3px rgba(0,0,0,0.5);">TÀI</span>
        </div>
        
        <!-- THÔNG TIN GAME -->
        <div class="game-info">
            <div id="phienDisplay_taixiu" class="round-display">#--</div>
            <img src="assets/lc79.jpg" class="game-logo" 
                 onerror="this.src='https://i.ibb.co/7n5kYv5/game-icon.png'">
        </div>
        
        <!-- ĐÈN ĐỎ (XỈU) -->
        <div id="boxDo_taixiu" class="prediction-light">
            <span style="font-size: 11px; font-weight: bold; color: white; text-shadow: 0 1px 3px rgba(0,0,0,0.5);">XỈU</span>
        </div>
        
        <!-- BADGE HIỂN THỊ TÊN BÀN -->
        <div class="game-badge">TÀI XỈU LC79</div>
    </div>

    <!-- PANEL NHÁY TÀI XỈU MD5 -->
    <div class="floating-panel" id="dragPanel_taixiu_md5" style="right: 20px; bottom: 100px; display: none;">
        <div class="close-panel-btn" onclick="toggleGamePanel('taixiu_md5')">×</div>
        <div class="settings-btn" onclick="openSettings('taixiu_md5')">
            <i class="fas fa-cog"></i>
        </div>
        
        <!-- MENU CÀI ĐẶT -->
        <div class="settings-menu" id="setupMenu_taixiu_md5">
            <div class="settings-group">
                <label class="settings-label">
                    <i class="fas fa-tachometer-alt"></i> TỐC ĐỘ NHÁY
                </label>
                <input type="range" class="settings-range" min="0.1" max="1.0" step="0.1" value="0.5" 
                       oninput="updateSpeed('taixiu_md5', this.value)"
                       ontouchmove="event.stopPropagation()">
            </div>
            
            <div class="settings-group">
                <label class="settings-label">
                    <i class="fas fa-expand-alt"></i> KÍCH THƯỚC MENU
                </label>
                <input type="range" class="settings-range" min="0.5" max="1.5" step="0.1" value="1" 
                       oninput="updateZoom('taixiu_md5', this.value)"
                       ontouchmove="event.stopPropagation()">
            </div>
            
            <button class="action-btn" onclick="rotateMenu('taixiu_md5')" 
                    onmousedown="event.stopPropagation()" ontouchstart="event.stopPropagation()">
                <i class="fas fa-sync-alt"></i> XOAY MENU 90°
            </button>
        </div>

        <!-- ĐÈN XANH (TÀI) -->
        <div id="boxXanh_taixiu_md5" class="prediction-light">
            <span style="font-size: 11px; font-weight: bold; color: white; text-shadow: 0 1px 3px rgba(0,0,0,0.5);">TÀI</span>
        </div>
        
        <!-- THÔNG TIN GAME -->
        <div class="game-info">
            <div id="phienDisplay_taixiu_md5" class="round-display">#--</div>
            <img src="assets/md5.jpg" class="game-logo" 
                 onerror="this.src='https://i.ibb.co/7n5kYv5/game-icon.png'">
        </div>
        
        <!-- ĐÈN ĐỎ (XỈU) -->
        <div id="boxDo_taixiu_md5" class="prediction-light">
            <span style="font-size: 11px; font-weight: bold; color: white; text-shadow: 0 1px 3px rgba(0,0,0,0.5);">XỈU</span>
        </div>
        
        <!-- BADGE HIỂN THỊ TÊN BÀN -->
        <div class="game-badge">TÀI XỈU MD5</div>
    </div>

    <script>
        const MY_TOKEN = 'lc';
        let activePanels = {
            'taixiu': true,
            'taixiu_md5': false
        };
        let lastApiCallTime = {
            'taixiu': 0,
            'taixiu_md5': 0
        };
        const API_CALL_INTERVAL = 10000;
        let panelSettings = {
            'taixiu': { speed: 0.5, zoom: 1, rot: 0 },
            'taixiu_md5': { speed: 0.5, zoom: 1, rot: 0 }
        };

        // --- KHỞI TẠO ---
        document.addEventListener('DOMContentLoaded', function() {
            // Xử lý cảnh báo
            const btn = document.getElementById('btnNext');
            const s1 = document.getElementById('step1');
            const s2 = document.getElementById('step2');
            
            btn.onclick = function() {
                s1.style.opacity = '0';
                setTimeout(() => {
                    s1.style.display = 'none';
                    s2.style.display = 'flex';
                    setTimeout(() => {
                        s2.style.opacity = '0';
                        setTimeout(() => s2.remove(), 500);
                    }, 2000);
                }, 300);
            };

            // Menu game
            const btnGame = document.getElementById('toggleGameBtn');
            const menuGame = document.getElementById('gameList');
            
            btnGame.onclick = function(e) {
                e.stopPropagation();
                menuGame.style.display = (menuGame.style.display === 'flex') ? 'none' : 'flex';
                closeAllSettings();
            };

            // Đóng menu khi click ra ngoài
            document.addEventListener('touchstart', function(e) {
                if (!menuGame.contains(e.target) && e.target !== btnGame) {
                    menuGame.style.display = 'none';
                    closeAllSettings();
                }
            });
            
            document.addEventListener('click', function(e) {
                if (!menuGame.contains(e.target) && e.target !== btnGame) {
                    menuGame.style.display = 'none';
                    closeAllSettings();
                }
            });
            
            // Khôi phục vị trí panel
            initPanelPosition('taixiu');
            initPanelPosition('taixiu_md5');
            
            // Bắt đầu cập nhật dự đoán cho panel đang bật
            startPredictionUpdates();
            
            // Thêm hiệu ứng cho nút menu
            const spans = btnGame.querySelectorAll('span');
            btnGame.addEventListener('click', function() {
                spans[0].style.transform = menuGame.style.display === 'flex' ? 'rotate(45deg) translate(5px, 5px)' : 'none';
                spans[1].style.opacity = menuGame.style.display === 'flex' ? '0' : '1';
                spans[2].style.transform = menuGame.style.display === 'flex' ? 'rotate(-45deg) translate(7px, -6px)' : 'none';
            });
        });

        function openSettings(game) {
            closeAllSettings();
            const menu = document.getElementById(`setupMenu_${game}`);
            menu.style.display = (menu.style.display === 'flex') ? 'none' : 'flex';
        }

        function closeAllSettings() {
            document.querySelectorAll('.settings-menu').forEach(menu => {
                menu.style.display = 'none';
            });
        }

        function updateSpeed(game, value) {
            const panel = document.getElementById(`dragPanel_${game}`);
            panel.style.setProperty('--speed', value + 's');
            panelSettings[game].speed = value;
        }

        function updateZoom(game, value) {
            const panel = document.getElementById(`dragPanel_${game}`);
            panel.style.setProperty('--zoom', value);
            panelSettings[game].zoom = value;
            updatePanelTransform(game);
        }

        function rotateMenu(game) {
            const panel = document.getElementById(`dragPanel_${game}`);
            panelSettings[game].rot = (panelSettings[game].rot + 90) % 360;
            updatePanelTransform(game);
            
            // Hiệu ứng xoay
            panel.style.transition = 'transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1)';
            setTimeout(() => {
                panel.style.transition = 'transform 0.2s ease';
            }, 500);
        }

        function updatePanelTransform(game) {
            const panel = document.getElementById(`dragPanel_${game}`);
            const settings = panelSettings[game];
            panel.style.transform = `translate(0, 0) scale(${settings.zoom}) rotate(${settings.rot}deg)`;
        }

        // --- KHÔI PHỤC VỊ TRÍ PANEL ---
        function initPanelPosition(game) {
            const panel = document.getElementById(`dragPanel_${game}`);
            const savedPos = localStorage.getItem(`panelPosition_${game}`);
            
            if (savedPos) {
                const pos = JSON.parse(savedPos);
                panel.style.left = pos.x + 'px';
                panel.style.top = pos.y + 'px';
                panel.style.bottom = 'auto';
                updatePanelTransform(game);
            }
        }

        function toggleGamePanel(game) {
            const panel = document.getElementById(`dragPanel_${game}`);
            const isVisible = panel.style.display !== 'none';
            
            if (isVisible) {
                panel.style.display = 'none';
                activePanels[game] = false;
            } else {
                panel.style.display = 'flex';
                activePanels[game] = true;
                // Cập nhật dự đoán ngay khi mở panel
                updatePrediction(game, true);
            }
            
            // Đóng menu game
            document.getElementById('gameList').style.display = 'none';
            
            // Lưu trạng thái panel
            localStorage.setItem(`panelActive_${game}`, activePanels[game]);
        }

        function closeAllPanels() {
            Object.keys(activePanels).forEach(game => {
                const panel = document.getElementById(`dragPanel_${game}`);
                panel.style.display = 'none';
                activePanels[game] = false;
                localStorage.setItem(`panelActive_${game}`, false);
            });
            document.getElementById('gameList').style.display = 'none';
        }

        function startPredictionUpdates() {
            // Cập nhật cho tất cả panel đang active
            Object.keys(activePanels).forEach(game => {
                if (activePanels[game]) {
                    updatePrediction(game, true);
                }
            });
            
            // Set interval để cập nhật định kỳ
            setInterval(() => {
                Object.keys(activePanels).forEach(game => {
                    if (activePanels[game]) {
                        updatePrediction(game, false);
                    }
                });
            }, API_CALL_INTERVAL);
        }

        async function updatePrediction(game, forced = false) {
            const now = Date.now();
            if (!forced && (now - lastApiCallTime[game] < API_CALL_INTERVAL)) return;

            try {
                const apiUrl = `apilc.php?game=${game}&_=${now}`;
                console.log(`Gọi API cho ${game}:`, apiUrl);
                
                const response = await fetch(apiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token: MY_TOKEN })
                });
                
                if (!response.ok) {
                    throw new Error('API Error');
                }

                const text = await response.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    throw new Error('Invalid JSON');
                }

                console.log(`API Response cho ${game}:`, data);

                if (data.error) throw new Error(data.error);

                lastApiCallTime[game] = now;
                
                // Cập nhật UI
                document.getElementById(`phienDisplay_${game}`).textContent = `#${data.phien_hien_tai || '--'}`;
                
                const bX = document.getElementById(`boxXanh_${game}`);
                const bD = document.getElementById(`boxDo_${game}`);
                
                // Reset classes
                bX.className = 'prediction-light';
                bD.className = 'prediction-light';
                
                const predict = String(data.du_doan).toLowerCase();
                console.log(`Dự đoán nhận được cho ${game}:`, predict);
                
                // Hiệu ứng chuyển đổi
                if (predict.includes('tài')) {
                    setTimeout(() => {
                        bX.classList.add('light-green');
                    }, 100);
                } else if (predict.includes('xỉu')) {
                    setTimeout(() => {
                        bD.classList.add('light-red');
                    }, 100);
                }

            } catch (error) {
                console.error(`Lỗi cho ${game}:`, error);
                document.getElementById(`phienDisplay_${game}`).textContent = '#Lỗi';
                // Nhấp nháy đỏ khi có lỗi
                const panel = document.getElementById(`dragPanel_${game}`);
                panel.style.boxShadow = '0 0 20px var(--danger)';
                setTimeout(() => {
                    panel.style.boxShadow = 'var(--shadow-lg)';
                }, 500);
            }
        }

        // --- KÉO THẢ PANEL ---
        function makeDraggable(panelId) {
            const panel = document.getElementById(panelId);
            let isDragging = false, startX, startY, initialX, initialY;

            panel.addEventListener('touchstart', (e) => {
                if (e.target.closest('.settings-menu') || e.target.closest('.settings-btn') || e.target.closest('.close-panel-btn')) return;
                isDragging = true;
                let t = e.touches[0];
                startX = t.clientX; startY = t.clientY;
                const rect = panel.getBoundingClientRect();
                initialX = rect.left;
                initialY = rect.top;
                
                panel.style.transition = 'none';
                panel.style.boxShadow = '0 25px 50px rgba(255, 107, 53, 0.3)';
            }, {passive: false});

            document.addEventListener('touchmove', (e) => {
                if (!isDragging) return;
                e.preventDefault(); 
                let t = e.touches[0];
                let dx = t.clientX - startX;
                let dy = t.clientY - startY;
                
                let newX = initialX + dx;
                let newY = initialY + dy;
                
                const maxX = window.innerWidth - panel.offsetWidth;
                const maxY = window.innerHeight - panel.offsetHeight;
                
                newX = Math.max(0, Math.min(newX, maxX));
                newY = Math.max(0, Math.min(newY, maxY));
                
                panel.style.left = newX + 'px';
                panel.style.top = newY + 'px';
                panel.style.bottom = 'auto'; 
                panel.style.right = 'auto'; 
                updatePanelTransform(panelId.replace('dragPanel_', ''));
            }, {passive: false});

            document.addEventListener('touchend', () => {
                if (isDragging) {
                    isDragging = false;
                    panel.style.transition = 'var(--transition)';
                    panel.style.boxShadow = 'var(--shadow-lg)';
                    
                    const rect = panel.getBoundingClientRect();
                    const game = panelId.replace('dragPanel_', '');
                    localStorage.setItem(`panelPosition_${game}`, JSON.stringify({
                        x: rect.left,
                        y: rect.top
                    }));
                }
            });

            // Xử lý cho desktop (mouse)
            panel.addEventListener('mousedown', (e) => {
                if (e.target.closest('.settings-menu') || e.target.closest('.settings-btn') || e.target.closest('.close-panel-btn')) return;
                isDragging = true;
                startX = e.clientX;
                startY = e.clientY;
                const rect = panel.getBoundingClientRect();
                initialX = rect.left;
                initialY = rect.top;
                
                panel.style.transition = 'none';
                panel.style.boxShadow = '0 25px 50px rgba(255, 107, 53, 0.3)';
                
                document.addEventListener('mousemove', onMouseMove);
                document.addEventListener('mouseup', onMouseUp);
            });

            function onMouseMove(e) {
                if (!isDragging) return;
                
                const dx = e.clientX - startX;
                const dy = e.clientY - startY;
                
                let newX = initialX + dx;
                let newY = initialY + dy;
                
                const maxX = window.innerWidth - panel.offsetWidth;
                const maxY = window.innerHeight - panel.offsetHeight;
                
                newX = Math.max(0, Math.min(newX, maxX));
                newY = Math.max(0, Math.min(newY, maxY));
                
                panel.style.left = newX + 'px';
                panel.style.top = newY + 'px';
                panel.style.bottom = 'auto';
                panel.style.right = 'auto';
                updatePanelTransform(panelId.replace('dragPanel_', ''));
            }

            function onMouseUp() {
                if (isDragging) {
                    isDragging = false;
                    panel.style.transition = 'var(--transition)';
                    panel.style.boxShadow = 'var(--shadow-lg)';
                    
                    const rect = panel.getBoundingClientRect();
                    const game = panelId.replace('dragPanel_', '');
                    localStorage.setItem(`panelPosition_${game}`, JSON.stringify({
                        x: rect.left,
                        y: rect.top
                    }));
                    
                    document.removeEventListener('mousemove', onMouseMove);
                    document.removeEventListener('mouseup', onMouseUp);
                }
            }

            // Reset về vị trí mặc định khi double click
            panel.addEventListener('dblclick', function() {
                const game = panelId.replace('dragPanel_', '');
                panel.style.transition = 'all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1)';
                
                if (game === 'taixiu') {
                    panel.style.left = '20px';
                    panel.style.bottom = '100px';
                } else {
                    panel.style.right = '20px';
                    panel.style.left = 'auto';
                    panel.style.bottom = '100px';
                }
                panel.style.top = 'auto';
                updatePanelTransform(game);
                
                setTimeout(() => {
                    panel.style.transition = 'var(--transition)';
                }, 500);
                
                localStorage.removeItem(`panelPosition_${game}`);
            });
        }

        // Khởi tạo kéo thả cho cả hai panel
        makeDraggable('dragPanel_taixiu');
        makeDraggable('dragPanel_taixiu_md5');

        // Xử lý khi tab được active lại
        document.addEventListener('visibilitychange', () => { 
            if (!document.hidden) {
                Object.keys(activePanels).forEach(game => {
                    if (activePanels[game]) {
                        updatePrediction(game, false);
                    }
                });
            }
        });

        // Kiểm tra và khôi phục trạng thái panel từ localStorage
        window.addEventListener('load', () => {
            Object.keys(activePanels).forEach(game => {
                const savedState = localStorage.getItem(`panelActive_${game}`);
                if (savedState !== null) {
                    activePanels[game] = savedState === 'true';
                    const panel = document.getElementById(`dragPanel_${game}`);
                    panel.style.display = activePanels[game] ? 'flex' : 'none';
                }
            });
        });
    </script>
</body>
</html>