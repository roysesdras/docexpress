# DocExpress — Cadrage Architectural & Plan de Développement

> **Principe directeur** : l'IA travaille en arrière-plan. L'utilisateur ne vient pas utiliser une IA, il vient créer, modifier, conserver et partager des documents professionnels depuis son espace personnel.

---

## 0. Synthèse Produit & Stack Technique

### Catalogue V1 (10 documents en 2 phases)

| Phase | Catégorie | N° | Document | Niveau technique | Rôle de l'IA |
| :--- | :--- | :---: | :--- | :--- | :--- |
| **Phase 1** | Commerciaux | 1 | Devis professionnel | Structuré | Optionnel (reformulation descriptions/conditions) |
| **Phase 1** | Commerciaux | 2 | Facture | Structuré | Aucun sur les montants (100 % PHP) |
| **Phase 1** | Commerciaux | 3 | Reçu de paiement | Structuré | Aucun (100 % PHP) |
| **Phase 1** | Commerciaux | 4 | Bon de commande | Structuré | Aucun / Optionnel |
| **Phase 2** | Administratifs & Pro | 5 | Lettre de demande de stage | Assisté IA | Rédaction structurée & polissage |
| **Phase 2** | Administratifs & Pro | 6 | Lettre de demande d'emploi | Assisté IA | Rédaction structurée & polissage |
| **Phase 2** | Administratifs & Pro | 7 | Lettre de demande administrative | Simple / Assisté IA | Reformulation formelle |
| **Phase 2** | Administratifs & Pro | 8 | Offre de services | Structuré + Assisté IA | Rédaction commerciale (calculs 100 % PHP) |
| **Phase 2** | Associatifs & Org. | 9 | Procès-verbal (PV) | Assisté IA | Mise en forme formelle des décisions |
| **Phase 2** | Associatifs & Org. | 10 | Compte rendu de réunion | Assisté IA | Synthèse des échanges & plan d'actions |

### Séparation stricte des responsabilités

| Étape | Responsable | Règle impérative |
| :--- | :--- | :--- |
| Collecte des informations | Utilisateur (formulaire guidé) | Validation serveur systématique |
| Calculs comptables & numérotation | **Backend PHP 8.3** | **Jamais confiés à l'IA** |
| Rédaction / amélioration texte | **API IA (côté serveur uniquement)** | Clés jamais exposées au navigateur |
| Mise en page & export | **Dompdf** (PDF) / **PHPWord** (Word) | Templates dédiés indépendants de Tailwind |
| Stockage & historique | **MariaDB** + `storage/` privé | Données structurées conservées en BDD |

### Stack technique retenue

| Composant | Technologie | Remarque |
| :--- | :--- | :--- |
| **Frontend** | HTML5, **Tailwind CSS**, JavaScript (vanilla modulaire) | Tailwind compilé via CLI standalone (pas de Node requis en prod) |
| **Backend** | **PHP 8.3**, PDO, Composer (PSR-4) | Architecture MVC légère orientée Services |
| **Base de données** | **MariaDB** | InnoDB, `utf8mb4_unicode_ci` |
| **Export PDF** | **Dompdf** | CSS classique dédié (Dompdf ne supporte pas Tailwind v3/v4 moderne) |
| **Export Word** | **PHPWord** | Activé sur les documents éditables (lettres, PV, CR, offres) |
| **Emails** | **PHPMailer** | Vérification compte, réinitialisation mot de passe, notifications |
| **API IA** | `AiProviderInterface` côté serveur | **Gemini (`gemini-2.5-flash`)** par défaut ; compatible **OpenAI (`gpt-4o-mini`)** et **Mistral (`mistral-small-latest`)** via `.env` |
| **Hébergement** | VPS indépendant (Nginx/Apache + PHP 8.3-FPM) | HTTPS obligatoire |

---

## Étape 1 — Organisation du Projet & Architecture Logicielle

