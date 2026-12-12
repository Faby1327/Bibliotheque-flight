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
