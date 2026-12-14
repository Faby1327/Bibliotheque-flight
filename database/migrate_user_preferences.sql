CREATE TABLE IF NOT EXISTS user_preferences (
    utilisateur_id INTEGER PRIMARY KEY,
    language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
    dashboard_notifications_enabled INTEGER NOT NULL DEFAULT 1
        CHECK (dashboard_notifications_enabled IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);