### 1.1 Principes d'architecture
- **Front Controller unique** : toutes les requêtes HTTP passent par `public/index.php`.
- **Séparation `public/` vs `storage/`** : seul `public/` est exposé par le serveur web. Les logos utilisateurs et fichiers générés résident dans `storage/` et sont servis par PHP après vérification d'authentification et de propriété.
- **Séparation `views/` (Tailwind) vs `templates/` (Dompdf / PHPWord)** : évite toute incompatibilité CSS lors de la génération PDF.
- **Extensibilité par registre (`src/Documents/`)** : chaque type de document implémente une interface commune (`DocumentTypeInterface`) déclarant son niveau (`simple`, `ai_assisted`, `structured`), ses règles de validation, son calculateur éventuel et ses templates d'export.

### 1.2 Arborescence cible

```text
DocExpress/
├── public/                          # SEUL dossier exposé par Nginx/Apache
│   ├── index.php                    # Point d'entrée unique (Front Controller)
│   └── assets/
│       ├── css/app.css              # CSS compilé par Tailwind CSS
│       ├── js/                      # JS modulaire (aperçu temps réel, auto-save brouillon)
│       └── img/                     # Assets statiques publics (logo DocExpress, icônes)
│
├── config/                          # Configuration applicative (lit .env)
│   ├── app.php
│   ├── database.php
│   ├── ai.php
│   └── routes.php
│
├── src/                             # Code applicatif PHP (PSR-4 : App\)
│   ├── Core/                        # Socle technique
│   │   ├── Router.php
│   │   ├── Database.php             # Wrapper PDO (requêtes préparées uniquement)
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Session.php
│   │   ├── Csrf.php
│   │   ├── Validator.php
│   │   └── View.php
│   │
│   ├── Controllers/                 # Couche HTTP (entrée, validation, appel Services)
│   │   ├── HomeController.php       # Page d'accueil & présentation
│   │   ├── AuthController.php       # Inscription, connexion, déconnexion, reset MDP
│   │   ├── DashboardController.php  # Vue synthétique & raccourcis
│   │   ├── ProfileController.php    # Multi-profils professionnels + logos
│   │   ├── ClientController.php     # Carnet clients réutilisable
│   │   ├── CatalogController.php    # Produits & prestations réutilisables
│   │   ├── DocumentController.php   # Création, brouillons, édition, duplication, historique
│   │   ├── ExportController.php     # Aperçu, PDF, Word, partage WhatsApp
│   │   └── SettingsController.php   # Préférences compte, sécurité, abonnement/quotas
│   │
│   ├── Repositories/                # Accès aux données MariaDB (isolé par user_id)
│   │   ├── UserRepository.php
│   │   ├── BusinessProfileRepository.php
│   │   ├── ClientRepository.php
│   │   ├── CatalogItemRepository.php
│   │   ├── DocumentRepository.php
│   │   ├── DocumentSequenceRepository.php
│   │   ├── SavedTemplateRepository.php
│   │   └── UsageLogRepository.php
│   │
│   ├── Services/                    # Logique métier pure
│   │   ├── Auth/
│   │   │   └── AuthService.php
│   │   ├── Commercial/
│   │   │   ├── CalculationService.php   # Calculs HT, remises, TVA, TTC (100 % PHP)
│   │   │   └── NumberingService.php     # Numérotation séquentielle transactionnelle
│   │   ├── AI/
│   │   │   ├── AiProviderInterface.php  # Contrat commun
│   │   │   ├── GeminiProvider.php       # Adaptateur Google Gemini
│   │   │   ├── OpenAiProvider.php       # Adaptateur OpenAI (optionnel)
│   │   │   ├── MistralProvider.php      # Adaptateur Mistral (optionnel)
│   │   │   └── DocumentWriterService.php # Prompts métier & parsing sécurisé
│   │   ├── Export/
│   │   │   ├── PdfExportService.php     # Dompdf
│   │   │   └── WordExportService.php    # PHPWord
│   │   ├── Storage/
│   │   │   └── FileStorageService.php   # Validation MIME, upload sécurisé, lecture protégée
│   │   ├── Mail/
│   │   │   └── MailerService.php        # PHPMailer
│   │   └── Quota/
│   │       └── QuotaService.php         # Vérification limites mensuelles (gratuit/premium)
│   │
│   └── Documents/                   # Définition modulaire des 10 documents
│       ├── DocumentTypeInterface.php
│       ├── DocumentRegistry.php
│       ├── Commercial/
│       │   ├── QuoteDocument.php        # Devis
│       │   ├── InvoiceDocument.php      # Facture
│       │   ├── ReceiptDocument.php      # Reçu de paiement
│       │   └── PurchaseOrderDocument.php # Bon de commande
│       ├── Administrative/              # Phase 2
│       └── Organizational/              # Phase 2
│
├── views/                           # Interface web (HTML + Tailwind CSS)
│   ├── layouts/                     # public.php, app.php (sidebar + topbar responsive)
│   ├── partials/                    # alertes, pagination, modales
│   ├── home/
│   ├── auth/
│   ├── dashboard/
│   ├── profiles/
│   ├── clients/
│   ├── documents/
│   └── settings/
│
├── templates/                       # Templates d'export (indépendants de Tailwind)
│   ├── pdf/
│   │   ├── base.css                 # CSS 2.1 / compatible Dompdf
│   │   ├── commercial/              # Modèles Devis, Facture, Reçu, Bon de commande
│   │   ├── administrative/          # Phase 2
│   │   └── organizational/          # Phase 2
│   └── word/                        # Générateurs PHPWord (Phase 2 + Offres)
│
├── resources/
│   └── css/input.css                # Source Tailwind CSS
│
├── storage/                         # HORS public/ — protégé par PHP
│   ├── logos/                       # Logos des profils professionnels
│   ├── exports/                     # Cache temporaire des PDF/Word si activé
│   └── logs/                        # Logs erreurs PHP & appels IA
│
├── database/
│   ├── migrations/                  # Scripts SQL numérotés (001_init.sql, etc.)
│   └── seeds/                       # Plans par défaut, données de test
│
├── .env.example                     # Modèle des variables d'environnement
├── .gitignore                       # Exclut .env, vendor/, storage/*
├── composer.json                    # dompdf/dompdf, phpoffice/phpword, phpmailer/phpmailer, vlucas/phpdotenv
└── ARCHITECTURE.md                  # Ce document
```

