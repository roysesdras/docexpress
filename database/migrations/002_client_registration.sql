-- Migration 002 : Ajout du numéro d'immatriculation (RCCM / RCS / RC) sur les clients

ALTER TABLE clients
    ADD COLUMN IF NOT EXISTS registration_number VARCHAR(100) NULL AFTER tax_id;
