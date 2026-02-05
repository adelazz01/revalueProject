<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $telephone = trim($_POST['telephone'] ?? '');
    $type_compte = $_POST['type_compte'] ?? '';
    $nom_entreprise = trim($_POST['nom_entreprise'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');

    $certificate = null; 
    $files_blob = null;   

    
    if (!empty($_FILES['kbis_file']) && $_FILES['kbis_file']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['kbis_file']['tmp_name'];
        $certificate = file_get_contents($tmp);
    }
    if (!empty($_FILES['rcs_file']) && $_FILES['rcs_file']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['rcs_file']['tmp_name'];
        $files_blob = file_get_contents($tmp);
    }
    if (!empty($_FILES['certificate_file']) && $_FILES['certificate_file']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['certificate_file']['tmp_name'];
        $certificate = file_get_contents($tmp);
    }

    
    if (empty($nom) || empty($prenom) || empty($email) || empty($password) || empty($type_compte)) {
        $error = "Tous les champs obligatoires doivent être remplis.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "L'adresse email n'est pas valide.";
    } elseif ($password !== $confirm_password) {
        $error = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = "Cette adresse email est déjà utilisée.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (nom, prenom, email, password, telephone, type_compte, nom_entreprise, adresse, certificate, files, is_validated) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");

            if ($stmt->execute([$nom, $prenom, $email, $password_hash, $telephone, $type_compte, $nom_entreprise, $adresse, $certificate, $files_blob])) {
                $success = "Votre compte a été créé avec succès ! Votre compte sera examiné par un administrateur si nécessaire.";
                header("refresh:2;url=login.php");
            } else {
                $error = "Une erreur est survenue lors de la création du compte.";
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
    <title>Inscription - ReValue</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ReValue</a>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="login.php">Connexion</a></li>
                <li><a href="register.php">Inscription</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div class="auth-container">
            <div class="card">
                <div class="card-header" style="text-align: center;">Créer un compte</div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Type de compte *</label>
                        <select name="type_compte" class="form-control" required id="typeCompte" onchange="toggleEntrepriseField()">
                            <option value="">Sélectionnez un type</option>
                            <option value="particulier">Particulier</option>
                            <option value="commercant">Commerçant</option>
                            <option value="technicien">Technicien</option>
                            <option value="entreprise">Entreprise (B2B)</option>
                        </select>
                    </div>

                    <div class="form-group" id="entrepriseField" style="display: none;">
                        <label>Nom de l'entreprise *</label>
                        <input type="text" name="nom_entreprise" class="form-control" placeholder="Nom de votre entreprise">
                    </div>

                    <div class="form-group">
                        <label>Nom *</label>
                        <input type="text" name="nom" class="form-control" required placeholder="Votre nom">
                    </div>

                    <div class="form-group">
                        <label>Prénom *</label>
                        <input type="text" name="prenom" class="form-control" required placeholder="Votre prénom">
                    </div>

                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" class="form-control" required placeholder="votre@email.com">
                    </div>

                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="tel" name="telephone" class="form-control" placeholder="+213 XX XX XX XX XX">
                    </div>

                    <div class="form-group">
                        <label>Adresse</label>
                        <input type="text" name="adresse" class="form-control" placeholder="Votre adresse complète">
                    </div>

                    <div class="form-group" id="rcsField" style="display:none;">
                        <label>RCS (document)</label>
                        <input type="file" name="rcs_file" accept="application/pdf,image/*" class="form-control">
                    </div>

                    <div class="form-group" id="kbisField" style="display:none;">
                        <label>KBIS (kbis)</label>
                        <input type="file" name="kbis_file" accept="application/pdf,image/*" class="form-control">
                    </div>

                    <div class="form-group" id="certificateField" style="display:none;">
                        <label>Certificat / Diplôme (technicien)</label>
                        <input type="file" name="certificate_file" accept="application/pdf,image/*" class="form-control">
                    </div>

                    <div class="form-group">
                        <label>Mot de passe *</label>
                        <input type="password" name="password" class="form-control" required placeholder="Au moins 6 caractères">
                    </div>

                    <div class="form-group">
                        <label>Confirmer le mot de passe *</label>
                        <input type="password" name="confirm_password" class="form-control" required placeholder="Retapez votre mot de passe">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">S'inscrire</button>
                </form>

                <div style="text-align: center; margin-top: 1.5rem;">
                    <p>Vous avez déjà un compte ? <a href="login.php" style="color: #2ecc71; font-weight: 500;">Se connecter</a></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleEntrepriseField() {
            const typeCompte = document.getElementById('typeCompte').value;
            const entrepriseField = document.getElementById('entrepriseField');
            const rcsField = document.getElementById('rcsField');
            const kbisField = document.getElementById('kbisField');
            const certField = document.getElementById('certificateField');
            const nomLabel = document.querySelector('label[for="nom"]') || null;

            if (typeCompte === 'commercant' || typeCompte === 'entreprise') {
                entrepriseField.style.display = 'block';
                entrepriseField.querySelector('input').required = true;
                rcsField.style.display = 'block';
                kbisField.style.display = 'block';
                certField.style.display = 'none';
            } else if (typeCompte === 'technicien') {
                entrepriseField.style.display = 'none';
                if (entrepriseField.querySelector('input')) entrepriseField.querySelector('input').required = false;
                rcsField.style.display = 'none';
                kbisField.style.display = 'none';
                certField.style.display = 'block';
            } else {
                entrepriseField.style.display = 'none';
                if (entrepriseField.querySelector('input')) entrepriseField.querySelector('input').required = false;
                rcsField.style.display = 'none';
                kbisField.style.display = 'none';
                certField.style.display = 'none';
            }

            const nomInput = document.querySelector('input[name="nom"]');
            const prenomInput = document.querySelector('input[name="prenom"]');
            const nomLabelElem = document.querySelector('label[for="nomLabel"]');
            if (typeCompte === 'entreprise') {
                if (nomInput) nomInput.placeholder = 'Owner name';
                if (prenomInput) prenomInput.placeholder = 'Owner lastname';
            } else {
                if (nomInput) nomInput.placeholder = 'Votre nom';
                if (prenomInput) prenomInput.placeholder = 'Votre prénom';
            }
        }
    </script>
</body>
</html>
