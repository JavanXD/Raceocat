CREATE TABLE IF NOT EXISTS bank (
  accountID INTEGER PRIMARY KEY AUTOINCREMENT,
  userID INTEGER NOT NULL,
  balance INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS likes (
  likeID INTEGER PRIMARY KEY AUTOINCREMENT,
  postingID INTEGER NOT NULL,
  userID INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS logins (
  loginID INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT,
  code INTEGER,
  success INTEGER,
  timestamp INTEGER NOT NULL DEFAULT (unixepoch())
);

CREATE TABLE IF NOT EXISTS postings (
  postingID INTEGER PRIMARY KEY AUTOINCREMENT,
  timestamp INTEGER NOT NULL DEFAULT (unixepoch()),
  text TEXT NOT NULL DEFAULT '',
  userID INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS user (
  userID INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT,
  code INTEGER
);

INSERT OR IGNORE INTO bank (accountID, userID, balance) VALUES
  (1, 1, 2500),
  (2, 2, 600);

INSERT OR IGNORE INTO likes (likeID, postingID, userID) VALUES
  (1, 1, 2),
  (2, 1, 1);

INSERT OR IGNORE INTO logins (loginID, email, code, success, timestamp) VALUES
  (1, 'user2@example.org', 1234, NULL, 1621301405);

INSERT OR IGNORE INTO postings (postingID, timestamp, text, userID) VALUES
  (1, 1621301299, 'My first twitter tweet! :-)', 1);

INSERT OR IGNORE INTO user (userID, email, code) VALUES
  (1, 'raceme@example.org', 22),
  (2, 'user2@example.org', 12);
