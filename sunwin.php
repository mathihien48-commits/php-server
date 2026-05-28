<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>SUNWIN</title>
    <style>
        :root {
            --primary: #00d2ff;
            --glass: rgba(0, 0, 0, 0.5);
            --border: rgba(255, 255, 255, 0.2);
            --green-leaf: #22c55e;
            --gradient-cyan: linear-gradient(135deg, #00d2ff, #3a7bd5);
            --gradient-purple: linear-gradient(135deg, #8a2387, #e94057, #f27121);
            --gradient-gold: linear-gradient(135deg, #FFD700, #FFA500, #FF8C00);
            --gradient-rainbow: linear-gradient(90deg, 
                #ff0000, #ff8800, #ffdd00, 
                #00ff00, #0088ff, #8800ff, 
                #ff00ff, #ff0088);
            --neon-green: #00ff88;
            --neon-red: #ff3e3e;
            --neon-blue: #00d2ff;
            --neon-gold: #FFD700;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }
        
        body {
            background: #000;
            overflow: hidden;
        }
        
        /* ========== ALERT STYLES ========== */
        .alert-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.85);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(8px);
        }
        
        .alert-box {
            background: #1a1a2e;
            border: 1px solid var(--border);
            border-radius: 25px;
            padding: 30px;
            width: 90%;
            max-width: 380px;
            text-align: center;
            transform: scale(0);
            animation: zoomIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }
        
        .success-box {
            background: var(--gradient-purple);
            border: none;
            padding: 40px 20px;
        }
        
        .success-box h2 {
            color: #fff;
            font-size: 24px;
            margin-bottom: 15px;
            font-weight: 800;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        .success-box p {
            color: #fff;
            font-size: 18px;
            font-weight: 600;
            line-height: 1.4;
        }
        
        .success-box .icon-star {
            font-size: 50px;
            color: #fff;
            margin-bottom: 10px;
            display: block;
            animation: pulse 2s infinite;
        }
        
        @keyframes zoomIn {
            from { transform: scale(0); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        
        /* ========== IMPROVED MENU TOGGLE ========== */
        .menu-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            background: var(--gradient-cyan);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            z-index: 1001;
            backdrop-filter: blur(10px);
            cursor: pointer;
            box-shadow: 
                0 0 30px rgba(0, 210, 255, 0.5),
                inset 0 0 20px rgba(255, 255, 255, 0.1);
            transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            overflow: hidden;
        }
        
        .menu-toggle::before {
            content: '';
            position: absolute;
            width: 150%;
            height: 150%;
            background: conic-gradient(transparent, transparent, transparent, var(--neon-blue));
            animation: rotate 4s linear infinite;
        }
        
        .menu-toggle::after {
            content: '';
            position: absolute;
            inset: 5px;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.95), rgba(30, 41, 59, 0.95));
            border-radius: 50%;
        }
        
        .menu-toggle span {
            width: 24px;
            height: 2.5px;
            background: #fff;
            border-radius: 3px;
            transition: all 0.4s ease;
            z-index: 1;
            position: relative;
            box-shadow: 0 0 5px rgba(255, 255, 255, 0.5);
        }
        
        .menu-toggle:hover {
            transform: rotate(180deg) scale(1.1);
            box-shadow: 
                0 0 40px rgba(0, 210, 255, 0.8),
                inset 0 0 25px rgba(255, 255, 255, 0.2);
        }
        
        .menu-toggle.active span:nth-child(1) {
            transform: rotate(45deg) translate(6px, 6px);
            background: var(--neon-red);
        }
        
        .menu-toggle.active span:nth-child(2) {
            opacity: 0;
            transform: scale(0);
        }
        
        .menu-toggle.active span:nth-child(3) {
            transform: rotate(-45deg) translate(6px, -6px);
            background: var(--neon-green);
        }
        
        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* ========== IMPROVED POPUP SETTINGS ========== */
        .popup-settings {
            position: fixed;
            top: 90px;
            right: 20px;
            background: rgba(15, 23, 42, 0.98);
            border: 1px solid rgba(0, 210, 255, 0.4);
            border-radius: 20px;
            display: none;
            flex-direction: column;
            z-index: 1001;
            backdrop-filter: blur(25px);
            box-shadow: 
                0 15px 35px rgba(0, 0, 0, 0.6),
                0 0 0 1px rgba(255, 255, 255, 0.1),
                inset 0 0 30px rgba(0, 210, 255, 0.1);
            overflow: hidden;
            min-width: 200px;
            transform-origin: top right;
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .popup-settings::before {
            content: '';
            position: absolute;
            top: -10px;
            right: 15px;
            width: 20px;
            height: 20px;
            background: var(--gradient-cyan);
            transform: rotate(45deg);
            z-index: -1;
        }
        
        .popup-settings button {
            padding: 18px 25px;
            background: transparent;
            border: none;
            color: #e2e8f0;
            font-size: 15px;
            font-weight: 600;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
            overflow: hidden;
        }
        
        .popup-settings button::before {
            content: '';
            position: absolute;
            left: -100%;
            top: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 210, 255, 0.2), transparent);
            transition: left 0.6s;
        }
        
        .popup-settings button:hover::before {
            left: 100%;
        }
        
        .popup-settings button:hover {
            background: linear-gradient(90deg, transparent, rgba(0, 210, 255, 0.1));
            color: var(--neon-blue);
            padding-left: 30px;
            transform: translateX(5px);
        }
        
        .popup-settings button i {
            font-size: 18px;
            width: 24px;
            text-align: center;
        }
        
        /* ========== IMPROVED MINI PANEL - NÂNG CẤP TỔNG THỂ ========== */
        .mini-panel {
            position: fixed;
            bottom: 30px;
            left: 50%;
            background: linear-gradient(135deg, 
                rgba(15, 23, 42, 0.95), 
                rgba(30, 41, 59, 0.95),
                rgba(15, 23, 42, 0.95));
            border: 1px solid rgba(0, 210, 255, 0.3);
            border-radius: 25px;
            padding: 20px 30px;
            display: flex;
            align-items: center;
            gap: 25px;
            z-index: 1000;
            backdrop-filter: blur(30px);
            box-shadow: 
                0 20px 50px rgba(0, 0, 0, 0.8),
                0 0 0 1px rgba(255, 255, 255, 0.1),
                inset 0 0 40px rgba(0, 210, 255, 0.15),
                0 0 100px rgba(0, 210, 255, 0.1);
            transform: translateX(-50%) scale(var(--zoom, 1)) rotate(var(--rot, 0deg)) perspective(1000px) rotateX(var(--rotX, 0deg)) rotateY(var(--rotY, 0deg));
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            will-change: transform;
            cursor: grab;
            overflow: hidden;
        }
        
        .mini-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(
                45deg,
                transparent 30%,
                rgba(0, 210, 255, 0.1) 50%,
                transparent 70%
            );
            animation: shimmer 3s infinite linear;
            z-index: -1;
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        /* Phần bên trong mini-panel */
        .mini-panel-content {
            display: flex;
            align-items: center;
            gap: 25px;
            z-index: 1;
        }
        
        .phien-label {
            font-size: 11px;
            color: #94a3b8;
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: 2px;
            text-transform: uppercase;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
        }
        
        .phien-value {
            font-size: 20px;
            font-weight: 900;
            background: var(--gradient-rainbow);
            background-size: 400% 400%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 
                0 0 15px rgba(255, 0, 0, 0.5),
                0 0 15px rgba(255, 136, 0, 0.5),
                0 0 15px rgba(255, 221, 0, 0.5);
            animation: rainbow 3s linear infinite;
        }
        
        @keyframes rainbow {
            0% { background-position: 0% 50%; }
            100% { background-position: 400% 50%; }
        }
        
        .setting-btn {
            position: absolute;
            top: -15px;
            right: -15px;
            width: 35px;
            height: 35px;
            background: var(--gradient-purple);
            border: 2px solid rgba(255, 255, 255, 0.8);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 16px;
            z-index: 1002;
            box-shadow: 
                0 5px 20px rgba(138, 35, 135, 0.6),
                inset 0 0 10px rgba(255, 255, 255, 0.3);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            transform: rotate(calc(var(--rot, 0deg) * -1));
        }
        
        .setting-btn:hover {
            transform: rotate(calc(var(--rot, 0deg) * -1)) rotate(90deg) scale(1.1);
            box-shadow: 
                0 5px 30px rgba(138, 35, 135, 0.8),
                0 0 20px rgba(255, 255, 255, 0.5),
                inset 0 0 15px rgba(255, 255, 255, 0.4);
        }
        
        .config-box {
            position: absolute;
            bottom: calc(100% + 15px);
            right: 0;
            background: linear-gradient(135deg, 
                rgba(15, 23, 42, 0.98), 
                rgba(30, 41, 59, 0.98));
            padding: 25px;
            border-radius: 20px;
            border: 1px solid var(--neon-blue);
            display: none;
            flex-direction: column;
            gap: 20px;
            min-width: 250px;
            z-index: 1006;
            backdrop-filter: blur(25px);
            box-shadow: 
                0 20px 50px rgba(0, 0, 0, 0.6),
                inset 0 0 30px rgba(0, 210, 255, 0.1);
            transform: rotate(calc(var(--rot, 0deg) * -1)) translateZ(20px);
            animation: slideUp 0.3s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: rotate(calc(var(--rot, 0deg) * -1)) translateY(20px);
            }
            to {
                opacity: 1;
                transform: rotate(calc(var(--rot, 0deg) * -1)) translateY(0);
            }
        }
        
        .config-box label {
            font-size: 12px;
            color: #cbd5e1;
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .config-box input[type="range"] {
            width: 100%;
            height: 8px;
            -webkit-appearance: none;
            background: linear-gradient(90deg, #00d2ff, #3a7bd5);
            border-radius: 10px;
            outline: none;
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.3);
        }
        
        .config-box input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 24px;
            height: 24px;
            background: var(--gradient-gold);
            border: 2px solid white;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 
                0 0 15px var(--neon-gold),
                0 0 30px var(--neon-gold);
            transition: all 0.2s ease;
        }
        
        .config-box input[type="range"]::-webkit-slider-thumb:hover {
            transform: scale(1.2);
            box-shadow: 
                0 0 20px var(--neon-gold),
                0 0 40px var(--neon-gold);
        }
        
        /* ========== CIRCLES TÀI/XỈU NÂNG CẤP ========== */
        .circle-container {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }
        
        .circle-label {
            font-size: 10px;
            color: #94a3b8;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        
        .circle {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            border: 3px solid rgba(255, 255, 255, 0.2);
            background: linear-gradient(145deg, 
                rgba(0, 0, 0, 0.4), 
                rgba(0, 0, 0, 0.8));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 20px;
            color: white;
            text-shadow: 0 2px 10px rgba(0,0,0,0.5);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            box-shadow: 
                inset 0 5px 15px rgba(0, 0, 0, 0.3),
                0 5px 20px rgba(0, 0, 0, 0.5);
        }
        
        .circle::before {
            content: '';
            position: absolute;
            inset: 2px;
            background: linear-gradient(145deg, 
                rgba(255, 255, 255, 0.05), 
                transparent);
            border-radius: 50%;
        }
        
        .circle::after {
            content: '';
            position: absolute;
            inset: -5px;
            background: conic-gradient(from var(--angle), 
                transparent 20%, 
                rgba(255,255,255,0.3), 
                transparent 80%);
            border-radius: 50%;
            animation: spin 3s linear infinite;
            z-index: -1;
        }
        
        @property --angle {
            syntax: "<angle>";
            initial-value: 0deg;
            inherits: false;
        }
        
        @keyframes spin {
            from { --angle: 0deg; }
            to { --angle: 360deg; }
        }
        
        .circle span {
            position: relative;
            z-index: 2;
            font-family: 'Arial Black', sans-serif;
        }
        
        /* Hover effects for circles */
        .circle:hover {
            transform: translateY(-5px) scale(1.1);
            box-shadow: 
                0 15px 30px rgba(0, 0, 0, 0.7),
                inset 0 0 20px rgba(255, 255, 255, 0.1);
        }
        
        /* Active states - NÂNG CẤP HIỆU ỨNG NHÁY */
        .active-green {
            background: linear-gradient(145deg, 
                rgba(0, 255, 136, 0.1), 
                rgba(0, 255, 136, 0.3)) !important;
            border-color: var(--neon-green) !important;
            color: var(--neon-green) !important;
            box-shadow: 
                0 0 30px var(--neon-green),
                inset 0 0 25px rgba(0, 255, 136, 0.3),
                0 0 60px var(--neon-green) !important;
            animation: pulseGreen var(--speed) infinite,
                       float 3s ease-in-out infinite;
            text-shadow: 
                0 0 10px var(--neon-green),
                0 0 20px var(--neon-green) !important;
        }
        
        .active-red {
            background: linear-gradient(145deg, 
                rgba(255, 62, 62, 0.1), 
                rgba(255, 62, 62, 0.3)) !important;
            border-color: var(--neon-red) !important;
            color: var(--neon-red) !important;
            box-shadow: 
                0 0 30px var(--neon-red),
                inset 0 0 25px rgba(255, 62, 62, 0.3),
                0 0 60px var(--neon-red) !important;
            animation: pulseRed var(--speed) infinite,
                       float 3s ease-in-out infinite;
            text-shadow: 
                0 0 10px var(--neon-red),
                0 0 20px var(--neon-red) !important;
        }
        
        @keyframes pulseGreen {
            0%, 100% { 
                box-shadow: 
                    0 0 30px var(--neon-green),
                    inset 0 0 25px rgba(0, 255, 136, 0.3),
                    0 0 60px var(--neon-green);
            }
            50% { 
                box-shadow: 
                    0 0 40px var(--neon-green),
                    inset 0 0 30px rgba(0, 255, 136, 0.4),
                    0 0 80px var(--neon-green);
            }
        }
        
        @keyframes pulseRed {
            0%, 100% { 
                box-shadow: 
                    0 0 30px var(--neon-red),
                    inset 0 0 25px rgba(255, 62, 62, 0.3),
                    0 0 60px var(--neon-red);
            }
            50% { 
                box-shadow: 
                    0 0 40px var(--neon-red),
                    inset 0 0 30px rgba(255, 62, 62, 0.4),
                    0 0 80px var(--neon-red);
            }
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        
        /* SUNWIN LOGO NÂNG CẤP */
        .sunwin-logo {
            width: 60px;
            height: 60px;
            background: var(--gradient-cyan);
            border-radius: 15px;
            padding: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            box-shadow: 
                0 0 20px rgba(0, 210, 255, 0.5),
                inset 0 0 10px rgba(255, 255, 255, 0.2);
            transition: all 0.4s ease;
        }
        
        .sunwin-logo::before {
            content: '';
            position: absolute;
            inset: 0;
            background: conic-gradient(
                transparent, 
                transparent, 
                transparent, 
                var(--neon-blue)
            );
            animation: rotate 4s linear infinite;
        }
        
        .sunwin-logo::after {
            content: '';
            position: absolute;
            inset: 2px;
            background: linear-gradient(135deg, #0f172a, #1e293b);
            border-radius: 12px;
        }
        
        .sunwin-logo img {
            width: 40px;
            height: auto;
            filter: drop-shadow(0 0 5px rgba(0, 210, 255, 0.8));
            z-index: 1;
            position: relative;
        }
        
        .sunwin-logo:hover {
            transform: rotate(15deg) scale(1.1);
            box-shadow: 
                0 0 30px rgba(0, 210, 255, 0.8),
                0 0 60px rgba(0, 210, 255, 0.4),
                inset 0 0 15px rgba(255, 255, 255, 0.3);
        }
        
        /* GAME IFRAME */
        .game-iframe {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
            z-index: 1;
        }
        
        /* ROTATE BUTTON NÂNG CẤP */
        .rotate-btn {
            background: var(--gradient-gold);
            border: none;
            padding: 14px 24px;
            border-radius: 12px;
            color: #000;
            font-weight: 800;
            cursor: pointer;
            font-size: 13px;
            letter-spacing: 1px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-transform: uppercase;
            position: relative;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(255, 215, 0, 0.4);
        }
        
        .rotate-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .rotate-btn:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .rotate-btn:hover {
            transform: translateY(-3px);
            box-shadow: 
                0 10px 25px rgba(255, 215, 0, 0.6),
                0 0 30px rgba(255, 215, 0, 0.3);
        }
        
        .rotate-btn:active {
            transform: translateY(1px);
            box-shadow: 0 3px 10px rgba(255, 215, 0, 0.4);
        }
        
        /* VỊ DISPLAY */
        .vi-display {
            font-size: 11px;
            color: #FFC107;
            font-weight: 800;
            margin-top: 8px;
            background: linear-gradient(135deg, 
                rgba(255, 193, 7, 0.1), 
                rgba(255, 193, 7, 0.2));
            padding: 5px 15px;
            border-radius: 15px;
            border: 1px solid rgba(255, 193, 7, 0.3);
            text-shadow: 0 0 10px rgba(255, 193, 7, 0.5);
            animation: glow 2s infinite alternate;
        }
        
        @keyframes glow {
            from { box-shadow: 0 0 10px rgba(255, 193, 7, 0.3); }
            to { box-shadow: 0 0 20px rgba(255, 193, 7, 0.6); }
        }
        
        /* ========== STATUS INDICATOR ========== */
        .status-indicator {
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 12px;
            height: 12px;
            background: var(--neon-green);
            border-radius: 50%;
            box-shadow: 
                0 0 15px var(--neon-green),
                0 0 30px var(--neon-green);
            animation: statusPulse 2s infinite,
                       floatStatus 3s ease-in-out infinite;
            z-index: 1001;
        }
        
        @keyframes statusPulse {
            0%, 100% { 
                opacity: 1; 
                box-shadow: 
                    0 0 15px var(--neon-green),
                    0 0 30px var(--neon-green);
            }
            50% { 
                opacity: 0.6; 
                box-shadow: 
                    0 0 25px var(--neon-green),
                    0 0 50px var(--neon-green);
            }
        }
        
        @keyframes floatStatus {
            0%, 100% { transform: translateX(-50%) translateY(0px); }
            50% { transform: translateX(-50%) translateY(-5px); }
        }
        
        /* ========== USER INFO ========== */
        .user-info {
            position: absolute;
            top: -45px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 12px;
            color: #94a3b8;
            white-space: nowrap;
            background: rgba(15, 23, 42, 0.8);
            padding: 8px 15px;
            border-radius: 15px;
            border: 1px solid rgba(0, 210, 255, 0.3);
            backdrop-filter: blur(10px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }
        
        .user-info span {
            color: var(--neon-blue);
            font-weight: 700;
            text-shadow: 0 0 10px rgba(0, 210, 255, 0.5);
        }
        
        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .mini-panel {
                padding: 15px 20px;
                gap: 15px;
                bottom: 20px;
                width: 90%;
            }
            
            .circle {
                width: 60px;
                height: 60px;
                font-size: 18px;
            }
            
            .phien-value {
                font-size: 18px;
            }
            
            .config-box {
                min-width: 200px;
                right: -50px;
            }
        }
        
        /* ========== 3D TRANSFORM FOR DRAG ========== */
        .mini-panel.dragging {
            cursor: grabbing;
            box-shadow: 
                0 30px 60px rgba(0, 0, 0, 0.9),
                0 0 0 1px rgba(255, 255, 255, 0.2),
                inset 0 0 40px rgba(0, 210, 255, 0.2),
                0 0 100px rgba(0, 210, 255, 0.2);
            transform: translateX(var(--dragX, -50%)) translateY(var(--dragY, 0)) 
                       scale(calc(var(--zoom, 1) * 1.05)) 
                       rotate(var(--rot, 0deg)) 
                       perspective(1000px) 
                       rotateX(calc(var(--rotX, 0deg) - 5deg)) 
                       rotateY(var(--rotY, 0deg));
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body style="--speed: 0.5s; --zoom: 1; --rot: 0deg; --rotX: 0deg; --rotY: 0deg;">
    <div class="alert-overlay" id="alertStep1">
        <div class="alert-box">
            <img src="https://cdn-icons-png.flaticon.com/512/564/564619.png" alt="warning">
            <h2>Cảnh Báo Rủi Ro</h2>
            <p>Tool chỉ hỗ trợ bạn, phần quyền quyết định cuối cùng thuộc về bạn. Bạn nên cân nhắc trước khi sử dụng để tránh tổn thất không đáng có.</p>
            <button onclick="nextAlert()" style="
                background: var(--gradient-cyan);
                border: none;
                padding: 12px 30px;
                border-radius: 10px;
                color: white;
                font-weight: bold;
                cursor: pointer;
                margin-top: 20px;
                transition: all 0.3s ease;
            ">Tiếp Tục</button>
        </div>
    </div>
    
    <div class="alert-overlay" id="alertStep2" style="display:none;">
        <div class="alert-box success-box">
            <span class="icon-star">✨</span>
            <h2>Chúc bạn may mắn thắng lớn nhé!</h2>
            <p>Thắng thì cho ad xin cái fb hihi :></p>
        </div>
    </div>
    
    <iframe class="game-iframe" src="https://web.sunwin.bi/?affId=Sunwin"></iframe>
    
    <div class="menu-toggle" id="toggleMenuBtn">
        <span></span>
        <span></span>
        <span></span>
    </div>
    
    <div class="popup-settings" id="settings">
        <button onclick="setGame('taixiu')">
            <i class="fas fa-dice"></i>
            <span>🎯 TÀI XỈU</span>
        </button>
        <button onclick="setGame('sicbo')">
            <i class="fas fa-dice-three"></i>
            <span>🎲 SICBO</span>
        </button>
        <button onclick="toggleTheme()">
            <i class="fas fa-moon"></i>
            <span>🌙 ĐỔI NỀN</span>
        </button>
        <button onclick="toggleSound()">
            <i class="fas fa-volume-up"></i>
            <span>🔊 ÂM THANH</span>
        </button>
        <button onclick="toggleFullscreen()">
            <i class="fas fa-expand"></i>
            <span>📺 TOÀN MÀN HÌNH</span>
        </button>
    </div>
    
    <div class="mini-panel" id="dragPanel">
        <div class="status-indicator"></div>
        <div class="user-info">Xin chào: <span>Player</span></div>
        
        <div class="setting-btn" id="toggleConfigBtn">
            <i class="fas fa-cog"></i>
        </div>
        
        <div class="config-box" id="configBox">
            <div class="config-group">
                <label>🎚️ TỐC ĐỘ NHÁY</label>
                <input type="range" min="0.1" max="1.0" step="0.1" value="0.5" 
                       oninput="document.body.style.setProperty('--speed', this.value + 's')"
                       id="speedSlider">
                <div class="slider-value" id="speedValue">0.5s</div>
            </div>
            
            <div class="config-group">
                <label>🔍 PHÓNG TO/THU NHỎ</label>
                <input type="range" min="0.5" max="1.5" step="0.1" value="1" 
                       oninput="updateZoom(this.value)"
                       id="zoomSlider">
                <div class="slider-value" id="zoomValue">100%</div>
            </div>
            
            <div class="config-group">
                <label>🔄 GÓC XOAY 3D</label>
                <input type="range" min="-20" max="20" step="1" value="0" 
                       oninput="updateRotation(this.value)"
                       id="rotateSlider">
                <div class="slider-value" id="rotateValue">0°</div>
            </div>
            
            <button class="rotate-btn" onclick="rotateMenu()">
                <i class="fas fa-redo"></i>
                <span>XOAY MENU</span>
            </button>
            
            <button class="rotate-btn" onclick="resetMenu()" style="background: var(--gradient-purple); margin-top: 10px;">
                <i class="fas fa-sync"></i>
                <span>RESET MENU</span>
            </button>
        </div>
        
        <div class="mini-panel-content">
            <!-- TÀI -->
            <div class="circle-container">
                <div class="circle-label">TÀI</div>
                <div id="boxXanh" class="circle">
                    <span>TÀI</span>
                </div>
            </div>
            
            <!-- PHIÊN VÀ LOGO -->
            <div class="phien-logo-container" style="display:flex;flex-direction:column;align-items:center;gap:15px;">
                <div>
                    <div class="phien-label">PHIÊN HIỆN TẠI</div>
                    <div id="phienDisplay" class="phien-value">#--</div>
                </div>
                
                <div class="sunwin-logo">
                    <img src="assets/sunwin.png" alt="Sunwin Logo">
                </div>
                
                <div id="viDisplay" style="display:none;" class="vi-display">VỊ: --</div>
            </div>
            
            <!-- XỈU -->
            <div class="circle-container">
                <div class="circle-label">XỈU</div>
                <div id="boxDo" class="circle">
                    <span>XỈU</span>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const TOKEN = 'crack di';
        let currentGame = 'taixiu';
        let curRot = 0;
        let isDragging = false;
        let isDarkTheme = true;
        let startX, startY, startLeft, startTop;
        
        // Các hàm mới để cập nhật giá trị slider
        function updateSliderValue(sliderId, valueId, suffix = '') {
            const slider = document.getElementById(sliderId);
            const value = document.getElementById(valueId);
            if (slider && value) {
                slider.oninput = function() {
                    value.textContent = this.value + suffix;
                }
            }
        }
        
        function updateZoom(value) {
            document.body.style.setProperty('--zoom', value);
            document.getElementById('zoomValue').textContent = Math.round(value * 100) + '%';
        }
        
        function updateRotation(value) {
            document.body.style.setProperty('--rotX', value + 'deg');
            document.getElementById('rotateValue').textContent = value + '°';
        }
        
        function resetMenu() {
            document.body.style.setProperty('--zoom', '1');
            document.body.style.setProperty('--rot', '0deg');
            document.body.style.setProperty('--rotX', '0deg');
            document.body.style.setProperty('--rotY', '0deg');
            document.body.style.setProperty('--speed', '0.5s');
            
            document.getElementById('zoomSlider').value = '1';
            document.getElementById('rotateSlider').value = '0';
            document.getElementById('speedSlider').value = '0.5';
            
            document.getElementById('zoomValue').textContent = '100%';
            document.getElementById('rotateValue').textContent = '0°';
            document.getElementById('speedValue').textContent = '0.5s';
            
            const panel = document.getElementById('dragPanel');
            panel.style.left = '50%';
            panel.style.top = 'auto';
            panel.style.bottom = '30px';
            panel.style.right = 'auto';
            panel.style.transform = 'translateX(-50%) scale(1) rotate(0deg)';
        }
        
        function nextAlert() {
            document.getElementById('alertStep1').style.display = 'none';
            document.getElementById('alertStep2').style.display = 'flex';
            setTimeout(() => { 
                document.getElementById('alertStep2').remove(); 
            }, 3000);
        }
        
        function toggleSettings(e) {
            e.stopPropagation();
            const s = document.getElementById('settings');
            const btn = document.getElementById('toggleMenuBtn');
            s.style.display = s.style.display === 'flex' ? 'none' : 'flex';
            btn.classList.toggle('active');
            
            // Thêm hiệu ứng mở rộng
            if (s.style.display === 'flex') {
                s.style.animation = 'slideIn 0.3s ease-out';
            }
        }
        
        function toggleConfig(e) {
            e.stopPropagation();
            const b = document.getElementById('configBox');
            const isVisible = b.style.display === 'flex';
            b.style.display = isVisible ? 'none' : 'flex';
            
            if (!isVisible) {
                b.style.animation = 'slideUp 0.3s ease-out';
            }
        }
        
        function rotateMenu() {
            curRot = curRot === 0 ? 90 : 0;
            document.body.style.setProperty('--rot', curRot + 'deg');
            
            // Thêm hiệu ứng xoay cho tất cả các phần tử
            const circles = document.querySelectorAll('.circle');
            circles.forEach(circle => {
                circle.style.transition = 'transform 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
                circle.style.transform = `rotate(${-curRot}deg) scale(1.1)`;
                
                setTimeout(() => {
                    circle.style.transform = `rotate(${-curRot}deg) scale(1)`;
                }, 500);
            });
        }
        
        function toggleTheme() {
            isDarkTheme = !isDarkTheme;
            const body = document.body;
            const miniPanel = document.getElementById('dragPanel');
            const popup = document.getElementById('settings');
            
            if (isDarkTheme) {
                body.style.backgroundColor = '#000';
                miniPanel.style.background = 'linear-gradient(135deg, rgba(15, 23, 42, 0.95), rgba(30, 41, 59, 0.95), rgba(15, 23, 42, 0.95))';
                popup.style.background = 'rgba(15, 23, 42, 0.98)';
            } else {
                body.style.backgroundColor = '#0f172a';
                miniPanel.style.background = 'linear-gradient(135deg, rgba(30, 41, 59, 0.95), rgba(51, 65, 85, 0.95), rgba(30, 41, 59, 0.95))';
                popup.style.background = 'rgba(30, 41, 59, 0.98)';
            }
            
            document.getElementById('settings').style.display = 'none';
        }
        
        function toggleSound() {
            const btn = event.target.closest('button');
            btn.innerHTML = btn.innerHTML.includes('fa-volume-up') 
                ? '<i class="fas fa-volume-mute"></i><span>🔇 TẮT ÂM</span>'
                : '<i class="fas fa-volume-up"></i><span>🔊 ÂM THANH</span>';
        }
        
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen();
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                }
            }
        }
        
        // Event Listeners
        document.getElementById('toggleMenuBtn').onclick = toggleSettings;
        document.getElementById('toggleConfigBtn').onclick = toggleConfig;
        
        // Khởi tạo slider values
        updateSliderValue('speedSlider', 'speedValue', 's');
        updateSliderValue('zoomSlider', 'zoomValue', '%');
        updateSliderValue('rotateSlider', 'rotateValue', '°');
        
        window.onclick = function(e) {
            const settings = document.getElementById('settings');
            const configBox = document.getElementById('configBox');
            const toggleBtn = document.getElementById('toggleMenuBtn');
            const configBtn = document.getElementById('toggleConfigBtn');
            
            if (!settings.contains(e.target) && e.target !== toggleBtn && !toggleBtn.contains(e.target)) {
                settings.style.display = 'none';
                toggleBtn.classList.remove('active');
            }
            
            if (!configBox.contains(e.target) && e.target !== configBtn && !configBtn.contains(e.target)) {
                configBox.style.display = 'none';
            }
        };
        
        async function fetchData() {
            try {
                const res = await fetch(`apisun.php?game=${currentGame}&_=${Date.now()}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token: TOKEN })
                });
                
                const data = await res.json();
                
                // Cập nhật phiên với hiệu ứng
                const phienDisplay = document.getElementById('phienDisplay');
                phienDisplay.style.transform = 'scale(1.2)';
                setTimeout(() => {
                    phienDisplay.style.transform = 'scale(1)';
                }, 200);
                phienDisplay.textContent = data.phien_hien_tai ? `#${data.phien_hien_tai}` : '#--';
                
                // Cập nhật trạng thái Tài/Xỉu với hiệu ứng
                const bX = document.getElementById('boxXanh');
                const bD = document.getElementById('boxDo');
                
                bX.className = 'circle';
                bD.className = 'circle';
                
                // Thêm hiệu ứng chuyển màu
                if (data.du_doan && data.du_doan.includes("Tài")) {
                    bX.classList.add('active-green');
                    bX.style.transform = 'scale(1.1)';
                    setTimeout(() => {
                        bX.style.transform = 'scale(1)';
                    }, 300);
                } else if (data.du_doan && data.du_doan.includes("Xỉu")) {
                    bD.classList.add('active-red');
                    bD.style.transform = 'scale(1.1)';
                    setTimeout(() => {
                        bD.style.transform = 'scale(1)';
                    }, 300);
                }
                
                // Cập nhật vị (nếu là Sicbo)
                const viD = document.getElementById('viDisplay');
                if (currentGame === 'sicbo' && data.dudoan_vi) {
                    viD.style.display = 'block';
                    viD.textContent = `VỊ: ${data.dudoan_vi || '--'}`;
                    viD.style.animation = 'none';
                    setTimeout(() => {
                        viD.style.animation = 'glow 2s infinite alternate';
                    }, 10);
                } else {
                    viD.style.display = 'none';
                }
                
                // Cập nhật indicator
                const indicator = document.querySelector('.status-indicator');
                indicator.style.background = '#10b981';
                indicator.style.boxShadow = '0 0 15px #10b981, 0 0 30px #10b981';
                
            } catch (e) {
                console.error('Fetch error:', e);
                const indicator = document.querySelector('.status-indicator');
                indicator.style.background = '#ef4444';
                indicator.style.boxShadow = '0 0 15px #ef4444, 0 0 30px #ef4444';
            }
        }
        
        function setGame(game) {
            currentGame = game;
            fetchData();
            document.getElementById('settings').style.display = 'none';
            document.getElementById('toggleMenuBtn').classList.remove('active');
        }
        
        // ========== DRAG AND DROP NÂNG CẤP ==========
        const panel = document.getElementById('dragPanel');
        
        panel.onmousedown = (e) => {
            if(e.target.closest('.config-box') || e.target.id === 'toggleConfigBtn' || 
               e.target.closest('.circle') || e.target.closest('.phien-value')) return;
            
            isDragging = true;
            startX = e.clientX;
            startY = e.clientY;
            startLeft = panel.offsetLeft;
            startTop = panel.offsetTop;
            
            panel.classList.add('dragging');
            panel.style.cursor = 'grabbing';
            panel.style.transition = 'none';
            
            const onMouseMove = (ev) => {
                if(isDragging) {
                    const dx = ev.clientX - startX;
                    const dy = ev.clientY - startY;
                    
                    panel.style.left = (startLeft + dx) + 'px';
                    panel.style.top = (startTop + dy) + 'px';
                    panel.style.bottom = 'auto';
                    panel.style.right = 'auto';
                    panel.style.transform = `translate(0, 0) 
                                            scale(calc(var(--zoom, 1) * 1.05)) 
                                            rotate(var(--rot, 0deg)) 
                                            perspective(1000px) 
                                            rotateX(calc(var(--rotX, 0deg) - 5deg)) 
                                            rotateY(${dx * 0.1}deg)`;
                    
                    // Hiệu ứng 3D khi kéo
                    document.body.style.setProperty('--rotY', (dx * 0.1) + 'deg');
                }
            };
            
            const onMouseUp = () => {
                isDragging = false;
                panel.classList.remove('dragging');
                panel.style.cursor = 'grab';
                panel.style.transform = `translate(0, 0) 
                                        scale(var(--zoom, 1)) 
                                        rotate(var(--rot, 0deg)) 
                                        perspective(1000px) 
                                        rotateX(var(--rotX, 0deg)) 
                                        rotateY(var(--rotY, 0deg))`;
                panel.style.transition = 'all 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
                
                document.removeEventListener('mousemove', onMouseMove);
                document.removeEventListener('mouseup', onMouseUp);
                
                // Reset rotation Y
                setTimeout(() => {
                    document.body.style.setProperty('--rotY', '0deg');
                }, 500);
            };
            
            document.addEventListener('mousemove', onMouseMove);
            document.addEventListener('mouseup', onMouseUp);
        };
        
        panel.ontouchstart = (e) => {
            if(e.target.closest('.config-box') || e.target.id === 'toggleConfigBtn' || 
               e.target.closest('.circle') || e.target.closest('.phien-value')) return;
            
            isDragging = true;
            const touch = e.touches[0];
            startX = touch.clientX;
            startY = touch.clientY;
            startLeft = panel.offsetLeft;
            startTop = panel.offsetTop;
            
            const onTouchMove = (ev) => {
                if(isDragging) {
                    const moveTouch = ev.touches[0];
                    const dx = moveTouch.clientX - startX;
                    const dy = moveTouch.clientY - startY;
                    
                    panel.style.left = (startLeft + dx) + 'px';
                    panel.style.top = (startTop + dy) + 'px';
                    panel.style.bottom = 'auto';
                    panel.style.transform = `translate(0, 0) 
                                            scale(calc(var(--zoom, 1) * 1.05)) 
                                            rotate(var(--rot, 0deg))`;
                }
            };
            
            const onTouchEnd = () => {
                isDragging = false;
                document.removeEventListener('touchmove', onTouchMove);
                document.removeEventListener('touchend', onTouchEnd);
            };
            
            document.addEventListener('touchmove', onTouchMove);
            document.addEventListener('touchend', onTouchEnd);
        };
        
        // Thêm hiệu ứng hover cho circles
        document.querySelectorAll('.circle').forEach(circle => {
            circle.addEventListener('mouseenter', function() {
                if (!this.classList.contains('active-green') && 
                    !this.classList.contains('active-red')) {
                    this.style.transform = 'translateY(-8px) scale(1.1)';
                    this.style.boxShadow = 
                        '0 20px 40px rgba(0, 0, 0, 0.8), inset 0 0 25px rgba(255, 255, 255, 0.15)';
                }
            });
            
            circle.addEventListener('mouseleave', function() {
                if (!this.classList.contains('active-green') && 
                    !this.classList.contains('active-red')) {
                    this.style.transform = 'translateY(0) scale(1)';
                    this.style.boxShadow = 
                        'inset 0 5px 15px rgba(0, 0, 0, 0.3), 0 5px 20px rgba(0, 0, 0, 0.5)';
                }
            });
        });
        
        // Auto-fetch data
        setInterval(fetchData, 4000);
        fetchData();
        
        // Hiệu ứng load trang
        window.addEventListener('load', () => {
            setTimeout(() => {
                document.body.style.opacity = '1';
            }, 100);
        });
    </script>
</body>
</html>