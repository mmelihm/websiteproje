<?php
require 'db.php';
require 'functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('İstek doğrulanamadı.');
}

if (isset($_POST['logout'])) {
    $_SESSION = [];
    session_destroy();
    header("Location: index.php");
    exit;
}

if (isset($_POST['login'])) {
    $userInput = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';
    $user = is_string($userInput) ? trim($userInput) : '';
    $pass = is_string($pass) ? $pass : '';
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$user]);
    $u = $stmt->fetch();
    if ($u && password_verify($pass, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['username'] = $u['username'];
        unset($_SESSION['csrf_token']);
        csrfToken();
        header("Location: index.php"); exit;
    } else { $error = "Hatalı bilgi."; }
}

if (isset($_POST['register'])) {
    $userInput = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $user = is_string($userInput) ? trim($userInput) : '';
    $password = is_string($password) ? $password : '';
    $usernameLength = preg_match_all('/./us', $user);
    $passwordLength = preg_match_all('/./us', $password);
    if ($user === '' || $usernameLength === false || $usernameLength > 50 || $passwordLength === false || $passwordLength < 8) {
        $error = "Kullanıcı adı 1-50 karakter, şifre en az 8 karakter olmalıdır.";
    } else {
        $pass = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $stmt->execute([$user, $pass]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['username'] = $user;
            unset($_SESSION['csrf_token']);
            csrfToken();
            header("Location: index.php"); exit;
        } catch (PDOException $e) {
            error_log('Account registration failed: ' . $e->getMessage());
            $error = $e->getCode() === '23000'
                ? "Bu kullanıcı adı zaten kullanılıyor."
                : "Kayıt şu anda oluşturulamıyor.";
        }
    }
}

