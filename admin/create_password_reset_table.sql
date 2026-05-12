-- Table pour la réinitialisation du mot de passe administrateur
-- Exécuter ce SQL dans phpMyAdmin ou en ligne de commande

CREATE TABLE IF NOT EXISTS password_reset (
    id_reset INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_expires (expires_at)
);

-- Note: Cette table peut être utilisée pour tous les utilisateurs (admin et client)
-- Si vous voulez une table séparée pour les admins, vous pouvez ajouter une colonne role
