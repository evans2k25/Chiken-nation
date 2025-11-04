<?php
// carte.php

$host = 'localhost';
$dbname = 'Chicken';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données.");
}

// Récupérer l'ID depuis l'URL
$id_adherent = $_GET['id_adherent'] ?? null;
if (!$id_adherent) {
    die("ID d’adhérent manquant.");
}

// Récupérer les données de l’adhérent
$stmt = $pdo->prepare("SELECT * FROM adherent WHERE id_adherent = ?");
$stmt->execute([$id_adherent]);
$adherent = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$adherent) {
    die("Adhérent non trouvé.");
}

// Calculer la date d’expiration : 1 an à partir de la date d’adhésion (ou aujourd’hui si non définie)
$date_adhesion = $adherent['date_adhesion'] ?? date('Y-m-d');
$adherent['date_expiration'] = date('d F Y', strtotime($date_adhesion . ' +1 year'));
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carte de la Nation – Chicken Nation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    :root {
        --orange-primary: #ff6900;
        --orange-light: #ff8f33;
        --dark-gray: #333333;
        --white: #ffffff;
    }

    body {
        background: #fff;
        font-family: 'Segoe UI', Arial, sans-serif;
        padding: 20px;
        margin: 0;
    }

    .carte {
        width: 500px;
        height: 300px;
        background: white;
        border: 2px solid var(--orange-primary);
        border-radius: 12px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        margin: 0 auto;
        background-color: #fff;
    }

    .header {
        background: var(--orange-primary);
        color: white;
        padding: 10px 20px;
        text-align: center;
        font-weight: bold;
        font-size: 1.2rem;
        position: relative;
        z-index: 2;
    }

    .logo {
        position: absolute;
        top: 10px;
        right: 15px;
        width: 80px;
        height: auto;
        z-index: 3;
    }

    .numero {
        background: var(--orange-primary);
        color: white;
        padding: 8px 15px;
        border-radius: 4px;
        font-weight: bold;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 15px 20px;
        z-index: 2;
        position: relative;
    }

    .info {
        padding: 20px;
        position: relative;
        z-index: 2;
    }

    .info h3 {
        margin: 5px 0;
        font-weight: bold;
        font-size: 1.4rem;
        color: var(--dark-gray);
    }

    .info p {
        margin: 5px 0;
        font-size: 1.2rem;
        color: var(--dark-gray);
    }

    .reduction {
        font-size: 2.5rem;
        font-weight: bold;
        color: var(--orange-primary);
        margin: 15px 0;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
    }

    .validite {
        font-size: 0.9rem;
        color: #666;
        margin-top: 10px;
    }

    .photo-container {
        position: absolute;
        top: 60px;
        right: 20px;
        width: 120px;
        height: 160px;
        border: 3px solid var(--orange-primary);
        border-radius: 8px;
        overflow: hidden;
        background: white;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .photo-container img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .footer {
        position: absolute;
        bottom: 10px;
        left: 0;
        right: 0;
        text-align: center;
        font-size: 0.8rem;
        color: #888;
        z-index: 2;
    }
    </style>
</head>

<body>

    <div class="carte">

        <!-- En-tête -->
        <div class="header">
            CARTE DE LA NATION
        </div>

        <!-- Logo Chicken Nation -->
        <img src="https://i.imgur.com/7vQZ3zP.png" alt="Chicken Nation" class="logo">

        <!-- Numéro de carte -->
        <div class="numero">
            <span>N°</span>
            <span><?= htmlspecialchars($adherent['id_adherent']) ?></span>
        </div>

        <!-- Photo -->
        <div class="photo-container">
            <?php
            $photo = $adherent['photo'] ?? '';
            $photoPath = trim($photo);
            if ($photoPath && file_exists(__DIR__ . DIRECTORY_SEPARATOR . $photoPath)): ?>
            <img src="<?= htmlspecialchars($photoPath) ?>" alt="Photo de profil">
            <?php else: ?>
            <div
                style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; background:#eee; font-size:1.5rem;">
                <?= strtoupper(substr($adherent['prenom'] ?? '', 0, 1) . substr($adherent['nom'] ?? '', 0, 1)) ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Informations -->
        <div class="info">
            <h3><?= htmlspecialchars(($adherent['prenom'] ?? '') . ' ' . ($adherent['nom'] ?? '')) ?></h3>
            <p>DIT <strong><?= htmlspecialchars($adherent['surnom'] ?? '') ?></strong></p>
            <div class="reduction">Jusqu’à -20%</div>
            <div class="validite">
                Sur tous les menus dans nos restaurants.<br>
                Cette carte est <strong>valable jusqu’au <?= htmlspecialchars($adherent['date_expiration']) ?></strong>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            © 2025 Chicken Nation — Tous droits réservés
        </div>

    </div>

</body>

</html>