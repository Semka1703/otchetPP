<?php
session_start();
require_once '../config.php';

// Редирект если уже авторизован
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Базовая валидация
    if (empty($username) || empty($password)) {
        $error = 'Пожалуйста, заполните все поля';
    } else {
        // Простой прямой запрос как в оригинале
        $safe_username = $conn->real_escape_string($username);
        $safe_password = $conn->real_escape_string($password);
        
        $sql = "SELECT * FROM users WHERE username = '$safe_username' AND password = '$safe_password' AND role = 'admin'";
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows === 1) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $username;
            
            header('Location: index.php');
            exit();
        } else {
            $error = 'Неверное имя пользователя или пароль';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в админку | Kraft Мебель будущего</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --white: #FFFFFF;
            --off-white: #F9FAFB;
            --light-gray: #F0F2F5;
            --gray: #E5E7EB;
            --dark-gray: #6B7280;
            --text: #1F2937;
            --text-light: #4B5563;
            --primary: #3B82F6;
            --primary-dark: #2563EB;
            --accent: #8B5CF6;
            --error: #EF4444;
            --gradient-main: linear-gradient(135deg, var(--primary), var(--accent));
            --glow-blue: 0 0 30px rgba(59, 130, 246, 0.3);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.12);
        }

        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Manrope', sans-serif;
        }
        
        body { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: var(--text); 
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        /* Плавающие элементы */
        .floating-element {
            position: fixed;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            filter: blur(40px);
            animation: float 25s infinite linear;
            z-index: 0;
        }
        
        @keyframes float {
            0% { transform: translate(0, 0); }
            25% { transform: translate(100px, -100px); }
            50% { transform: translate(0, -200px); }
            75% { transform: translate(-100px, -100px); }
        }
        
        .floating-element:nth-child(1) {
            top: 10%; left: 5%; width: 300px; height: 300px; animation-delay: 0s;
        }
        .floating-element:nth-child(2) {
            top: 20%; right: 10%; width: 400px; height: 400px; animation-delay: 5s;
        }
        .floating-element:nth-child(3) {
            bottom: 30%; left: 15%; width: 250px; height: 250px; animation-delay: 10s;
        }
        
        /* Карточка логина */
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 28px;
            padding: 60px;
            box-shadow: var(--shadow-xl),
                        0 0 80px rgba(255, 255, 255, 0.2);
            width: 100%;
            max-width: 480px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            position: relative;
            z-index: 1;
            transition: transform 0.5s ease;
        }
        
        .login-card:hover {
            transform: translateY(-5px);
        }
        
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-main);
            border-radius: 28px 28px 0 0;
        }
        
        /* Заголовок */
        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .logo-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient-main);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            animation: pulse 2s infinite;
            box-shadow: var(--glow-blue);
        }
        
        @keyframes pulse {
            0% { transform: scale(1); box-shadow: var(--glow-blue); }
            50% { transform: scale(1.05); box-shadow: 0 0 50px rgba(139, 92, 246, 0.4); }
            100% { transform: scale(1); box-shadow: var(--glow-blue); }
        }
        
        .logo-icon i {
            font-size: 36px;
            color: white;
        }
        
        .login-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 38px;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 10px;
            letter-spacing: -0.5px;
        }
        
        .login-subtitle {
            color: var(--text-light);
            font-size: 16px;
            font-weight: 500;
        }
        
        /* Сообщения об ошибках */
        .alert-error {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.05));
            color: var(--error);
            padding: 18px 24px;
            border-radius: 12px;
            margin-bottom: 30px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
            border: 2px solid rgba(239, 68, 68, 0.2);
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Форма */
        .form-group {
            margin-bottom: 28px;
            position: relative;
        }
        
        .form-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 10px;
            font-size: 15px;
        }
        
        .form-label i {
            color: var(--primary);
            font-size: 16px;
        }
        
        .form-input {
            width: 100%;
            padding: 18px 24px;
            border: 2px solid var(--gray);
            border-radius: 14px;
            font-size: 16px;
            background: white;
            transition: all 0.3s ease;
            font-family: 'Manrope', sans-serif;
            color: var(--text);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: var(--glow-blue);
            transform: translateY(-2px);
        }
        
        .input-icon {
            position: absolute;
            right: 24px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--dark-gray);
            font-size: 18px;
        }
        
        /* Кнопка просмотра пароля */
        .password-toggle {
            position: absolute;
            right: 24px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--dark-gray);
            font-size: 18px;
            cursor: pointer;
            z-index: 2;
        }
        
        .password-toggle:hover {
            color: var(--primary);
        }
        
        /* Кнопка входа */
        .login-btn {
            width: 100%;
            padding: 20px;
            background: var(--gradient-main);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: 10px;
            box-shadow: var(--shadow-lg);
        }
        
        .login-btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-xl);
            background: linear-gradient(135deg, var(--primary-dark), var(--accent));
        }
        
        /* Ссылки */
        .login-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid var(--gray);
        }
        
        .back-link {
            color: var(--text-light);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .back-link:hover {
            color: var(--primary);
            transform: translateX(-3px);
        }
        
        /* Демо-подсказка */
        .demo-hint {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.1), rgba(217, 119, 6, 0.05));
            padding: 20px;
            border-radius: 12px;
            margin-top: 30px;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        
        .demo-hint h4 {
            color: #F59E0B;
            font-size: 16px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .demo-hint p {
            color: var(--text-light);
            font-size: 14px;
            margin: 5px 0;
            cursor: pointer;
            padding: 5px;
            border-radius: 6px;
            transition: background 0.3s;
        }
        
        .demo-hint p:hover {
            background: rgba(245, 158, 11, 0.1);
        }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .login-card {
                padding: 40px 30px;
                margin: 20px;
                max-width: 90%;
            }
            
            .login-title {
                font-size: 32px;
            }
            
            .login-subtitle {
                font-size: 14px;
            }
        }
        
        @media (max-width: 480px) {
            .login-card {
                padding: 30px 20px;
            }
            
            .login-title {
                font-size: 28px;
            }
            
            .logo-icon {
                width: 70px;
                height: 70px;
            }
            
            .logo-icon i {
                font-size: 30px;
            }
            
            .login-links {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Плавающие элементы -->
    <div class="floating-element"></div>
    <div class="floating-element"></div>
    <div class="floating-element"></div>
    
    <!-- Карточка логина -->
    <div class="login-card">
        <!-- Заголовок -->
        <div class="login-header">
            <div class="logo-icon">
                <i class="fas fa-lock"></i>
            </div>
            <h1 class="login-title">Панель управления</h1>
            <p class="login-subtitle">Kraft Мебель • Административный доступ</p>
        </div>
        
        <!-- Сообщение об ошибке -->
        <?php if ($error): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>
        
        <!-- Форма -->
        <form method="POST" id="loginForm">
            <!-- Логин -->
            <div class="form-group">
                <label class="form-label" for="username">
                    <i class="fas fa-user"></i>
                    <span>Имя пользователя</span>
                </label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       class="form-input" 
                       required
                       placeholder="Введите ваш логин"
                       value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username'], ENT_QUOTES, 'UTF-8') : 'admin' ?>"
                       autocomplete="username"
                       autofocus>
                <div class="input-icon">
                    <i class="fas fa-user-circle"></i>
                </div>
            </div>
            
            <!-- Пароль -->
            <div class="form-group">
                <label class="form-label" for="password">
                    <i class="fas fa-key"></i>
                    <span>Пароль</span>
                </label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="form-input" 
                       required
                       placeholder="Введите ваш пароль"
                       value="<?= isset($_POST['password']) ? htmlspecialchars($_POST['password'], ENT_QUOTES, 'UTF-8') : 'admin123' ?>"
                       autocomplete="current-password">
                <button type="button" class="password-toggle" onclick="togglePassword()">
                    <i class="fas fa-eye"></i>
                </button>
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                </div>
            </div>
            
            <!-- Кнопка -->
            <button type="submit" class="login-btn">
                <i class="fas fa-sign-in-alt"></i>
                <span>Войти в систему</span>
            </button>
        </form>
        
        <!-- Демо данные -->
        <div class="demo-hint">
            <h4><i class="fas fa-info-circle"></i> Тестовые данные</h4>
            <p><strong>Логин:</strong> admin</p>
            <p><strong>Пароль:</strong> admin123</p>
        </div>
        
        <!-- Ссылки -->
        <div class="login-links">
            <a href="../index.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                <span>На главный сайт</span>
            </a>
            <div style="font-size: 13px; color: var(--dark-gray);">
                <i class="fas fa-couch"></i> Kraft Мебель
            </div>
        </div>
    </div>

    <script>
        // Показать/скрыть пароль
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.password-toggle i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                toggleIcon.className = 'fas fa-eye';
            }
        }
        
        // Автофокус
        document.getElementById('username').focus();
        
        // Анимация при отправке
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = this.querySelector('.login-btn');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Входим...</span>';
            btn.disabled = true;
        });
        
        // Копирование демо данных
        document.querySelectorAll('.demo-hint p').forEach(p => {
            p.addEventListener('click', function() {
                const text = this.innerText.replace(/^(Логин|Пароль):\s*/, '');
                const temp = document.createElement('textarea');
                temp.value = text;
                document.body.appendChild(temp);
                temp.select();
                document.execCommand('copy');
                document.body.removeChild(temp);
                
                const original = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check"></i> Скопировано';
                setTimeout(() => {
                    this.innerHTML = original;
                }, 1000);
            });
        });
    </script>
</body>
</html>