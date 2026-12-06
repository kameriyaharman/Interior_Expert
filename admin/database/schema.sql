-- Interior Expert — MySQL schema (MySQL 5.7+ / MariaDB 10.3+)
-- Runs automatically on first visit (see lib/db.php -> ie_install()).

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL DEFAULT '',
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(160) NULL,
  role ENUM('owner','admin','designer','supervisor','customer') NOT NULL DEFAULT 'customer',
  password_hash VARCHAR(255) NULL,
  city VARCHAR(80) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS api_tokens (
  token CHAR(64) PRIMARY KEY,
  user_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS otps (
  phone VARCHAR(20) PRIMARY KEY,
  code VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  skey VARCHAR(80) PRIMARY KEY,
  svalue TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Rate list used by the quotation builder and the cost estimator. All rates per sq ft unless unit says otherwise.
CREATE TABLE IF NOT EXISTS rate_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(60) NOT NULL,
  name VARCHAR(160) NOT NULL,
  tier ENUM('essential','premium','luxury','other') NOT NULL DEFAULT 'other',
  unit VARCHAR(20) NOT NULL DEFAULT 'sq ft',
  rate DECIMAL(10,2) NOT NULL DEFAULT 0,
  rate_max DECIMAL(10,2) NULL,
  description TEXT NULL,
  needs_confirmation TINYINT(1) NOT NULL DEFAULT 0,
  est_key VARCHAR(30) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Portfolio / design gallery shown in the customer app
CREATE TABLE IF NOT EXISTS designs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  room_type ENUM('kitchen','wardrobe','living','bedroom','ceiling','office','other') NOT NULL DEFAULT 'other',
  size_text VARCHAR(80) NULL,
  material VARCHAR(120) NULL,
  finish VARCHAR(120) NULL,
  hardware VARCHAR(120) NULL,
  cost_min DECIMAL(12,2) NULL,
  cost_max DECIMAL(12,2) NULL,
  delivery VARCHAR(60) NULL,
  image VARCHAR(255) NULL,
  published TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saved_designs (
  user_id INT NOT NULL,
  design_id INT NOT NULL,
  PRIMARY KEY (user_id, design_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS leads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(20) NULL,
  customer_id INT NULL,
  property VARCHAR(255) NULL,
  home_type VARCHAR(20) NULL,
  needs VARCHAR(255) NULL,
  source ENUM('app','instagram','google','referral','walkin','call','whatsapp','other') NOT NULL DEFAULT 'app',
  status ENUM('new','visit_fixed','quote_sent','won','lost','follow_up') NOT NULL DEFAULT 'new',
  budget_min DECIMAL(12,2) NULL,
  budget_max DECIMAL(12,2) NULL,
  assigned_to INT NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS site_visits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lead_id INT NULL,
  customer_id INT NULL,
  address VARCHAR(255) NOT NULL,
  visit_date DATE NOT NULL,
  visit_time VARCHAR(20) NULL,
  floor_plan VARCHAR(255) NULL,
  assigned_to INT NULL,
  status ENUM('scheduled','done','cancelled') NOT NULL DEFAULT 'scheduled',
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Measurements in feet (decimal) — area in sq ft is computed
CREATE TABLE IF NOT EXISTS measurements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  visit_id INT NULL,
  project_id INT NULL,
  room VARCHAR(80) NOT NULL,
  label VARCHAR(120) NOT NULL,
  length_ft DECIMAL(8,2) NULL,
  width_ft DECIMAL(8,2) NULL,
  area_sqft DECIMAL(10,2) NULL,
  notes TEXT NULL,
  photo VARCHAR(255) NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NULL,
  customer_id INT NULL,
  lead_id INT NULL,
  title VARCHAR(160) NOT NULL,
  address VARCHAR(255) NULL,
  home_type VARCHAR(20) NULL,
  contract_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  stage VARCHAR(60) NULL,
  progress INT NOT NULL DEFAULT 0,
  designer_id INT NULL,
  supervisor_id INT NULL,
  start_date DATE NULL,
  handover_date DATE NULL,
  status ENUM('design','running','snag','handover','completed','on_hold') NOT NULL DEFAULT 'design',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS project_stages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  due_date DATE NULL,
  status ENUM('pending','in_progress','done') NOT NULL DEFAULT 'pending',
  sort INT NOT NULL DEFAULT 0,
  KEY k_project (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS quotations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  number VARCHAR(40) NULL,
  project_id INT NULL,
  lead_id INT NULL,
  customer_id INT NULL,
  customer_name VARCHAR(120) NULL,
  version INT NOT NULL DEFAULT 1,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst_percent DECIMAL(5,2) NOT NULL DEFAULT 18,
  gst DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('draft','sent','approved','rejected') NOT NULL DEFAULT 'draft',
  signed_name VARCHAR(120) NULL,
  signed_at DATETIME NULL,
  notes TEXT NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS quotation_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quotation_id INT NOT NULL,
  room VARCHAR(80) NULL,
  description VARCHAR(255) NOT NULL,
  rate_item_id INT NULL,
  length_ft DECIMAL(8,2) NULL,
  width_ft DECIMAL(8,2) NULL,
  qty DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit VARCHAR(20) NOT NULL DEFAULT 'sq ft',
  rate DECIMAL(10,2) NOT NULL DEFAULT 0,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  KEY k_q (quotation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3D designs for customer approval
CREATE TABLE IF NOT EXISTS project_designs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  version INT NOT NULL DEFAULT 1,
  image VARCHAR(255) NULL,
  notes TEXT NULL,
  status ENUM('pending','approved','changes') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS design_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_design_id INT NOT NULL,
  user_id INT NULL,
  comment TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS site_updates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  user_id INT NULL,
  stage VARCHAR(120) NULL,
  progress INT NULL,
  text TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_project (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS update_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  update_id INT NOT NULL,
  path VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payment_milestones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  note VARCHAR(160) NULL,
  percent DECIMAL(5,2) NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  due_date DATE NULL,
  status ENUM('upcoming','due','paid') NOT NULL DEFAULT 'upcoming',
  paid_at DATETIME NULL,
  method VARCHAR(40) NULL,
  reference VARCHAR(120) NULL,
  sort INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vendors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  category VARCHAR(60) NULL,
  phone VARCHAR(20) NULL,
  notes TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS workers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  trade VARCHAR(60) NULL,
  daily_wage DECIMAL(10,2) NOT NULL DEFAULT 0,
  phone VARCHAR(20) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  worker_id INT NOT NULL,
  work_date DATE NOT NULL,
  status ENUM('present','half','absent') NOT NULL DEFAULT 'present',
  wage DECIMAL(10,2) NOT NULL DEFAULT 0,
  marked_by INT NULL,
  UNIQUE KEY uq_att (project_id, worker_id, work_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS material_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  item VARCHAR(160) NOT NULL,
  qty DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit VARCHAR(20) NULL,
  vendor_id INT NULL,
  amount DECIMAL(12,2) NULL,
  needed_by DATE NULL,
  status ENUM('pending','approved','rejected','delivered') NOT NULL DEFAULT 'pending',
  requested_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Money out: material, labour, vendor, transport, office, marketing ... (project_id NULL = office expense)
CREATE TABLE IF NOT EXISTS expenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NULL,
  category ENUM('material','labour','vendor','transport','office','marketing','other') NOT NULL DEFAULT 'other',
  vendor_id INT NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('paid','due') NOT NULL DEFAULT 'paid',
  note VARCHAR(255) NULL,
  expense_date DATE NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS snags (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  status ENUM('pending','fixed') NOT NULL DEFAULT 'pending',
  photo VARCHAR(255) NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS warranties (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  item VARCHAR(120) NOT NULL,
  years INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS service_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NULL,
  customer_id INT NULL,
  issue VARCHAR(120) NOT NULL,
  description TEXT NULL,
  photo VARCHAR(255) NULL,
  status ENUM('open','assigned','closed') NOT NULL DEFAULT 'open',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NULL,
  customer_id INT NULL,
  rating INT NOT NULL,
  comment TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS referrals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NULL,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  status ENUM('new','contacted','converted','rewarded') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
