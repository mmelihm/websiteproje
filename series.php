<?php
require 'db.php';
require 'functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); exit;
}

$lists = [];
try {
    $lists['Popüler Diziler'] = makeApiRequest('/tv/popular')['results'] ?? [];
    $lists['En Çok Oy Alan Diziler'] = makeApiRequest('/tv/top_rated')['results'] ?? [];
    $lists['Bugün Yayınlananlar'] = makeApiRequest('/tv/airing_today')['results'] ?? [];
    $apiError = false;
} catch (RuntimeException $e) {
    error_log('Series page TMDB request failed: ' . $e->getMessage());
    $apiError = true;
    $lists = [];
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diziler - FLUXBOX</title>
    <style>
        body { background-color: #141414; color: #fff; font-family: 'Helvetica Neue', Arial; margin: 0; padding-bottom: 50px; }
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
        .logo { color: #e50914; font-size: 28px; font-weight: bold; }
        .nav a { margin: 0 10px; color: #ccc; font-size: 15px; transition: 0.3s; }
        .nav a:hover, .nav a.active { color: #fff; font-weight: bold; }
        
        .hamburger { display: none; font-size: 30px; cursor: pointer; color: white; }
        .side-menu, .mobile-overlay { display: none; }

        .category-title { margin: 20px 40px 10px; font-size: 20px; color: #e5e5e5; font-weight: bold; }
        .scroll-container { display: flex; gap: 10px; padding: 10px 40px 20px 40px; overflow-x: auto; scroll-behavior: smooth; }
        .scroll-container::-webkit-scrollbar { height: 8px; }
        .scroll-container::-webkit-scrollbar-track { background: #333; border-radius: 4px; }
        .scroll-container::-webkit-scrollbar-thumb { background: #e50914; border-radius: 4px; }
        .card { min-width: 200px; max-width: 200px; transition: transform 0.3s; cursor: pointer; }
        .card:hover { transform: scale(1.05); z-index: 2; }
        .card img { width: 100%; height: 300px; object-fit: cover; border-radius: 4px; }

        @media screen and (max-width: 768px) {
            header { padding: 15px 20px; }
            
            .nav, .user-menu { display: none !important; }
            
            .header-left { width: 100%; justify-content: space-between; gap: 0; }
            .hamburger { display: block; }
            .logo { width: auto; }

            .mobile-overlay {
                position: fixed; top: 0; left: 0; width: 100%; height: 100%;
                background: rgba(0,0,0,0.7);
                z-index: 9998;
                display: none; opacity: 0; transition: opacity 0.3s;
            }
            .mobile-overlay.active { display: block; opacity: 1; }

            .side-menu {
                display: flex; flex-direction: column;
                position: fixed; top: 0; right: -1000px;
                width: 280px; height: 100vh;
                background: #141414;
                border-left: 1px solid #333;
                padding: 20px;
                z-index: 9999;
                transition: right 0.3s ease-in-out;
                box-shadow: -5px 0 15px rgba(0,0,0,0.5);
            }
            .side-menu.active { right: 0; }

            .side-menu a {
                color: #ddd; text-decoration: none;
                font-size: 18px; padding: 15px 10px;
                border-bottom: 1px solid #222;
                display: block;
            }
            .side-menu a:hover { background: #222; color: white; }
            
            .close-btn { align-self: flex-end; font-size: 30px; cursor: pointer; color: #aaa; margin-bottom: 20px; }
            .user-info-mobile { color: #e50914; font-weight: bold; font-size: 18px; margin-bottom: 20px; }
        }
    </style>
</head>
<body>

<header>
    <div class="header-left">
        <a href="index.php" class="logo">FLUXBOX</a>

        <?php if(isset($_SESSION['user_id'])): ?>
            <nav class="nav">
                <a href="index.php">Ana Sayfa</a>
                <a href="series.php" class="active">Diziler</a> <a href="movies.php">Filmler</a> 
                <a href="search.php">Arama</a>
                <a href="favorites.php">Listem</a>
            </nav>
        <?php endif; ?>

        <div class="hamburger" onclick="toggleMenu()">☰</div>
    </div>
    
    <div class="user-menu">
        <?php if(isset($_SESSION['user_id'])): ?>
            <span>👤 <?= e($_SESSION['username']) ?></span>
            <form method="post" action="index.php" style="display:inline; margin-left:15px;">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <button type="submit" name="logout" style="color:#e50914; font-weight:bold; background:none; border:0; cursor:pointer;">Çıkış</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="mobile-overlay" id="overlay" onclick="toggleMenu()"></div>
    
    <div class="side-menu" id="sideMenu">
        <span class="close-btn" onclick="toggleMenu()">×</span>
        
        <?php if(isset($_SESSION['user_id'])): ?>
            <div class="user-info-mobile">
                <p>👤 <?= e($_SESSION['username']) ?></p>
            </div>
            
            <a href="index.php">🏠 Ana Sayfa</a>
            <a href="series.php">📺 Diziler</a>
            <a href="movies.php">🎬 Filmler</a>
            <a href="search.php">🔍 Arama</a>
            <a href="favorites.php">⭐ Listem</a>
            <form method="post" action="index.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <button type="submit" name="logout" class="logout-btn" style="color:#e50914; font-weight:bold; background:none; border:0; font-size:18px; padding:15px 10px; text-align:left; cursor:pointer;">Çıkış Yap</button>
            </form>
        <?php endif; ?>
    </div>
</header>

<h1 style="margin:20px 40px;">Diziler</h1>

<?php if($apiError): ?>
    <p style="margin:20px 40px; color:#aaa;">Diziler şu anda yüklenemiyor. Lütfen daha sonra tekrar deneyin.</p>
<?php endif; ?>

<?php foreach($lists as $title => $items): ?>
    <div class="category-title"><?= e($title) ?></div>
    <div class="scroll-container">
        <?php foreach($items as $item): 
            if (empty($item['id'])) continue;
            $name = $item['name'] ?? '';
            $img = !empty($item['poster_path']) ? BASE_IMG . $item['poster_path'] : "https://via.placeholder.com/200x300";
        ?>
            <a href="detail.php?type=tv&id=<?= (int)$item['id'] ?>" class="card">
                <img src="<?= e($img) ?>" alt="<?= e($name) ?>" loading="lazy">
            </a>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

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