-- Ajout du type de profil (professionnel ou personnel)
ALTER TABLE business_profiles
    ADD COLUMN IF NOT EXISTS profile_type ENUM('professional', 'personal') NOT NULL DEFAULT 'professional' AFTER user_id;
