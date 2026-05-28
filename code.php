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
$CODES_FILE = 'codes.json';
$balance = 0;

if (file_exists($USER_FILE)) {
    $jsonContent = file_get_contents($USER_FILE);
    $all_users = json_decode($jsonContent, true);
    
    if ($all_users !== null && is_array($all_users)) {
        foreach ($all_users as $user) {
            if (isset($user['username']) && $user['username'] === $username) {
                $balance = $user['balance'] ?? 0;
                break;
            }
        }
    }
}

$is_admin = ($username === 'tiendat');

// Format currency function
function format_currency($amount) {
    return number_format(floatval($amount), 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>VIP TẾT 2026 | NHẬP CODE</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --gold: #FFD700;
            --red: #ff3e3e;
            --orange: #FF6B35;
            --dark: #0a0a0a;
            --green: #00ff00;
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
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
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
            max-width: 600px;
            margin: 100px auto 30px;
            padding: 0 20px;
        }
        
        /* Code Card */
        .code-card {
            background: rgba(20, 20, 20, 0.9);
            border-radius: 25px;
            padding: 30px;
            margin-bottom: 25px;
            border: 2px solid var(--gold);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
        }
        
        .code-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .code-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--red), var(--orange));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 36px;
            border: 3px solid var(--gold);
            box-shadow: 0 5px 20px rgba(255, 62, 62, 0.4);
        }
        
        .code-title {
            font-size: 32px;
            font-weight: 900;
            color: var(--gold);
            margin-bottom: 10px;
        }
        
        .code-subtitle {
            color: #aaa;
            font-size: 16px;
            margin-bottom: 20px;
        }
        
        /* Form */
        .code-form {
            margin-bottom: 25px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 12px;
            font-weight: 700;
            color: var(--gold);
            font-size: 18px;
        }
        
        .code-input {
            width: 100%;
            padding: 20px;
            border-radius: 15px;
            border: 2px solid var(--gold);
            background: rgba(0, 0, 0, 0.8);
            color: white;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 2px;
            text-align: center;
            text-transform: uppercase;
            outline: none;
            transition: all 0.3s ease;
        }
        
        .code-input:focus {
            border-color: var(--orange);
            box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.3);
            transform: translateY(-2px);
        }
        
        .code-input::placeholder {
            color: #666;
            letter-spacing: normal;
            font-weight: normal;
            text-transform: none;
        }
        
        .input-hint {
            display: block;
            margin-top: 10px;
            font-size: 14px;
            color: #888;
            text-align: center;
        }
        
        /* Button */
        .submit-btn {
            width: 100%;
            padding: 20px;
            background: linear-gradient(135deg, var(--red), var(--orange));
            color: white;
            border: none;
            border-radius: 15px;
            font-size: 18px;
            font-weight: 900;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .submit-btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(255, 62, 62, 0.4);
        }
        
        .submit-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Status Message */
        .code-status {
            text-align: center;
            margin-top: 15px;
            min-height: 24px;
            font-weight: 700;
        }
        
        .status-valid {
            color: var(--green);
        }
        
        .status-invalid {
            color: var(--red);
        }
        
        /* User Info */
        .user-info {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 215, 0, 0.3);
        }
        
        .user-name {
            font-weight: 900;
            color: var(--gold);
            margin-bottom: 8px;
            font-size: 20px;
        }
        
        .user-balance {
            font-size: 18px;
            color: white;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .user-balance i {
            color: var(--gold);
            margin-right: 8px;
        }
        
        /* Back Button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 700;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 215, 0, 0.3);
        }
        
        .back-btn:hover {
            background: rgba(255, 107, 53, 0.2);
            transform: translateY(-2px);
            border-color: var(--orange);
        }
        
        /* Loading Spinner */
        .loading-spinner {
            display: none;
            justify-content: center;
            align-items: center;
            margin: 15px 0;
        }
        
        .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid rgba(255, 215, 0, 0.1);
            border-top-color: var(--gold);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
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
            transition: left 0.4s ease;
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
            box-shadow: 0 5px 15px rgba(255, 62, 62, 0.4);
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
            transition: all 0.3s ease;
            font-size: 18px;
            border: 2px solid transparent;
        }
        
        .menu-item:hover {
            background: linear-gradient(135deg, rgba(255, 62, 62, 0.25), rgba(255, 107, 53, 0.25));
            transform: translateX(10px);
            border-color: var(--gold);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }
        
        .menu-item.active {
            background: linear-gradient(135deg, rgba(255, 62, 62, 0.35), rgba(255, 107, 53, 0.35));
            border: 2px solid var(--orange);
            transform: translateX(10px);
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
            
            .code-card {
                padding: 25px 20px;
            }
            
            .code-icon {
                width: 70px;
                height: 70px;
                font-size: 32px;
            }
            
            .code-title {
                font-size: 28px;
            }
            
            .code-input {
                padding: 18px;
                font-size: 18px;
            }
            
            .submit-btn {
                padding: 18px;
                font-size: 16px;
            }
            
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
            <a href="home.php" class="menu-item">
                <i class="fas fa-home"></i>
                <span>Trang chủ</span>
            </a>
            
            <a href="naptien.php" class="menu-item">
                <i class="fas fa-coins"></i>
                <span>Nạp tiền</span>
            </a>
            
            <a href="muakey.php" class="menu-item">
                <i class="fas fa-key"></i>
                <span>Mua key</span>
            </a>
            
            <a href="code.php" class="menu-item active">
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
        <div class="code-card">
            <div class="code-header">
                <div class="code-icon">
                    <i class="fas fa-gift"></i>
                </div>
                <h1 class="code-title">NHẬP MÃ CODE</h1>
                <p class="code-subtitle">
                    Nhập mã code để nhận quà tặng hoặc nạp tiền vào tài khoản
                </p>
            </div>
            
            <form id="codeForm" class="code-form">
                <input type="hidden" name="ajax" value="1">
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-key"></i> MÃ CODE
                    </label>
                    <input type="text" 
                           name="code" 
                           id="codeInput" 
                           class="code-input" 
                           placeholder="Nhập mã code của bạn..."
                           maxlength="50"
                           required
                           autocomplete="off"
                           autocapitalize="characters">
                    <span class="input-hint">Nhập mã code và nhấn Enter hoặc nút "XÁC NHẬN CODE"</span>
                    <div class="code-status" id="codeStatus"></div>
                </div>
                
                <div class="loading-spinner" id="loadingSpinner">
                    <div class="spinner"></div>
                </div>
                
                <button type="submit" class="submit-btn" id="submitBtn">
                    <i class="fas fa-check-circle"></i>
                    XÁC NHẬN CODE
                </button>
            </form>
            
            <div class="user-info">
                <div class="user-name">
                    <?php echo htmlspecialchars($username); ?>
                    <?php if ($is_admin): ?>
                    <span style="color: var(--gold); font-size: 14px;">• Admin</span>
                    <?php endif; ?>
                </div>
                <div class="user-balance">
                    <i class="fas fa-wallet"></i>
                    Số dư: <?php echo format_currency($balance); ?> VNĐ
                </div>
                
                <a href="home.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Quay lại trang chủ
                </a>
            </div>
        </div>
    </main>
    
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
        
        // Code form submission
        const form = document.getElementById('codeForm');
        const submitBtn = document.getElementById('submitBtn');
        const codeInput = document.getElementById('codeInput');
        const codeStatus = document.getElementById('codeStatus');
        const loadingSpinner = document.getElementById('loadingSpinner');
        
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const code = codeInput.value.trim();
            if (!code) {
                showStatus('Vui lòng nhập mã code', 'error');
                return;
            }
            
            // Hiển thị loading
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ĐANG KIỂM TRA...';
            submitBtn.disabled = true;
            loadingSpinner.style.display = 'flex';
            
            try {
                const formData = new FormData(form);
                
                // Gửi yêu cầu kiểm tra code
                const response = await fetch('checkcode.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                // Ẩn loading
                submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> XÁC NHẬN CODE';
                submitBtn.disabled = false;
                loadingSpinner.style.display = 'none';
                
                if (result.success) {
                    showStatus(result.message, 'success');
                    
                    // Hiển thị thông báo thành công
                    alert('✅ THÀNH CÔNG!\n\n' + result.message);
                    
                    // Reset form
                    form.reset();
                    
                    // Cập nhật số dư nếu có
                    if (result.new_balance !== undefined) {
                        // Cập nhật số dư hiển thị
                        const balanceElements = document.querySelectorAll('.user-balance');
                        balanceElements.forEach(el => {
                            el.innerHTML = `<i class="fas fa-wallet"></i> Số dư: ${formatCurrency(result.new_balance)} VNĐ`;
                        });
                    }
                    
                    // Tự động focus lại input
                    setTimeout(() => {
                        codeInput.focus();
                    }, 500);
                    
                } else {
                    showStatus(result.message, 'error');
                    
                    // Hiển thị thông báo lỗi
                    alert('❌ LỖI!\n\n' + result.message);
                    
                    // Tự động focus lại input
                    codeInput.focus();
                    codeInput.select();
                }
                
            } catch (error) {
                console.error('Error:', error);
                
                // Ẩn loading
                submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> XÁC NHẬN CODE';
                submitBtn.disabled = false;
                loadingSpinner.style.display = 'none';
                
                showStatus('Lỗi kết nối đến máy chủ', 'error');
                alert('❌ LỖI KẾT NỐI!\n\nKhông thể kết nối đến máy chủ. Vui lòng thử lại sau!');
            }
        });
        
        // Format currency
        function formatCurrency(amount) {
            return amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }
        
        // Hiển thị trạng thái code
        function showStatus(message, type) {
            codeStatus.textContent = message;
            codeStatus.className = 'code-status';
            
            if (type === 'success') {
                codeStatus.classList.add('status-valid');
            } else if (type === 'error') {
                codeStatus.classList.add('status-invalid');
            }
            
            // Tự động ẩn sau 5 giây
            setTimeout(() => {
                codeStatus.textContent = '';
                codeStatus.className = 'code-status';
            }, 5000);
        }
        
        // Auto uppercase và loại bỏ khoảng trắng
        codeInput.addEventListener('input', function() {
            this.value = this.value.toUpperCase().replace(/\s/g, '');
        });
        
        // Allow Enter key to submit
        codeInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                form.dispatchEvent(new Event('submit'));
            }
        });
        
        // Page load - auto focus input
        window.addEventListener('load', () => {
            document.body.style.opacity = '0';
            document.body.style.transition = 'opacity 0.3s ease';
            
            setTimeout(() => {
                document.body.style.opacity = '1';
                codeInput.focus();
            }, 100);
        });
        
        // Escape key to close menu
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                menuSidebar.classList.remove('active');
                menuOverlay.classList.remove('active');
            }
        });
    </script>
</body>
</html>