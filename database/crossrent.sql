CREATE TABLE users (
  id VARCHAR(20) PRIMARY KEY,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  profile_pic VARCHAR(255) DEFAULT NULL,
  id_number VARCHAR(20) DEFAULT NULL,
  program VARCHAR(100) DEFAULT NULL,
  course VARCHAR(100) DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
  id VARCHAR(20) PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  slug VARCHAR(80) NOT NULL UNIQUE,
  icon VARCHAR(60) NOT NULL DEFAULT 'grid-outline',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE items (
  id VARCHAR(20) PRIMARY KEY,
  owner_id VARCHAR(20) NOT NULL,
  category_id VARCHAR(20) NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  rental_period ENUM('Hour','Day','Week','Month') NOT NULL DEFAULT 'Day',
  location VARCHAR(255) NOT NULL DEFAULT 'HCDC Campus',
  status ENUM('Available','Rented','Unavailable') NOT NULL DEFAULT 'Available',
  image_path VARCHAR(255) DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
);

CREATE TABLE transactions (
  id VARCHAR(20) PRIMARY KEY,
  item_id VARCHAR(20) NOT NULL,
  owner_id VARCHAR(20) NOT NULL,
  renter_id VARCHAR(20) NOT NULL,
  status ENUM('requested','rented','completed','cancelled') NOT NULL DEFAULT 'requested',
  rent_period VARCHAR(60),
  rent_price DECIMAL(10,2),
  quantity INT NOT NULL DEFAULT 1,
  claim_location VARCHAR(255) DEFAULT NULL,
  receipt_number VARCHAR(40) DEFAULT NULL,
  show_to_owner TINYINT(1) NOT NULL DEFAULT 1,
  show_to_renter TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  status_changed_at DATETIME DEFAULT NULL,
  approved_at DATETIME DEFAULT NULL,
  rented_at DATETIME DEFAULT NULL,
  deadline_at DATETIME DEFAULT NULL,
  penalty_per_hour DECIMAL(10,2) NOT NULL DEFAULT 10.00,
  penalty_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  penalty_paid TINYINT(1) NOT NULL DEFAULT 0,
  completed_at DATETIME DEFAULT NULL,
  returned_at DATETIME DEFAULT NULL,
  cancelled_at DATETIME DEFAULT NULL,
  cancellation_reason VARCHAR(20) DEFAULT NULL,
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (renter_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE conversations (
  id VARCHAR(20) PRIMARY KEY,
  item_id VARCHAR(20) NOT NULL,
  owner_id VARCHAR(20) NOT NULL,
  renter_id VARCHAR(20) NOT NULL,
  UNIQUE KEY uq_conv (item_id, owner_id, renter_id),
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (renter_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE messages (
  id VARCHAR(20) PRIMARY KEY,
  conversation_id VARCHAR(20) NOT NULL,
  sender_id VARCHAR(20) NOT NULL,
  body TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE notifications (
  id VARCHAR(20) PRIMARY KEY,
  user_id VARCHAR(20) NOT NULL,
  title VARCHAR(120) NOT NULL,
  body VARCHAR(500) NOT NULL,
  link VARCHAR(255) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_user_read_created (user_id, is_read, created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);