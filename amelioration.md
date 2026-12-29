# DocExpress : feuille de route des améliorations V2

Ce document regroupe les fonctionnalités différenciantes à fort impact à développer pour renforcer la valeur perçue de DocExpress sur le marché francophone et OHADA.

## 1. QR Code de vérification d'authenticité sur chaque PDF
- **Objectif** : lutter contre les faux reçus et fausses factures, et renforcer la crédibilité des documents émis sur DocExpress.
- **Fonctionnement** :
  - Génération d'un QR code discret intégré en bas de chaque document finalisé (devis, facture, reçu, bon de commande).
  - Le scan ouvre une page publique dédiée `/verify/{uuid}` affichant uniquement les informations de contrôle : statut authentique, raison sociale de l'émetteur, référence (`FAC-2026-0014`), montant TTC et date d'émission.
  - Aucune donnée sensible ou ligne confidentielle n'est exposée sur la page publique.

## 2. Acceptation et signature électronique du devis en ligne
- **Objectif** : accélérer la conversion des devis en factures directement depuis un smartphone.
- **Fonctionnement** :
  - Génération d'un lien public sécurisé (jeton signé) partageable par WhatsApp ou email.
  - Le client consulte le devis sur son téléphone, trace sa signature au doigt (canvas HTML5) et clique sur « Accepter le devis ».
  - Le devis passe automatiquement au statut `Accepté`, la signature client s'incruste dans le PDF final, l'émetteur reçoit une notification email, et la conversion en facture se fait en 1 clic.

## 3. Suivi des encaissements, acomptes et relances WhatsApp
- **Objectif** : transformer DocExpress en véritable outil de suivi de trésorerie quotidienne.
- **Fonctionnement** :
  - Ajout d'un statut de règlement sur les factures : `En attente`, `Acompte reçu`, `Payée`, `En retard`.
  - Enregistrement des paiements partiels avec calcul automatique du reste à payer et génération en 1 clic du reçu d'acompte ou de solde.
  - Bouton **Relancer sur WhatsApp** ou **Relancer par email** pré-rempli dès qu'une facture dépasse sa date d'échéance.

## 4. Générateur automatique de cachet professionnel
- **Objectif** : aider les freelances, PME et associations qui n'ont pas de scan propre de tampon physique.
- **Fonctionnement** :
  - Génération automatique d'un cachet vectoriel (rond ou rectangulaire) dans les paramètres du profil professionnel à partir de la raison sociale, de la ville, de l'IFU et du RCCM.
  - Choix de la couleur d'encre (vert émeraude, bleu officiel, noir, rouge) et incrustation directe sur les PDF.

## 5. Tableau de bord financier (chiffre d'affaires et impayés)
- **Objectif** : fidéliser les utilisateurs sur la durée en leur donnant une vision immédiate de leurs revenus.
- **Fonctionnement** :
  - Indicateurs mensuels et annuels sur le tableau de bord : total facturé, total encaissé, reste à encaisser, taux de conversion des devis.
  - Export CSV / récapitulatif mensuel pour faciliter la comptabilité.

## 6. Améliorations complémentaires envisageables
- Choix entre 3 thèmes visuels PDF par profil (Classique, Moderne, Épuré).
- Activation de **Paddle** (`PADDLE_ENABLED=true`) dès validation du compte pour les cartes bancaires internationales.
- Ajout optionnel de **Cloudflare Turnstile** sur `/register` et `/login` si le trafic public augmente fortement.
