# Car Rental System

A simple PHP-based car rental management system with authentication, cars, customers, reservations, payments, returns, contracts, and settings modules.

## Setup

1. Create a MySQL database named `car_rental`.
2. Import `database/car_rental.sql`.
3. Update credentials in `config/database.php` if needed.
4. Serve the project from a local PHP environment such as XAMPP, WAMP, Laragon, or PHP built-in server.

## Default Login

- Username: `admin`
- Password: `password`

# 🚗 Système de Gestion de Location de Voitures – Tétouan, Maroc

Application professionnelle de gestion de location de voitures destinée aux agences de taille petite/moyenne.  
Interface en **français**, devise en **dirhams marocains (DH/MAD)**.

---

## 1. Présentation du projet

Le système permet aux employés et responsables de l'agence de :

- Gérer le parc de véhicules (ajout, modification, suppression, recherche)
- Gérer les clients (informations personnelles, permis, historique des locations)
- Créer, modifier et annuler des réservations, avec prévention automatique des doubles réservations
- Suivre les paiements (espèces, virement, carte, autre) et calculer les soldes restants
- Enregistrer les retours de véhicules avec kilométrage, carburant et dommages
- Générer un contrat de location imprimable au format A4
- Personnaliser les informations de l’agence via une page de paramètres
- Consulter un tableau de bord avec des statistiques en temps réel

---

## 2. Technologies utilisées

| Technologie     | Usage                              |
|-----------------|------------------------------------|
| HTML5           | Structure des pages                |
| CSS3            | Design professionnel responsive    |
| Vanilla JavaScript | Interactions côté client        |
| PHP 8+          | Logique métier, validation serveur |
| MySQL           | Base de données relationnelle      |
| PDO             | Accès sécurisé à la base de données |

Aucun framework CSS ni JavaScript n’est utilisé. Le projet reste simple et maintenable.

---

## 3. Structure du projet

car-rental-system/
│
├── index.php # Redirection selon l’authentification
├── login.php # Page de connexion
├── logout.php # Déconnexion
│
├── config/
│ └── database.php # Connexion PDO à la base de données
│
├── includes/
│ ├── auth.php # Gestion de l’authentification
│ ├── header.php # En-tête HTML commun
│ ├── sidebar.php # Menu latéral
│ ├── footer.php # Pied de page HTML
│ └── functions.php # Fonctions réutilisables
│
├── dashboard/
│ └── index.php # Tableau de bord
│
├── cars/
│ ├── index.php # Liste des véhicules
│ ├── add.php # Ajouter un véhicule
│ ├── edit.php # Modifier un véhicule
│ └── delete.php # Supprimer un véhicule
│
├── customers/
│ ├── index.php # Liste des clients
│ ├── add.php # Ajouter un client
│ ├── edit.php # Modifier un client
│ └── delete.php # Supprimer un client
│
├── reservations/
│ ├── index.php # Liste des réservations
│ ├── add.php # Créer une réservation
│ ├── edit.php # Modifier une réservation
│ └── delete.php # Supprimer / annuler une réservation
│
├── payments/
│ ├── index.php # Historique des paiements
│ └── add.php # Ajouter un paiement
│
├── returns/
│ ├── index.php # Liste des retours
│ └── add.php # Enregistrer un retour
│
├── contracts/
│ └── index.php # Contrat de location imprimable
│
├── settings/
│ └── index.php # Paramètres de l’agence
│
├── assets/
│ ├── css/
│ │ └── style.css # Feuille de styles globale
│ ├── js/
│ │ └── script.js # JavaScript global
│ └── images/ # (optionnel)
│
├── database/
│ └── car_rental.sql # Script de création de la base (avec données de démo)
│
└── README.md # Documentation


---

## 4. Prérequis

Pour exécuter le projet, vous avez besoin de :

- **XAMPP** (ou équivalent : Apache + MySQL + PHP 8+)
- Navigateur web moderne (Chrome, Firefox, Edge)
- Aucune autre dépendance

---

## 5. Installation (étape par étape)

1. **Télécharger et installer XAMPP**  
   Rendez-vous sur <https://www.apachefriends.org> et installez la version avec PHP 8+.

2. **Démarrer Apache et MySQL**  
   Depuis le panneau de contrôle XAMPP, démarrez les services **Apache** et **MySQL**.

3. **Placer le projet dans `htdocs`**  
   Copiez l’intégralité du dossier `car-rental-system` dans le répertoire `htdocs` de XAMPP (ex : `C:\xampp\htdocs\car-rental-system`).

