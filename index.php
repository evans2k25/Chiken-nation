<?php
// index.php

// === CONFIGURATION ===
$uploadDir = 'uploads/';
$maxFileSize = 2 * 1024 * 1024; // 2 Mo

// === CONNEXION BDD ===
$host = 'localhost';
$dbname = 'Chicken';
$dbuser = 'root';   // adapte selon ton serveur
$dbpass = '';       // souvent vide en local

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur BDD : " . htmlspecialchars($e->getMessage()));
}

// === TRAITEMENT DU FORMULAIRE ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $surnom = trim($_POST['surnom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $universite = '';

    // Gérer l’université
    if (!empty($_POST['autre_universite'])) {
        $universite = trim($_POST['autre_universite']);
    } else {
        $universite = trim($_POST['universite'] ?? '');
    }

    // Validation
    if (empty($nom) || empty($prenom) || empty($surnom) || empty($email) || empty($universite)) {
        $errors[] = "Tous les champs obligatoires doivent être remplis.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L’adresse email est invalide.";
    }

    // Gestion de la photo
    $photoFilename = null;
    if (empty($errors) && isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['photo'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
        $fileType = mime_content_type($file['tmp_name']);

        if (!in_array($fileType, $allowedTypes)) {
            $errors[] = "Format de photo non autorisé. Seuls JPG et PNG sont acceptés.";
        } elseif ($file['size'] > $maxFileSize) {
            $errors[] = "La photo ne doit pas dépasser 2 Mo.";
        } else {
            // Créer le dossier uploads si nécessaire
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            // Générer un nom unique
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $photoFilename = 'photo_' . uniqid() . '.' . strtolower($ext);
            $targetPath = $uploadDir . $photoFilename;

            if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                $errors[] = "Erreur lors de l’upload de la photo.";
            }
        }
    }

    // Si pas d’erreur, enregistrer en BDD
    if (empty($errors)) {
        $id_adherent = 'CN' . date('Ymd') . sprintf('%05d', rand(1, 99999));

        try {
            $sql = "INSERT INTO adherent (id_adherent, nom, prenom, surnom, email, universite, photo) 
                    VALUES (:id_adherent, :nom, :prenom, :surnom, :email, :universite, :photo)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_adherent' => $id_adherent,
                ':nom' => $nom,
                ':prenom' => $prenom,
                ':surnom' => $surnom,
                ':email' => $email,
                ':universite' => $universite,
                ':photo' => $photoFilename
            ]);

            // Rediriger vers la carte
            header("Location: carte.php?id_adherent=" . urlencode($id_adherent));
            exit;
        } catch (Exception $e) {
            $errors[] = "Erreur d’enregistrement : veuillez réessayer.";
            // Optionnel : supprimer la photo si l’insertion échoue
            if ($photoFilename && file_exists($uploadDir . $photoFilename)) {
                unlink($uploadDir . $photoFilename);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carte de la Nation – Adhésion</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    :root {
        --orange-primary: #ff6900;
        --orange-light: #ff8f33;
        --dark-gray: #333333;
        --gray-light: #f5f5f5;
        --white: #ffffff;
    }

    body {
        background-color: var(--gray-light);
        color: var(--dark-gray);
        font-family: Arial, sans-serif;
    }

    header {
        height: 220px;
        background: url('assets/chickenLogo.png') no-repeat center center;
        background-size: cover;
    }

    .form-container {
        background: var(--white);
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    h2 {
        color: var(--orange-primary);
    }

    .form-control,
    .form-select {
        border: 1px solid #ccc;
        padding: 10px;
        font-size: 16px;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: var(--orange-primary);
        box-shadow: 0 0 0 0.25rem rgba(255, 105, 0, 0.25);
    }

    .form-control-file-wrapper {
        border: 2px dashed #ddd;
        border-radius: 8px;
        padding: 16px;
        text-align: center;
        background-color: #fafafa;
    }

    .form-control-file-wrapper:hover {
        border-color: var(--orange-primary);
        background-color: #fff8f0;
    }

    .btn-primary {
        background-color: var(--orange-primary);
        border-color: var(--orange-primary);
        font-weight: bold;
        padding: 12px;
        font-size: 16px;
    }

    .btn-primary:hover {
        background-color: var(--orange-light);
        border-color: var(--orange-light);
    }

    footer {
        text-align: center;
        padding: 15px;
        color: #555;
        font-size: 14px;
    }

    #autre-universite-field {
        display: none;
    }
    </style>
</head>

<body>

    <header></header>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="form-container p-4 p-md-5">
                    <h2 class="text-center mb-4">Créer ma carte d’adhésion</h2>

                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <input type="text" name="nom" class="form-control" placeholder="Nom"
                                value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <input type="text" name="prenom" class="form-control" placeholder="Prénom"
                                value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <input type="text" name="surnom" class="form-control" placeholder="Surnom"
                                value="<?= htmlspecialchars($_POST['surnom'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <input type="email" name="email" class="form-control" placeholder="Email"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Photo de profil (facultatif)</label>
                            <div class="form-control-file-wrapper">
                                <input type="file" name="photo" id="photo" class="form-control"
                                    accept="image/jpeg,image/png,image/jpg">
                                <small class="text-muted">Formats acceptés : JPG, PNG (max 2 Mo)</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="universite" class="form-label fw-bold">MON UNIVERSITÉ :</label>
                            <select name="universite" id="universite" class="form-select"
                                <?= !empty($_POST['autre_universite'] ?? '') ? 'disabled' : '' ?>>
                                <option value="">-- Sélectionnez votre université --</option>
                                <option value="Université de Yaoundé I"
                                    <?= (($_POST['universite'] ?? '') === 'Université de Yaoundé I') ? 'selected' : '' ?>>
                                    Université de Yaoundé I</option>
                                <option value="Université de Yaoundé II"
                                    <?= (($_POST['universite'] ?? '') === 'Université de Yaoundé II') ? 'selected' : '' ?>>
                                    Université de Yaoundé II</option>
                                <option value="Université de Douala"
                                    <?= (($_POST['universite'] ?? '') === 'Université de Douala') ? 'selected' : '' ?>>
                                    Université de Douala</option>
                                <option value="Université de Dschang"
                                    <?= (($_POST['universite'] ?? '') === 'Université de Dschang') ? 'selected' : '' ?>>
                                    Université de Dschang</option>
                                <option value="Université de Ngaoundéré"
                                    <?= (($_POST['universite'] ?? '') === 'Université de Ngaoundéré') ? 'selected' : '' ?>>
                                    Université de Ngaoundéré</option>
                                <option value="Autre"
                                    <?= (($_POST['universite'] ?? '') === 'Autre') ? 'selected' : '' ?>>Autre</option>
                            </select>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="autre-universite-check"
                                <?= !empty($_POST['autre_universite'] ?? '') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="autre-universite-check">
                                Mon université n’est pas sur la liste
                            </label>
                        </div>

                        <div id="autre-universite-field" class="mb-3">
                            <input type="text" name="autre_universite" class="form-control"
                                placeholder="Veuillez indiquer votre université"
                                value="<?= htmlspecialchars($_POST['autre_universite'] ?? '') ?>">
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Générer ma carte</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <footer class="mt-5">
        © 2025 Chicken Nation — Tous droits réservés
    </footer>

    <script>
    document.getElementById('autre-universite-check').addEventListener('change', function() {
        const field = document.getElementById('autre-universite-field');
        const select = document.getElementById('universite');
        if (this.checked) {
            field.style.display = 'block';
            select.setAttribute('disabled', 'disabled');
            select.value = '';
        } else {
            field.style.display = 'none';
            select.removeAttribute('disabled');
        }
    });
    // Rétablir l'état au chargement si déjà rempli
    if (document.getElementById('autre-universite-field').querySelector('input').value) {
        document.getElementById('autre-universite-check').checked = true;
        document.getElementById('autre-universite-field').style.display = 'block';
        document.getElementById('universite').setAttribute('disabled', 'disabled');
    }
    </script>
</body>

</html>