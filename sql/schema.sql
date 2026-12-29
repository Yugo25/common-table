-- Author: Teammate A
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    ticket        TEXT UNIQUE
);

CREATE TABLE IF NOT EXISTS places (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    osm_id   INTEGER UNIQUE,  -- the one map use , NULL for user added one 
    type     TEXT NOT NULL,
    name     TEXT NOT NULL,
    building TEXT,
    detail   TEXT,
    lat      REAL NOT NULL,      -- for microwave etc , use the building location geo info 
    lon      REAL NOT NULL,
    added_by INTEGER
);

-- Modified by Teammate B
CREATE TABLE IF NOT EXISTS favorites (
    user_id  INTEGER NOT NULL,
    place_id INTEGER NOT NULL,
    PRIMARY KEY (user_id, place_id), -- Teammate A fix , the missing comma 
	
	FOREIGN KEY (user_id) REFERENCES users(id),
	FOREIGN KEY (place_id) REFERENCES places(id)
);

CREATE TABLE IF NOT EXISTS price_reports (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL,
    place_id    INTEGER NOT NULL,
    price       REAL NOT NULL,
    reported_at TEXT DEFAULT CURRENT_TIMESTAMP,
	
    UNIQUE (user_id, place_id)
);

CREATE TABLE IF NOT EXISTS status_reports (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL,
    place_id    INTEGER NOT NULL,
    status      TEXT NOT NULL,
    reported_at TEXT DEFAULT CURRENT_TIMESTAMP,
	
    UNIQUE (user_id, place_id)
);

CREATE TABLE IF NOT EXISTS meal_groups (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    place_id      INTEGER NOT NULL,
    host_id       INTEGER NOT NULL,
    starts_at     TEXT NOT NULL,
    max_people    INTEGER NOT NULL,
    topic         TEXT,
    meeting_point TEXT,
    status        TEXT DEFAULT 'open'
);

CREATE TABLE IF NOT EXISTS group_members (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    group_id INTEGER NOT NULL,
    user_id  INTEGER NOT NULL,
	
    UNIQUE (group_id, user_id)
);

CREATE TABLE IF NOT EXISTS group_reports (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    group_id   INTEGER NOT NULL,
    user_id    INTEGER NOT NULL,
    reason     TEXT NOT NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS holidays (
    date TEXT PRIMARY KEY,
    name TEXT NOT NULL
);
