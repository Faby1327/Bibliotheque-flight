INSERT OR IGNORE INTO parametres (cle, valeur, description) VALUES
    ('late_order_minutes', '30', 'Délai, en minutes, avant qu’une commande brouillon soit considérée en retard'),
    ('trash_retention_minutes', '43200', 'Durée de conservation, en minutes, des livres dans la corbeille');

INSERT OR IGNORE INTO categories (nom) VALUES
    ('Littérature étrangère'),
    ('Roman'),
    ('Science-Fiction');

INSERT INTO livres (titre, auteur, description, prix, stock, couverture_base64, couverture, categorie_id) VALUES
    ('Flashlight', 'Susan Choi', 'Roman contemporain.', 50000, 2, NULL, 'flashlight.jpg', 1),
    ('Le Petit Prince', 'Antoine de Saint-Exupéry', 'Classique illustré.', 40000, 12, NULL, 'lepetitprince.jpg', 2),
    ('Dune', 'Frank Herbert', 'Roman de science-fiction.', 60000, 0, NULL, 'dune.jpg', 3),
    ('Fondation', 'Isaac Asimov', 'Le début du cycle de science-fiction.', 55000, 8, NULL, 'Foundation.jpg', 3),
    ('Le Hobbit', 'J. R. R. Tolkien', 'Un voyage inattendu en Terre du Milieu.', 50000, 4, NULL, 'lehobbit.png', 1),
    ('1984', 'George Orwell', 'Un roman dystopique devenu un classique.', 45000, 20, NULL, '1984.jpg', 2),
    ('La Peste', 'Albert Camus', 'Un récit sur une épidémie dans la ville d’Oran.', 45000, 5, NULL, 'lapeste.jpeg', 2),
    ('Voyage au centre de la Terre', 'Jules Verne', 'Une aventure scientifique au cœur de la planète.', 50000, 3, NULL, 'voyage.jpg', 3),
    ('L’Étranger', 'Albert Camus', 'Un roman majeur de la littérature française.', 40000, 9, NULL, 'letranger.jpg', 2),
    ('Dracula', 'Bram Stoker', 'Un classique du roman gothique.', 45000, 1, NULL, 'dracula.jpg', 1);

INSERT INTO utilisateurs (nom, email, password_hash, role, email_verified_at) VALUES
    (
        'Admin',
        'admin@gmail.com',
        '$2y$10$EDv0yJ3wkSixKiT20NXC8uvB7BkBqRB0Jc7q0AjYwM.0kr7Tjdj22',
        'admin',
        CURRENT_TIMESTAMP
    );
