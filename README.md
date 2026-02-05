# EcoShare - Plateforme Anti-Gaspillage et Économie Circulaire

Projet développé pour le hackathon - Une plateforme complète pour lutter contre le gaspillage alimentaire et promouvoir l'économie circulaire.

## 🎯 Fonctionnalités

### Pour les Commerçants (Boulangers, Magasins de légumes, etc.)
- ✅ Publier des annonces pour les invendus alimentaires
- ✅ Fixer des prix réduits pour éviter le gaspillage
- ✅ Gérer leurs annonces (modifier, supprimer, marquer comme vendu)
- ✅ Recevoir des messages de clients intéressés
- ✅ Statistiques de ventes

### Pour les Particuliers
- ✅ Récupérer des produits alimentaires à prix réduit
- ✅ Publier des annonces pour machines cassées (vente ou réparation)
- ✅ Trouver des techniciens pour réparer leurs appareils
- ✅ Géolocalisation et itinéraire vers les points de récupération
- ✅ Messagerie privée avec les commerçants/techniciens

### Pour les Techniciens
- ✅ Accéder aux demandes de réparation
- ✅ Contacter les particuliers via messagerie privée
- ✅ Négocier les prix de réparation
- ✅ Développer leur activité

### Pour les Entreprises (B2B)
- ✅ Interface spécifique pour les entreprises
- ✅ Vendre leurs déchets valorisables à d'autres entreprises
- ✅ Marché B2B avec filtres avancés
- ✅ Négociation directe entre entreprises

## 🛠️ Technologies Utilisées

- **Backend**: PHP 7.4+
- **Base de données**: MySQL
- **Frontend**: HTML5, CSS3 (fichier externe)
- **API**: Google Maps API (géolocalisation et itinéraire)
- **Architecture**: MVC simplifié

## 📋 Prérequis

- PHP 7.4 ou supérieur
- MySQL 5.7 ou supérieur
- Serveur web (Apache/Nginx) ou XAMPP/WAMP
- Clé API Google Maps

## 🚀 Installation

### 1. Cloner ou télécharger le projet

```bash
git clone [votre-repo]
cd ecoshare
```

### 2. Configuration de la base de données

Créez une base de données MySQL et importez le fichier `database.sql` :

```bash
mysql -u root -p
CREATE DATABASE hackathon_antigaspi;
USE hackathon_antigaspi;
SOURCE database.sql;
```

### 3. Configuration de l'application

