<?php
require 'db.php';
require 'functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$query = "";
$results = [];
$title = "En Çok Arananlar"; 

if (isset($_GET['q']) && !empty(trim($_GET['q']))) {
    $query = trim($_GET['q']);
    $title = "Arama Sonuçları: " . htmlspecialchars($query);
    
    $data = makeApiRequest('/search/multi', ['query' => $query]);
    $results = $data['results'];
} else {
    $data = makeApiRequest('/trending/all/week');
    $results = $data['results'];
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arama - FLUXBOX</title>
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

        .search-container { padding: 40px 0; text-align: center; background: linear-gradient(to bottom, #000, #141414); }
        .search-box { position: relative; max-width: 600px; margin: 0 auto; width: 90%; }
        .search-box input {
            width: 100%; padding: 15px 50px 15px 20px;
            font-size: 18px; background-color: #333; border: 1px solid #444;
            color: white; border-radius: 4px; box-sizing: border-box; outline: none;
        }
        .search-box input:focus { background-color: #444; border-color: #fff; }
        .search-btn {
            position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: #aaa; cursor: pointer; font-size: 20px;
        }
        .search-btn:hover { color: white; }

        .container { padding: 20px 40px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 25px; }
        .card { background: #1f1f1f; transition: transform 0.3s; cursor: pointer; border-radius: 4px; overflow: hidden; }
        .card:hover { transform: scale(1.05); z-index: 2; }
        .card img { width: 100%; height: 270px; object-fit: cover; }
        .info { padding: 10px; }
        .card-title { font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #ccc; }

        @media screen and (max-width: 768px) {
            header { padding: 15px 20px; }
            .nav, .user-menu { display: none !important; }
            .header-left { width: 100%; justify-content: space-between; gap: 0; }
            .hamburger { display: block; }
            .logo { width: auto; }
            
            .container { padding: 20px; }
            .grid { grid-template-columns: repeat(2, 1fr); gap: 15px; }
            .card img { height: 200px; }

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

        <nav class="nav">
            <a href="index.php">Ana Sayfa</a>
            <a href="series.php">Diziler</a> 
            <a href="movies.php">Filmler</a> 
            <a href="search.php" class="active">Arama</a> <a href="favorites.php">Listem</a>
        </nav>

        <div class="hamburger" onclick="toggleMenu()">☰</div>
    </div>
    
    <div class="user-menu">
        <span>👤 <?= $_SESSION['username'] ?></span>
        <a href="index.php?logout=1" style="color:#e50914; margin-left:15px; font-weight:bold;">Çıkış</a>
    </div>

    <div class="mobile-overlay" id="overlay" onclick="toggleMenu()"></div>
    
    <div class="side-menu" id="sideMenu">
        <span class="close-btn" onclick="toggleMenu()">×</span>
        
        <div class="user-info-mobile">
            <p>👤 <?= $_SESSION['username'] ?></p>
        </div>
        
        <a href="index.php">🏠 Ana Sayfa</a>
        <a href="series.php">📺 Diziler</a>
        <a href="movies.php">🎬 Filmler</a>
        <a href="search.php">🔍 Arama</a>
        <a href="favorites.php">⭐ Listem</a>
        <a href="index.php?logout=1" style="color:#e50914; font-weight:bold;">Çıkış Yap</a>
    </div>
</header>

<div class="search-container">
    <div class="search-box">
        <form action="search.php" method="GET">
            <input type="text" name="q" placeholder="Film, dizi veya oyuncu ara..." value="<?= htmlspecialchars($query) ?>" autocomplete="off">
            <button type="submit" class="search-btn">🔍</button>
        </form>
    </div>
</div>

<div class="container">
    <h2 style="color:#aaa; font-weight:normal; margin-bottom:20px;"><?= $title ?></h2>
    
    <?php if(empty($results)): ?>
        <p style="color:#666; font-size:18px;">Sonuç bulunamadı.</p>
    <?php else: ?>
        <div class="grid">
            <?php foreach($results as $item):
                if (isset($item['media_type']) && $item['media_type'] == 'person') continue;
                if (empty($item['poster_path'])) continue;

                $name = $item['title'] ?? $item['name'];
                $img = BASE_IMG . $item['poster_path'];
                $type = $item['media_type'] ?? (isset($item['title']) ? 'movie' : 'tv');
            ?>
                <a href="detail.php?type=<?= $type ?>&id=<?= $item['id'] ?>" class="card">
                    <img src="<?= $img ?>">
                    <div class="info">
                        <div class="card-title"><?= $name ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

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