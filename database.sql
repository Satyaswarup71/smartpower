-- ============================================================
-- SmartPower Web 2.0 — Full MySQL Database
-- ============================================================

CREATE DATABASE IF NOT EXISTS smartpower2_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartpower2_db;

-- ─────────────────────────────────────────
-- USERS
-- ─────────────────────────────────────────
CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120) NOT NULL,
  email       VARCHAR(180) UNIQUE NOT NULL,
  password    VARCHAR(255) NOT NULL,
  phone       VARCHAR(20),
  role        ENUM('admin','user') DEFAULT 'user',
  eco_score   INT DEFAULT 0,
  avatar      VARCHAR(255) DEFAULT NULL,
  is_active   TINYINT(1) DEFAULT 1,
  last_login  TIMESTAMP NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ─────────────────────────────────────────
-- SESSIONS (server-side session store)
-- ─────────────────────────────────────────
CREATE TABLE user_sessions (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  token       VARCHAR(128) UNIQUE NOT NULL,
  ip_address  VARCHAR(45),
  user_agent  TEXT,
  expires_at  TIMESTAMP NOT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- BUILDINGS / LOCATIONS
-- ─────────────────────────────────────────
CREATE TABLE buildings (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  name        VARCHAR(120) NOT NULL,
  address     TEXT,
  type        ENUM('home','office','industrial','school') DEFAULT 'home',
  city        VARCHAR(80),
  state       VARCHAR(80),
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- APPLIANCES
-- ─────────────────────────────────────────
CREATE TABLE appliances (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  building_id INT NOT NULL,
  name        VARCHAR(120) NOT NULL,
  wattage     DECIMAL(10,2) NOT NULL,
  room        VARCHAR(80),
  category    ENUM('cooling','heating','lighting','entertainment','kitchen','utility') DEFAULT 'utility',
  status      ENUM('on','off','idle') DEFAULT 'off',
  star_rating TINYINT DEFAULT 3,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- POWER READINGS (IoT / Manual)
-- ─────────────────────────────────────────
CREATE TABLE power_readings (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  building_id   INT NOT NULL,
  appliance_id  INT,
  voltage       DECIMAL(6,2) DEFAULT 230,
  current_amps  DECIMAL(6,3),
  power_watts   DECIMAL(10,2) NOT NULL,
  energy_kwh    DECIMAL(10,5),
  reading_time  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE CASCADE,
  FOREIGN KEY (appliance_id) REFERENCES appliances(id) ON DELETE SET NULL
);

-- ─────────────────────────────────────────
-- DAILY ENERGY SUMMARY
-- ─────────────────────────────────────────
CREATE TABLE energy_summary (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  building_id   INT NOT NULL,
  date          DATE NOT NULL,
  total_kwh     DECIMAL(10,4) DEFAULT 0,
  total_cost    DECIMAL(10,2) DEFAULT 0,
  peak_watts    DECIMAL(10,2),
  avg_watts     DECIMAL(10,2),
  carbon_kg     DECIMAL(8,4),
  UNIQUE KEY uq_bld_date (building_id, date),
  FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- AI SUGGESTIONS (editable from backend)
-- ─────────────────────────────────────────
CREATE TABLE suggestions (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  building_id INT,
  type        ENUM('saving','maintenance','weather','upgrade') DEFAULT 'saving',
  title       VARCHAR(200) NOT NULL,
  message     TEXT NOT NULL,
  saving_amount DECIMAL(8,2) COMMENT 'Estimated monthly saving in INR',
  priority    ENUM('low','medium','high','critical') DEFAULT 'medium',
  is_read     TINYINT(1) DEFAULT 0,
  is_dismissed TINYINT(1) DEFAULT 0,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- ALERTS / NOTIFICATIONS
-- ─────────────────────────────────────────
CREATE TABLE alerts (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  building_id INT,
  type        ENUM('high_consumption','low_usage','voltage_issue','weather','maintenance','achievement') NOT NULL,
  title       VARCHAR(200) NOT NULL,
  message     TEXT NOT NULL,
  is_read     TINYINT(1) DEFAULT 0,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- COMMUNITY CHALLENGES
-- ─────────────────────────────────────────
CREATE TABLE challenges (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(200) NOT NULL,
  description  TEXT,
  target_kwh   DECIMAL(10,2),
  reward_pts   INT DEFAULT 10,
  difficulty   ENUM('easy','medium','hard') DEFAULT 'easy',
  start_date   DATE,
  end_date     DATE,
  is_active    TINYINT(1) DEFAULT 1,
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ─────────────────────────────────────────
-- ARTICLES (awareness hub)
-- ─────────────────────────────────────────
CREATE TABLE articles (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(300) NOT NULL,
  excerpt     TEXT,
  content     LONGTEXT,
  category    ENUM('renewable','conservation','tips','technology','case_study') DEFAULT 'tips',
  author_id   INT,
  views       INT DEFAULT 0,
  is_published TINYINT(1) DEFAULT 1,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ─────────────────────────────────────────
-- SITE SETTINGS (admin-editable)
-- ─────────────────────────────────────────
CREATE TABLE site_settings (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) UNIQUE NOT NULL,
  setting_val TEXT,
  label       VARCHAR(200),
  description TEXT,
  type        ENUM('text','number','color','boolean','textarea') DEFAULT 'text',
  group_name  VARCHAR(80) DEFAULT 'general',
  updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ─────────────────────────────────────────
-- SEED DATA
-- ─────────────────────────────────────────

-- Users (password = "password123")
INSERT INTO users (name, email, password, phone, role, eco_score) VALUES
('Admin User',    'admin@smartpower.com',  '$2y$12$LKVzRxqI2qEqnRXuMgC3EOwQLDFNbxkGCDY0X8GcSuNNYBnC5Uy4S', '9876543210', 'admin', 450),
('Rahul Sharma',  'rahul@example.com',     '$2y$12$LKVzRxqI2qEqnRXuMgC3EOwQLDFNbxkGCDY0X8GcSuNNYBnC5Uy4S', '9811223344', 'user',  180),
('Priya Singh',   'priya@example.com',     '$2y$12$LKVzRxqI2qEqnRXuMgC3EOwQLDFNbxkGCDY0X8GcSuNNYBnC5Uy4S', '9833445566', 'user',  320),
('Amit Kumar',    'amit@example.com',      '$2y$12$LKVzRxqI2qEqnRXuMgC3EOwQLDFNbxkGCDY0X8GcSuNNYBnC5Uy4S', '9855667788', 'user',  95);

INSERT INTO buildings (user_id, name, address, type, city, state) VALUES
(2, 'My Home',        'Sector 12, Block A',       'home',       'Noida',   'Uttar Pradesh'),
(3, 'Office HQ',      '4th Floor, Tower B',        'office',     'Delhi',   'Delhi'),
(4, 'Factory Unit A', 'MIDC Industrial Area',      'industrial', 'Pune',    'Maharashtra');

INSERT INTO appliances (building_id, name, wattage, room, category, status, star_rating) VALUES
(1, 'Split AC 1.5 Ton', 1500, 'Living Room', 'cooling',       'on',   5),
(1, 'Refrigerator',     150,  'Kitchen',     'kitchen',       'on',   4),
(1, 'LED TV 55"',       80,   'Living Room', 'entertainment', 'on',   5),
(1, 'Ceiling Fan',      75,   'Bedroom',     'cooling',       'idle', 5),
(1, 'Geyser',          2000,  'Bathroom',    'heating',       'off',  4),
(1, 'Washing Machine',  500,  'Utility',     'utility',       'off',  5),
(1, 'Microwave',        900,  'Kitchen',     'kitchen',       'off',  4),
(1, 'LED Bulbs (8x)',    64,  'All Rooms',   'lighting',      'on',   5);

INSERT INTO suggestions (user_id, building_id, type, title, message, saving_amount, priority) VALUES
(2,1,'saving',    'Idle Fan Detected',          'Ceiling fan in Bedroom has been idle for 45 minutes. Switch it off to save energy.',         12.00, 'medium'),
(2,1,'upgrade',   'Switch to LED Bulbs',        'Replace your 200W incandescent bulbs with 20W LEDs. Payback period: 3 months.',             250.00, 'high'),
(2,1,'maintenance','AC Efficiency Dropped',     'Your Air Conditioner efficiency has dropped 10% this week. Consider servicing.',            180.00, 'high'),
(2,1,'weather',   'Hot Day Ahead',              'Temperature forecast: 38°C tomorrow. Expect 25% higher AC consumption.',                     0.00, 'medium'),
(2,1,'saving',    'Off-Peak Usage Tip',         'Shift washing machine use to 10 PM–6 AM for lower tariff rates in your area.',              90.00, 'low'),
(2,1,'upgrade',   'Smart Plug Recommendation',  'Install smart plugs on TV and PC to eliminate standby power waste (₹500+/year saved).',     500.00, 'medium');

INSERT INTO alerts (user_id, building_id, type, title, message) VALUES
(2,1,'high_consumption', 'High Usage Alert',        'Usage exceeded 3 kWh between 2 PM–4 PM today. Review active appliances.'),
(2,1,'weather',          'Weather Warning',          'Heatwave alert: 38°C tomorrow. AC usage may spike by 25%.'),
(2,1,'achievement',      '🏆 Eco Milestone!',        'You saved 20% more energy than last week. +50 Eco Points awarded!'),
(2,1,'voltage_issue',    'Voltage Fluctuation',      'Irregular voltage detected at 11:45 PM. Check your main supply connection.');

INSERT INTO challenges (title, description, target_kwh, reward_pts, difficulty, start_date, end_date) VALUES
('Save 1 Unit Today',    'Reduce consumption by 1 kWh today vs yesterday.',      1.00,  10, 'easy',   CURDATE(), CURDATE()),
('Weekend Warrior',      'Keep total usage under 5 kWh across Saturday & Sunday.',5.00,  25, 'medium', CURDATE(), DATE_ADD(CURDATE(),INTERVAL 2 DAY)),
('Monthly Champion',     'Achieve 20% reduction vs last month.',                 50.00, 100, 'hard',   CURDATE(), DATE_ADD(CURDATE(),INTERVAL 30 DAY)),
('Zero Peak Hour',       'Avoid using AC during peak hours (2–6 PM) for 5 days.',  0,   60, 'hard',   CURDATE(), DATE_ADD(CURDATE(),INTERVAL 7 DAY));

INSERT INTO articles (title, excerpt, category, author_id, views) VALUES
('Understanding Solar Energy in India',    'How photovoltaic cells work and why India is targeting 500 GW by 2030.',         'renewable',     1, 2140),
('10 Ways to Slash Your Electricity Bill', 'Practical tips that can cut your monthly energy bill by up to 35%.',              'tips',          1, 5820),
("India's Renewable Energy Goals 2030",    "A data-driven look at India's clean energy ambition and current progress.",       'conservation',  1, 1890),
('Carbon Footprint: Your Action Guide',    'Step-by-step guide to calculating and reducing your household carbon footprint.', 'conservation',  1, 3100),
('Smart Meters: The Future of Home Energy','How IoT-based smart meters are transforming energy management for households.',    'technology',    1, 1650),
('Wind Energy: From Blade to Grid',        'A complete explainer on how wind turbines generate electricity.',                  'renewable',     1,  920);

INSERT INTO site_settings (setting_key, setting_val, label, description, type, group_name) VALUES
('app_name',          'SmartPower Web',      'Application Name',       'Name shown in header and title.',              'text',     'general'),
('app_tagline',       'Monitor. Analyze. Save. Sustain.', 'Tagline',  'Short tagline displayed on the homepage.',     'text',     'general'),
('energy_rate',       '8.50',                'Energy Rate (₹/kWh)',    'Electricity cost per kWh in INR.',             'number',   'billing'),
('carbon_factor',     '0.82',                'Carbon Factor (kg/kWh)', 'CO₂ kg emitted per kWh (India grid average).', 'number',  'billing'),
('currency_symbol',   '₹',                   'Currency Symbol',        'Currency symbol used throughout the app.',     'text',     'billing'),
('support_email',     'support@smartpower.com','Support Email',         'Email address shown on contact page.',         'text',     'contact'),
('support_phone',     '+91 98765 43210',      'Support Phone',          'Phone number shown on contact page.',          'text',     'contact'),
('office_address',    'Tech Park, Sector 62, Noida, UP — 201309', 'Office Address', 'Physical address on contact page.','textarea','contact'),
('alert_threshold_kwh','3.0',               'Alert Threshold (kWh)',   'Send alert when daily usage exceeds this kWh.','number',   'alerts'),
('eco_points_per_kwh','5',                  'Eco Points per kWh Saved','Points awarded for each kWh saved vs average.','number',   'community'),
('maintenance_mode',  '0',                  'Maintenance Mode',        'Set to 1 to show maintenance page to users.',  'boolean',  'general'),
('primary_color',     '#00d4aa',            'Primary Accent Color',    'Main brand color (hex code).',                 'color',    'appearance'),
('welcome_message',   'Welcome to SmartPower Web — your intelligent energy management companion.', 'Welcome Message', 'Shown on dashboard after login.', 'textarea', 'general');
