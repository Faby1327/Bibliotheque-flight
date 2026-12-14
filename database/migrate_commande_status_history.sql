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
