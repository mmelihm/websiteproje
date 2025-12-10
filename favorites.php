<?php
require 'db.php';
require 'functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM favorites WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$favs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listem - FLUXBOX</title>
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

        .container { padding: 20px 40px; }
        .grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); 
            gap: 25px; 
        }

        .card { 
            background: #1f1f1f; 
            transition: transform 0.3s; 
            cursor: pointer; 
            border-radius: 4px; 
            overflow: hidden; 
            position: relative;
        }
        .card:hover { transform: scale(1.05); z-index: 2; }
        .card img { width: 100%; height: 270px; object-fit: cover; }
        
        .info { padding: 10px; text-align: center; font-size: 14px; color: #ccc; }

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
            <a href="search.php">Arama</a>
            <a href="favorites.php" class="active">Listem</a> </nav>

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

<div class="container">
    <h2 style="margin-bottom: 20px;">Listem</h2>

    <?php if(empty($favs)): ?>
        <p style="color:#aaa; font-size: 18px;">Listeniz henüz boş. Sevdiğiniz içerikleri eklemeye başlayın.</p>
    <?php else: ?>
        <div class="grid">
            <?php foreach($favs as $f):
                $imgUrl = "https://image.tmdb.org/t/p/w500" . $f['poster_path'];
            ?>
                <a href="detail.php?type=<?= $f['type'] ?>&id=<?= $f['tmdb_id'] ?>" class="card">
                    <img src="<?= $imgUrl ?>">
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