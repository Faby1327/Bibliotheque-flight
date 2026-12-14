PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS parametres (
    cle TEXT PRIMARY KEY,
    valeur TEXT NOT NULL,
    description TEXT,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS livres (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL,
    auteur TEXT NOT NULL,
    description TEXT,
    prix INTEGER NOT NULL DEFAULT 0 CHECK (prix >= 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    couverture_base64 TEXT,
    couverture TEXT,
    categorie_id INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT,
    role TEXT NOT NULL DEFAULT 'membre',
    email_verified_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS user_preferences (
    utilisateur_id INTEGER PRIMARY KEY,
    language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
    dashboard_notifications_enabled INTEGER NOT NULL DEFAULT 1
        CHECK (dashboard_notifications_enabled IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS email_verification_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    target_email TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_email_verification_tokens_user
    ON email_verification_tokens(utilisateur_id);

CREATE INDEX IF NOT EXISTS idx_email_verification_tokens_target
    ON email_verification_tokens(target_email);

CREATE TABLE IF NOT EXISTS email_verification_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash TEXT NOT NULL,
    requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_email_verification_requests_email_requested
    ON email_verification_requests(email_hash, requested_at);

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_utilisateur
    ON password_reset_tokens(utilisateur_id);

CREATE TABLE IF NOT EXISTS password_reset_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash TEXT NOT NULL,
    requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_password_reset_requests_email_requested
    ON password_reset_requests(email_hash, requested_at);

CREATE TABLE IF NOT EXISTS AuditLog (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    acteur_nom TEXT,
    action TEXT NOT NULL CHECK (action IN (
        'login_failed',
        'book_soft_deleted',
        'book_restored',
        'book_permanently_deleted',
        'order_line_deleted'
    )),
    cible_type TEXT NOT NULL,
    cible_id INTEGER,
    details TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_audit_log_created_at
    ON AuditLog(created_at DESC);

CREATE INDEX IF NOT EXISTS idx_audit_log_action
    ON AuditLog(action);

CREATE INDEX IF NOT EXISTS idx_audit_log_utilisateur
    ON AuditLog(utilisateur_id);

CREATE TABLE IF NOT EXISTS commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    membre_id INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'draft'
        CHECK (statut IN ('draft', 'validated', 'delivered', 'cancelled', 'rejected')),
    total_ar INTEGER NOT NULL DEFAULT 0 CHECK (total_ar >= 0),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (membre_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS historique_statuts_commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    ancien_statut TEXT,
    nouveau_statut TEXT NOT NULL
        CHECK (nouveau_statut IN ('draft', 'validated', 'delivered', 'cancelled', 'rejected')),
    utilisateur_id INTEGER,
    utilisateur_nom TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_historique_statuts_commandes_commande_date
    ON historique_statuts_commandes (commande_id, created_at, id);

CREATE TABLE IF NOT EXISTS commande_lignes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    livre_id INTEGER,
    titre_livre TEXT NOT NULL,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire_ar INTEGER NOT NULL CHECK (prix_unitaire_ar >= 0),
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE SET NULL
);

CREATE TRIGGER IF NOT EXISTS commande_lignes_after_insert
AFTER INSERT ON commande_lignes
BEGIN
    UPDATE commandes
    SET total_ar = (
        SELECT COALESCE(SUM(quantite * prix_unitaire_ar), 0)
        FROM commande_lignes
        WHERE commande_id = NEW.commande_id
    )
    WHERE id = NEW.commande_id;
END;

CREATE TRIGGER IF NOT EXISTS commande_lignes_after_update
AFTER UPDATE ON commande_lignes
BEGIN
    UPDATE commandes
    SET total_ar = (
        SELECT COALESCE(SUM(quantite * prix_unitaire_ar), 0)
        FROM commande_lignes
        WHERE commande_id = NEW.commande_id
    )
    WHERE id = NEW.commande_id;
END;

CREATE TRIGGER IF NOT EXISTS commande_lignes_after_delete
AFTER DELETE ON commande_lignes
BEGIN
    UPDATE commandes
    SET total_ar = (
        SELECT COALESCE(SUM(quantite * prix_unitaire_ar), 0)
        FROM commande_lignes
        WHERE commande_id = OLD.commande_id
    )
    WHERE id = OLD.commande_id;
END;
