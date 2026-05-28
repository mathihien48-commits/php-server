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
    <title>NHẬP CODE - XUÂN BÍNH NGỌ 2026</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Dancing+Script:wght@400;500;600;700&family=Inter:wght@400;500;600&family=Be+Vietnam+Pro:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {
            --primary-red: #E63946;
            --primary-gold: #FFD700;
            --primary-orange: #FF6B35;
            --primary-green: #10B981;
            --primary-blue: #3B82F6;
            --light-red: #FF9AA2;
            --light-gold: #FFF5D6;
            --light-green: #A7F3D0;
            --white: #FFFFFF;
            --light-bg: #FFF9F5;
            --dark: #1A1A1A;
            --border-color: rgba(230, 57, 70, 0.15);
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 6px 20px rgba(230, 57, 70, 0.12);
            --shadow-lg: 0 12px 32px rgba(230, 57, 70, 0.15);
            --gradient-tet: linear-gradient(135deg, #E63946 0%, #FF6B35 100%);
            --gradient-gold: linear-gradient(135deg, #FFD700 0%, #FFB347 100%);
            --gradient-green: linear-gradient(135deg, #10B981 0%, #047857 100%);
            --gradient-light: linear-gradient(135deg, #FFF9F5 0%, #FFF0EB 100%);
            --radius-sm: 6px;
            --radius-md: 12px;
            --radius-lg: 18px;
            --radius-xl: 24px;
            --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--light-bg);
            color: var(--dark);
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        /* Background */
        .code-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
            background: 
                radial-gradient(circle at 20% 30%, rgba(230, 57, 70, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(255, 107, 53, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(255, 215, 0, 0.05) 0%, transparent 50%);
        }

        /* Main Container */
        .code-container {
            width: 100%;
            max-width: 500px;
            position: relative;
            z-index: 1;
        }

        /* Code Card */
        .code-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: 40px;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
        }

        .code-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 300px;
            height: 300px;
            background: var(--gradient-tet);
            opacity: 0.05;
            border-radius: 50%;
        }

        /* Header */
        .code-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .code-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient-tet);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 36px;
            box-shadow: var(--shadow-md);
        }

        .code-title {
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .code-subtitle {
            font-size: 16px;
            color: #666;
            line-height: 1.5;
        }

        /* Form */
        .code-form {
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .code-input-wrapper {
            position: relative;
        }

        .code-input {
            width: 100%;
            padding: 18px 20px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-lg);
            font-size: 18px;
            font-weight: 600;
            letter-spacing: 1px;
            transition: var(--transition);
            background: var(--light-bg);
            text-align: center;
            text-transform: uppercase;
        }

        .code-input:focus {
            outline: none;
            border-color: var(--primary-red);
            box-shadow: 0 0 0 3px rgba(230, 57, 70, 0.1);
            transform: translateY(-2px);
        }

        .code-input::placeholder {
            color: #999;
            letter-spacing: normal;
            font-weight: normal;
            text-transform: none;
        }

        .input-hint {
            display: block;
            margin-top: 8px;
            font-size: 13px;
            color: #888;
            text-align: center;
        }

        /* Button */
        .submit-button {
            width: 100%;
            padding: 18px;
            background: var(--gradient-tet);
            color: white;
            border: none;
            border-radius: var(--radius-lg);
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .submit-button:hover:not(:disabled) {
            background: linear-gradient(135deg, #FF5500, #E63946);
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .submit-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* User Info */
        .user-info {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }

        .user-name {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .user-balance {
            font-size: 14px;
            color: var(--primary-orange);
            font-weight: 600;
        }

        /* Back Button */
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-red);
            text-decoration: none;
            font-weight: 600;
            margin-top: 20px;
            transition: var(--transition);
        }

        .back-button:hover {
            gap: 12px;
        }

        /* Loading Spinner */
        .loading-spinner {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.9);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid rgba(230, 57, 70, 0.1);
            border-top-color: var(--primary-red);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Code Status */
        .code-status {
            text-align: center;
            margin-top: 15px;
            min-height: 20px;
        }

        .status-valid {
            color: var(--primary-green);
            font-weight: 600;
        }

        .status-invalid {
            color: var(--primary-red);
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .code-container {
                padding: 15px;
            }
            
            .code-card {
                padding: 30px 20px;
            }
            
            .code-icon {
                width: 60px;
                height: 60px;
                font-size: 28px;
            }
            
            .code-title {
                font-size: 24px;
            }
            
            .code-input {
                padding: 16px;
                font-size: 16px;
            }
            
            .submit-button {
                padding: 16px;
                font-size: 16px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .code-card {
                padding: 25px 15px;
            }
            
            .code-title {
                font-size: 20px;
            }
            
            .code-subtitle {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <!-- Background -->
    <div class="code-bg"></div>

    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
    </div>

    <!-- Main Container -->
    <div class="code-container">
        <div class="code-card">
            <div class="code-header">
                <div class="code-icon">
                    <i class="fas fa-gift"></i>
                </div>
                <h1 class="code-title">Nhập Mã Code</h1>
                <p class="code-subtitle">
                    Nhập mã code để nhận quà tặng, nạp tiền, hoặc kích hoạt tính năng đặc biệt.
                </p>
            </div>

            <form id="codeForm" class="code-form">
                <input type="hidden" name="ajax" value="1">
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-key"></i>
                        Mã Code
                    </label>
                    <div class="code-input-wrapper">
                        <input type="text" 
                               name="code" 
                               id="codeInput" 
                               class="code-input" 
                               placeholder="Nhập mã code của bạn..."
                               maxlength="50"
                               required
                               autocomplete="off"
                               autocapitalize="characters">
                    </div>
                    <span class="input-hint">Nhập mã code và nhấn Enter hoặc nút "Xác Nhận"</span>
                    <div class="code-status" id="codeStatus"></div>
                </div>

                <button type="submit" class="submit-button" id="submitBtn">
                    <i class="fas fa-check-circle"></i>
                    Xác Nhận Code
                </button>
            </form>

            <div class="user-info">
                <div class="user-name">
                    <?php echo htmlspecialchars($username); ?>
                    <?php if ($is_admin): ?>
                    <span style="color: var(--primary-gold); font-size: 12px;">• Admin</span>
                    <?php endif; ?>
                </div>
                <div class="user-balance">
                    <i class="fas fa-wallet"></i>
                    Số dư: <?php echo format_currency($balance); ?>
                </div>
                
                <a href="home.php" class="back-button">
                    <i class="fas fa-arrow-left"></i>
                    Quay lại trang chủ
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Loading functions
        function showLoading() {
            document.getElementById('loadingSpinner').style.display = 'flex';
        }

        function hideLoading() {
            document.getElementById('loadingSpinner').style.display = 'none';
        }

        // Code form submission
        const form = document.getElementById('codeForm');
        const submitBtn = document.getElementById('submitBtn');
        const codeInput = document.getElementById('codeInput');
        const codeStatus = document.getElementById('codeStatus');
        
        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            const code = codeInput.value.trim();
            if (!code) {
                showStatus('Vui lòng nhập mã code', 'error');
                return;
            }

            // Hiển thị loading
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang kiểm tra...';
            submitBtn.disabled = true;

            showLoading();

            try {
                const formData = new FormData(form);
                
                // GỌI FILE checkcode.php ĐỂ XỬ LÝ
                const response = await fetch('checkcode.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                hideLoading();

                if (result.success) {
                    // Hiển thị thông báo thành công
                    await Swal.fire({
                        title: '✅ Thành Công!',
                        html: `
                            <div style="text-align: center; padding: 10px;">
                                <div style="font-size: 48px; margin-bottom: 15px;">🎁</div>
                                <p style="color: #1A1A1A; margin-bottom: 15px;">
                                    ${result.message}
                                </p>
                                <div style="background: #F0FFF4; border: 2px solid #10B981; border-radius: 10px; padding: 15px; margin: 10px 0;">
                                    <p style="margin: 5px 0; color: #1A1A1A;">
                                        <strong>Thông tin mã code:</strong>
                                    </p>
                                    <p style="margin: 5px 0; color: #1A1A1A;">
                                        <i class="fas fa-hashtag"></i> Mã code: <span style="background: #f5f5f5; padding: 3px 6px; border-radius: 4px; font-family: monospace; font-weight: bold;">${result.code_details.code}</span>
                                    </p>
                                    <p style="margin: 5px 0; color: #1A1A1A;">
                                        <i class="fas fa-gift"></i> Tên: ${result.code_details.name}
                                    </p>
                                    <p style="margin: 5px 0; color: #1A1A1A;">
                                        <i class="fas fa-money-bill-wave"></i> Giá trị: ${new Intl.NumberFormat().format(result.code_details.value)} VND
                                    </p>
                                </div>
                                <p style="margin-top: 15px; color: #666; font-size: 14px;">
                                    Quà đã được cộng vào tài khoản của bạn.
                                </p>
                            </div>
                        `,
                        icon: 'success',
                        confirmButtonText: 'Hoàn tất',
                        confirmButtonColor: '#10B981',
                        width: '500px'
                    });

                    // Reset form
                    form.reset();
                    
                    // Cập nhật số dư
                    if (result.new_balance !== undefined) {
                        // Cập nhật số dư hiển thị
                        const balanceElements = document.querySelectorAll('.user-balance');
                        balanceElements.forEach(el => {
                            el.innerHTML = `<i class="fas fa-wallet"></i> Số dư: ${new Intl.NumberFormat().format(result.new_balance)}`;
                        });
                    }
                    
                    // Auto focus lại input
                    codeInput.focus();
                    
                } else {
                    await Swal.fire({
                        title: '❌ Không thể kích hoạt',
                        html: result.message,
                        icon: 'error',
                        confirmButtonText: 'Thử lại',
                        confirmButtonColor: '#E63946',
                    });
                    
                    // Auto focus lại input để nhập lại
                    codeInput.focus();
                    codeInput.select();
                }

            } catch (error) {
                console.error('Error:', error);
                hideLoading();
                
                await Swal.fire({
                    title: '❌ Lỗi kết nối',
                    text: 'Không thể kết nối đến máy chủ. Vui lòng thử lại sau!',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#E63946',
                });
            } finally {
                submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Xác Nhận Code';
                submitBtn.disabled = false;
            }
        });

        // Hiển thị trạng thái code
        function showStatus(message, type) {
            codeStatus.textContent = message;
            codeStatus.className = 'code-status';
            
            if (type === 'success') {
                codeStatus.classList.add('status-valid');
            } else if (type === 'error') {
                codeStatus.classList.add('status-invalid');
            }
            
            // Tự động ẩn sau 3 giây
            setTimeout(() => {
                codeStatus.textContent = '';
                codeStatus.className = 'code-status';
            }, 3000);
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

        // Real-time code validation
        let validationTimeout;
        codeInput.addEventListener('input', function() {
            clearTimeout(validationTimeout);
            
            const code = this.value.trim();
            if (!code) {
                codeStatus.textContent = '';
                return;
            }
            
            // Chỉ kiểm tra sau khi người dùng dừng gõ 1 giây
            validationTimeout = setTimeout(async () => {
                if (code.length < 3) return;
                
                codeStatus.textContent = '⏳ Đang kiểm tra code...';
                
                try {
                    // Gửi yêu cầu kiểm tra code (chỉ kiểm tra, không sử dụng)
                    const formData = new FormData();
                    formData.append('code', code);
                    formData.append('check_only', '1');
                    
                    // GỌI FILE checkcode.php ĐỂ KIỂM TRA
                    const response = await fetch('checkcode.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.valid) {
                        showStatus('✅ Mã code hợp lệ', 'success');
                    } else {
                        showStatus('❌ ' + result.message, 'error');
                    }
                } catch (error) {
                    console.error('Validation error:', error);
                    codeStatus.textContent = '';
                }
            }, 1000);
        });

        // Auto focus on input khi trang load
        document.addEventListener('DOMContentLoaded', function() {
            codeInput.focus();
            
            // Hiển thị hướng dẫn nếu cần
            const hasEnteredCode = localStorage.getItem('hasEnteredCode');
            if (!hasEnteredCode) {
                setTimeout(() => {
                    Swal.fire({
                        title: '📝 Hướng dẫn nhập code',
                        html: `
                            <div style="text-align: center; padding: 10px;">
                                <p style="margin-bottom: 15px; color: #1A1A1A;">
                                    <strong>Cách nhập code:</strong>
                                </p>
                                <ol style="text-align: left; margin: 15px 0; padding-left: 20px; color: #555;">
                                    <li>Nhập mã code vào ô bên dưới</li>
                                    <li>Code sẽ tự động chuyển thành chữ hoa</li>
                                    <li>Nhấn Enter hoặc nút "Xác Nhận Code"</li>
                                    <li>Chờ hệ thống kiểm tra và nhận quà</li>
                                </ol>
                                <p style="margin-top: 15px; color: #666; font-size: 14px;">
                                    Hệ thống sẽ tự động kiểm tra tính hợp lệ của mã code.
                                </p>
                            </div>
                        `,
                        icon: 'info',
                        confirmButtonText: 'Bắt đầu nhập code',
                        confirmButtonColor: '#E63946',
                        width: '450px'
                    }).then(() => {
                        localStorage.setItem('hasEnteredCode', 'true');
                        codeInput.focus();
                    });
                }, 500);
            }
        });

        // Animation cho button khi submit
        submitBtn.addEventListener('mouseenter', function() {
            if (!this.disabled) {
                this.style.transform = 'translateY(-2px)';
            }
        });

        submitBtn.addEventListener('mouseleave', function() {
            if (!this.disabled) {
                this.style.transform = '';
            }
        });
    </script>
</body>
</html>