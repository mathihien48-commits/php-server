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
    <title>LUCK8</title>
    <style>
        :root { --primary: #00d2ff; --glass: rgba(0, 0, 0, 0.5); --border: rgba(255, 255, 255, 0.2); --green-leaf: #22c55e; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #000; overflow: hidden; }
        .alert-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.85); z-index: 9999; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(8px); }
        .alert-box { 
            background: #1a1a2e; border: 1px solid var(--border); border-radius: 25px; 
            padding: 30px; width: 90%; max-width: 380px; text-align: center;
            transform: scale(0); animation: zoomIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }
        .success-box { background: var(--green-leaf); border: none; padding: 40px 20px; }
        .success-box h2 { color: #fff; font-size: 24px; margin-bottom: 15px; font-weight: 800; }
        .success-box p { color: #fff; font-size: 18px; font-weight: 600; line-height: 1.4; }
        .success-box .icon-star { font-size: 50px; color: #fff; margin-bottom: 10px; display: block; }
        @keyframes zoomIn { from { transform: scale(0); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        .alert-box img { width: 65px; margin-bottom: 15px; }
        .alert-box h2 { color: #FFC107; font-size: 19px; margin-bottom: 12px; }
        .alert-box p { color: #ccc; font-size: 13px; line-height: 1.6; margin-bottom: 25px; }
        .alert-box button { background: linear-gradient(135deg, #6f42c1, #a158ff); color: #fff; border: none; padding: 12px 35px; border-radius: 12px; font-weight: bold; cursor: pointer; }
        .link-input-box input {
            width: 100%; padding: 12px; margin: 15px 0; border-radius: 8px; border: 1px solid var(--border);
            background: rgba(255,255,255,0.1); color: #fff; font-size: 14px;
        }
        .link-input-box button { background: linear-gradient(135deg, #00d2ff, #00a8ff); }
        .menu-toggle {
            position: fixed; top: 10px; right: 10px; width: 35px; height: 35px;
            background: var(--glass); border: 1px solid var(--border); border-radius: 5px;
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px;
            z-index: 1001; backdrop-filter: blur(10px); cursor: pointer; display: none;
        }
        .menu-toggle span { width: 18px; height: 1.5px; background: #fff; }
        .popup-settings {
            position: fixed; top: 50px; right: 10px;
            background: rgba(0, 0, 0, 0.95); border: 1px solid var(--border);
            border-radius: 10px; display: none; flex-direction: column; z-index: 1001;
        }
        .popup-settings button { padding: 12px 20px; background: transparent; border: none; color: #eee; font-size: 11px; border-bottom: 1px solid var(--border); cursor: pointer; }
        .mini-panel {
            position: fixed; bottom: 80px; left: 50%; 
            background: rgba(255, 255, 255, 0.05); border: 1px solid var(--border); border-radius: 40px;
            padding: 12px 22px; display: flex; align-items: center; gap: 15px;
            z-index: 1000; backdrop-filter: blur(15px); box-shadow: 0 8px 32px rgba(0,0,0,0.5); 
            transform: translateX(-50%) scale(var(--zoom, 1)) rotate(var(--rot, 0deg));
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            will-change: transform; display: none;
        }
        .phien-label { font-size: 10px; color: #fff; font-weight: bold; margin-bottom: 2px; }
        .setting-btn {
            position: absolute; top: -10px; right: -10px; width: 24px; height: 24px;
            background: #222; border: 1px solid #fff; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 12px;
            transform: rotate(calc(var(--rot, 0deg) * -1));
        }
        .config-box {
            position: absolute; bottom: 125%; right: 0; background: rgba(0,0,0,0.95);
            padding: 15px; border-radius: 12px; border: 1px solid var(--primary);
            display: none; flex-direction: column; gap: 10px; min-width: 170px; z-index: 1006;
            transform: rotate(calc(var(--rot, 0deg) * -1));
        }
        .config-box label { font-size: 10px; color: #fff; font-weight: bold; }
        .circle { width: 35px; height: 35px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.6); }
        .sunwin-logo { width: 45px; height: auto; pointer-events: none; }
        .active-green { background: #00ff88 !important; box-shadow: 0 0 15px #00ff88; animation: pulse var(--speed) infinite; border-color: #fff; }
        .active-red { background: #ff3e3e !important; box-shadow: 0 0 15px #ff3e3e; animation: pulse var(--speed) infinite; border-color: #fff; }
        @keyframes pulse { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.5; transform: scale(1.1); } }
        .game-iframe { position: fixed; top: 0; left: 0; width: 100%; height: 100%; border: none; z-index: 1; display: none; }
    </style>
</head>
<body style="--speed: 0.5s; --zoom: 1; --rot: 0deg;">
    <div class="alert-overlay" id="alertStep1">
        <div class="alert-box">
            <img src="https://cdn-icons-png.flaticon.com/512/564/564619.png" alt="warning">
            <h2>Cảnh Báo Rủi Ro</h2>
            <p>tool chỉ hỗ trợ bạn phần quyền quyết định cuối cùng thuộc về bạn . Bạn nên cân nhắc trước khi sử dụng để tránh tổn thất không đáng có.</p>
            <button onclick="nextAlert()">Tiếp Tục</button>
        </div>
    </div>
    <div class="alert-overlay" id="alertStep2" style="display:none;">
        <div class="alert-box success-box">
            <span class="icon-star">✨</span>
            <h2>Chúc bạn may mắn thắng lớn nhé!</h2>
            <p>thắng thì cho ad xin cái fb hihi :></p>
        </div>
    </div>
    <div class="alert-overlay" id="linkInputOverlay" style="display:none;">
        <div class="alert-box link-input-box">
            <img src="https://cdn-icons-png.flaticon.com/512/564/564619.png" alt="game">
            <h2>NHẬP LINK GAME</h2>
            <p>Vui lòng dán link game của bạn vào ô dưới đây:</p>
            <input type="text" id="gameLink" placeholder="vui lòng dán link game vào đây " >
            <button onclick="openGame()">Mở Game</button>
        </div>
    </div>
    <iframe class="game-iframe" id="gameFrame"></iframe>
    <div class="menu-toggle" id="toggleMenuBtn"><span></span><span></span><span></span></div>
    <div class="popup-settings" id="settings">
        <button onclick="setGame('taixiu')">TÀI XỈU</button>
        <button onclick="setGame('taixiu_md5')">TÀI XỈU MD5</button>
    </div>
    <div class="mini-panel" id="dragPanel">
        <div class="setting-btn" id="toggleConfigBtn">⚙️</div>
        <div class="config-box" id="configBox">
            <label>TỐC ĐỘ NHÁY</label>
            <input type="range" min="0.1" max="1.0" step="0.1" value="0.5" oninput="document.body.style.setProperty('--speed', this.value + 's')">
            <label>PHÓNG TO/THU NHỎ</label>
            <input type="range" min="0.5" max="1.5" step="0.1" value="1" oninput="document.body.style.setProperty('--zoom', this.value)">
            <button onclick="rotateMenu()" style="background:var(--primary);border:none;padding:10px;border-radius:8px;color:#000;font-weight:bold;cursor:pointer;font-size:10px;">XOAY MENU</button>
        </div>
        <div id="boxXanh" class="circle"></div> 
        <div style="display:flex;flex-direction:column;align-items:center;">
            <div id="phienDisplay" class="phien-label">#--</div>
            <img src="assets/luck8.jpg" class="sunwin-logo">
            <div id="viDisplay" style="display:none;font-size:9px;color:#FFC107;font-weight:bold;margin-top:2px;">VỊ: --</div>
        </div>
        <div id="boxDo" class="circle"></div> 
    </div>
    <script>
        const TOKEN = 'crack di';
        let currentGame = 'taixiu', curRot = 0, isDragging = false;
        
        function nextAlert() {
            document.getElementById('alertStep1').style.display = 'none';
            document.getElementById('alertStep2').style.display = 'flex';
            setTimeout(() => { 
                document.getElementById('alertStep2').remove(); 
                document.getElementById('linkInputOverlay').style.display = 'flex';
            }, 3000);
        }
        
        function openGame() {
            const link = document.getElementById('gameLink').value;
            if (!link) {
                alert('Vui lòng nhập link game!');
                return;
            }
            
            // Ẩn form nhập link
            document.getElementById('linkInputOverlay').style.display = 'none';
            
            // Hiện iframe và set src
            const iframe = document.getElementById('gameFrame');
            iframe.src = link;
            iframe.style.display = 'block';
            
            // Hiện menu toggle và mini-panel
            document.getElementById('toggleMenuBtn').style.display = 'flex';
            document.getElementById('dragPanel').style.display = 'flex';
            
            // Bắt đầu fetch data
            fetchData();
            if (window.dataInterval) clearInterval(window.dataInterval);
            window.dataInterval = setInterval(fetchData, 4000);
        }
        
        function toggleSettings(e) { 
            e.stopPropagation(); 
            const s = document.getElementById('settings'); 
            s.style.display = s.style.display === 'flex' ? 'none' : 'flex'; 
        }
        
        function toggleConfig(e) { 
            e.stopPropagation(); 
            const b = document.getElementById('configBox'); 
            b.style.display = b.style.display === 'flex' ? 'none' : 'flex'; 
        }
        
        function rotateMenu() { 
            curRot = curRot === 0 ? 90 : 0; 
            document.body.style.setProperty('--rot', curRot + 'deg'); 
        }
        
        document.getElementById('toggleMenuBtn').onclick = toggleSettings;
        document.getElementById('toggleConfigBtn').onclick = toggleConfig;
        
        window.onclick = function(e) {
            if (!document.getElementById('settings').contains(e.target) && e.target !== document.getElementById('toggleMenuBtn')) 
                document.getElementById('settings').style.display = 'none';
            
            if (!document.getElementById('configBox').contains(e.target) && !document.getElementById('toggleConfigBtn').contains(e.target)) 
                document.getElementById('configBox').style.display = 'none';
        };
        
        async function fetchData() {
            try {
                const res = await fetch(`apiluck.php?game=${currentGame}&_=${Date.now()}`, { 
                    method: 'POST', 
                    headers: { 'Content-Type': 'application/json' }, 
                    body: JSON.stringify({ token: TOKEN }) 
                });
                const data = await res.json();
                
                document.getElementById('phienDisplay').textContent = data.phien_hien_tai ? `#${data.phien_hien_tai}` : '#--';
                
                const bX = document.getElementById('boxXanh'), bD = document.getElementById('boxDo');
                bX.className = 'circle'; 
                bD.className = 'circle';
                
                if (data.du_doan && data.du_doan.includes("Tài")) {
                    bX.classList.add('active-green');
                } else if (data.du_doan && data.du_doan.includes("Xỉu")) {
                    bD.classList.add('active-red');
                }
                
                // Ẩn viDisplay vì không còn sicbo
                document.getElementById('viDisplay').style.display = 'none';
                
            } catch (e) {
                console.error('Lỗi fetch data:', e);
            }
        }
        
        function setGame(game) { 
            currentGame = game; 
            fetchData(); 
        }
        
        const p = document.getElementById('dragPanel');
        let offX, offY;
        
        p.onmousedown = (e) => {
            if(e.target.closest('.config-box') || e.target.id === 'toggleConfigBtn') return;
            isDragging = true; 
            offX = e.clientX - p.offsetLeft; 
            offY = e.clientY - p.offsetTop;
            
            const onMove = (ev) => { 
                if(isDragging) { 
                    p.style.left = (ev.clientX - offX) + 'px'; 
                    p.style.top = (ev.clientY - offY) + 'px'; 
                    p.style.bottom = 'auto'; 
                    p.style.right = 'auto'; 
                    p.style.transform = 'none';
                } 
            };
            
            const onUp = () => { 
                isDragging = false; 
                document.removeEventListener('mousemove', onMove); 
                document.removeEventListener('mouseup', onUp); 
            };
            
            document.addEventListener('mousemove', onMove); 
            document.addEventListener('mouseup', onUp);
        };
        
        p.ontouchstart = (e) => {
            if(e.target.closest('.config-box') || e.target.id === 'toggleConfigBtn') return;
            isDragging = true; 
            let t = e.touches[0]; 
            offX = t.clientX - p.offsetLeft; 
            offY = t.clientY - p.offsetTop;
            
            const onTMove = (ev) => { 
                if(isDragging) { 
                    let mt = ev.touches[0]; 
                    p.style.left = (mt.clientX - offX) + 'px'; 
                    p.style.top = (mt.clientY - offY) + 'px'; 
                    p.style.bottom = 'auto'; 
                    p.style.transform = 'none';
                } 
            };
            
            const onTEnd = () => { 
                isDragging = false; 
                document.removeEventListener('touchmove', onTMove); 
                document.removeEventListener('touchend', onTEnd); 
            };
            
            document.addEventListener('touchmove', onTMove); 
            document.addEventListener('touchend', onTEnd);
        };
    </script>
</body>
</html>