<?php
require 'db.php';
require 'functions.php';

if (!isset($_GET['id'], $_GET['type']) || !is_string($_GET['id']) || !is_string($_GET['type'])) {
    header("Location: index.php"); exit;
}

$id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$type = $_GET['type'];
if ($id === false || !in_array($type, ['movie', 'tv'], true)) {
    header("Location: index.php"); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('İstek doğrulanamadı.');
}

$userId = $_SESSION['user_id'] ?? 0;

try {
    $details = makeApiRequest("/$type/$id");
    $videos = makeApiRequest("/$type/$id/videos");

    $trailerKey = null;
    if (!empty($videos['results'])) {
        $trailers = array_filter($videos['results'], function($v) {
            return ($v['site'] ?? '') === 'YouTube' && ($v['type'] ?? '') === 'Trailer';
        });

        usort($trailers, function($a, $b) {
            return strtotime($a['published_at'] ?? '') - strtotime($b['published_at'] ?? '');
        });

        foreach ($trailers as $t) {
            if (stripos($t['name'] ?? '', 'Official') !== false) {
                $trailerKey = $t['key'] ?? null;
                break;
            }
        }

        if (!$trailerKey && !empty($trailers)) {
            $firstTrailer = reset($trailers);
            $trailerKey = $firstTrailer['key'] ?? null;
        }
    }

    $providers = makeApiRequest("/$type/$id/watch/providers");
    $flatrate = $providers['results']['TR']['flatrate'] ?? [];
    $similar = makeApiRequest("/$type/$id/similar");
} catch (RuntimeException $e) {
    error_log('Detail page TMDB request failed: ' . $e->getMessage());
    http_response_code(502);
    exit('İçerik şu anda yüklenemiyor. Lütfen daha sonra tekrar deneyin.');
}

if ($trailerKey !== null && !preg_match('/^[A-Za-z0-9_-]+$/', $trailerKey)) {
    $trailerKey = null;
}

$isFav = false;
if ($userId > 0) {
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND tmdb_id = ? AND type = ?");
    $stmt->execute([$userId, $id, $type]);
    $isFav = $stmt->fetch();

    if (isset($_POST['toggle_fav'])) {
        if ($isFav) {
            $pdo->prepare("DELETE FROM favorites WHERE user_id=? AND tmdb_id=? AND type=?")->execute([$userId, $id, $type]);
        } else {
            $t = $details['title'] ?? $details['name'] ?? '';
            $p = $details['poster_path'] ?? null;
            $r = $details['vote_average'] ?? 0;
            $pdo->prepare("INSERT INTO favorites (user_id, tmdb_id, type, title, poster_path, vote_average) VALUES (?,?,?,?,?,?)")->execute([$userId, $id, $type, $t, $p, $r]);
        }
        header("Location: detail.php?type=" . rawurlencode($type) . "&id=" . $id);
        exit;
    }
}

$backdropPath = $details['backdrop_path'] ?? '';
$bgImage = is_string($backdropPath) && preg_match('~^/[A-Za-z0-9/_-]+\.(?:jpg|jpeg|png|webp)$~i', $backdropPath)
    ? BASE_IMG_ORIGINAL . $backdropPath
    : '';
