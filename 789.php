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
    <title>789CLUB</title>
    <style>
        :root { --primary: #00d2ff; --border: rgba(255, 255, 255, 0.2); --green: #00ff88; --red: #ff3e3e; --glass: rgba(0, 0, 0, 0.8); }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; user-select: none; -webkit-tap-highlight-color: transparent; }
        body { background: #000; overflow: hidden; margin: 0; touch-action: none; }

        /* --- NÚT MENU CHỌN GAME (GÓC TRÊN PHẢI) --- */
        .menu-toggle {
            position: fixed; top: 10px; right: 10px; width: 40px; height: 40px;
            background: var(--glass); border: 1px solid var(--border); border-radius: 8px;
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
            z-index: 1001; backdrop-filter: blur(10px); cursor: pointer;
        }
        .menu-toggle span { width: 22px; height: 2px; background: #fff; border-radius: 2px; }

        /* --- DANH SÁCH GAME (ẨN) --- */
        .game-menu {
            position: fixed; top: 60px; right: 10px;
            background: rgba(0, 0, 0, 0.95); border: 1px solid var(--border);
            border-radius: 10px; display: none; flex-direction: column; z-index: 1001;
            min-width: 150px; overflow: hidden;
        }
        .game-menu button { 
            padding: 15px; background: transparent; border: none; color: #eee; 
            font-size: 13px; border-bottom: 1px solid rgba(255,255,255,0.1); 
            cursor: pointer; text-align: left; font-weight: bold;
        }
        .game-menu button:last-child { border-bottom: none; }
        .game-menu button:active { background: rgba(255,255,255,0.1); }

        /* --- CẢNH BÁO --- */
        .alert-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.9); z-index: 20000; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(10px); }
        .alert-box { background: #1a1a2e; border: 1px solid var(--border); border-radius: 25px; padding: 30px; width: 90%; max-width: 380px; text-align: center; }
        .success-box { background: #22c55e; border: none; }
        .alert-box h2 { color: #FFC107; margin-bottom: 12px; font-size: 20px; }
        .alert-box p { color: #ccc; font-size: 14px; margin-bottom: 25px; }
        .btn-main { background: linear-gradient(135deg, #FF6B35, #FF9A3D); color: #fff; border: none; padding: 15px 45px; border-radius: 15px; font-weight: bold; cursor: pointer; font-size: 16px; }

        /* --- PANEL NHÁY --- */
        .mini-panel {
            position: fixed; 
            background: rgba(255, 255, 255, 0.1); border: 1px solid var(--border); border-radius: 50px;
            padding: 10px 20px; display: flex; align-items: center; gap: 15px;
            z-index: 1000; backdrop-filter: blur(15px); box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            transition: none !important; /* QUAN TRỌNG: không có transition khi kéo */
            transform: scale(var(--zoom, 1)) rotate(var(--rot, 0deg));
            /* Vị trí mặc định */
            left: 50%;
            bottom: 80px;
            transform: translateX(-50%) scale(var(--zoom, 1)) rotate(var(--rot, 0deg));
        }

        /* Trạng thái lỗi */
        .error-panel {
            background: rgba(255, 59, 48, 0.2);
            border-color: #ff3b30;
        }

        .btn-setup {
            position: absolute; top: -12px; right: -12px; width: 32px; height: 32px;
            background: #222; border: 1px solid #fff; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 16px; z-index: 1002;
        }

        .setup-menu {
            position: absolute; bottom: 130%; right: 0; background: rgba(0,0,0,0.95);
            padding: 20px; border-radius: 15px; border: 1px solid var(--primary);
            display: none; flex-direction: column; gap: 15px; min-width: 200px; box-shadow: 0 0 20px var(--primary);
            z-index: 1005;
        }
        .setup-menu label { color: #fff; font-size: 12px; font-weight: bold; display: block; margin-bottom: 8px; }
        .setup-menu input[type=range] { width: 100%; height: 6px; border-radius: 5px; accent-color: var(--primary); cursor: pointer; touch-action: pan-x; }

        .circle { width: 38px; height: 38px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.5); }
        .game-logo { width: 45px; height: 45px; border-radius: 50%; border: 1px solid var(--primary); object-fit: cover; }
        
        .active-green { background: var(--green) !important; box-shadow: 0 0 20px var(--green); animation: pulse var(--speed, 0.5s) infinite; border-color: #fff; }
        .active-red { background: var(--red) !important; box-shadow: 0 0 20px var(--red); animation: pulse var(--speed, 0.5s) infinite; border-color: #fff; }
        
        @keyframes pulse { 0%, 100% { transform: scale(1); opacity: 1; } 50% { transform: scale(1.1); opacity: 0.7; } }
        
        .game-iframe { position: fixed; inset: 0; width: 100%; height: 100%; border: none; z-index: 1; }
        
        /* Thêm style cho hiển thị dự đoán Vi */
        .dudoan-vi {
            color: #FFC107;
            font-size: 10px;
            font-weight: bold;
            margin-top: 2px;
            display: none;
        }

        /* Thông báo lỗi */
        .error-notification {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(255, 59, 48, 0.9);
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            z-index: 10000;
            font-weight: bold;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            backdrop-filter: blur(10px);
            animation: slideIn 0.3s ease-out;
            display: none;
        }

        .success-notification {
            background: rgba(34, 197, 94, 0.9);
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-50%) translateY(-20px); }
            to { opacity: 1; transform: translateX(-50%) translateY(0); }
        }

        @keyframes slideOut {
            from { opacity: 1; transform: translateX(-50%) translateY(0); }
            to { opacity: 0; transform: translateX(-50%) translateY(-20px); }
        }
    </style>
</head>
<body style="--speed: 0.5s; --zoom: 1; --rot: 0deg;">

    <div class="alert-overlay" id="step1">
        <div class="alert-box">
            <img src="https://cdn-icons-png.flaticon.com/512/564/564619.png" width="60">
            <h2>CẢNH BÁO 789CLUB</h2>
            <p>Tool chỉ mang tính chất tham khảo. Cân nhắc kỹ trước khi sử dụng để bảo toàn vốn.</p>
            <button class="btn-main" id="btnNext">TÔI ĐÃ HIỂU</button>
        </div>
    </div>

    <div class="alert-overlay" id="step2" style="display:none;">
        <div class="alert-box success-box">
            <h1 style="font-size:50px">✨</h1>
            <h2 style="color:#fff">CHIẾN THÔI!</h2>
            <p style="color:#fff">Thắng thì nhớ cho ad xin cái FB hihi :></p>
        </div>
    </div>

    <!-- Thông báo lỗi -->
    <div class="error-notification" id="errorNotification"></div>

    <iframe class="game-iframe" src="https://play.789club.so/?affId=789"></iframe>

    <div class="menu-toggle" id="toggleGameBtn">
        <span></span><span></span><span></span>
    </div>
    <div class="game-menu" id="gameList">
        <button onclick="setGame('taixiu')">TÀI XỈU</button>
        <button onclick="setGame('sicbo')">SICBO</button>
    </div>

    <div class="mini-panel" id="dragPanel">
        <div class="btn-setup" id="openSetup">⚙️</div>
        
        <div class="setup-menu" id="setupMenu">
            <div onmousedown="event.stopPropagation()" ontouchstart="event.stopPropagation()">
                <label>TỐC ĐỘ NHÁY</label>
                <input type="range" min="0.1" max="1.0" step="0.1" value="0.5" 
                       oninput="document.body.style.setProperty('--speed', this.value + 's')"
                       ontouchmove="event.stopPropagation()">
            </div>
            <div onmousedown="event.stopPropagation()" ontouchstart="event.stopPropagation()">
                <label>KÍCH THƯỚC MENU</label>
                <input type="range" min="0.5" max="1.5" step="0.1" value="1" 
                       oninput="document.body.style.setProperty('--zoom', this.value)"
                       ontouchmove="event.stopPropagation()">
            </div>
            <button onclick="rotateMenu()" 
                    onmousedown="event.stopPropagation()" ontouchstart="event.stopPropagation()"
                    style="background:var(--primary); border:none; padding:12px; border-radius:8px; font-weight:bold; cursor:pointer; width:100%; font-size:12px; margin-top:5px;">
                XOAY MENU 90°
            </button>
        </div>

        <div id="boxXanh" class="circle"></div> 
        <div style="text-align:center; position: relative;">
            <div id="phienDisplay" style="color:#fff; font-size:10px; font-weight:bold; margin-bottom: 5px;">#--</div>
            <div id="dudoanViDisplay" class="dudoan-vi"></div>
            <img src="assets/789club.png" class="game-logo" onerror="this.src='https://i.postimg.cc/1zLnNsCZ/IMG-3575.gif'">
        </div>
        <div id="boxDo" class="circle"></div> 
    </div>

    <script>
        // --- ALERT ---
        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('btnNext');
            const s1 = document.getElementById('step1');
            const s2 = document.getElementById('step2');
            btn.onclick = function() {
                s1.style.setProperty('display', 'none', 'important');
                s2.style.display = 'flex';
                setTimeout(() => { s2.remove(); }, 2500);
            };

            // MENU SETTINGS (Bánh răng)
            const btnSet = document.getElementById('openSetup');
            const menuSet = document.getElementById('setupMenu');
            btnSet.onclick = function(e) {
                e.stopPropagation();
                menuSet.style.display = (menuSet.style.display === 'flex') ? 'none' : 'flex';
                document.getElementById('gameList').style.display = 'none'; // Đóng menu game nếu đang mở
            };

            // MENU GAME (3 Gạch)
            const btnGame = document.getElementById('toggleGameBtn');
            const menuGame = document.getElementById('gameList');
            btnGame.onclick = function(e) {
                e.stopPropagation();
                menuGame.style.display = (menuGame.style.display === 'flex') ? 'none' : 'flex';
                menuSet.style.display = 'none'; // Đóng menu setting nếu đang mở
            };

            // Bấm ra ngoài thì đóng hết
            document.addEventListener('touchstart', function(e) {
                if (!menuSet.contains(e.target) && e.target !== btnSet && 
                    !menuGame.contains(e.target) && e.target !== btnGame) {
                    menuSet.style.display = 'none';
                    menuGame.style.display = 'none';
                }
            });

            // Khởi động
            setTimeout(() => {
                fetchData();
            }, 3000);
        });

        function rotateMenu() {
            const body = document.body;
            let currentRot = getComputedStyle(body).getPropertyValue('--rot').replace('deg', '') || 0;
            body.style.setProperty('--rot', (parseInt(currentRot) + 90) % 360 + 'deg');
        }

        // --- LOGIC GAME ---
        const TOKEN = '789';
        let currentGame = 'taixiu';
        let isConnected = false;
        let retryCount = 0;
        let fetchInterval;

        // Hàm hiển thị thông báo
        function showNotification(message, type = 'error') {
            const notification = document.getElementById('errorNotification');
            notification.textContent = message;
            notification.className = type === 'error' ? 'error-notification' : 'error-notification success-notification';
            notification.style.display = 'block';
            
            // Auto hide
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => {
                    notification.style.display = 'none';
                    notification.style.animation = '';
                }, 300);
            }, 3000);
        }

        function setGame(gameName) {
            currentGame = gameName;
            document.getElementById('gameList').style.display = 'none';
            
            // Reset trạng thái
            resetPanel();
            document.getElementById('phienDisplay').textContent = '#Đang tải...';
            document.getElementById('dudoanViDisplay').style.display = 'none';
            
            // Thông báo chuyển game
            showNotification(`Đã chọn: ${gameName.toUpperCase()}`, 'success');
            
            // Reset counter
            retryCount = 0;
            
            // Fetch ngay lập tức
            fetchData();
        }

        function resetPanel() {
            const panel = document.getElementById('dragPanel');
            const bX = document.getElementById('boxXanh');
            const bD = document.getElementById('boxDo');
            
            bX.className = 'circle';
            bD.className = 'circle';
            panel.classList.remove('error-panel');
        }

        async function fetchData() {
            try {
                console.log(`[${new Date().toLocaleTimeString()}] Fetching data for: ${currentGame}`);
                
                const response = await fetch(`api789.php?game=${currentGame}&_=${Date.now()}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token: TOKEN })
                });

                const data = await response.json();
                console.log('API Response:', data);
                
                // Kiểm tra trạng thái
                if (data.status === 'error') {
                    throw new Error(data.error || 'Lỗi không xác định');
                }
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${data.message || 'Lỗi server'}`);
                }
                
                // Reset khi thành công
                retryCount = 0;
                
                // Cập nhật phiên
                const phien = data.phien_hien_tai || '--';
                document.getElementById('phienDisplay').textContent = `#${phien}`;
                
                // Reset panel
                resetPanel();
                
                // Xử lý dự đoán
                const predict = String(data.du_doan || '').toLowerCase();
                console.log('Raw prediction:', predict);
                
                if (predict.includes('tài')) {
                    document.getElementById('boxXanh').classList.add('active-green');
                    console.log('Dự đoán: TÀI');
                } else if (predict.includes('xỉu')) {
                    document.getElementById('boxDo').classList.add('active-red');
                    console.log('Dự đoán: XỈU');
                } else {
                    console.warn('Không nhận diện được dự đoán:', predict);
                }
                
                // Xử lý dudoan_vi cho Sicbo
                const dudoanViDisplay = document.getElementById('dudoanViDisplay');
                if (currentGame === 'sicbo' && data.dudoan_vi) {
                    dudoanViDisplay.textContent = data.dudoan_vi;
                    dudoanViDisplay.style.display = 'block';
                } else {
                    dudoanViDisplay.style.display = 'none';
                }
                
                // Cập nhật trạng thái kết nối
                if (!isConnected) {
                    isConnected = true;
                    showNotification('Đã kết nối API thành công!', 'success');
                }
                
                return true;
                
            } catch (error) {
                console.error('Fetch error:', error);
                
                // Xử lý lỗi
                handleFetchError(error);
                return false;
            }
        }

        function handleFetchError(error) {
            retryCount++;
            
            // Hiển thị trạng thái lỗi
            document.getElementById('phienDisplay').textContent = `#Lỗi (${retryCount})`;
            resetPanel();
            
            // Thêm class error cho panel
            document.getElementById('dragPanel').classList.add('error-panel');
            
            // Hiển thị thông báo lỗi
            if (retryCount === 1) {
                showNotification(`Lỗi kết nối: ${error.message}`, 'error');
            }
            
            // Nếu thử quá nhiều lần, tăng interval
            let retryDelay = 8000;
            if (retryCount > 3) {
                retryDelay = 15000;
                showNotification('Mất kết nối lâu. Đang thử kết nối lại...', 'error');
            } else if (retryCount > 5) {
                retryDelay = 30000;
            }
            
            console.log(`Sẽ thử lại sau ${retryDelay/1000} giây...`);
            
            // Clear interval cũ và set interval mới
            if (fetchInterval) {
                clearInterval(fetchInterval);
            }
            
            fetchInterval = setInterval(fetchData, retryDelay);
        }

        // Khởi động interval
        fetchInterval = setInterval(fetchData, 8000);

        // --- KÉO THẢ (GIỮ XOAY) ---
        const panel = document.getElementById('dragPanel');
        let isDragging = false;
        let startX, startY, initialX, initialY;

        // Xử lý touch (mobile)
        panel.addEventListener('touchstart', function(e) {
            if (e.target.closest('#setupMenu') || e.target.closest('#openSetup') || 
                e.target.closest('#gameList') || e.target.closest('.menu-toggle')) {
                return;
            }
            
            e.preventDefault();
            isDragging = true;
            
            const touch = e.touches[0];
            startX = touch.clientX;
            startY = touch.clientY;
            
            // Lấy vị trí hiện tại của panel
            const rect = panel.getBoundingClientRect();
            initialX = rect.left;
            initialY = rect.top;
            
            // Thêm class để chỉ ra đang kéo
            panel.style.transition = 'none';
            panel.style.opacity = '0.9';
        });

        document.addEventListener('touchmove', function(e) {
            if (!isDragging) return;
            
            e.preventDefault();
            
            const touch = e.touches[0];
            const currentX = touch.clientX;
            const currentY = touch.clientY;
            
            // Tính toán khoảng cách di chuyển
            const deltaX = currentX - startX;
            const deltaY = currentY - startY;
            
            // Tính vị trí mới
            let newX = initialX + deltaX;
            let newY = initialY + deltaY;
            
            // Giới hạn trong màn hình
            const maxX = window.innerWidth - panel.offsetWidth;
            const maxY = window.innerHeight - panel.offsetHeight;
            
            newX = Math.max(0, Math.min(newX, maxX));
            newY = Math.max(0, Math.min(newY, maxY));
            
            // Áp dụng vị trí mới
            panel.style.left = newX + 'px';
            panel.style.top = newY + 'px';
            panel.style.bottom = 'auto';
            panel.style.right = 'auto';
            panel.style.transform = `scale(var(--zoom)) rotate(var(--rot))`;
        });

        document.addEventListener('touchend', function() {
            if (isDragging) {
                isDragging = false;
                panel.style.opacity = '1';
                panel.style.transition = 'opacity 0.2s';
                
                // Lưu vị trí vào localStorage
                const rect = panel.getBoundingClientRect();
                localStorage.setItem('panelPosition', JSON.stringify({
                    x: rect.left,
                    y: rect.top
                }));
            }
        });

        // Xử lý mouse (desktop)
        panel.addEventListener('mousedown', function(e) {
            if (e.target.closest('#setupMenu') || e.target.closest('#openSetup') || 
                e.target.closest('#gameList') || e.target.closest('.menu-toggle')) {
                return;
            }
            
            e.preventDefault();
            isDragging = true;
            
            startX = e.clientX;
            startY = e.clientY;
            
            const rect = panel.getBoundingClientRect();
            initialX = rect.left;
            initialY = rect.top;
            
            panel.style.transition = 'none';
            panel.style.opacity = '0.9';
            
            document.addEventListener('mousemove', onMouseMove);
            document.addEventListener('mouseup', onMouseUp);
        });

        function onMouseMove(e) {
            if (!isDragging) return;
            
            e.preventDefault();
            
            const currentX = e.clientX;
            const currentY = e.clientY;
            
            const deltaX = currentX - startX;
            const deltaY = currentY - startY;
            
            let newX = initialX + deltaX;
            let newY = initialY + deltaY;
            
            const maxX = window.innerWidth - panel.offsetWidth;
            const maxY = window.innerHeight - panel.offsetHeight;
            
            newX = Math.max(0, Math.min(newX, maxX));
            newY = Math.max(0, Math.min(newY, maxY));
            
            panel.style.left = newX + 'px';
            panel.style.top = newY + 'px';
            panel.style.bottom = 'auto';
            panel.style.right = 'auto';
            panel.style.transform = `scale(var(--zoom)) rotate(var(--rot))`;
        }

        function onMouseUp() {
            if (isDragging) {
                isDragging = false;
                panel.style.opacity = '1';
                panel.style.transition = 'opacity 0.2s';
                
                const rect = panel.getBoundingClientRect();
                localStorage.setItem('panelPosition', JSON.stringify({
                    x: rect.left,
                    y: rect.top
                }));
                
                document.removeEventListener('mousemove', onMouseMove);
                document.removeEventListener('mouseup', onMouseUp);
            }
        }

        // Khôi phục vị trí đã lưu khi tải trang
        window.addEventListener('load', function() {
            const savedPos = localStorage.getItem('panelPosition');
            if (savedPos) {
                const pos = JSON.parse(savedPos);
                panel.style.left = pos.x + 'px';
                panel.style.top = pos.y + 'px';
                panel.style.bottom = 'auto';
                panel.style.transform = `scale(var(--zoom)) rotate(var(--rot))`;
            }
        });

        // Reset về vị trí giữa khi double click
        panel.addEventListener('dblclick', function() {
            panel.style.left = '50%';
            panel.style.bottom = '80px';
            panel.style.top = 'auto';
            panel.style.transform = 'translateX(-50%) scale(var(--zoom)) rotate(var(--rot))';
            localStorage.removeItem('panelPosition');
            showNotification('Đã reset vị trí panel!', 'success');
        });

        // Test API bằng console
        window.testAPI = async function() {
            console.log('Testing API...');
            const result = await fetchData();
            console.log('Test result:', result);
            return result;
        };

        // Export để debug
        window.debugInfo = {
            currentGame,
            retryCount,
            isConnected,
            testAPI: window.testAPI
        };
    </script>
</body>
</html>