# EssaouiraBus · Paiement de démonstration

Les comptes, débits et reçus sont fictifs. Aucune carte bancaire ni API bancaire. Le menu Paiements donne accès au portefeuille, aux réservations et au validateur NFC. Pour un administrateur, ce lien ouvre directement les recettes.

## Démarrage local

Sur le poste de démonstration Windows déjà configuré, lancer `powershell -NoProfile -ExecutionPolicy RemoteSigned -File .\demo.ps1` depuis bus_project. Le script prépare les comptes locaux, lance les tests de paiement et démarre le serveur avec le planificateur. Garder le terminal ouvert. Sinon suivre les étapes manuelles ci-dessous.

Depuis bus_project avec PHP 8.5 et Composer, installer les dépendances avec `composer install`. Pour une nouvelle installation, copier .env.example vers .env, exécuter `php artisan key:generate` et configurer la base locale. Avec SQLite, choisir DB_CONNECTION=sqlite, enlever DB_DATABASE et créer le fichier vide database/database.sqlite.

```sh
php artisan migrate
php artisan db:seed --class=DemoTransportSeeder --no-interaction
php artisan transit:demo
php artisan serve
```

Avant `transit:demo`, définissez des mots de passe différents d'au moins 12 caractères pour `DEMO_ADMIN_PASSWORD` et `DEMO_CLIENT_PASSWORD` dans votre fichier `.env` local. Ne partagez pas ces valeurs et ne les ajoutez pas au dépôt.

Dans un autre terminal, lancer `php artisan schedule:work` pour régénérer le planning de démonstration chaque jour à 00 h 05 (heure marocaine). La page Voyages se recharge automatiquement à 00 h 06 pour afficher le nouveau planning. Garder ce processus actif : `php artisan serve` seul n'exécute pas les tâches planifiées.

## Présentation en classe

1. Ouvrir /payment dans deux navigateurs ou profils distincts. Utiliser admin@bus.test dans le premier et client@bus.test dans le second, avec le mot de passe distinct défini pour chacun dans le fichier `.env` local. Les comptes créés par transit:demo sont déjà vérifiés.
2. Sur le compte client, transférer 50 DH de la banque virtuelle vers la carte transport. Le solde bancaire passe de 500 à 450 DH, celui de la carte de 0 à 50 DH.
3. Le tarif de 5 DH est le prix d'une validation NFC, prélevé sur le solde de la carte transport. Une simulation fait donc passer le solde carte de 50 à 45 DH; ce n'est ni le montant de la recharge ni le prix total d'une réservation.
4. Une nouvelle lecture de la même carte dans les dix secondes est refusée. L'administration voit les recharges et réservations réglées par banque; un trajet NFC est un débit du solde carte, pas un second encaissement bancaire.

Les montants de config/transit.php sont en centimes. Un compte transport est créé à la première visite. Le montant initial concerne uniquement les nouveaux comptes. Les formulaires et le lecteur envoient une référence UUID par opération. Tests avec `php artisan test --filter=PaymentTest`.

## Démontrer une réservation

Depuis Voyages disponibles, choisir un départ de demain, deux arrêts et le nombre de places. Après la réservation, choisir la banque virtuelle ou le solde de la carte transport. Le prix est celui enregistré dans la réservation.

La confirmation crée le paiement et le billet de groupe. Le billet est visible depuis les dix dernières réservations dans Paiements. Pour ce trajet, présenter le billet et éviter le bouton de simulation NFC qui facture un trajet indépendant. Une réservation en attente peut être annulée. Un règlement par carte ne gonfle pas les recettes, car la recharge a déjà été comptabilisée.

## Lecteur facultatif

Exemple pour ESP32 DevKit et MFRC522 en SPI, avec une carte de test compatible. Alimenter le module en 3,3 V. Relier GND à GND, SDA/SS à GPIO5, RST à 22, SCK à 18, MISO à 19 et MOSI à 23. Installer le support ESP32 et la bibliothèque MFRC522 dans Arduino IDE.

Générer une valeur aléatoire avec `php -r "echo bin2hex(random_bytes(32));"`. La mettre dans NFC_READER_TOKEN du .env, puis exécuter `php artisan config:clear`. Dans une copie privée de hardware/BusReader/BusReader.ino, renseigner ce même jeton, le Wi-Fi et l'URL du PC. Ne pas publier les identifiants.

Sur un réseau de démonstration isolé, démarrer Laravel avec `php artisan serve --host=ADRESSE_IP_DU_PC --port=8000` en remplaçant ADRESSE_IP_DU_PC par son IPv4 locale. Utiliser cette IP dans le sketch, pas localhost. Ne pas exposer le serveur sur Internet. Le sketch utilise HTTP local et un UID de démonstration, insuffisants pour un déploiement réel.

Lire une carte vierge de toute association dans le moniteur série à 115200 bauds. La première réponse 404 indique un UID inconnu. Dans /payment/admin, choisir le voyageur et associer cet UID hexadécimal sans séparateurs. Retirer et représenter la carte. Le lecteur affiche le résultat JSON. Les historiques visibles sont actualisés toutes les cinq secondes hors saisie.

Pour un autre lecteur, envoyer POST /payment/nfc avec Authorization Bearer suivi du jeton, Accept et Content-Type application/json, et un corps comme `{"uid":"04AB92CD","reference":"2388c638-9346-4a84-90e3-3affef5c7678"}`. Générer un UUID neuf par passage et conserver le même lors d'une retransmission.
