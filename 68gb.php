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
    <title>VIP NHÁY PRO - 68GB</title>
    <style>
        :root { --primary: #00d2ff; --border: rgba(255, 255, 255, 0.2); --green: #00ff88; --red: #ff3e3e; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; user-select: none; -webkit-tap-highlight-color: transparent; }
        body { background: #000; overflow: hidden; margin: 0; touch-action: none; }

        /* --- FIX NÚT BẤM (Z-INDEX 20000) --- */
        .alert-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.9); z-index: 20000; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(10px); }
        .alert-box { background: #1a1a2e; border: 1px solid var(--border); border-radius: 25px; padding: 30px; width: 90%; max-width: 380px; text-align: center; }
        .success-box { background: #22c55e; border: none; }
        .alert-box h2 { color: #FFC107; margin-bottom: 12px; font-size: 20px; }
        .alert-box p { color: #ccc; font-size: 14px; margin-bottom: 25px; }
        
        .btn-main { 
            background: linear-gradient(135deg, #6f42c1, #a158ff); color: #fff; border: none; 
            padding: 15px 45px; border-radius: 15px; font-weight: bold; cursor: pointer; font-size: 16px;
        }

        /* --- PANEL CHÍNH --- */
        .mini-panel {
            position: fixed; bottom: 80px; left: 50%; transform: translateX(-50%) scale(var(--zoom, 1)) rotate(var(--rot, 0deg));
            background: rgba(255, 255, 255, 0.1); border: 1px solid var(--border); border-radius: 50px;
            padding: 10px 20px; display: flex; align-items: center; gap: 15px;
            z-index: 1000; backdrop-filter: blur(15px); box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            transition: transform 0.1s; /* Giảm delay để kéo mượt hơn */
        }

        /* Nút Cài Đặt */
        .btn-setup {
            position: absolute; top: -12px; right: -12px; width: 32px; height: 32px;
            background: #222; border: 1px solid #fff; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 16px; z-index: 1002;
        }

        /* Hộp Cài Đặt */
        .setup-menu {
            position: absolute; bottom: 130%; right: 0; background: rgba(0,0,0,0.95);
            padding: 20px; border-radius: 15px; border: 1px solid var(--primary);
            display: none; flex-direction: column; gap: 15px; min-width: 200px; box-shadow: 0 0 20px var(--primary);
            z-index: 1005; /* Cao hơn panel */
        }
        .setup-menu label { color: #fff; font-size: 12px; font-weight: bold; display: block; margin-bottom: 8px; }
        
        /* Input Range to hơn cho dễ bấm trên điện thoại */
        .setup-menu input[type=range] { 
            width: 100%; height: 6px; border-radius: 5px; accent-color: var(--primary); cursor: pointer;
            touch-action: pan-x; /* Cho phép trượt ngang */
        }

        /* Vòng nháy */
        .circle { width: 38px; height: 38px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.5); }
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
            <h2>CẢNH BÁO RỦI RO</h2>
            <p>ae lưu ý tool ko chắc thắng 100% có tỷ lệ rủi ro. Cân nhắc trước khi vào tiền để tránh cháy tài khoản.</p>
            <button class="btn-main" id="btnNext">TÔI ĐÃ HIỂU</button>
        </div>
    </div>

    <div class="alert-overlay" id="step2" style="display:none;">
        <div class="alert-box success-box">
            <h1 style="font-size:50px">✨</h1>
            <h2 style="color:#fff">VÀO VIỆC THÔI!</h2>
            <p style="color:#fff">Thắng thì nhớ cho ad xin cái FB hihi :></p>
        </div>
    </div>

    <iframe class="game-iframe" src="https://68gbvn88.bar/"></iframe>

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
            <div id="phienDisplay" style="color:#fff; font-size:10px; font-weight:bold">#--</div>
            <img src="assets/68gb.jpeg" class="game-logo" onerror="this.src='https://i.postimg.cc/1zLnNsCZ/IMG-3575.gif'">
            <div id="confDisplay" style="color:#FFC107; font-size:9px; font-weight:bold">--%</div>
        </div>
        <div id="boxDo" class="circle"></div> 
    </div>

    <script>
        // --- XỬ LÝ NÚT CẢNH BÁO ---
        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('btnNext');
            const s1 = document.getElementById('step1');
            const s2 = document.getElementById('step2');
            btn.onclick = function() {
                s1.style.setProperty('display', 'none', 'important');
                s2.style.display = 'flex';
                setTimeout(() => { s2.remove(); }, 2500);
            };

            // --- XỬ LÝ MENU CÀI ĐẶT ---
            const btnSet = document.getElementById('openSetup');
            const menuSet = document.getElementById('setupMenu');
            
            btnSet.onclick = function(e) {
                e.stopPropagation(); // Chặn sự kiện lan ra ngoài
                menuSet.style.display = (menuSet.style.display === 'flex') ? 'none' : 'flex';
            };

            // Bấm ra ngoài thì đóng menu
            document.addEventListener('touchstart', function(e) {
                if (!menuSet.contains(e.target) && e.target !== btnSet && menuSet.style.display === 'flex') {
                    menuSet.style.display = 'none';
                }
            });
        });

        function rotateMenu() {
            const body = document.body;
            let currentRot = getComputedStyle(body).getPropertyValue('--rot').replace('deg', '') || 0;
            body.style.setProperty('--rot', (parseInt(currentRot) + 90) % 360 + 'deg');
        }

        // --- FETCH DỮ LIỆU ---
        const TOKEN = '68gb';
        let currentGame = 'taixiu_md5';

        async function fetchData() {
            try {
                const res = await fetch(`api68.php?game=${currentGame}&_=${Date.now()}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token: TOKEN })
                });
                const data = await res.json();
                document.getElementById('phienDisplay').textContent = `#${data.phien_hien_tai || '--'}`;
                document.getElementById('confDisplay').textContent = `${data.do_tin_cay || '--%'}`;
                const bX = document.getElementById('boxXanh'), bD = document.getElementById('boxDo');
                bX.className = 'circle'; bD.className = 'circle';
                const predict = String(data.du_doan).toLowerCase();
                if (predict.includes('tài')) bX.classList.add('active-green');
                else if (predict.includes('xỉu')) bD.classList.add('active-red');
            } catch (e) {}
        }
        setInterval(fetchData, 8000); fetchData();

        // --- KÉO THẢ MƯỢT MÀ (ĐÃ FIX LỖI KẸT CÀI ĐẶT) ---
        const p = document.getElementById('dragPanel');
        let isDragging = false, startX, startY, initialX, initialY;

        // Hàm bắt đầu kéo
        p.addEventListener('touchstart', (e) => {
            // QUAN TRỌNG: Nếu chạm vào menu cài đặt hoặc nút cài đặt -> KHÔNG KÉO
            if (e.target.closest('#setupMenu') || e.target.closest('#openSetup')) {
                return; 
            }
            
            isDragging = true;
            let t = e.touches[0];
            startX = t.clientX; startY = t.clientY;
            initialX = p.offsetLeft; initialY = p.offsetTop;
        }, {passive: false});

        // Hàm di chuyển
        document.addEventListener('touchmove', (e) => {
            if (!isDragging) return;
            e.preventDefault(); // Chặn cuộn trang khi đang kéo menu
            let t = e.touches[0];
            let dx = t.clientX - startX;
            let dy = t.clientY - startY;
            
            p.style.left = (initialX + dx) + 'px';
            p.style.top = (initialY + dy) + 'px';
            p.style.bottom = 'auto'; p.style.right = 'auto'; 
            p.style.transform = 'none'; // Tắt transform để tính toán tọa độ chuẩn xác
        }, {passive: false});

        document.addEventListener('touchend', () => isDragging = false);
    </script>
</body>
</html>