Ouvrez le fichier `config.php` et modifiez les paramètres de connexion :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'hackathon_antigaspi');
define('DB_USER', 'votre_utilisateur');
define('DB_PASS', 'votre_mot_de_passe');
```

### 4. Configuration de Google Maps API

1. Obtenez une clé API Google Maps sur https://console.cloud.google.com/
2. Activez les APIs suivantes :
   - Maps JavaScript API
   - Places API
   - Geocoding API
3. Dans `config.php`, remplacez :

```php
define('GOOGLE_MAPS_API_KEY', 'VOTRE_CLE_API_GOOGLE_MAPS');
```

### 5. Créer le dossier uploads

```bash
mkdir uploads
chmod 777 uploads
```

### 6. Démarrer le serveur

**Avec XAMPP/WAMP** :
- Placez le projet dans le dossier `htdocs` (XAMPP) ou `www` (WAMP)
- Accédez à http://localhost/ecoshare

**Avec le serveur PHP intégré** :
```bash
php -S localhost:8000
```
Accédez à http://localhost:8000

## 📁 Structure du Projet

```
ecoshare/
├── config.php                      # Configuration de la base de données
├── database.sql                    # Structure de la base de données
├── styles.css                      # Styles CSS (fichier externe)
│
├── index.php                       # Page d'accueil
├── login.php                       # Page de connexion
├── register.php                    # Page d'inscription
├── logout.php                      # Déconnexion
│
├── annonces-alimentaires.php       # Liste des produits alimentaires
├── publier-alimentaire.php         # Publier une annonce alimentaire (commerçants)
├── mes-annonces.php               # Gérer ses annonces (commerçants)
├── detail-alimentaire.php         # Détails d'une annonce alimentaire
│
├── annonces-machines.php          # Liste des machines (vente/réparation)
├── publier-machine.php            # Publier une annonce machine (particuliers)
├── mes-annonces-machines.php      # Gérer ses annonces machines
├── detail-machine.php             # Détails d'une annonce machine
│
├── annonces-b2b.php               # Marché B2B (entreprises)
├── publier-b2b.php                # Publier une offre B2B
├── detail-b2b.php                 # Détails d'une offre B2B
│
├── messages.php                   # Messagerie privée
├── mon-compte.php                 # Gestion du compte utilisateur
│
└── uploads/                       # Dossier pour les images uploadées
```

## 👥 Types de Comptes

### 1. Particulier
- Peut récupérer des produits alimentaires
- Peut publier des annonces de machines (vente/réparation)
- Accès à la messagerie

### 2. Commerçant
- Peut publier des annonces alimentaires
- Gère ses invendus
- Reçoit des messages des clients

### 3. Technicien
- Voit les demandes de réparation
- Contacte les particuliers pour proposer ses services

### 4. Entreprise
- Interface B2B dédiée
- Vend des déchets valorisables
- Achète des matières premières recyclées

## 🔑 Fonctionnalités Clés

### Géolocalisation
- Chaque annonce est géolocalisée
- Carte interactive avec marqueurs
- Calcul d'itinéraire vers le point de récupération

### Système de Messagerie
- Chat privé entre utilisateurs
- Notification de messages non lus
- Historique des conversations

### Filtres et Recherche
- Recherche par mot-clé
- Filtres par catégorie
- Filtre par prix maximum
- Tri par date/distance

### Gestion des Annonces
- Statuts : disponible, réservé, vendu
- Modification et suppression
- Date limite de retrait
- Prix initial vs prix réduit

## 🎨 Personnalisation

Le fichier `styles.css` contient tous les styles. Vous pouvez personnaliser :

- Couleurs principales (variables CSS)
- Mise en page responsive
- Animations et transitions
- Thème général

## 🔒 Sécurité

- Mots de passe hashés avec `password_hash()`
- Protection contre les injections SQL (requêtes préparées)
- Validation des données côté serveur
- Gestion des sessions sécurisée
- Upload de fichiers sécurisé

## 📱 Responsive Design

Le site est entièrement responsive et s'adapte à :
- 📱 Mobile (smartphones)
- 📱 Tablettes
- 💻 Desktop

## 🐛 Dépannage

### Problème de connexion à la base de données
- Vérifiez les paramètres dans `config.php`
- Assurez-vous que MySQL est démarré

### Les images ne s'affichent pas
- Vérifiez les permissions du dossier `uploads/`
- `chmod 777 uploads/`

### Google Maps ne fonctionne pas
- Vérifiez que votre clé API est valide
- Assurez-vous d'avoir activé les APIs nécessaires

### Erreur 404
- Vérifiez le fichier `.htaccess` si vous utilisez Apache
- Assurez-vous que le module `mod_rewrite` est activé

## 🚀 Déploiement en Production

1. Changez les identifiants de base de données
2. Désactivez l'affichage des erreurs PHP
3. Utilisez HTTPS
4. Configurez les sauvegardes de la base de données
5. Optimisez les images
6. Activez la mise en cache

## 📝 TODO / Améliorations Futures

- [ ] Système de notation/avis
- [ ] Notifications par email
- [ ] Application mobile
- [ ] Paiement en ligne
- [ ] Statistiques avancées pour commerçants
- [ ] Système de fidélité
- [ ] Export de données

## 👨‍💻 Développement

### Base de données
La structure complète est dans `database.sql` avec :
- Tables pour users, annonces, messages, réservations
- Index pour optimiser les performances
- Clés étrangères pour l'intégrité

### API Google Maps
Utilisée pour :
- Autocomplete d'adresses
- Affichage de cartes
- Marqueurs géolocalisés
- Calcul d'itinéraires

## 📄 Licence

Ce projet a été développé pour un hackathon. Libre d'utilisation et de modification.

## 🤝 Contribution

Les contributions sont les bienvenues ! N'hésitez pas à :
1. Fork le projet
2. Créer une branche pour votre fonctionnalité
3. Commit vos changements
4. Push vers la branche
5. Ouvrir une Pull Request

## 📧 Contact

Pour toute question concernant le projet, n'hésitez pas à nous contacter.

---

**Bonne chance pour le hackathon ! 🚀**
