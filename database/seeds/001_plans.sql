-- Seed 001 : Plans tarifaires par défaut (Freemium / Pro / Business)

INSERT INTO plans (code, name, monthly_doc_limit, monthly_ai_limit, max_profiles, allow_word_export, allow_custom_templates, price_monthly, price_yearly)
VALUES
    ('free', 'Gratuit', 10, 5, 1, 0, 0, 0.00, 0.00),
    ('pro', 'Pro', 100, 60, 3, 1, 1, 5000.00, 50000.00),
    ('business', 'Business', NULL, NULL, 10, 1, 1, 15000.00, 150000.00)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    monthly_doc_limit = VALUES(monthly_doc_limit),
    monthly_ai_limit = VALUES(monthly_ai_limit),
    max_profiles = VALUES(max_profiles),
    allow_word_export = VALUES(allow_word_export),
    allow_custom_templates = VALUES(allow_custom_templates),
    price_monthly = VALUES(price_monthly),
    price_yearly = VALUES(price_yearly);
