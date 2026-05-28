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
    <title>BETVIP NHÁY</title>
    <style>
        :root { --primary: #FF9800; --border: rgba(255, 152, 0, 0.5); --green: #4CAF50; --red: #F44336; --glass: rgba(26, 26, 46, 0.8); }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; user-select: none; -webkit-tap-highlight-color: transparent; }
        body { background: #000; overflow: hidden; margin: 0; touch-action: none; }

        /* --- NÚT MENU CHỌN GAME (GÓC TRÊN PHẢI) --- */
        .menu-toggle {
            position: fixed; top: 10px; right: 10px; width: 40px; height: 40px;
            background: var(--glass); border: 1px solid var(--border); border-radius: 8px;
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
            z-index: 1001; backdrop-filter: blur(10px); cursor: pointer;
        }
        .menu-toggle span { width: 22px; height: 2px; background: var(--primary); border-radius: 2px; }

        /* --- DANH SÁCH GAME (ẨN) --- */
        .game-menu {
            position: fixed; top: 60px; right: 10px;
            background: rgba(26, 26, 46, 0.95); border: 1px solid var(--border);
            border-radius: 10px; display: none; flex-direction: column; z-index: 1001;
            min-width: 150px; overflow: hidden;
        }
        .game-menu button { 
            padding: 15px; background: transparent; border: none; color: #eee; 
            font-size: 13px; border-bottom: 1px solid rgba(255,152,0,0.1); 
            cursor: pointer; text-align: left; font-weight: bold;
        }
        .game-menu button:last-child { border-bottom: none; }
        .game-menu button:active { background: rgba(255,152,0,0.1); }

        /* --- CẢNH BÁO --- */
        .alert-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.9); z-index: 20000; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(10px); }
        .alert-box { background: #1a1a2e; border: 1px solid var(--border); border-radius: 25px; padding: 30px; width: 90%; max-width: 380px; text-align: center; }
        .success-box { background: #22c55e; border: none; }
        .alert-box h2 { color: var(--primary); margin-bottom: 12px; font-size: 20px; }
        .alert-box p { color: #ccc; font-size: 14px; margin-bottom: 25px; }
        .btn-main { background: linear-gradient(135deg, #FF6B35, #FF9A3D); color: #fff; border: none; padding: 15px 45px; border-radius: 15px; font-weight: bold; cursor: pointer; font-size: 16px; }

        /* --- PANEL NHÁY --- */
        .mini-panel {
            position: fixed; 
            background: rgba(255, 255, 255, 0.1); border: 1px solid var(--border); border-radius: 50px;
            padding: 10px 20px; display: flex; align-items: center; gap: 15px;
            z-index: 1000; backdrop-filter: blur(15px); box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            transition: none !important;
            transform: scale(var(--zoom, 1)) rotate(var(--rot, 0deg));
            /* Vị trí mặc định */
            left: 50%;
            bottom: 80px;
            transform: translateX(-50%) scale(var(--zoom, 1)) rotate(var(--rot, 0deg));
        }

        .btn-setup {
            position: absolute; top: -12px; right: -12px; width: 32px; height: 32px;
            background: #222; border: 1px solid var(--primary); border-radius: 50%;
            display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 16px; z-index: 1002;
        }

        .setup-menu {
            position: absolute; bottom: 130%; right: 0; background: rgba(26,26,46,0.95);
            padding: 20px; border-radius: 15px; border: 1px solid var(--primary);
            display: none; flex-direction: column; gap: 15px; min-width: 200px; box-shadow: 0 0 20px var(--primary);
            z-index: 1005;
        }
        .setup-menu label { color: #fff; font-size: 12px; font-weight: bold; display: block; margin-bottom: 8px; }
        .setup-menu input[type=range] { width: 100%; height: 6px; border-radius: 5px; accent-color: var(--primary); cursor: pointer; touch-action: pan-x; }

        .circle { width: 38px; height: 38px; border-radius: 50%; border: 2px solid rgba(255,152,0,0.3); background: rgba(0,0,0,0.5); }
        .game-logo { width: 45px; height: 45px; border-radius: 50%; border: 1px solid var(--primary); object-fit: cover; }
        
        .active-green { background: var(--green) !important; box-shadow: 0 0 20px var(--green); animation: pulse var(--speed, 0.5s) infinite; border-color: #fff; }
        .active-red { background: var(--red) !important; box-shadow: 0 0 20px var(--red); animation: pulse var(--speed, 0.5s) infinite; border-color: #fff; }
        
        @keyframes pulse { 0%, 100% { transform: scale(1); opacity: 1; } 50% { transform: scale(1.1); opacity: 0.7; } }
        
        .game-iframe { position: fixed; inset: 0; width: 100%; height: 100%; border: none; z-index: 1; }
    </style>
</head>
<body style="--speed: 0.5s; --zoom: 1; --rot: 0deg;">

    <div class="alert-overlay" id="step1">
        <div class="alert-box">
            <img src="https://cdn-icons-png.flaticon.com/512/564/564619.png" width="60">
            <h2>CẢNH BÁO </h2>
            <p>Tool chỉ mang tính chất tham khảo. Cân nhắc kỹ trước khi sử dụng để bảo toàn vốn.</p>
            <button class="btn-main" id="btnNext">TÔI ĐÃ HIỂU</button>
        </div>
    </div>

    <div class="alert-overlay" id="step2" style="display:none;">
        <div class="alert-box success-box">
            <h1 style="font-size:50px">✨</h1>
            <h2 style="color:#fff">CHIẾN THÔI!</h2>
            <p style="color:#fff">Thắng thì nhớ cho admin xin cái link FB nhé :></p>
        </div>
    </div>

    <iframe class="game-iframe" src="https://play.bit789a.org/?code=57960"></iframe>

    <div class="menu-toggle" id="toggleGameBtn">
        <span></span><span></span><span></span>
    </div>
    <div class="game-menu" id="gameList">
        <button onclick="setGame('taixiu')">TÀI XỈU </button>
        <button onclick="setGame('taixiu_md5')">TÀI XỈU MD5</button>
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
        <div style="text-align:center">
            <div id="phienDisplay" style="color:#fff; font-size:10px; font-weight:bold; margin-bottom: 5px;">#--</div>
            <img src="assets/bit789.jpg" class="game-logo" onerror="this.src='https://i.postimg.cc/1zLnNsCZ/IMG-3575.gif'">
        </div>
        <div id="boxDo" class="circle"></div> 
    </div>

    <script>
        const MY_TOKEN = 'bit789';
        let currentGame = 'taixiu';
        let lastApiCallTime = 0;
        const API_CALL_INTERVAL = 10000;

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
                document.getElementById('gameList').style.display = 'none';
            };

            // MENU GAME (3 Gạch)
            const btnGame = document.getElementById('toggleGameBtn');
            const menuGame = document.getElementById('gameList');
            btnGame.onclick = function(e) {
                e.stopPropagation();
                menuGame.style.display = (menuGame.style.display === 'flex') ? 'none' : 'flex';
                menuSet.style.display = 'none';
            };

            // Bấm ra ngoài thì đóng hết
            document.addEventListener('touchstart', function(e) {
                if (!menuSet.contains(e.target) && e.target !== btnSet && 
                    !menuGame.contains(e.target) && e.target !== btnGame) {
                    menuSet.style.display = 'none';
                    menuGame.style.display = 'none';
                }
            });
            
            // Khôi phục vị trí panel nếu có
            initPanelPosition();
            
            // Bắt đầu cập nhật dự đoán
            startPredictionUpdates();
        });

        function rotateMenu() {
            const body = document.body;
            let currentRot = getComputedStyle(body).getPropertyValue('--rot').replace('deg', '') || 0;
            body.style.setProperty('--rot', (parseInt(currentRot) + 90) % 360 + 'deg');
        }

        // --- KHỞI TẠO VỊ TRÍ PANEL ---
        function initPanelPosition() {
            const panel = document.getElementById('dragPanel');
            const savedPos = localStorage.getItem('panelPosition');
            
            if (savedPos) {
                const pos = JSON.parse(savedPos);
                panel.style.left = pos.x + 'px';
                panel.style.top = pos.y + 'px';
                panel.style.transform = `scale(${getComputedStyle(document.body).getPropertyValue('--zoom')}) rotate(${getComputedStyle(document.body).getPropertyValue('--rot')})`;
                panel.style.bottom = 'auto';
            }
        }

        function setGame(gameName) {
            currentGame = gameName;
            document.getElementById('gameList').style.display = 'none';
            // Reset trạng thái đèn
            document.getElementById('boxXanh').className = 'circle';
            document.getElementById('boxDo').className = 'circle';
            document.getElementById('phienDisplay').textContent = '#Đang tải...';
            console.log('Đã chuyển sang game:', currentGame); // Log để debug
            updatePrediction(true);
        }

        function startPredictionUpdates() {
            updatePrediction(true);
            setInterval(() => { updatePrediction(false); }, API_CALL_INTERVAL);
        }

        async function updatePrediction(forced = false) {
            const now = Date.now();
            if (!forced && (now - lastApiCallTime < API_CALL_INTERVAL)) return;

            try {
                const apiUrl = `apibit.php?game=${currentGame}&_=${now}`;
                console.log('Đang gọi API với URL:', apiUrl); // Log URL để debug
                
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

                console.log('API Response:', data); // Log dữ liệu trả về

                if (data.error) throw new Error(data.error);

                lastApiCallTime = now;
                
                // Cập nhật UI
                document.getElementById('phienDisplay').textContent = `#${data.phien_hien_tai || '--'}`;
                
                const bX = document.getElementById('boxXanh'), bD = document.getElementById('boxDo');
                bX.className = 'circle'; 
                bD.className = 'circle';
                
                const predict = String(data.du_doan).toLowerCase();
                console.log('Dự đoán nhận được:', predict); // Log dự đoán
                
                if (predict.includes('tài')) {
                    bX.classList.add('active-green');
                } else if (predict.includes('xỉu')) {
                    bD.classList.add('active-red');
                }

            } catch (error) {
                console.error('Lỗi:', error);
                document.getElementById('phienDisplay').textContent = '#Lỗi';
            }
        }

        // --- KÉO THẢ (GIỮ XOAY) ---
        const panel = document.getElementById('dragPanel');
        let isDragging = false, startX, startY, initialX, initialY;

        panel.addEventListener('touchstart', (e) => {
            if (e.target.closest('#setupMenu') || e.target.closest('#openSetup')) return;
            isDragging = true;
            let t = e.touches[0];
            startX = t.clientX; startY = t.clientY;
            const rect = panel.getBoundingClientRect();
            initialX = rect.left;
            initialY = rect.top;
        }, {passive: false});

        document.addEventListener('touchmove', (e) => {
            if (!isDragging) return;
            e.preventDefault(); 
            let t = e.touches[0];
            let dx = t.clientX - startX;
            let dy = t.clientY - startY;
            
            // Tính vị trí mới
            let newX = initialX + dx;
            let newY = initialY + dy;
            
            // Giới hạn trong màn hình
            const maxX = window.innerWidth - panel.offsetWidth;
            const maxY = window.innerHeight - panel.offsetHeight;
            
            newX = Math.max(0, Math.min(newX, maxX));
            newY = Math.max(0, Math.min(newY, maxY));
            
            panel.style.left = newX + 'px';
            panel.style.top = newY + 'px';
            panel.style.bottom = 'auto'; 
            panel.style.right = 'auto'; 
            panel.style.transform = `scale(var(--zoom)) rotate(var(--rot))`;
        }, {passive: false});

        document.addEventListener('touchend', () => {
            if (isDragging) {
                isDragging = false;
                
                // Lưu vị trí vào localStorage
                const rect = panel.getBoundingClientRect();
                localStorage.setItem('panelPosition', JSON.stringify({
                    x: rect.left,
                    y: rect.top
                }));
            }
        });

        // Xử lý cho desktop (mouse)
        panel.addEventListener('mousedown', (e) => {
            if (e.target.closest('#setupMenu') || e.target.closest('#openSetup')) return;
            isDragging = true;
            startX = e.clientX;
            startY = e.clientY;
            const rect = panel.getBoundingClientRect();
            initialX = rect.left;
            initialY = rect.top;
            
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
            panel.style.transform = `scale(var(--zoom)) rotate(var(--rot))`;
        }

        function onMouseUp() {
            if (isDragging) {
                isDragging = false;
                
                const rect = panel.getBoundingClientRect();
                localStorage.setItem('panelPosition', JSON.stringify({
                    x: rect.left,
                    y: rect.top
                }));
                
                document.removeEventListener('mousemove', onMouseMove);
                document.removeEventListener('mouseup', onMouseUp);
            }
        }

        // Reset về vị trí giữa khi double click
        panel.addEventListener('dblclick', function() {
            panel.style.left = '50%';
            panel.style.bottom = '80px';
            panel.style.top = 'auto';
            panel.style.transform = 'translateX(-50%) scale(var(--zoom)) rotate(var(--rot))';
            localStorage.removeItem('panelPosition');
        });

        // Xử lý khi tab được active lại
        document.addEventListener('visibilitychange', () => { 
            if (!document.hidden) updatePrediction(false); 
        });
    </script>
</body>
</html>