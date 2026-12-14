# EduSecure — Gestion des notes (Laravel)

Application Laravel **13** pour la gestion académique des notes : organisation (département → filière → niveau → semestre → module), importation de scans, saisie, validation, bulletins / PV / CSV, journal d’audit.

Public cible du code : **débutants Laravel** (commentaires pédagogiques en français, peu de couches abstraites).

---

## Prérequis

- PHP **8.3+** (testé avec 8.5)
- Composer
- Node.js + npm (optionnel : le layout utilise surtout Tailwind CDN)
- SQLite (par défaut) ou MySQL/PostgreSQL

---

## Installation pas à pas

```bash
# 1. Dépendances PHP
composer install

# 2. Environnement
copy .env.example .env          # Windows
# cp .env.example .env          # Linux / macOS

php artisan key:generate

# 3. Base SQLite (déjà prévue dans .env.example)
# Vérifier : DB_CONNECTION=sqlite
# Créer le fichier si besoin :
#   type nul > database\database.sqlite     (Windows)
#   touch database/database.sqlite          (Linux / macOS)

# 4. Migrations + données de démo
php artisan migrate --force
php artisan db:seed --force

# 5. (Optionnel) assets Vite
npm install
npm run dev

# 6. Serveur
php artisan serve
```

Ouvrir : [http://127.0.0.1:8000](http://127.0.0.1:8000)

### Comptes de démonstration

Mot de passe commun : **`Uahb@2026`**

| Email | Rôle |
|-------|------|
| `admin@uahb.sn` | Administrateur |
| `scolarite@uahb.sn` | Scolarité |
| `chef.gl@uahb.sn` | Chef de filière (GL + SI) |
| `enseignant@uahb.sn` | Enseignant (modules L3 principalement) |
| `enseignant2@uahb.sn` | Enseignant (modules L2 / secondaires) |
| `inactif@uahb.sn` | Enseignant désactivé (refus de connexion) |

---

## Structure des dossiers (utile)

```
app/
  Http/Controllers/     # Un contrôleur par ressource / écran
  Http/Middleware/      # VerifierRole (middleware « role »)
  Models/               # Eloquent
  Support/Audit.php     # Écriture dans journal_audit
database/
  migrations/           # Schéma
  seeders/              # ReferenceSeeder + DemoSeeder
resources/views/        # Blade (source de vérité du front)
routes/web.php          # Toutes les routes HTTP
```

Hors scope volontaire (tables migrées mais non branchées) : `alertes`, `documents`, `validations`, `etudiant_module`, OCR réel, 2FA.

---

## Flow général (route → contrôleur → modèle → vue)

```
Requête HTTP
    → routes/web.php  (auth + middleware role:…)
    → Contrôleur      (validation, requêtes Eloquent, Audit::log)
    → Modèle(s)       (tables)
    → Vue Blade       (resources/views/…)
```

Exemples :

| Écran | Route | Contrôleur | Modèles principaux | Vue |
|-------|-------|------------|--------------------|-----|
| Connexion | `/login` | `AuthController` | `User` | `auth/login` |
| Dashboard | `/tableau-de-bord` | `DashboardController` | Note, Module, … | `dashboard` |
| Étudiants | `/etudiants` | `EtudiantController` | `Etudiant`, `Niveau` | `etudiants/*` |
| Organisation | `/organisation` | `OrganisationController` | Departement… Module | `organisation/*` |
| Import scans | `/importation` | `ImportationController` | `FeuilleNote` | `importation/index` |
| Saisie notes | `/notes` | `NoteController` | `Note`, `Module` | `notes/index` |
| Validation | `/validation` | `ValidationController` | `Note` | `validation/index` |
| Exports | `/exports` | `ExportController` | Note, Semestre | `exports/*` |
| Journal | `/journal` | `JournalController` | `journal_audit` (SQL) | `journal/index` |
| Utilisateurs | `/utilisateurs` | `UtilisateurController` | `User` | `utilisateurs/index` |
| Paramètres | `/parametres` | `ParametresController` | `User` | `parametres/index` |

### Workflow des notes

`brouillon` → `soumis` → `valide` → `verrouille` (ou `rejete`)

Moyenne automatique : **40 %** contrôle continu (devoir / TP / CC) + **60 %** examen.

---

## Droits par rôle (résumé)

| Zone | Admin | Scolarité | Chef filière | Enseignant |
|------|:-----:|:---------:|:------------:|:----------:|
| Étudiants CRUD | oui | oui | oui | non |
| Organisation | oui | oui | oui | non |
| Import / Notes | oui | non | oui | oui (ses modules) |
| Validation / Exports | oui | oui | oui (sa filière) | non |
| Utilisateurs / Journal | oui | non | non | non |

---

## Glossaire des noms français

| Nom dans le code | Signification |
|------------------|---------------|
| `$etudiants`, `$liste_etudiants` | Collection / liste d’étudiants |
| `$niveaux`, `$annees` | Listes pour les selects |
| `$donnees` | Tableau validé issu du formulaire |
| `$module`, `$modules` | Un / plusieurs modules enseignés |
| `$feuille`, `$feuilles` | Scan(s) de feuilles de notes |
| `$lignes` | Grille étudiant + note (saisie) ou lignes de PV |
| `$compteurs` | Indicateurs de la page validation |
| `$entrees` | Lignes du journal d’audit |
| `$libelle_session` | Texte session sur les PDF d’export |
| `exigee()` | Année académique obligatoire (sinon erreur claire) |
| `regles()` / `validerModule()` | Règles de validation dans le contrôleur |
| `restreindrePerimetre()` | Filtre chef de filière |
| `chargerNotes()` | Chargement groupé des notes (anti N+1) |
| `Audit::log()` | Écrit une ligne dans `journal_audit` |
| `aRole(...)` | Vérifie le rôle de l’utilisateur |

Noms Laravel **conservés en anglais** : `index`, `store`, `update`, `destroy`, relations Eloquent (`belongsTo`, `hasMany`), etc.

---

## Seeders

```bash
php artisan migrate:fresh --seed
# ou
php artisan db:seed
```

- `ReferenceSeeder` : années 2024-2025 + 2025-2026, départements INFO/MATH, filières GL/SI/MA, niveaux L1–L3  
- `DemoSeeder` (jeu riche) :
  - 6 comptes (`enseignant2@uahb.sn`, `inactif@uahb.sn` en plus des 4 rôles)
  - modules L2 (S3–S4) + L3 (S5–S6), un module archivé
  - ~20 étudiants (L2 + L3), notes dans tous les statuts + quelques rattrapages
  - 5 scans factices, historique d’exports, entrées de journal

---

## Modifications Blade (minimales, justifiées)

Le design HTML/CSS/JS n’a pas été refondu. Seules ces retouches dynamiques :

1. **`layouts/app.blade.php`** — menu Étudiants limité aux rôles admin / scolarité / chef (aligné sur les routes).
2. **`organisation/index.blade.php`** — `total()` + `links()` pour la pagination des modules ; `old()` sur les formulaires de structure.
3. **`importation/index.blade.php`** — badges `FeuilleNote` + libellé OCR ; `old('session')`.
4. **`exports/bulletin.blade.php`** / **`exports/pv.blade.php`** — `{{ $libelle_session }}` à la place de « Session normale » fixe.
5. **`journal/index.blade.php`** — filtre action (select) + filtre utilisateur.

---

## Commandes utiles

```bash
php artisan serve          # http://127.0.0.1:8000
php artisan route:list     # toutes les routes
php artisan migrate:fresh --seed
npm run dev                # Vite (optionnel)
```

---

## Licence

Projet pédagogique basé sur le squelette Laravel (MIT).
