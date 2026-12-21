<?php
require_once __DIR__ . '/connexion.php';

$message = '';
$erreur  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomEtudiant     = isset($_POST['nom-etudiant']) ? trim($_POST['nom-etudiant']) : '';
    $contactEtudiant = isset($_POST['contact-etudiant']) ? trim($_POST['contact-etudiant']) : '';
    $niveauLmd       = isset($_POST['niveau-lmd']) ? trim($_POST['niveau-lmd']) : '';
    $typeDoc         = isset($_POST['type-doc']) ? trim($_POST['type-doc']) : '';
    $matiereTitre    = isset($_POST['matiere-titre']) ? trim($_POST['matiere-titre']) : '';
    $remarques       = isset($_POST['remarques']) ? trim($_POST['remarques']) : '';

    $niveauxAutorises = array('L1', 'L2', 'L3');
    $typesAutorises   = array('cours', 'td', 'examen', 'methode');

    if ($nomEtudiant === '' || $contactEtudiant === '' || $matiereTitre === '') {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!in_array($niveauLmd, $niveauxAutorises, true)) {
        $erreur = 'Niveau LMD invalide.';
    } elseif (!in_array($typeDoc, $typesAutorises, true)) {
        $erreur = 'Type de document invalide.';
    } elseif (!isset($_FILES['fichier-doc']) || $_FILES['fichier-doc']['error'] !== UPLOAD_ERR_OK) {
        $erreur = 'Veuillez sélectionner un fichier valide.';
    } else {
        $nomOriginal = basename((string) $_FILES['fichier-doc']['name']);
        $extension   = strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION));
        $extensionsAutorisees = array('pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png');

        if (!in_array($extension, $extensionsAutorisees, true)) {
            $erreur = 'Format de fichier non autorisé (PDF, DOC, DOCX, JPG, JPEG, PNG uniquement).';
        } else {
            $dossierUpload = __DIR__ . '/uploads';
            if (!is_dir($dossierUpload) && !mkdir($dossierUpload, 0775, true)) {
                $erreur = 'Impossible de créer le dossier de stockage uploads.';
            } else {
                $fichierStocke = md5(uniqid(mt_rand(), true)) . '.' . $extension;
                $cheminCible   = $dossierUpload . '/' . $fichierStocke;

                if (!move_uploaded_file($_FILES['fichier-doc']['tmp_name'], $cheminCible)) {
                    $erreur = "Échec de l'enregistrement du fichier sur le serveur.";
                } else {
                    $sql = 'INSERT INTO contributions (
                                nom_etudiant,
                                contact_etudiant,
                                niveau_lmd,
                                type_doc,
                                matiere_titre,
                                fichier_nom_original,
                                fichier_stocke,
                                remarques
                            ) VALUES (
                                :nom_etudiant,
                                :contact_etudiant,
                                :niveau_lmd,
                                :type_doc,
                                :matiere_titre,
                                :fichier_nom_original,
                                :fichier_stocke,
                                :remarques
                            )';

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(array(
                        ':nom_etudiant'         => $nomEtudiant,
                        ':contact_etudiant'     => $contactEtudiant,
                        ':niveau_lmd'           => $niveauLmd,
                        ':type_doc'             => $typeDoc,
                        ':matiere_titre'        => $matiereTitre,
                        ':fichier_nom_original' => $nomOriginal,
                        ':fichier_stocke'       => $fichierStocke,
                        ':remarques'            => ($remarques !== '') ? $remarques : null,
                    ));

                    $message = 'Votre proposition a été enregistrée avec succès.';
                }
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
  <title>Contribuer - Portail Entraide LMD</title>
  <link rel="stylesheet" href="contribue.css">
</head>
<body>

  <!-- En-tête et navigation -->
  <header>
    <div class="container">
      <a href="index.html" class="logo">Entraide LMD</a>
      <nav aria-label="Navigation principale">
        <ul>
          <li><a href="index.html">Accueil</a></li>
          <li><a href="cours.html">Cours &amp; Annales</a></li>
          <li><a href="revision.html">Révisions &amp; Méthode</a></li>
          <li><a href="contribuer.php" class="actif">Contribuer</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <!-- Contenu principal -->
  <main class="container">
    <h1>Proposer un document ou une correction</h1>
    <p class="intro-page">
      Partagez vos résumés de cours, corrigés de travaux dirigés ou annales d'examens afin d'aider vos camarades de promotion et les niveaux suivants.
    </p>

    <div class="grille-contribution">
      <!-- Colonne 1 : Charte de partage -->
      <section class="carte-charte" aria-labelledby="titre-charte">
        <h2 id="titre-charte">Charte de partage</h2>
        <ul class="liste-charte">
          <li><strong>Lisibilité :</strong> privilégiez le format PDF, des textes nets ou des photos bien éclairées et orientées à l'endroit.</li>
          <li><strong>Fiabilité :</strong> indiquez le niveau (L1, L2, L3), la matière, l'année académique et précisez si le document est un brouillon ou un corrigé vérifié.</li>
          <li><strong>Respect &amp; entraide :</strong> publiez des supports utiles à l'apprentissage collectif, sans contenu offensant ni hors sujet.</li>
          <li><strong>Relecture :</strong> chaque document proposé est vérifié avant d'être ajouté dans la rubrique <em>Cours &amp; Annales</em>.</li>
        </ul>
      </section>

      <!-- Colonne 2 : Formulaire de proposition -->
      <section class="carte-formulaire" aria-labelledby="titre-formulaire">
        <h2 id="titre-formulaire">Formulaire de soumission</h2>

        <?php if ($erreur !== ''): ?>
          <p><?php echo htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php if ($message !== ''): ?>
          <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <form action="contribuer.php" method="post" enctype="multipart/form-data" class="formulaire-doc">
          <div class="champ-groupe">
            <label for="nom-etudiant">Nom complet (ou pseudo étudiant)</label>
            <input type="text" id="nom-etudiant" name="nom-etudiant" placeholder="Ex. Jean Mukendi" required>
          </div>

          <div class="champ-groupe">
            <label for="contact-etudiant">E-mail ou téléphone / WhatsApp</label>
            <input type="text" id="contact-etudiant" name="contact-etudiant" placeholder="Ex. nom@exemple.com ou +243..." required>
          </div>

          <div class="ligne-double">
            <div class="champ-groupe">
              <label for="niveau-lmd">Niveau LMD</label>
              <select id="niveau-lmd" name="niveau-lmd" required>
                <option value="">-- Choisir --</option>
                <option value="L1">Licence 1 (L1)</option>
                <option value="L2">Licence 2 (L2)</option>
                <option value="L3">Licence 3 (L3)</option>
              </select>
            </div>

            <div class="champ-groupe">
              <label for="type-doc">Type de document</label>
              <select id="type-doc" name="type-doc" required>
                <option value="">-- Choisir --</option>
                <option value="cours">Résumé de cours</option>
                <option value="td">TD / Exercice corrigé</option>
                <option value="examen">Annale d'examen</option>
                <option value="methode">Fiche méthodologique</option>
              </select>
            </div>
          </div>

          <div class="champ-groupe">
            <label for="matiere-titre">Matière et titre du document</label>
            <input type="text" id="matiere-titre" name="matiere-titre" placeholder="Ex. Comptabilité Analytique — Exercice sur coûts complets" required>
          </div>

          <div class="champ-groupe">
            <label for="fichier-doc">Fichier à joindre (PDF, DOC, DOCX ou image)</label>
            <input type="file" id="fichier-doc" name="fichier-doc" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
          </div>

          <div class="champ-groupe">
            <label for="remarques">Précisions utiles (optionnel)</label>
            <textarea id="remarques" name="remarques" rows="3" placeholder="Ex. Session de juin 2026, corrigé relu en groupe..."></textarea>
          </div>

          <button type="submit" class="btn">Envoyer la proposition</button>
        </form>
      </section>
    </div>
  </main>

  <!-- Pied de page -->
  <footer>
    <p>&copy; 2026 Portail d'Entraide Étudiante — Partage libre entre étudiants.</p>
  </footer>

</body>
</html>