$title = $details['title'] ?? $details['name'] ?? 'İçerik bulunamadı';
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> - FLUXBOX</title>
    <style>
        body { background: #141414; color: white; font-family: 'Helvetica Neue', Arial; margin: 0; }
        
        .back-btn {
            position: absolute; top: 30px; left: 40px; z-index: 100;
            background: rgba(0,0,0,0.6); padding: 10px 20px; border-radius: 4px;
            color: white; text-decoration: none; font-weight: bold; transition: 0.3s;
            backdrop-filter: blur(5px);
        }
        .back-btn:hover { background: white; color: black; }

        .hero {
            min-height: 85vh;
            background: linear-gradient(to top, #141414, transparent 50%),
                        linear-gradient(to right, #141414 30%, transparent 60%),
                        url('<?= $bgImage ?>');
            background-size: cover; background-position: center top;
            display: flex; align-items: center; padding: 0 50px; position: relative;
        }
        .hero-content { max-width: 650px; padding-top: 80px; width: 100%; }
        .hero h1 { font-size: 60px; margin-bottom: 20px; text-shadow: 2px 2px 4px rgba(0,0,0,0.8); line-height: 1.1; }
        
        .meta-info { margin-bottom: 20px; font-weight: bold; color: #46d369; display: flex; align-items: center; gap: 15px; }
        
        .overview { 
            font-size: 18px; line-height: 1.6; color: #ddd; margin-bottom: 30px; 
            text-shadow: 1px 1px 2px black; max-width: 100%;
        }
        
        .btn-group { display: flex; flex-wrap: wrap; gap: 10px; }
        .btn { padding: 12px 30px; font-size: 18px; font-weight: bold; border-radius: 4px; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 10px; transition: 0.2s;}
        .btn:hover { opacity: 0.8; transform: scale(1.02); }
        .btn-white { background: white; color: black; }
        .btn-gray { background: rgba(109, 109, 110, 0.7); color: white; }
        
        .section { padding: 40px 50px; }
        
        .scroll-container {
            display: flex; gap: 15px; padding-bottom: 20px;
            overflow-x: auto; scroll-behavior: smooth;
        }
        .scroll-container::-webkit-scrollbar { height: 8px; }
        .scroll-container::-webkit-scrollbar-track { background: #333; border-radius: 4px; }
        .scroll-container::-webkit-scrollbar-thumb { background: #e50914; border-radius: 4px; }
        
        .card { min-width: 160px; max-width: 160px; transition: 0.3s; cursor: pointer; }
        .card img { width: 100%; border-radius: 5px; }
        .card:hover { transform: scale(1.05); }

        .video-wrapper {
            width: 80%;
            margin: 0 auto;
            position: relative;
            background: #000;
            border-radius: 10px;
            overflow: hidden;
            aspect-ratio: 16 / 9;
        }
        .video-wrapper iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        @media screen and (max-width: 768px) {
            .back-btn { top: 20px; left: 20px; padding: 8px 15px; font-size: 14px; }
            
            .hero {
                min-height: auto;
                padding: 100px 20px 40px 20px;
                background-position: center;
                align-items: flex-end;
            }
            
            .hero-content { padding-top: 0; }
            .hero h1 { font-size: 32px; margin-bottom: 10px; }
            .overview { font-size: 15px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 5; -webkit-box-orient: vertical; overflow: hidden; }
            
            .btn { width: 100%; justify-content: center; padding: 12px; margin-bottom: 5px;}
            .btn-group { width: 100%; }
            
            .section { padding: 30px 20px; }
            
            .video-wrapper { width: 100%; border-radius: 0; }
            
            #trailer { padding: 20px 0 !important; }
        }
    </style>
</head>
<body>

<a href="index.php" class="back-btn">← Geri Dön</a>

<div class="hero">
    <div class="hero-content">
        <h1><?= e($title) ?></h1>
        
        <div class="meta-info">
            <span>%<?= (int)(($details['vote_average'] ?? 0) * 10) ?> Eşleşme</span>
            <span style="color:#ddd; font-weight:normal;"><?= e(substr($details['release_date'] ?? $details['first_air_date'] ?? '', 0, 4)) ?></span>
        </div>
        
        <p class="overview"><?= e($details['overview'] ?? 'Özet bilgisi bulunmuyor.') ?></p>
        
        <div class="btn-group">
            <?php if($trailerKey): ?>
                <a href="#trailer" class="btn btn-white">▶ Fragman İzle</a>
            <?php else: ?>
                <button class="btn btn-white" disabled>Fragman Yok</button>
            <?php endif; ?>

            <?php if ($userId > 0): ?>
                <form method="POST" style="width:100% max-width:200px;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <button type="submit" name="toggle_fav" class="btn btn-gray" style="width:100%">
                        <?= $isFav ? '✔ Listemden Çıkar' : '+ Listeme Ekle' ?>
                    </button>
                </form>
            <?php else: ?>
                <a href="index.php" class="btn btn-gray">Listene eklemek için giriş yap</a>
            <?php endif; ?>
        </div>
        
        <?php if(!empty($flatrate)): ?>
            <div style="margin-top: 20px; display:flex; align-items:center; flex-wrap:wrap; gap:5px;">
                <span style="margin-right:5px; color:#ccc; font-size:14px;">Hemen İzle:</span>
                <?php foreach($flatrate as $platform): ?>
                    <img src="<?= e(BASE_IMG . ($platform['logo_path'] ?? '')) ?>" style="width:35px; border-radius:5px;" title="<?= e($platform['provider_name'] ?? '') ?>" alt="<?= e($platform['provider_name'] ?? '') ?>">
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if($trailerKey): ?>
    <div id="trailer" style="text-align:center; padding:50px; background:#141414;">
        <h3 style="margin-bottom:20px; color:#aaa;">Resmi Fragman</h3>
        <div class="video-wrapper">
            <iframe src="https://www.youtube.com/embed/<?= e($trailerKey) ?>?rel=0&modestbranding=1" title="Resmi fragman" allowfullscreen></iframe>
        </div>
    </div>
<?php endif; ?>

<?php if(!empty($similar['results'])): ?>
    <div class="section">
        <h3>Benzerleri</h3>
        <div class="scroll-container">
            <?php foreach($similar['results'] as $sim): 
                if(empty($sim['poster_path'])) continue;
                $simImg = BASE_IMG . $sim['poster_path'];
                $simType = isset($sim['title']) ? 'movie' : 'tv';
                $simTitle = $sim['title'] ?? $sim['name'] ?? '';
            ?>
                <a href="detail.php?type=<?= e($simType) ?>&id=<?= (int)$sim['id'] ?>" class="card">
                    <img src="<?= e($simImg) ?>" alt="<?= e($simTitle) ?>" loading="lazy">
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

</body>
</html>