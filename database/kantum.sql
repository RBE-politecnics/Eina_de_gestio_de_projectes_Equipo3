-- Kantum: script de la base de dades (SQL Server)
-- Crea les taules i hi insereix les dades de prova.
-- Les contrasenyes estan guardades xifrades (bcrypt), igual que les guarda Laravel.
--
-- Usuaris de prova:
--   superadmin@gmail.com  contrasenya: SuperAdmin   (administrador dels 2 projectes)
--   Usuari de prova 1     contrasenya: password
--   Usuari de prova 2     contrasenya: password
--
-- Executeu-lo sobre una base de dades buida (p. ex. amb SQL Server Management Studio).

-- ---------------------------------------------------------------
-- TAULES
-- ---------------------------------------------------------------

CREATE TABLE users (
    id       INT IDENTITY(1,1) PRIMARY KEY,
    email    NVARCHAR(255) NOT NULL,
    password NVARCHAR(255) NOT NULL
);

CREATE TABLE projects (
    id          INT IDENTITY(1,1) PRIMARY KEY,
    nom         NVARCHAR(255) NOT NULL,
    created_at  DATETIME NULL,
    updated_at  DATETIME NULL,
    color       NVARCHAR(255) NULL DEFAULT '#FFFFFF',
    descripcion NVARCHAR(MAX) NULL
);

CREATE TABLE rols (
    id  INT IDENTITY(1,1) PRIMARY KEY,
    nom NVARCHAR(255) NOT NULL
);

CREATE TABLE estats (
    id       INT IDENTITY(1,1) PRIMARY KEY,
    nom      NVARCHAR(255) NOT NULL,
    bloqueja BIT NOT NULL DEFAULT 0
);

CREATE TABLE tipus_tasca (
    id    INT IDENTITY(1,1) PRIMARY KEY,
    nom   NVARCHAR(255) NOT NULL,
    color NVARCHAR(255) NOT NULL DEFAULT '#007BFF'
);

CREATE TABLE projecte__usuaris (
    id          INT IDENTITY(1,1) PRIMARY KEY,
    projecte_id INT NOT NULL,
    users_id    INT NOT NULL,
    rols_id     INT NOT NULL,
    FOREIGN KEY (projecte_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (users_id)    REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (rols_id)     REFERENCES rols(id) ON DELETE CASCADE
);

CREATE TABLE tasques (
    id                INT IDENTITY(1,1) PRIMARY KEY,
    projecte_id       INT NOT NULL,
    users_id          INT NOT NULL,
    nom               NVARCHAR(255) NOT NULL,
    created_at        DATETIME NULL,
    updated_at        DATETIME NULL,
    data_finalitzacio DATE NULL,
    estats_id         INT NOT NULL,
    comentaris        NVARCHAR(MAX) NULL,
    progres           INT NOT NULL DEFAULT 0,
    color             NVARCHAR(255) NULL DEFAULT '#FFFFFF',
    tipus_id          INT NULL,
    FOREIGN KEY (projecte_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (users_id)    REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (estats_id)   REFERENCES estats(id) ON DELETE CASCADE,
    FOREIGN KEY (tipus_id)    REFERENCES tipus_tasca(id) ON DELETE SET NULL
);

-- Taula que Laravel fa servir per guardar les sessions (login)
CREATE TABLE sessions (
    id            NVARCHAR(255) PRIMARY KEY,
    user_id       INT NULL,
    ip_address    NVARCHAR(45) NULL,
    user_agent    NVARCHAR(MAX) NULL,
    payload       NVARCHAR(MAX) NOT NULL,
    last_activity INT NOT NULL
);

-- ---------------------------------------------------------------
-- DADES DE PROVA
-- ---------------------------------------------------------------

INSERT INTO users (email, password) VALUES
('superadmin@gmail.com', '$2y$12$dLY/rjTe741/skl8LpOnqu/QIt3nJOjuQnpvcquE/gZQakCsDyYFW'),
('Usuari de prova 1',    '$2y$12$vi5DQHyImRFu2EW.2Ku.geFkpWK9wRCSE.RsoiAkmBfchyEJq2r2i'),
('Usuari de prova 2',    '$2y$12$vi5DQHyImRFu2EW.2Ku.geFkpWK9wRCSE.RsoiAkmBfchyEJq2r2i');

INSERT INTO rols (nom) VALUES
('Administrador'),
('Col·laborador');

INSERT INTO estats (nom, bloqueja) VALUES
('Per fer', 0),
('En progrés', 0),
('Feta', 1);

INSERT INTO tipus_tasca (nom, color) VALUES
('Disseny', '#a855f7'),
('Front-end', '#3b82f6'),
('Back-end', '#22c55e'),
('Base de dades', '#f59e0b'),
('QA', '#FF6B6B');

INSERT INTO projects (nom, color, descripcion, created_at, updated_at) VALUES
('melapela',   '#198754', 'Descripción del proyecto melapela',   GETDATE(), GETDATE()),
('nomelapela', '#0d6efd', 'Descripción del proyecto nomelapela', GETDATE(), GETDATE());

-- superadmin és administrador dels dos projectes
INSERT INTO projecte__usuaris (projecte_id, users_id, rols_id) VALUES
(1, 1, 1),
(2, 1, 1);

INSERT INTO tasques (projecte_id, users_id, nom, data_finalitzacio, estats_id, comentaris, progres, color, created_at, updated_at) VALUES
(1, 1, 'Preparar entorn de proves', DATEADD(DAY, 7, CAST(GETDATE() AS DATE)), 2, 'Tasques creada pel seeder.', 25, '#3498DB', GETDATE(), GETDATE());
