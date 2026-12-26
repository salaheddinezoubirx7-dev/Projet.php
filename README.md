# MundiaFood

Restaurant universitaire : menu, menu du jour, horaires, reservation, commandes et administration.

L application tourne avec XAMPP (Apache + MySQL/MariaDB) et s ouvre a l adresse http://localhost/mundiafood/.

## a. Installer et demarrer XAMPP

1. Installez XAMPP avec PHP 8 et MySQL/MariaDB.
2. Ouvrez le panneau XAMPP.
3. Demarrez Apache et MySQL.

## b. Copier le dossier

Le projet est prevu pour :

C:\xampp\htdocs\mundiafood

## c. Initialisation automatique de la base (ou import manuel)

Des que MySQL est demarre dans XAMPP, la base `mundiafood`, ses tables, ses vues et les donnees de demonstration sont crees automatiquement au premier chargement de http://localhost/mundiafood/ (via `database/mundiafood.sql`).

Pour reinitialiser completement la base manuellement :

1. Ouvrez http://localhost/phpmyadmin.
2. Onglet Importer.
3. Choisissez database/mundiafood.sql.
4. Executez l import.

Un nouvel import manuel efface et recree la base. `database/requetes.sql` est le catalogue des requetes. Ne l importez pas.

Pour le rendu, le fichier de livraison autonome est `sql/base.sql`. Il contient la structure complete, les vues et les donnees de test. Il a ete teste sur une base vide avant remise.

## d. Verifier includes/config.php

Valeurs prevues pour un XAMPP neuf :

- hote localhost
- port 3306
- base mundiafood
- utilisateur root
- mot de passe vide
- BASE_URL = /mundiafood

Si le site n est pas servi a http://localhost/mundiafood/, changez BASE_URL. Le fichier .htaccess contient aussi ErrorDocument 404 /mundiafood/404.php : alignez ce chemin sur BASE_URL.

## e. Ouvrir le site

http://localhost/mundiafood/

Navigation publique, dans cet ordre : Accueil | Menu | A propos | Horaires | Reservation | Contact.

## f. Comptes de demonstration

| Role | E-mail | Mot de passe |
| --- | --- | --- |
| Admin | admin@mundiafood.com | Admin@123 |
| Etudiante | amina.bensalem@student.mundiafood.ma | Client@123 |
| Etudiant | youssef.alami@student.mundiafood.ma | Client@123 |
| Personnel | sara.elidrissi@staff.mundiafood.ma | Client@123 |

L administration est sur http://localhost/mundiafood/admin/.

Les soldes de demonstration sont en MAD. Amina commence avec 200,00 MAD, Youssef avec 80,00 MAD, Sara avec 45,50 MAD.

## g. Problemes frequents

Apache ne demarre pas (port 80 occupe). Un autre serveur (IIS, Skype, un autre Apache) utilise le port 80. Arretez ce service ou changez le port Apache dans httpd.conf, puis ouvrez http://localhost:8080/mundiafood/ et adaptez BASE_URL si besoin.

Page blanche. Regardez C:\xampp\apache\logs\error.log. En developpement, passez APP_DEBUG a true dans includes/config.php le temps de voir l erreur, puis remettez false.

Erreur PDO / base inaccessible. MySQL n est pas demarre ou le mot de passe de root n est pas vide. Demarrez MySQL dans XAMPP et verifiez `includes/config.php` ; la base `mundiafood` est importee automatiquement des que MySQL repond.

Images d upload refusees. Le dossier uploads/plats/ doit etre accessible en ecriture par Apache. Les scripts PHP y sont bloques par .htaccess.

Le badge Ouvert / Ferme ne correspond pas a l heure attendue. PHP et MySQL sont regles sur Africa/Casablanca (+01:00). Les horaires de la semaine sont du lundi au vendredi 07:30-10:00, 12:00-15:00 et 18:30-21:00, le samedi 12:00-15:00, le dimanche ferme.

## h. Journal de bord IA

| Date | Travail | Contribution de l IA | Verification |
| --- | --- | --- | --- |
| 26/12/2026 | Pagination de la liste d administration des plats et documentation IA | Integration des helpers de pagination existants dans le CRUD des plats ; ajout de cette entree et de la section d usage de l IA | Verification de la syntaxe PHP avec `php -l` |

## i. Usage de l IA

Une IA a ete utilisee comme aide au developpement pour examiner les exigences, reutiliser la pagination existante dans l administration des plats et rediger cette documentation. Les changements proposes ont ete relus et verifies ; l equipe du projet reste responsable de leur validation fonctionnelle, de leur securite et de leur maintenance. Aucune decision metier ni modification de donnees de production ne doit etre deleguee a l IA sans controle humain.
