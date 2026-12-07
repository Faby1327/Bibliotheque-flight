INSERT OR IGNORE INTO categories (nom) VALUES
    ('Littérature étrangère'),
    ('Roman'),
    ('Science-Fiction');

INSERT INTO livres (titre, auteur, description, couverture_base64, categorie_id) VALUES
    ('Flashlight', 'Susan Choi', 'Roman contemporain.', NULL, 1),
    ('Le Petit Prince', 'Antoine de Saint-Exupéry', 'Classique illustré.', NULL, 2),
    ('Dune', 'Frank Herbert', 'Roman de science-fiction.', NULL, 3),
    ('Fondation', 'Isaac Asimov', 'Le début du cycle de science-fiction.', NULL, 3),
    ('Le Hobbit', 'J. R. R. Tolkien', 'Un voyage inattendu en Terre du Milieu.', NULL, 1),
    ('1984', 'George Orwell', 'Un roman dystopique devenu un classique.', NULL, 2);

INSERT OR IGNORE INTO utilisateurs (nom, email, role) VALUES
    ('Alice Rakoto', 'alice@example.com', 'bibliothecaire'),
    ('Bob Randria', 'bob@example.com', 'utilisateur');