---

## Étape 2 — Schéma de Base de Données MariaDB

### 2.1 Principes de modélisation
1. **Données structurées d'abord** : chaque document stocke toutes ses données métier (`payload_json` + colonnes indexées + `document_items` pour les documents commerciaux). On peut rouvrir, modifier, dupliquer et regénérer un document à tout moment.
2. **Multi-profils professionnels** : un `user` peut créer plusieurs `business_profiles` (ex. son activité freelance + son association + sa boutique), chacun avec son logo, ses coordonnées et ses mentions légales.
3. **Snapshot à la finalisation** : lorsqu'un document est finalisé, les coordonnées du profil émetteur et du client à cet instant sont figées dans `payload_json` pour qu'une modification future du profil ne corrompe pas une ancienne facture.
4. **Numérotation fiable** : gérée par `document_sequences` avec verrou transactionnel (`SELECT ... FOR UPDATE`) pour éviter tout doublon.
5. **Anticipation freemium** : tables `plans` et `usage_logs` prévues dès le départ pour suivre la consommation de documents et d'appels IA.

### 2.2 Modèle relationnel (DDL de référence)

```sql
-- 1. Plans tarifaires (Freemium / Premium)
CREATE TABLE plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,          -- 'free', 'pro', 'business'
    name VARCHAR(100) NOT NULL,
    monthly_doc_limit INT UNSIGNED NULL,       -- NULL = illimité
    monthly_ai_limit INT UNSIGNED NULL,        -- NULL = illimité
    max_profiles INT UNSIGNED NOT NULL DEFAULT 1,
    allow_word_export TINYINT(1) NOT NULL DEFAULT 0,
    allow_custom_templates TINYINT(1) NOT NULL DEFAULT 0,
    price_monthly DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Utilisateurs
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plan_id INT UNSIGNED NOT NULL DEFAULT 1,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(40) NULL,
    password_hash VARCHAR(255) NOT NULL,
    email_verified_at TIMESTAMP NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_plan FOREIGN KEY (plan_id) REFERENCES plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Profils professionnels (multi-profils par utilisateur)
CREATE TABLE business_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    profile_name VARCHAR(120) NOT NULL,        -- Nom interne ("Mon agence", "Association X")
    company_name VARCHAR(180) NOT NULL,        -- Raison sociale affichée sur les documents
    tagline VARCHAR(255) NULL,
    email VARCHAR(190) NULL,
    phone VARCHAR(40) NULL,
    website VARCHAR(190) NULL,
    address TEXT NULL,
    city VARCHAR(100) NULL,
    country VARCHAR(100) NULL,
    tax_id VARCHAR(100) NULL,                  -- IFU / RCCM / SIRET / NIF
    legal_notice TEXT NULL,                    -- Mentions légales pied de page
    default_currency VARCHAR(10) NOT NULL DEFAULT 'XOF',
    default_tax_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    primary_color VARCHAR(7) NOT NULL DEFAULT '#1E3A8A',
    logo_path VARCHAR(255) NULL,               -- Chemin relatif dans storage/logos/
    signature_path VARCHAR(255) NULL,          -- Chemin relatif dans storage/logos/
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_profiles_user (user_id),
    CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Carnet clients réutilisable
CREATE TABLE clients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    business_profile_id BIGINT UNSIGNED NULL,
    name VARCHAR(180) NOT NULL,                -- Nom complet ou raison sociale
    contact_person VARCHAR(150) NULL,
    email VARCHAR(190) NULL,
    phone VARCHAR(40) NULL,
    address TEXT NULL,
    city VARCHAR(100) NULL,
    country VARCHAR(100) NULL,
    tax_id VARCHAR(100) NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clients_user (user_id),
    CONSTRAINT fk_clients_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_clients_profile FOREIGN KEY (business_profile_id) REFERENCES business_profiles(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Catalogue produits & prestations réutilisables
CREATE TABLE catalog_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    business_profile_id BIGINT UNSIGNED NULL,
    name VARCHAR(180) NOT NULL,
    description TEXT NULL,
    unit VARCHAR(40) NOT NULL DEFAULT 'unité', -- unité, heure, jour, forfait
    unit_price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    tax_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_catalog_user (user_id),
    CONSTRAINT fk_catalog_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_catalog_profile FOREIGN KEY (business_profile_id) REFERENCES business_profiles(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Séquences de numérotation automatique (DEV-2026-0001, FAC-2026-0001...)
CREATE TABLE document_sequences (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    business_profile_id BIGINT UNSIGNED NOT NULL,
    doc_type VARCHAR(40) NOT NULL,             -- 'quote', 'invoice', 'receipt', 'purchase_order'
    seq_year SMALLINT UNSIGNED NOT NULL,
    prefix VARCHAR(20) NOT NULL,               -- 'DEV', 'FAC', 'REC', 'BDC'
    last_number INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_sequence (user_id, business_profile_id, doc_type, seq_year),
    CONSTRAINT fk_seq_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_seq_profile FOREIGN KEY (business_profile_id) REFERENCES business_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Documents (table centrale pour les 10 types)
CREATE TABLE documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE,             -- Identifiant public non prédictible
    user_id BIGINT UNSIGNED NOT NULL,
    business_profile_id BIGINT UNSIGNED NULL,
    client_id BIGINT UNSIGNED NULL,
    parent_document_id BIGINT UNSIGNED NULL,   -- Duplication ou conversion (ex: Devis -> Facture)
    doc_type VARCHAR(40) NOT NULL,             -- quote, invoice, receipt, purchase_order, internship_letter...
    doc_level ENUM('simple', 'ai_assisted', 'structured') NOT NULL,
    reference VARCHAR(60) NULL,                -- Numéro auto (ex: FAC-2026-0012)
    title VARCHAR(200) NOT NULL,
    status ENUM('draft', 'finalized', 'archived') NOT NULL DEFAULT 'draft',
    template_slug VARCHAR(60) NOT NULL DEFAULT 'classic',
    currency VARCHAR(10) NOT NULL DEFAULT 'XOF',
    subtotal_ht DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    tax_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_ttc DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    payload_json LONGTEXT NOT NULL,            -- JSON complet : champs formulaire, snapshot émetteur/client, texte IA
    ai_used TINYINT(1) NOT NULL DEFAULT 0,
    issued_at DATE NULL,
    due_at DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_docs_user_status (user_id, status),
    INDEX idx_docs_user_type (user_id, doc_type),
    INDEX idx_docs_reference (user_id, reference),
    CONSTRAINT fk_docs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_docs_profile FOREIGN KEY (business_profile_id) REFERENCES business_profiles(id) ON DELETE SET NULL,
    CONSTRAINT fk_docs_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
    CONSTRAINT fk_docs_parent FOREIGN KEY (parent_document_id) REFERENCES documents(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Lignes de documents commerciaux (Devis, Facture, Bon de commande, Offre)
CREATE TABLE document_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_id BIGINT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    name VARCHAR(200) NOT NULL,
    description TEXT NULL,
    quantity DECIMAL(12,3) NOT NULL DEFAULT 1.000,
    unit VARCHAR(40) NOT NULL DEFAULT 'unité',
    unit_price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    discount_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    tax_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    line_total_ht DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    line_total_ttc DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    INDEX idx_items_doc (document_id),
    CONSTRAINT fk_items_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Modèles sauvegardés par l'utilisateur
CREATE TABLE saved_templates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    doc_type VARCHAR(40) NOT NULL,
    name VARCHAR(150) NOT NULL,
    template_slug VARCHAR(60) NOT NULL DEFAULT 'classic',
    default_payload_json LONGTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_saved_tpl_user (user_id, doc_type),
    CONSTRAINT fk_saved_tpl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Suivi d'usage, quotas & coûts IA
CREATE TABLE usage_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    document_id BIGINT UNSIGNED NULL,
    action_type ENUM('doc_created', 'pdf_export', 'word_export', 'ai_generate') NOT NULL,
    ai_provider VARCHAR(40) NULL,
    ai_model VARCHAR(80) NULL,
    prompt_tokens INT UNSIGNED NULL,
    completion_tokens INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usage_user_month (user_id, action_type, created_at),
    CONSTRAINT fk_usage_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_usage_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tokens de réinitialisation de mot de passe / vérification email
CREATE TABLE auth_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,       -- SHA-256 du token envoyé par email
    token_type ENUM('email_verify', 'password_reset') NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tokens_user (user_id, token_type),
    CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## Étape 3 — Flux Applicatifs & Moteur de Génération

### 3.1 Flux d'un document commercial (Phase 1 — Structuré, 0 appel IA obligatoire)

1. **Choix du document & du profil pro** : l'utilisateur choisit *Devis*, *Facture*, *Reçu* ou *Bon de commande* et sélectionne son profil émetteur.
2. **Saisie guidée & auto-save brouillon** :
   - Sélection d'un client existant (ou saisie rapide avec option d'ajout au carnet).
   - Ajout de lignes depuis le catalogue ou en saisie libre.
   - Le JS calcule un aperçu instantané des totaux pour le confort visuel ; un endpoint AJAX sauvegarde automatiquement le brouillon toutes les ~15–30 secondes (`status = 'draft'`).
3. **Calculs certifiés côté serveur (PHP)** :
   - À chaque sauvegarde et avant finalisation, `CalculationService` recalcule intégralement `line_total_ht`, `subtotal_ht`, `discount_amount`, `tax_amount`, `total_ttc` à partir des données brutes validées (les totaux envoyés par le navigateur ne sont jamais crus).
4. **Finalisation & numérotation** :
   - Lors de la validation finale (`status = 'finalized'`), `NumberingService` attribue le numéro séquentiel dans une transaction MariaDB (`DEV-2026-0001`, `FAC-2026-0001`, etc.) et fige le snapshot émetteur/client dans `payload_json`.
5. **Aperçu, Export & Partage** :
   - Aperçu HTML fidèle au rendu final.
   - Génération PDF à la volée via `PdfExportService` (Dompdf) avec le template choisi et la couleur du profil.
   - **Duplication / Conversion** : un Devis peut être converti en Facture en 1 clic (`parent_document_id`), et une Facture en Reçu de paiement.
   - **Partage WhatsApp** : bouton de partage rapide (message pré-rempli via `https://wa.me/?text=...` + téléchargement du PDF prêt à envoyer, ou lien de téléchargement temporaire signé si l'utilisateur l'active).

