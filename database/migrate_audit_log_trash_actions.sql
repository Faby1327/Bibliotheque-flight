BEGIN IMMEDIATE;

CREATE TABLE AuditLog_new (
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

INSERT INTO AuditLog_new
    (id, utilisateur_id, acteur_nom, action, cible_type, cible_id, details, created_at)
SELECT id, utilisateur_id, acteur_nom, action, cible_type, cible_id, details, created_at
FROM AuditLog;

DROP TABLE AuditLog;
ALTER TABLE AuditLog_new RENAME TO AuditLog;

CREATE INDEX idx_audit_log_created_at ON AuditLog(created_at DESC);
CREATE INDEX idx_audit_log_action ON AuditLog(action);
CREATE INDEX idx_audit_log_utilisateur ON AuditLog(utilisateur_id);

COMMIT;
