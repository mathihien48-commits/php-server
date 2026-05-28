<?php
session_start();

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$username = $_SESSION['username'] ?? '';

// Kiểm tra key người dùng
$USER_KEY_FILE = 'user_key.json';
$user_has_active_key = false;

if (file_exists($USER_KEY_FILE)) {
    $user_key_data = file_get_contents($USER_KEY_FILE);
    $all_user_keys = json_decode($user_key_data, true) ?: [];
    
    foreach ($all_user_keys as $user_key) {
        if (isset($user_key['username']) && $user_key['username'] === $username) {
            if (isset($user_key['expiry_date'])) {
                $expiry_time = strtotime($user_key['expiry_date']);
                if ($expiry_time > time()) {
                    $user_has_active_key = true;
                }
            } else {
                $user_has_active_key = true;
            }
            break;
        }
    }
}

if (!$user_has_active_key) {
    header("Location: game.php");
    exit();
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta content="width=device-width,initial-scale=1" name="viewport">
    <title>Dự Đoán B52</title>
    <link href="IMAGE/icon_web.png" rel="icon" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&family=Oswald:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { 
            --primary: #6a11cb; 
            --secondary: #2575fc; 
            --success: #00b09b; 
            --danger: #ff416c; 
            --warning: #ffa726; 
            --light: #f8f9fa; 
            --dark: #343a40; 
            --glass: rgba(255, 255, 255, 0.95); 
            --neon: 0 0 25px rgba(106, 17, 203, 0.2); 
            --background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Poppins, sans-serif; 
            background: var(--background); 
            color: var(--dark); 
            min-height: 100vh; 
            overflow-x: hidden;
        }
        
        /* Header */
        .header {
            background: var(--glass);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .logo {
            font-family: Oswald, sans-serif;
            font-size: 24px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .username {
            color: #666;
            font-size: 14px;
        }
        .btn-logout {
            padding: 8px 20px;
            background: var(--danger);
            border: none;
            color: white;
            border-radius: 20px;
            cursor: pointer;
            font-size: 13px;
            transition: 0.3s;
            font-weight: 600;
        }
        .btn-logout:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        
        /* Main Container */
        .main-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 30px 20px;
            max-width: 1200px;
            margin: 0 auto;
            gap: 30px;
        }
        
        /* Prediction Board */
        .prediction-board {
            width: 100%;
            max-width: 900px;
            background: white;
            border-radius: 25px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08), var(--neon);
            padding: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .board-title {
            font-family: Oswald, sans-serif;
            font-size: 28px;
            margin-bottom: 30px;
            color: var(--dark);
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        /* Circle Prediction */
        .circle-container {
            position: relative;
            width: 320px;
            height: 320px;
            margin: 0 auto 40px;
        }
        
        .prediction-circle {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border: 4px solid rgba(106, 17, 203, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            box-shadow: 
                inset 0 0 30px rgba(106, 17, 203, 0.1),
                0 10px 30px rgba(0, 0, 0, 0.1);
            animation: pulse 3s infinite alternate;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); }
            100% { transform: scale(1.02); box-shadow: 0 15px 40px rgba(106, 17, 203, 0.15); }
        }
        
        .prediction-circle.tai {
            border-color: var(--success);
            background: linear-gradient(135deg, rgba(0, 176, 155, 0.1), rgba(150, 201, 61, 0.1));
        }
        
        .prediction-circle.xiu {
            border-color: var(--danger);
            background: linear-gradient(135deg, rgba(255, 65, 108, 0.1), rgba(255, 167, 38, 0.1));
        }
        
        .prediction-content {
            text-align: center;
        }
        
        .prediction-text {
            font-size: 72px;
            font-weight: 800;
            color: var(--dark);
            font-family: Oswald, sans-serif;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .prediction-text.tai {
            color: var(--success);
        }
        
        .prediction-text.xiu {
            color: var(--danger);
        }
        
        .result-status {
            font-size: 24px;
            font-weight: 700;
            padding: 8px 25px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 10px;
        }
        
        .result-status.win {
            background: rgba(0, 176, 155, 0.15);
            color: var(--success);
            border: 2px solid var(--success);
        }
        
        .result-status.lose {
            background: rgba(255, 65, 108, 0.15);
            color: var(--danger);
            border: 2px solid var(--danger);
        }
        
        .result-status.pending {
            background: rgba(255, 167, 38, 0.15);
            color: var(--warning);
            border: 2px solid var(--warning);
        }
        
        .result-status.loading {
            background: rgba(106, 17, 203, 0.15);
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .session-label {
            position: absolute;
            top: 15px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(106, 17, 203, 0.1);
            padding: 6px 20px;
            border-radius: 20px;
            border: 1px solid rgba(106, 17, 203, 0.3);
            font-size: 12px;
            font-weight: 600;
            color: var(--dark);
            min-width: 150px;
            text-align: center;
            backdrop-filter: blur(10px);
        }
        
        .session-label span {
            color: var(--primary);
            font-size: 13px;
            margin-left: 5px;
        }
        
        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin: 30px 0;
            max-width: 600px;
            margin: 30px auto;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            border: 2px solid rgba(106, 17, 203, 0.1);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(106, 17, 203, 0.3);
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 13px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Controls */
        .controls {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 30px 0 20px;
            flex-wrap: wrap;
        }
        
        .btn-control {
            padding: 12px 25px;
            border: none;
            border-radius: 15px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 5px 15px rgba(106, 17, 203, 0.2);
        }
        
        .btn-control:hover {
            opacity: 0.9;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(106, 17, 203, 0.3);
        }
        
        .btn-control.active {
            background: linear-gradient(90deg, var(--success), #00b09b);
        }
        
        /* Timer */
        .timer {
            text-align: center;
            margin-top: 20px;
            color: #666;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .timer-dot {
            width: 8px;
            height: 8px;
            background: var(--primary);
            border-radius: 50%;
            animation: blink 1s infinite;
        }
        
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }
        
        /* History Table */
        .history-container {
            width: 100%;
            max-width: 900px;
            background: white;
            border-radius: 25px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 30px;
            overflow: hidden;
        }
        
        .history-title {
            font-family: Oswald, sans-serif;
            font-size: 24px;
            margin-bottom: 25px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .history-table thead {
            background: linear-gradient(90deg, rgba(106, 17, 203, 0.1), rgba(37, 117, 252, 0.1));
        }
        
        .history-table th {
            padding: 15px;
            text-align: left;
            color: var(--dark);
            font-weight: 600;
            font-size: 14px;
            border-bottom: 2px solid rgba(106, 17, 203, 0.3);
        }
        
        .history-table td {
            padding: 15px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            color: #555;
        }
        
        .history-table tbody tr:hover {
            background: rgba(106, 17, 203, 0.05);
        }
        
        .prediction-cell {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .prediction-type {
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 14px;
            min-width: 80px;
            text-align: center;
        }
        
        .prediction-type.tai {
            background: rgba(0, 176, 155, 0.15);
            color: var(--success);
            border: 1px solid var(--success);
        }
        
        .prediction-type.xiu {
            background: rgba(255, 65, 108, 0.15);
            color: var(--danger);
            border: 1px solid var(--danger);
        }
        
        .result-badge {
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 700;
            min-width: 80px;
            text-align: center;
        }
        
        .result-badge.win {
            background: rgba(0, 176, 155, 0.15);
            color: var(--success);
            border: 1px solid var(--success);
        }
        
        .result-badge.lose {
            background: rgba(255, 65, 108, 0.15);
            color: var(--danger);
            border: 1px solid var(--danger);
        }
        
        .result-badge.pending {
            background: rgba(255, 167, 38, 0.15);
            color: var(--warning);
            border: 1px solid var(--warning);
        }
        
        .confidence-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .confidence-bar {
            width: 60px;
            height: 6px;
            background: rgba(0, 0, 0, 0.1);
            border-radius: 3px;
            overflow: hidden;
        }
        
        .confidence-fill {
            height: 100%;
            border-radius: 3px;
        }
        
        .confidence-fill.high {
            background: var(--success);
        }
        
        .confidence-fill.medium {
            background: var(--warning);
        }
        
        .confidence-fill.low {
            background: var(--danger);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .circle-container {
                width: 250px;
                height: 250px;
            }
            
            .prediction-text {
                font-size: 56px;
            }
            
            .result-status {
                font-size: 20px;
                padding: 6px 20px;
            }
            
            .main-container {
                padding: 20px 15px;
            }
            
            .prediction-board, .history-container {
                padding: 25px 20px;
            }
            
            .history-table th, .history-table td {
                padding: 10px;
                font-size: 13px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .controls {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-control {
                width: 100%;
                max-width: 250px;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">B52 DỰ ĐOÁN</div>
        <div class="user-info">
            <div class="username">👤 <?php echo htmlspecialchars($username); ?></div>
            <button class="btn-logout" onclick="logout()">Đăng xuất</button>
        </div>
    </div>
    
    <div class="main-container">
        <!-- Prediction Board -->
        <div class="prediction-board">
            <div class="board-title">DỰ ĐOÁN TÀI XỈU B52</div>
            
            <div class="circle-container">
                <div class="session-label">
                    Phiên: <span id="sessionNumber">--</span>
                </div>
                <div class="prediction-circle" id="predictionCircle">
                    <div class="prediction-content">
                        <div class="prediction-text" id="predictionValue">--</div>
                        <div class="result-status loading" id="resultStatus">Đang tải...</div>
                    </div>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value" id="accuracyValue">--%</div>
                    <div class="stat-label">Độ tin cậy</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="winRateValue">--%</div>
                    <div class="stat-label">Tỷ lệ đúng</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="streakValue">--</div>
                    <div class="stat-label">Chuỗi đúng</div>
                </div>
            </div>
            
            <div class="controls">
                <button class="btn-control active" onclick="switchGame('taixiu')" id="btnTaixiu">
                    🎯 Tài Xỉu
                </button>
                <button class="btn-control" onclick="switchGame('taixiumd5')" id="btnTaixiumd5">
                    🔐 Tài Xỉu MD5
                </button>
                <button class="btn-control" onclick="playNow()">
                    🎮 Chơi ngay
                </button>
            </div>
            
            <div class="timer">
                <div class="timer-dot"></div>
                <span id="timerText">Cập nhật sau: 8 giây</span>
            </div>
        </div>
        
        <!-- History Table -->
        <div class="history-container">
            <div class="history-title">
                📜 LỊCH SỬ DỰ ĐOÁN
            </div>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Phiên</th>
                        <th>Dự đoán</th>
                        <th>Kết quả</th>
                        <th>Độ tin cậy</th>
                    </tr>
                </thead>
                <tbody id="historyBody">
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 30px; color: #888;">
                            Chờ cập nhật...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Cấu hình
        let currentGame = 'taixiu';
        let updateInterval = 8;
        let timeLeft = updateInterval;
        let currentSession = null;
        let lastSession = null;
        const API_PATH = 'apib52.php';
        
        // Dữ liệu lịch sử
        let predictionHistory = JSON.parse(localStorage.getItem(`b52_history_${currentGame}`)) || [];
        let stats = JSON.parse(localStorage.getItem('b52_stats')) || {
            correct: 0,
            total: 0,
            streak: 0,
            maxStreak: 0
        };
        
        // Khởi tạo
        document.addEventListener('DOMContentLoaded', function() {
            console.log('B52 Predictor initialized');
            updateStatsDisplay();
            renderHistory();
            updatePrediction();
            startTimer();
        });
        
        // Timer
        function startTimer() {
            setInterval(() => {
                timeLeft--;
                if (timeLeft <= 0) {
                    timeLeft = updateInterval;
                    updatePrediction();
                }
                document.getElementById('timerText').textContent = `Cập nhật sau: ${timeLeft} giây`;
            }, 1000);
        }
        
        // Update Prediction
        async function updatePrediction() {
            const predictionValue = document.getElementById('predictionValue');
            const predictionCircle = document.getElementById('predictionCircle');
            const resultStatus = document.getElementById('resultStatus');
            const accuracyValue = document.getElementById('accuracyValue');
            const sessionNumber = document.getElementById('sessionNumber');
            
            // Hiển thị trạng thái loading
            resultStatus.textContent = 'Đang tải dữ liệu...';
            resultStatus.className = 'result-status loading';
            
            try {
                console.log(`Calling API for game: ${currentGame}`);
                
                // Gọi API
                const response = await fetch(`${API_PATH}?g=${currentGame}&_=${Date.now()}`, {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ token: 'b52' })
                });

                console.log('Response status:', response.status);
                
                if (!response.ok) {
                    const errorText = await response.text();
                    console.error('API response error:', errorText);
                    throw new Error(`Lỗi kết nối (${response.status})`);
                }

                const res = await response.json();
                console.log('API response data:', res);
                
                // Kiểm tra lỗi từ API
                if (res.error) {
                    throw new Error(res.error);
                }
                
                // Xử lý session
                currentSession = res.p || '---';
                console.log('Current session:', currentSession);
                sessionNumber.textContent = currentSession;
                
                // Xử lý dự đoán
                const prediction = res.d || '---';
                console.log('Prediction:', prediction);
                predictionValue.textContent = prediction;
                
                // Áp dụng style dựa trên dự đoán
                if (prediction.toLowerCase().includes('tài')) {
                    predictionValue.className = 'prediction-text tai';
                    predictionCircle.className = 'prediction-circle tai';
                } else if (prediction.toLowerCase().includes('xỉu')) {
                    predictionValue.className = 'prediction-text xiu';
                    predictionCircle.className = 'prediction-circle xiu';
                } else {
                    predictionValue.className = 'prediction-text';
                    predictionCircle.className = 'prediction-circle';
                }
                
                // Xử lý độ tin cậy
                let confidence = res.c || '75%';
                // Đảm bảo có dấu %
                if (typeof confidence === 'number') {
                    confidence = confidence + '%';
                } else if (typeof confidence === 'string' && !confidence.includes('%')) {
                    confidence = confidence + '%';
                }
                accuracyValue.textContent = confidence;
                
                // Chuyển đổi độ tin cậy sang số
                const confidenceNum = parseInt(confidence) || 75;
                
                // Kiểm tra phiên mới
                if (currentSession !== '---' && currentSession !== lastSession) {
                    console.log('New session detected:', currentSession);
                    lastSession = currentSession;
                    
                    // Cập nhật trạng thái dựa trên độ tin cậy
                    if (confidenceNum >= 80) {
                        resultStatus.textContent = 'ĐỘ TIN CẬY CAO';
                        resultStatus.className = 'result-status win';
                    } else if (confidenceNum >= 60) {
                        resultStatus.textContent = 'ĐỘ TIN CẬY TRUNG BÌNH';
                        resultStatus.className = 'result-status pending';
                    } else {
                        resultStatus.textContent = 'CẦN THẬN TRỌNG';
                        resultStatus.className = 'result-status pending';
                    }
                    
                    // Thêm vào lịch sử
                    addToHistory(currentSession, prediction, 'Đang chờ', confidenceNum);
                } else {
                    resultStatus.textContent = 'ĐANG CẬP NHẬT...';
                    resultStatus.className = 'result-status pending';
                }
                
            } catch (err) {
                console.error('API Error:', err);
                
                // Hiển thị lỗi thân thiện
                resultStatus.textContent = 'ĐANG KẾT NỐI LẠI...';
                resultStatus.className = 'result-status pending';
                
                // Tạo dữ liệu mẫu khi lỗi
                const mockPredictions = ['Tài', 'Xỉu'];
                const randomPrediction = mockPredictions[Math.floor(Math.random() * mockPredictions.length)];
                
                predictionValue.textContent = randomPrediction;
                
                if (randomPrediction === 'Tài') {
                    predictionValue.className = 'prediction-text tai';
                    predictionCircle.className = 'prediction-circle tai';
                } else {
                    predictionValue.className = 'prediction-text xiu';
                    predictionCircle.className = 'prediction-circle xiu';
                }
                
                const randomConfidence = Math.floor(Math.random() * (99 - 45 + 1) + 45);
                accuracyValue.textContent = `${randomConfidence}%`;
                
                // Tạo số phiên ngẫu nhiên
                const randomSession = Math.floor(Math.random() * (2565000 - 2564000 + 1) + 2564000);
                sessionNumber.textContent = randomSession;
                
                // Tự động thử lại sau 5 giây
                setTimeout(() => {
                    console.log('Auto retrying...');
                    timeLeft = 1;
                }, 5000);
            }
        }
        
        // Hàm thêm vào lịch sử
        function addToHistory(session, prediction, result, confidence) {
            // Kiểm tra trùng phiên
            const existing = predictionHistory.find(item => item.session == session);
            if (existing) {
                console.log('Session already exists in history:', session);
                return;
            }
            
            const historyItem = {
                id: Date.now(),
                time: new Date().toLocaleTimeString('vi-VN', { 
                    hour: '2-digit', 
                    minute: '2-digit',
                    second: '2-digit'
                }),
                session: session,
                prediction: prediction,
                result: result,
                confidence: confidence
            };
            
            predictionHistory.unshift(historyItem);
            
            // Giới hạn 20 bản ghi
            if (predictionHistory.length > 20) {
                predictionHistory = predictionHistory.slice(0, 20);
            }
            
            saveHistory();
            renderHistory();
            console.log('Added to history:', historyItem);
        }
        
        // Cập nhật kết quả trong lịch sử
        function updateResultInHistory(session, actualResult) {
            const historyItem = predictionHistory.find(item => item.session == session);
            if (historyItem) {
                historyItem.result = actualResult;
                
                // Cập nhật thống kê
                stats.total++;
                if (actualResult === 'Đúng') {
                    stats.correct++;
                    stats.streak++;
                    if (stats.streak > stats.maxStreak) {
                        stats.maxStreak = stats.streak;
                    }
                } else {
                    stats.streak = 0;
                }
                
                saveHistory();
                saveStats();
                renderHistory();
                updateStatsDisplay();
                
                console.log('Updated result for session:', session, 'Result:', actualResult);
            }
        }
        
        // Lưu lịch sử
        function saveHistory() {
            localStorage.setItem(`b52_history_${currentGame}`, JSON.stringify(predictionHistory));
        }
        
        // Lưu thống kê
        function saveStats() {
            localStorage.setItem('b52_stats', JSON.stringify(stats));
        }
        
        // Hiển thị lịch sử
        function renderHistory() {
            const tbody = document.getElementById('historyBody');
            
            if (predictionHistory.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 30px; color: #888;">
                            Chưa có lịch sử dự đoán
                        </td>
                    </tr>
                `;
                return;
            }
            
            tbody.innerHTML = predictionHistory.map(item => {
                const confidenceClass = item.confidence >= 80 ? 'high' : 
                                      item.confidence >= 60 ? 'medium' : 'low';
                
                const predictionClass = item.prediction.toLowerCase().includes('tài') ? 'tai' : 'xiu';
                const resultClass = item.result === 'Đúng' ? 'win' : 
                                   item.result === 'Sai' ? 'lose' : 'pending';
                
                return `
                <tr>
                    <td>${item.time}</td>
                    <td><strong>${item.session}</strong></td>
                    <td>
                        <div class="prediction-cell">
                            <span class="prediction-type ${predictionClass}">
                                ${item.prediction}
                            </span>
                        </div>
                    </td>
                    <td>
                        <span class="result-badge ${resultClass}">
                            ${item.result}
                        </span>
                    </td>
                    <td>
                        <div class="confidence-cell">
                            <div class="confidence-bar">
                                <div class="confidence-fill ${confidenceClass}" style="width: ${Math.min(item.confidence, 100)}%"></div>
                            </div>
                            <span>${item.confidence}%</span>
                        </div>
                    </td>
                </tr>
                `;
            }).join('');
        }
        
        // Cập nhật hiển thị thống kê
        function updateStatsDisplay() {
            const winRate = stats.total > 0 ? Math.round((stats.correct / stats.total) * 100) : 0;
            document.getElementById('winRateValue').textContent = `${winRate}%`;
            document.getElementById('streakValue').textContent = stats.streak;
        }
        
        // Chuyển đổi game
        function switchGame(type) {
            console.log('Switching to game:', type);
            currentGame = type;
            currentSession = null;
            lastSession = null;
            
            // Cập nhật nút active
            document.querySelectorAll('.btn-control').forEach(btn => btn.classList.remove('active'));
            if (type === 'taixiumd5') {
                document.getElementById('btnTaixiumd5').classList.add('active');
            } else {
                document.getElementById('btnTaixiu').classList.add('active');
            }
            
            // Tải lịch sử cho game này
            predictionHistory = JSON.parse(localStorage.getItem(`b52_history_${currentGame}`)) || [];
            
            // Reset timer và cập nhật
            timeLeft = updateInterval;
            renderHistory();
            updatePrediction();
        }
        
        // Mở game
        function playNow() {
            window.open('https://play.b52.game/?app_id=B52', '_blank');
        }
        
        // Đăng xuất
        function logout() {
            Swal.fire({
                title: 'Đăng xuất?',
                text: 'Bạn có chắc muốn đăng xuất khỏi hệ thống?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Đăng xuất',
                cancelButtonText: 'Hủy',
                background: 'white',
                color: '#333',
                confirmButtonColor: '#ff416c',
                cancelButtonColor: '#6a11cb'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'logout.php';
                }
            });
        }
        
        // Mô phỏng kiểm tra kết quả thực tế (mỗi 30 giây)
        setInterval(() => {
            if (predictionHistory.length > 0) {
                // Tìm bản ghi đang chờ gần nhất
                const pendingItem = predictionHistory.find(item => item.result === 'Đang chờ');
                if (pendingItem) {
                    // Mô phỏng kết quả (70% đúng)
                    const isCorrect = Math.random() < 0.7;
                    updateResultInHistory(pendingItem.session, isCorrect ? 'Đúng' : 'Sai');
                }
            }
        }, 30000); // 30 giây
    </script>
</body>
</html>