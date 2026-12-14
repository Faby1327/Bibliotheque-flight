CREATE TABLE IF NOT EXISTS commande_idempotence (
    utilisateur_id INTEGER NOT NULL,
    cle_hash TEXT NOT NULL,
    commande_id INTEGER NOT NULL UNIQUE,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (utilisateur_id, cle_hash),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE
);