4. **Importer la base de données**  
   - Ouvrez **phpMyAdmin** (http://localhost/phpmyadmin).
   - Créez une nouvelle base de données nommée `car_rental` (utf8mb4_general_ci).
   - Cliquez sur l’onglet **Importer**, choisissez le fichier `database/car_rental.sql`, puis **Exécuter**.

5. **Ajouter la table des paramètres**  
   Après l’importation initiale, exécutez la requête suivante dans l’onglet SQL de phpMyAdmin (la base `car_rental` sélectionnée) :
   ```sql
   CREATE TABLE IF NOT EXISTS `settings` (
     `id` INT UNSIGNED NOT NULL DEFAULT 1,
     `company_name` VARCHAR(150) NOT NULL DEFAULT 'Location de Voitures Tétouan',
     `address` VARCHAR(255) NOT NULL DEFAULT '123 Avenue Hassan II, Tétouan, Maroc',
     `phone` VARCHAR(30) NOT NULL DEFAULT '0520-123456',
     `email` VARCHAR(150) NOT NULL DEFAULT 'contact@locationtetouan.ma',
     `currency` VARCHAR(10) NOT NULL DEFAULT 'MAD',
     `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
     PRIMARY KEY (`id`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
   INSERT INTO `settings` (`id`, `company_name`, `address`, `phone`, `email`, `currency`)
   VALUES (1, 'Location de Voitures Tétouan', '123 Avenue Hassan II, Tétouan, Maroc', '0520-123456', 'contact@locationtetouan.ma', 'MAD')
   ON DUPLICATE KEY UPDATE `id`=`id`;

6. Identifiants par défaut
Deux comptes sont créés automatiquement par le script SQL (mot de passe commun : password).

Rôle	Email	Mot de passe
Admin	admin@rental.ma	password
Agent	karim@rental.ma	password
Pensez à changer le mot de passe après la première connexion (actuellement possible uniquement en modifiant directement la base de données, une fonctionnalité de changement de mot de passe pourra être ajoutée ultérieurement).


7. Fonctionnalités principales
🏠 Tableau de bord
Nombre total de véhicules, véhicules disponibles / loués / en maintenance

Nombre de clients, réservations actives

Revenus mensuels (somme des paiements du mois)

Dernières réservations et réservations à venir

🚗 Gestion des véhicules
Ajouter, modifier, supprimer un véhicule

Rechercher par marque, modèle, immatriculation

Filtrer par statut (Disponible, Louée, Maintenance)

Afficher le prix par jour, kilométrage, expiration de l’assurance

👥 Gestion des clients
Ajouter, modifier, supprimer un client

Rechercher par nom, téléphone, CIN

Voir le nombre de locations effectuées par chaque client

Informations sur le permis de conduire

📅 Réservations
Créer une réservation en sélectionnant un client et un véhicule

Calcul automatique du nombre de jours et du prix total

Prévention des doubles réservations (vérification serveur via base de données)

Édition d’une réservation avec exclusion de l’auto-conflit

Annulation / suppression intelligente (sans effacer les paiements)

💰 Paiements
Enregistrer un paiement (Espèces, Virement, Carte, Autre)

Contrôle automatique du solde restant dû

Mise à jour automatique du statut de paiement de la réservation (Non payé → Partiellement payé → Payé)

↩️ Retours
Enregistrer le retour d’un véhicule actuellement loué (statut "En cours")

Saisie du kilométrage final, niveau de carburant, éventuels dommages

Frais supplémentaires (ex : plein non fait, dépassement kilométrique)

Mise à jour automatique du statut de la réservation (Terminée) et du véhicule (Disponible)

📄 Contrats
Génération d’un contrat de location complet avec les données du client, du véhicule et de la réservation

Inclut les conditions générales

Zone de signature pour le client et l’agence

Bouton Imprimer qui utilise la mise en page print CSS (A4)

⚙️ Paramètres
Personnalisation du nom de l’agence, adresse, téléphone, email et devise par défaut

8. Sécurité
Authentification : sessions PHP protégées, hachage des mots de passe avec password_hash() et vérification avec password_verify().

Accès restreint : toutes les pages d’administration redirigent vers login.php si l’utilisateur n’est pas connecté.

Requêtes préparées PDO : toute interaction avec la base de données utilise des requêtes préparées pour éviter les injections SQL.

Échappement des sorties : toutes les données affichées passent par htmlspecialchars().

Validation côté serveur : toutes les données sont validées en PHP avant d’être insérées ou mises à jour.

Protection CSRF basique : utilisation de session_regenerate_id(true) à la connexion.

Aucune donnée sensible exposée : les mots de passe ne sont jamais transmis en clair, ni affichés.

9. Dépannage
❌ Erreur « Fatal error: Uncaught Error: Call to undefined function ... »
Vérifiez que vous avez bien inclus le fichier includes/functions.php avant d’utiliser ses fonctions. Normalement, auth.php l’inclut automatiquement.

❌ L’application redirige en boucle vers login.php
Assurez-vous que la session PHP peut être écrite (dossier tmp de XAMPP accessible). Vérifiez également que le lien dans require_login() correspond bien à votre configuration (/car-rental-system/login.php).

❌ Les images ou le CSS ne se chargent pas
Tous les liens utilisent des chemins absolus commençant par /car-rental-system/. Si le dossier de votre projet porte un nom différent, modifiez le chemin dans includes/header.php, sidebar.php, etc.

❌ La base de données n’existe pas ou les tables sont vides
Vérifiez que vous avez bien importé database/car_rental.sql dans phpMyAdmin.

Vérifiez les informations de connexion dans config/database.php.

❌ Accès refusé pour l’utilisateur 'root'@'localhost'
Ouvrez config/database.php et modifiez $username et $password selon votre configuration MySQL.

10. Améliorations futures (non incluses)
Changement de mot de passe depuis l’interface

Gestion multi-agences

Envoi automatique de contrats par email

Module de facturation PDF (ex : TCPDF)

Statistiques avancées avec graphiques

Notifications par SMS / WhatsApp

Système de gestion des amendes

Téléversement de documents (pièces d’identité, permis)

Multilingue (français / arabe)


### What I Should Test
1. **Open README.md** – It should render properly in any Markdown viewer or GitHub.
2. **Installation instructions** – Follow the steps to set up the project from scratch; the application should work.
3. **Default credentials** – The admin credentials listed (`admin@rental.ma` / `password`) match the SQL data.
4. **Additional SQL query** – The instructions for adding the `settings` table are present and work correctly when executed.
5. **Links and structure** – The folder structure diagram matches the actual files.

**END OF PROJECT** — All 32 files have been created.