### 3.2 Flux d'un document assisté par IA (Phase 2 — Lettres, PV, CR, Offres)

1. **Formulaire guidé structuré** : l'utilisateur remplit uniquement des champs concrets (destinataire, contexte, points clés, ton souhaité) — jamais de prompt libre.
2. **Contrôle quota** : `QuotaService` vérifie la limite mensuelle de générations IA du plan de l'utilisateur.
3. **Appel IA côté serveur** : `DocumentWriterService` assemble un prompt système métier strict (langue française professionnelle, format structuré JSON, interdiction d'inventer des chiffres/dates) et appelle `AiProviderInterface`.
4. **Relecture & édition humaine** : le texte généré s'affiche dans un éditeur propre ; l'utilisateur peut corriger manuellement avant d'enregistrer et d'exporter (évite de relancer un appel IA pour une simple faute ou un détail).
5. **Journalisation** : enregistrement dans `usage_logs` (fournisseur, modèle, tokens consommés) pour suivre les coûts réels.

### 3.3 Stratégie de résilience API IA
- Timeout strict (ex. 25 secondes) sur les appels cURL.
- En cas d'indisponibilité de l'API IA, l'utilisateur conserve son brouillon intact et peut soit réessayer, soit rédiger manuellement dans le modèle de base.
- Changement de fournisseur instantané via `.env` (`AI_PROVIDER`, `AI_MODEL`, `AI_API_KEY`).

---

## Étape 4 — Sécurité, Authentification, Fichiers & Déploiement VPS

### 4.1 Authentification & sessions
- Mots de passe hachés avec `password_hash($password, PASSWORD_ARGON2ID)` (fallback `PASSWORD_BCRYPT`).
- Régénération de l'ID de session (`session_regenerate_id(true)`) à la connexion et à la déconnexion.
- Cookies de session durcis : `HttpOnly = true`, `Secure = true` (en HTTPS), `SameSite = Lax`.
- Vérification d'email et réinitialisation de mot de passe par tokens à usage unique expirables (stockés hachés en SHA-256 dans `auth_tokens`), envoyés via **PHPMailer**.
- Limitation de tentatives (rate limiting) sur `/login`, `/register`, `/forgot-password` et les endpoints IA.

### 4.2 Sécurité applicative & isolation des données
- **Isolation stricte par compte** : chaque requête SQL de lecture, modification, suppression ou export filtre obligatoirement sur `user_id = :current_user_id`.
- **Identifiants non prédictibles** : les URLs de documents utilisent l'`uuid` (ex. `/documents/550e8400-e29b-.../pdf`) plutôt que l'ID auto-incrémenté.
- **SQL Injection** : PDO avec `ATTR_EMULATE_PREPARES => false` et requêtes préparées systématiques.
- **CSRF** : jeton CSRF vérifié sur toutes les requêtes `POST`, `PUT`, `PATCH`, `DELETE`.
- **XSS** : échappement systématique via helper `e($value)` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) dans toutes les vues et templates PDF.

