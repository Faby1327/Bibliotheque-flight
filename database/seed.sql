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
    ('1984', 'George Orwell', 'Un roman dystopique devenu un classique.', NULL, 2),
    ('La Peste', 'Albert Camus', 'Un récit sur une épidémie dans la ville d’Oran.', NULL, 2),
    ('Voyage au centre de la Terre', 'Jules Verne', 'Une aventure scientifique au cœur de la planète.', NULL, 3),
    ('L’Étranger', 'Albert Camus', 'Un roman majeur de la littérature française.', NULL, 2),
    ('Dracula', 'Bram Stoker', 'Un classique du roman gothique.', NULL, 1);

INSERT INTO utilisateurs (nom, email, password_hash, role) VALUES
    (
        'Admin',
        'admin@gmail.com',
        '$2y$10$g5P4oAMtj8VeD4AxK5utXOL.zxKjKBmOJyHQz7uqYsp6E9LmZ9msG',
        'bibliothecaire'
    );