$lists = [];
try {
    if (isset($_SESSION['user_id'])) {
        $lists['Gündemdekiler'] = makeApiRequest('/trending/all/day')['results'] ?? [];
        $lists['Popüler Filmler'] = makeApiRequest('/movie/popular')['results'] ?? [];
        $lists['Popüler Diziler'] = makeApiRequest('/tv/popular')['results'] ?? [];
    } else {
        $lists['Trend Olanlar'] = makeApiRequest('/trending/all/week')['results'] ?? [];
    }
    $apiError = false;
} catch (RuntimeException $e) {
    error_log('Home page TMDB request failed: ' . $e->getMessage());
    $apiError = true;
    $lists = [];
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ana Sayfa - FLUXBOX</title>
    <style>
        body { background-color: #141414; color: #fff; font-family: 'Helvetica Neue', Arial; margin: 0; padding-bottom: 50px; overflow-x: hidden; }
        a { text-decoration: none; color: white; }
        
        header { 
            padding: 15px 40px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            background: #000; 
            position: sticky; 
            top: 0; 
            z-index: 1000;
            box-shadow: 0 4px 10px rgba(0,0,0,0.8);
        }
        
        .header-left { display: flex; align-items: center; gap: 20px; }
        .logo { color: #e50914; font-size: 28px; font-weight: bold; z-index: 1001; }
        
        .nav a { margin: 0 10px; color: #ccc; font-size: 15px; transition: 0.3s; }
        .nav a:hover, .nav a.active { color: #fff; font-weight: bold; }
        
        .hamburger { display: none; }
        .side-menu { display: none; } 
        .mobile-overlay { display: none; }

        .category-title { margin: 20px 40px 10px; font-size: 20px; color: #e5e5e5; font-weight: bold; }
        .scroll-container { display: flex; gap: 10px; padding: 10px 40px 20px 40px; overflow-x: auto; scroll-behavior: smooth; }
        .scroll-container::-webkit-scrollbar { height: 8px; }
        .scroll-container::-webkit-scrollbar-track { background: #333; border-radius: 4px; }
        .scroll-container::-webkit-scrollbar-thumb { background: #e50914; border-radius: 4px; }
        .card { min-width: 200px; max-width: 200px; transition: transform 0.3s; cursor: pointer; }
        .card:hover { transform: scale(1.05); z-index: 2; }
        .card img { width: 100%; height: 300px; object-fit: cover; border-radius: 4px; }

        .auth-overlay { height: 90vh; display: flex; justify-content: center; align-items: center; background: url('https://assets.nflxext.com/ffe/siteui/vlv3/f841d4c7-10e1-40af-bcae-07a3f8dc141a/f6d7434e-d6de-4185-a6d4-c77a2d08737b/TR-tr-20220502-popsignuptwoweeks-perspective_alpha_website_medium.jpg') center/cover; }
        .auth-box { background: rgba(0,0,0,0.85); padding: 50px; width: 350px; border-radius: 5px; }
        .auth-box input { width: 100%; padding: 12px; margin-bottom: 15px; background: #333; border: none; color: white; border-radius: 4px; box-sizing: border-box; }
        .btn-red { background: #e50914; color: white; padding: 10px; width: 100%; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }

        @media screen and (max-width: 768px) {
            
            .nav { display: none !important; }
            .user-menu { display: none !important; }
            
            header { padding: 15px 20px; justify-content: space-between; }
            .header-left { width: 100%; justify-content: space-between; gap: 0; }
            .logo { width: auto; font-size: 24px; }
            
            .hamburger { 
                display: block !important; 
                font-size: 30px; 
                cursor: pointer; 
                color: white; 
            }

            .mobile-overlay {
                position: fixed; top: 0; left: 0; width: 100%; height: 100%;
                background: rgba(0,0,0,0.7);
                z-index: 9998;
                display: none; 
                opacity: 0; transition: opacity 0.3s;
            }
            .mobile-overlay.active { display: block; opacity: 1; }

            .side-menu {
                display: flex !important;
                flex-direction: column;
                position: fixed; 
                top: 0; 
                right: -1000px !important;
                width: 280px; height: 100vh;
                background: #141414;
                border-left: 1px solid #333;
                padding: 20px;
                z-index: 9999;
                transition: right 0.3s ease-in-out;
                box-shadow: -5px 0 15px rgba(0,0,0,0.5);
            }
            
            .side-menu.active { right: 0 !important; }

            .side-menu a {
                color: #ddd; text-decoration: none;
                font-size: 18px; padding: 15px 10px;
                border-bottom: 1px solid #222;
                display: block;
            }
            .side-menu a:hover { background: #222; color: white; }
            
            .close-btn { align-self: flex-end; font-size: 30px; cursor: pointer; color: #aaa; margin-bottom: 20px; }
            .user-info-mobile { color: #e50914; font-weight: bold; font-size: 18px; margin-bottom: 20px; }
            .logout-btn { color: #e50914 !important; font-weight: bold; margin-top: auto; border: none; background: none; font-size: 18px; padding: 15px 10px; text-align: left; cursor: pointer; }
            
            .grid { grid-template-columns: repeat(2, 1fr); gap: 10px; padding: 10px; }
            .scroll-container { padding: 10px; }
            .card { min-width: 140px; max-width: 140px; }
            .card img { height: 210px; }
        }
    </style>
</head>
<body>

<header>
    <div class="header-left">
        <a href="index.php" class="logo">FLUXBOX</a>
        
        <?php if(isset($_SESSION['user_id'])): ?>
            <nav class="nav">
                <a href="index.php" class="active">Ana Sayfa</a>
                <a href="series.php">Diziler</a> 
                <a href="movies.php">Filmler</a> 
                <a href="search.php">Arama</a>
                <a href="favorites.php">Listem</a>
            </nav>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['user_id'])): ?>
            <div class="hamburger" onclick="toggleMenu()">☰</div>
        <?php endif; ?>
    </div>
    
    <div class="user-menu">
        <?php if(isset($_SESSION['user_id'])): ?>
            <span>👤 <?= e($_SESSION['username']) ?></span>
            <form method="post" style="display:inline; margin-left:15px;">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <button type="submit" name="logout" style="color:#e50914; font-weight:bold; background:none; border:0; cursor:pointer;">Çıkış</button>
            </form>
        <?php else: ?>
            <a href="index.php" style="font-weight:bold;">Giriş Yap</a>
        <?php endif; ?>
    </div>
</header>

<?php if(!isset($_SESSION['user_id'])): ?>
    <div class="auth-overlay">
        <div class="auth-box">
            <h2>Hoş Geldiniz</h2>
            <?php if(isset($error)): ?><p style="color:orange"><?= e($error) ?></p><?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="text" name="username" placeholder="Kullanıcı Adı" required>
                <input type="password" name="password" placeholder="Şifre" required>
                <button type="submit" name="login" class="btn-red">Giriş Yap</button>
                <button type="submit" name="register" class="btn-red" style="background:#333; margin-top:10px;">Kayıt Ol</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <?php if($apiError): ?>
        <p style="padding:20px 40px; color:#aaa;">İçerikler şu anda yüklenemiyor. Lütfen daha sonra tekrar deneyin.</p>
    <?php endif; ?>
    <?php foreach($lists as $title => $items): ?>
        <div class="category-title"><?= e($title) ?></div>
        <div class="scroll-container">
            <?php foreach($items as $item): 
                if (empty($item['id'])) continue;
                $name = $item['title'] ?? $item['name'] ?? '';
                $img = !empty($item['poster_path']) ? BASE_IMG . $item['poster_path'] : "https://via.placeholder.com/200x300";
                $type = isset($item['title']) ? 'movie' : 'tv';
            ?>
                <a href="detail.php?type=<?= e($type) ?>&id=<?= (int)$item['id'] ?>" class="card">
                    <img src="<?= e($img) ?>" alt="<?= e($name) ?>" loading="lazy">
                </a>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php if(isset($_SESSION['user_id'])): ?>
<div class="mobile-overlay" id="overlay" onclick="toggleMenu()"></div>

    <div class="side-menu" id="sideMenu">
        <span class="close-btn" onclick="toggleMenu()">×</span>
        
        <div class="user-info-mobile">
            <p>👤 <?= e($_SESSION['username']) ?></p>
        </div>
        
        <a href="index.php">🏠 Ana Sayfa</a>
        <a href="series.php">📺 Diziler</a>
        <a href="movies.php">🎬 Filmler</a>
        <a href="search.php">🔍 Arama</a>
        <a href="favorites.php">⭐ Listem</a>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <button type="submit" name="logout" class="logout-btn">Çıkış Yap</button>
        </form>
    </div>
<?php endif; ?>

<script>
    function toggleMenu() {
        const menu = document.getElementById('sideMenu');
        const overlay = document.getElementById('overlay');
        menu.classList.toggle('active');
        overlay.classList.toggle('active');
    }
</script>

</body>
</html>