### 4.3 Gestion sécurisée des fichiers (`storage/`)
- Dossier `storage/` placé **en dehors** de la racine web `public/`.
- Upload de logos/signatures :
  - Vérification du type MIME réel côté serveur (`finfo_file`), uniquement `image/png`, `image/jpeg`, `image/webp`.
  - Taille maximale stricte (ex. 2 Mo) et re-traitement/renommage aléatoire (UUID + extension validée).
- Lecture des logos dans l'interface web et dans Dompdf via contrôleur/chemin interne contrôlé (jamais d'inclusion directe depuis une entrée utilisateur).

### 4.4 Secrets & Déploiement VPS
- Aucun secret dans le code source ni dans Git : tout passe par `.env` (`DB_*`, `AI_*`, `SMTP_*`, `APP_KEY`).
- Serveur web (Nginx ou Apache) configuré avec `DocumentRoot` pointant exclusivement sur `/path/to/DocExpress/public`.
- PHP 8.3-FPM avec `display_errors = Off` en production (logs dans `storage/logs/`).
- HTTPS obligatoire (Let's Encrypt / Certbot).
- Sauvegardes automatiques quotidiennes (cron) : dump MariaDB (`mysqldump`) + archive `storage/logos/`.

---

## Étape 5 — Feuille de Route de Développement (Jalons)

| Jalon | Objectif | Livrables clés |
| :--- | :--- | :--- |
| **Jalon 0 — Socle** | Initialiser le squelette technique | `composer.json`, Tailwind CSS compilé, Front Controller, Routeur, PDO, CSRF, Migrations SQL, Layout app responsive |
| **Jalon 1 — Comptes & Profils** | Espace personnel opérationnel | Inscription/Connexion/Reset MDP (PHPMailer), Tableau de bord, CRUD Multi-profils pro + upload logo sécurisé, Paramètres |
| **Jalon 2 — Phase 1 (Commerciaux)** | Cœur produit livrable rapidement | Carnet Clients, Catalogue, `CalculationService`, `NumberingService`, **Devis, Facture, Reçu, Bon de commande**, brouillons auto, duplication/conversion, Aperçu, **Export PDF (Dompdf)**, partage WhatsApp |
| **Jalon 3 — IA, Word & Modèles** | Industrialiser la rédaction & les quotas | `AiProviderInterface` (Gemini/OpenAI/Mistral), `QuotaService`, **Export Word (PHPWord)**, sauvegarde de modèles personnels |
| **Jalon 4 — Phase 2 (6 documents)** | Compléter le Catalogue V1 | Lettres (stage, emploi, administrative), Offre de services, Procès-verbal (PV), Compte rendu de réunion |
| **Jalon 5 — Mise en prod VPS** | Stabilisation & lancement | Tests fonctionnels, audit sécurité, configuration Nginx/PHP 8.3/HTTPS, backups automatisés |

---

## Prochaine action

Valider les 3 derniers choix avant d'initialiser le **Jalon 0** :
1. **Fournisseur IA par défaut** : `Gemini` (`gemini-2.5-flash`), `OpenAI` (`gpt-4o-mini`) ou `Mistral` (`mistral-small-latest`) ?
2. **Devise par défaut** : `XOF` (FCFA), `EUR`, `USD` ou configurable librement par profil (avec `XOF` par défaut) ?
3. **Démarrage du code** : on attaque directement l'initialisation du **Jalon 0** (structure des dossiers, `composer.json`, Tailwind CSS, migration SQL initiale et socle PHP) ?
