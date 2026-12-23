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

## c. Importer la base

1. Ouvrez http://localhost/phpmyadmin.
2. Onglet Importer.
3. Choisissez database/mundiafood.sql.
4. Executez l import.

Le script cree la base mundiafood, les tables, les vues et les donnees de demonstration. Un nouvel import efface cette base.

database/requetes.sql est le catalogue des requetes. Ne l importez pas.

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

Erreur PDO / base inaccessible. MySQL n est pas demarre, la base n a pas ete importee, ou le mot de passe de root n est pas vide. Corrigez includes/config.php pour qu il corresponde a votre serveur, puis reimportez database/mundiafood.sql.

Images d upload refusees. Le dossier uploads/plats/ doit etre accessible en ecriture par Apache. Les scripts PHP y sont bloques par .htaccess.

Le badge Ouvert / Ferme ne correspond pas a l heure attendue. PHP et MySQL sont regles sur Africa/Casablanca (+01:00). Les horaires de la semaine sont du lundi au vendredi 07:30-10:00, 12:00-15:00 et 18:30-21:00, le samedi 12:00-15:00, le dimanche ferme.