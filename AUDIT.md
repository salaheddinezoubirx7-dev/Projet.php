# Audit du projet MundiaFood

## Livrables requis

| Élément | État |
| --- | --- |
| README.md | Présent |
| JOURNAL-IA.md | Présent |
| AUDIT.md | Présent |
| .gitignore | Présent |
| sql/base.sql | Présent |

## Base de données

Le fichier `sql/base.sql` contient la création de la base `mundiafood`, les tables, les vues et les données de test.

Import vérifié dans une base vide le 26/12/2026 avec MariaDB 10.4.32 :

- 4 utilisateurs
- 1 compte administrateur actif
- 27 plats
- 6 catégories
- 9 commandes
- 5 réservations
- 9 avis
- 3 vues

Compte administrateur de test :

- E-mail : `admin@mundiafood.com`
- Mot de passe : `Admin@123`

## Sécurité

- Les mots de passe sont stockés sous forme de hachages bcrypt.
- Les accès SQL utilisent PDO et des requêtes préparées.
- Le dossier `uploads/plats` bloque l'exécution des scripts PHP via `.htaccess`.
- La configuration par défaut de XAMPP doit être revue avant tout déploiement public.

## Limitations

- L'application est prévue pour un environnement de développement XAMPP.
- Les données présentes sont fictives.
- Les mots de passe de démonstration ne doivent pas être utilisés en production.
