-- ============================================================================
-- YCBN Student Career & Leadership Academy
-- MySQL 8+ Database Schema  (InnoDB / utf8mb4)
-- ============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS ycbn_academy
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ycbn_academy;

-- ----------------------------------------------------------------------------
-- 1. ROLES, PERMISSIONS, USERS
-- ----------------------------------------------------------------------------
CREATE TABLE roles (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(50)  NOT NULL UNIQUE,          -- super_admin, programme_admin, ...
  label       VARCHAR(100) NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(80)  NOT NULL UNIQUE,          -- manage_students, verify_payments, ...
  label       VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id       INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id)       REFERENCES roles(id)       ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id       INT UNSIGNED NOT NULL,
  first_name    VARCHAR(80)  NOT NULL,
  last_name     VARCHAR(80)  NOT NULL,
  email         VARCHAR(190) NOT NULL UNIQUE,
  phone         VARCHAR(30)  DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status        ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
  last_login_at DATETIME     DEFAULT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id),
  INDEX idx_users_role   (role_id),
  INDEX idx_users_status (status)
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email        VARCHAR(190) NOT NULL,
  ip_address   VARCHAR(45)  NOT NULL,
  success      TINYINT(1)   NOT NULL DEFAULT 0,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login_email (email),
  INDEX idx_login_time  (attempted_at)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 2. SCHOOLS & AMBASSADORS
-- ----------------------------------------------------------------------------
CREATE TABLE schools (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name              VARCHAR(190) NOT NULL,
  location          VARCHAR(190) DEFAULT NULL,
  district          VARCHAR(100) DEFAULT NULL,
  contact_person    VARCHAR(120) DEFAULT NULL,
  phone             VARCHAR(30)  DEFAULT NULL,
  email             VARCHAR(190) DEFAULT NULL,
  partnership_status ENUM('prospect','active','inactive') NOT NULL DEFAULT 'prospect',
  partnership_date  DATE         DEFAULT NULL,
  admin_user_id     INT UNSIGNED DEFAULT NULL,             -- school portal login
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_schools_district (district)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 3. STUDENTS, PARENTS/GUARDIANS, CONSENT
-- ----------------------------------------------------------------------------
CREATE TABLE students (
  id                       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id                  INT UNSIGNED NOT NULL UNIQUE,
  middle_name              VARCHAR(80)  DEFAULT NULL,
  date_of_birth            DATE         DEFAULT NULL,
  gender                   ENUM('male','female','other') DEFAULT NULL,
  country                  VARCHAR(80)  DEFAULT 'Uganda',
  district                 VARCHAR(100) DEFAULT NULL,
  sub_county               VARCHAR(100) DEFAULT NULL,
  school_id                INT UNSIGNED DEFAULT NULL,
  class_level              VARCHAR(60)  DEFAULT NULL,     -- e.g. S.3
  education_level          ENUM('primary','o_level','a_level','tertiary','university','other') DEFAULT NULL,
  career_interests         TEXT         DEFAULT NULL,
  subjects_of_interest     TEXT         DEFAULT NULL,
  skills                   TEXT         DEFAULT NULL,
  hobbies                  TEXT         DEFAULT NULL,
  leadership_experience    TEXT         DEFAULT NULL,
  entrepreneurship_interest ENUM('yes','no','maybe') DEFAULT 'maybe',
  digital_skills_level     ENUM('beginner','intermediate','advanced') DEFAULT 'beginner',
  emergency_contact_name   VARCHAR(120) DEFAULT NULL,
  emergency_contact_phone  VARCHAR(30)  DEFAULT NULL,
  profile_photo            VARCHAR(255) DEFAULT NULL,
  academy_level            ENUM('discover','develop','lead') NOT NULL DEFAULT 'discover',
  journey_stage            ENUM('registered','assessed','discover','develop','lead','project','certified','alumni') NOT NULL DEFAULT 'registered',
  onboarding_step          TINYINT UNSIGNED NOT NULL DEFAULT 1,
  baseline_completed_at    DATETIME     DEFAULT NULL,
  points_total             INT UNSIGNED NOT NULL DEFAULT 0,
  status                   ENUM('active','inactive','graduated') NOT NULL DEFAULT 'active',
  created_at               TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at               TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)   REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (school_id) REFERENCES schools(id)  ON DELETE SET NULL,
  INDEX idx_students_school (school_id),
  INDEX idx_students_level  (academy_level),
  INDEX idx_students_status (status)
) ENGINE=InnoDB;

CREATE TABLE parents_guardians (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL UNIQUE,
  occupation VARCHAR(120) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE student_guardians (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id     INT UNSIGNED NOT NULL,
  guardian_id    INT UNSIGNED DEFAULT NULL,               -- NULL until guardian registers
  guardian_name  VARCHAR(120) NOT NULL,
  guardian_phone VARCHAR(30)  NOT NULL,
  guardian_email VARCHAR(190) DEFAULT NULL,
  relationship   VARCHAR(60)  NOT NULL,
  consent_status ENUM('pending','approved','declined') NOT NULL DEFAULT 'pending',
  consent_date   DATETIME     DEFAULT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_student_guardian (student_id, guardian_phone),
  FOREIGN KEY (student_id)  REFERENCES students(id)           ON DELETE CASCADE,
  FOREIGN KEY (guardian_id) REFERENCES parents_guardians(id)  ON DELETE SET NULL,
  INDEX idx_sg_consent (consent_status)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 4. MEMBERSHIP & PAYMENTS
-- ----------------------------------------------------------------------------
CREATE TABLE membership_plans (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100) NOT NULL,
  slug         VARCHAR(60)  NOT NULL UNIQUE,
  description  TEXT         DEFAULT NULL,
  price        DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency     CHAR(3)      NOT NULL DEFAULT 'UGX',
  billing_cycle ENUM('free','monthly','one_off') NOT NULL DEFAULT 'monthly',
  benefits     TEXT         DEFAULT NULL,           -- one benefit per line
  is_active    TINYINT(1)   NOT NULL DEFAULT 1,
  sort_order   INT          NOT NULL DEFAULT 0,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE memberships (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  plan_id    INT UNSIGNED NOT NULL,
  status     ENUM('pending','active','expired','cancelled') NOT NULL DEFAULT 'pending',
  starts_at  DATE DEFAULT NULL,
  ends_at    DATE DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id)          ON DELETE CASCADE,
  FOREIGN KEY (plan_id)    REFERENCES membership_plans(id),
  INDEX idx_memberships_status (status),
  INDEX idx_memberships_student (student_id)
) ENGINE=InnoDB;

CREATE TABLE membership_payments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_ref      VARCHAR(40)  NOT NULL UNIQUE,          -- YCBN-PAY-XXXXXXXX
  student_id       INT UNSIGNED NOT NULL,
  parent_id        INT UNSIGNED DEFAULT NULL,
  membership_id    INT UNSIGNED DEFAULT NULL,
  plan_id          INT UNSIGNED DEFAULT NULL,
  category         ENUM('membership','bootcamp','career_package','school_contract','sponsorship','grant') NOT NULL DEFAULT 'membership',
  amount           DECIMAL(12,2) NOT NULL,
  currency         CHAR(3)      NOT NULL DEFAULT 'UGX',
  payment_method   ENUM('mtn_momo','airtel_money','bank_transfer','cash','card','other') NOT NULL DEFAULT 'mtn_momo',
  payer_reference  VARCHAR(120) DEFAULT NULL,             -- org merchant/pay reference given to payer
  transaction_id   VARCHAR(120) DEFAULT NULL,             -- payer-submitted mobile money / bank TxID
  status           ENUM('pending','submitted','verified','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  paid_at          DATETIME     DEFAULT NULL,
  verified_by      INT UNSIGNED DEFAULT NULL,
  verified_at      DATETIME     DEFAULT NULL,
  receipt_number   VARCHAR(40)  DEFAULT NULL UNIQUE,      -- YCBN-RCT-000001
  notes            TEXT         DEFAULT NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id)  REFERENCES students(id)          ON DELETE CASCADE,
  FOREIGN KEY (parent_id)   REFERENCES parents_guardians(id) ON DELETE SET NULL,
  FOREIGN KEY (membership_id) REFERENCES memberships(id)     ON DELETE SET NULL,
  FOREIGN KEY (plan_id)     REFERENCES membership_plans(id)  ON DELETE SET NULL,
  FOREIGN KEY (verified_by) REFERENCES users(id)             ON DELETE SET NULL,
  INDEX idx_pay_status  (status),
  INDEX idx_pay_student (student_id),
  INDEX idx_pay_created (created_at),
  INDEX idx_pay_category (category)
) ENGINE=InnoDB;

CREATE TABLE payment_receipts (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_number VARCHAR(40) NOT NULL UNIQUE,
  payment_id     INT UNSIGNED NOT NULL UNIQUE,
  issued_by      INT UNSIGNED DEFAULT NULL,
  issued_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (payment_id) REFERENCES membership_payments(id) ON DELETE CASCADE,
  FOREIGN KEY (issued_by)  REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 5. CAREER DISCOVERY & ASSESSMENT
-- ----------------------------------------------------------------------------
CREATE TABLE career_categories (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL UNIQUE,
  description TEXT DEFAULT NULL,
  icon        VARCHAR(60) DEFAULT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE career_profiles (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id  INT UNSIGNED NOT NULL,
  title        VARCHAR(190) NOT NULL,                    -- e.g. "Software Engineer"
  summary      TEXT DEFAULT NULL,
  content_type ENUM('article','video','profile','quiz','resource') NOT NULL DEFAULT 'article',
  body         LONGTEXT DEFAULT NULL,
  video_url    VARCHAR(255) DEFAULT NULL,
  resource_url VARCHAR(255) DEFAULT NULL,
  status       ENUM('draft','published') NOT NULL DEFAULT 'published',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES career_categories(id) ON DELETE CASCADE,
  INDEX idx_cp_category (category_id),
  FULLTEXT KEY ft_cp (title, summary)
) ENGINE=InnoDB;

CREATE TABLE career_assessments (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(190) NOT NULL,
  description  TEXT DEFAULT NULL,
  retake_days  INT UNSIGNED NOT NULL DEFAULT 90,
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE assessment_questions (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assessment_id INT UNSIGNED NOT NULL,
  question      TEXT NOT NULL,
  section       VARCHAR(80) DEFAULT 'Interests',         -- Interests, Skills, Leadership, ...
  sort_order    INT NOT NULL DEFAULT 0,
  FOREIGN KEY (assessment_id) REFERENCES career_assessments(id) ON DELETE CASCADE,
  INDEX idx_aq_assessment (assessment_id)
) ENGINE=InnoDB;

CREATE TABLE assessment_options (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question_id INT UNSIGNED NOT NULL,
  label       VARCHAR(255) NOT NULL,
  weights     JSON DEFAULT NULL,                          -- {"ICT":3,"Business":1}
  sort_order  INT NOT NULL DEFAULT 0,
  FOREIGN KEY (question_id) REFERENCES assessment_questions(id) ON DELETE CASCADE,
  INDEX idx_ao_question (question_id)
) ENGINE=InnoDB;

CREATE TABLE assessment_results (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id      INT UNSIGNED NOT NULL,
  assessment_id   INT UNSIGNED NOT NULL,
  scores          JSON DEFAULT NULL,                      -- {"ICT":42,"Business":30,...}
  recommendations JSON DEFAULT NULL,                      -- generated guidance payload
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id)   REFERENCES students(id)           ON DELETE CASCADE,
  FOREIGN KEY (assessment_id) REFERENCES career_assessments(id) ON DELETE CASCADE,
  INDEX idx_ar_student (student_id)
) ENGINE=InnoDB;

CREATE TABLE assessment_answers (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  result_id   INT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  option_id   INT UNSIGNED NOT NULL,
  FOREIGN KEY (result_id)   REFERENCES assessment_results(id)  ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES assessment_questions(id) ON DELETE CASCADE,
  FOREIGN KEY (option_id)   REFERENCES assessment_options(id)   ON DELETE CASCADE,
  INDEX idx_aa_result (result_id)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 6. COURSES, MODULES, LESSONS, QUIZZES
-- ----------------------------------------------------------------------------
CREATE TABLE courses (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(190) NOT NULL,
  slug        VARCHAR(120) NOT NULL UNIQUE,
  description TEXT DEFAULT NULL,
  category    ENUM('career','leadership','skills','bootcamp') NOT NULL DEFAULT 'leadership',
  level       ENUM('discover','develop','lead','all') NOT NULL DEFAULT 'all',
  thumbnail   VARCHAR(255) DEFAULT NULL,
  status      ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE modules (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id  INT UNSIGNED NOT NULL,
  title      VARCHAR(190) NOT NULL,
  description TEXT DEFAULT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  INDEX idx_modules_course (course_id)
) ENGINE=InnoDB;

CREATE TABLE lessons (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_id          INT UNSIGNED DEFAULT NULL,
  course_id          INT UNSIGNED DEFAULT NULL,
  title              VARCHAR(190) NOT NULL,
  description        TEXT DEFAULT NULL,
  thumbnail          VARCHAR(255) DEFAULT NULL,
  video_url          VARCHAR(255) DEFAULT NULL,
  content            LONGTEXT DEFAULT NULL,
  resource_url       VARCHAR(255) DEFAULT NULL,            -- downloadable PDF/resource
  estimated_minutes  INT UNSIGNED NOT NULL DEFAULT 20,
  level              ENUM('discover','develop','lead','all') NOT NULL DEFAULT 'all',
  category           VARCHAR(80) DEFAULT NULL,
  min_plan_slug      VARCHAR(60) NOT NULL DEFAULT 'explorer', -- membership gate
  status             ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
  INDEX idx_lessons_status (status),
  INDEX idx_lessons_course (course_id),
  FULLTEXT KEY ft_lessons (title, description)
) ENGINE=InnoDB;

CREATE TABLE lesson_progress (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id   INT UNSIGNED NOT NULL,
  lesson_id    INT UNSIGNED NOT NULL,
  completed_at DATETIME DEFAULT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lesson_student (student_id, lesson_id),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (lesson_id)  REFERENCES lessons(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE quizzes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lesson_id  INT UNSIGNED DEFAULT NULL,
  title      VARCHAR(190) NOT NULL,
  pass_mark  INT UNSIGNED NOT NULL DEFAULT 70,             -- percent
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE quiz_questions (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quiz_id    INT UNSIGNED NOT NULL,
  question   TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE quiz_options (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question_id INT UNSIGNED NOT NULL,
  label       VARCHAR(255) NOT NULL,
  is_correct  TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE quiz_attempts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  quiz_id    INT UNSIGNED NOT NULL,
  score      INT UNSIGNED NOT NULL DEFAULT 0,              -- percent
  passed     TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (quiz_id)    REFERENCES quizzes(id)  ON DELETE CASCADE,
  INDEX idx_qa_student (student_id)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 7. WEEKLY PROGRAMME
-- ----------------------------------------------------------------------------
CREATE TABLE weekly_activities (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  day_of_week  TINYINT UNSIGNED NOT NULL,                  -- 1=Monday ... 7=Sunday
  theme        VARCHAR(80)  NOT NULL,                      -- Career Monday, Skills Tuesday, ...
  title        VARCHAR(190) NOT NULL,
  description  TEXT DEFAULT NULL,
  activity_date DATE DEFAULT NULL,                          -- specific week; NULL = recurring template
  lesson_id    INT UNSIGNED DEFAULT NULL,
  status       ENUM('draft','published') NOT NULL DEFAULT 'published',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE SET NULL,
  INDEX idx_weekly_day (day_of_week)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 8. ASSIGNMENTS & CHALLENGES
-- ----------------------------------------------------------------------------
CREATE TABLE assignments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(190) NOT NULL,
  description TEXT DEFAULT NULL,
  instructions TEXT DEFAULT NULL,
  deadline    DATETIME DEFAULT NULL,
  max_score   INT UNSIGNED NOT NULL DEFAULT 100,
  course_id   INT UNSIGNED DEFAULT NULL,
  module_id   INT UNSIGNED DEFAULT NULL,
  level       ENUM('discover','develop','lead','all') NOT NULL DEFAULT 'all',
  status      ENUM('draft','published','closed') NOT NULL DEFAULT 'published',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
  FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE assignment_submissions (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT UNSIGNED NOT NULL,
  student_id    INT UNSIGNED NOT NULL,
  body          LONGTEXT DEFAULT NULL,
  attachment    VARCHAR(255) DEFAULT NULL,
  link          VARCHAR(255) DEFAULT NULL,
  score         INT DEFAULT NULL,
  feedback      TEXT DEFAULT NULL,
  graded_by     INT UNSIGNED DEFAULT NULL,
  graded_at     DATETIME DEFAULT NULL,
  submitted_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_assignment_student (assignment_id, student_id),
  FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id)    REFERENCES students(id)    ON DELETE CASCADE,
  FOREIGN KEY (graded_by)     REFERENCES users(id)       ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE leadership_challenges (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title           VARCHAR(190) NOT NULL,
  description     TEXT DEFAULT NULL,
  instructions    TEXT DEFAULT NULL,
  start_date      DATE DEFAULT NULL,
  end_date        DATE DEFAULT NULL,
  level           ENUM('discover','develop','lead','all') NOT NULL DEFAULT 'all',
  points          INT UNSIGNED NOT NULL DEFAULT 50,
  submission_type ENUM('text','file','link','any') NOT NULL DEFAULT 'any',
  attachment      VARCHAR(255) DEFAULT NULL,
  status          ENUM('draft','open','closed') NOT NULL DEFAULT 'draft',
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE challenge_submissions (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  challenge_id INT UNSIGNED NOT NULL,
  student_id   INT UNSIGNED NOT NULL,
  body         LONGTEXT DEFAULT NULL,
  evidence     VARCHAR(255) DEFAULT NULL,
  link         VARCHAR(255) DEFAULT NULL,
  status       ENUM('submitted','reviewed','approved','rejected') NOT NULL DEFAULT 'submitted',
  points_awarded INT UNSIGNED NOT NULL DEFAULT 0,
  feedback     TEXT DEFAULT NULL,
  is_winner    TINYINT(1) NOT NULL DEFAULT 0,
  reviewed_by  INT UNSIGNED DEFAULT NULL,
  reviewed_at  DATETIME DEFAULT NULL,
  submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_student (challenge_id, student_id),
  FOREIGN KEY (challenge_id) REFERENCES leadership_challenges(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id)   REFERENCES students(id)              ON DELETE CASCADE,
  FOREIGN KEY (reviewed_by)  REFERENCES users(id)                 ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 9. MENTORSHIP
-- ----------------------------------------------------------------------------
CREATE TABLE mentors (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             INT UNSIGNED NOT NULL UNIQUE,
  profession          VARCHAR(120) DEFAULT NULL,
  organisation        VARCHAR(160) DEFAULT NULL,
  biography           TEXT DEFAULT NULL,
  career_category_id  INT UNSIGNED DEFAULT NULL,
  profile_photo       VARCHAR(255) DEFAULT NULL,
  availability        VARCHAR(190) DEFAULT NULL,           -- e.g. "Thu 4-6pm EAT"
  verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)            REFERENCES users(id)             ON DELETE CASCADE,
  FOREIGN KEY (career_category_id) REFERENCES career_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE mentor_expertise (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mentor_id INT UNSIGNED NOT NULL,
  expertise VARCHAR(120) NOT NULL,
  UNIQUE KEY uq_mentor_expertise (mentor_id, expertise),
  FOREIGN KEY (mentor_id) REFERENCES mentors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mentorship_groups (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mentor_id  INT UNSIGNED NOT NULL,
  name       VARCHAR(120) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (mentor_id) REFERENCES mentors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mentorship_members (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id   INT UNSIGNED DEFAULT NULL,
  mentor_id  INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_mentor_student (mentor_id, student_id),
  FOREIGN KEY (group_id)   REFERENCES mentorship_groups(id) ON DELETE SET NULL,
  FOREIGN KEY (mentor_id)  REFERENCES mentors(id)           ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id)          ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mentor_sessions (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mentor_id      INT UNSIGNED NOT NULL,
  group_id       INT UNSIGNED DEFAULT NULL,
  title          VARCHAR(190) NOT NULL,
  scheduled_at   DATETIME NOT NULL,
  duration_minutes INT UNSIGNED NOT NULL DEFAULT 60,
  meeting_url    VARCHAR(255) DEFAULT NULL,
  status         ENUM('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  notes          TEXT DEFAULT NULL,                         -- private session notes
  follow_up      TEXT DEFAULT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (mentor_id) REFERENCES mentors(id)           ON DELETE CASCADE,
  FOREIGN KEY (group_id)  REFERENCES mentorship_groups(id) ON DELETE SET NULL,
  INDEX idx_sessions_date (scheduled_at)
) ENGINE=InnoDB;

CREATE TABLE session_attendance (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  status     ENUM('invited','attended','absent') NOT NULL DEFAULT 'invited',
  UNIQUE KEY uq_session_student (session_id, student_id),
  FOREIGN KEY (session_id) REFERENCES mentor_sessions(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id)        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 10. OPPORTUNITIES
-- ----------------------------------------------------------------------------
CREATE TABLE opportunities (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title           VARCHAR(190) NOT NULL,
  organisation    VARCHAR(190) DEFAULT NULL,
  description     TEXT DEFAULT NULL,
  category        ENUM('scholarship','competition','internship','volunteering','youth_programme','entrepreneurship','training','fellowship','event') NOT NULL,
  eligibility     TEXT DEFAULT NULL,
  location        VARCHAR(160) DEFAULT NULL,
  application_url VARCHAR(255) DEFAULT NULL,
  deadline        DATE DEFAULT NULL,
  image           VARCHAR(255) DEFAULT NULL,
  status          ENUM('draft','published','closed') NOT NULL DEFAULT 'published',
  posted_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_opp_category (category),
  INDEX idx_opp_deadline (deadline),
  FULLTEXT KEY ft_opp (title, organisation, description)
) ENGINE=InnoDB;

CREATE TABLE opportunity_bookmarks (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id     INT UNSIGNED NOT NULL,
  opportunity_id INT UNSIGNED NOT NULL,
  status         ENUM('bookmarked','interested','applied') NOT NULL DEFAULT 'bookmarked',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_opp_student (student_id, opportunity_id),
  FOREIGN KEY (student_id)     REFERENCES students(id)      ON DELETE CASCADE,
  FOREIGN KEY (opportunity_id) REFERENCES opportunities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 11. SCHOOL AMBASSADORS
-- ----------------------------------------------------------------------------
CREATE TABLE school_ambassadors (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id       INT UNSIGNED NOT NULL,
  student_id      INT UNSIGNED NOT NULL,
  user_id         INT UNSIGNED DEFAULT NULL,               -- set if ambassador login upgraded
  status          ENUM('active','inactive') NOT NULL DEFAULT 'active',
  appointed_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_school_ambassador (school_id, student_id),
  FOREIGN KEY (school_id)  REFERENCES schools(id)  ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE ambassador_reports (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ambassador_id INT UNSIGNED NOT NULL,
  report_month  CHAR(7) NOT NULL,                          -- YYYY-MM
  activities    TEXT DEFAULT NULL,
  students_reached INT UNSIGNED NOT NULL DEFAULT 0,
  needs_identified TEXT DEFAULT NULL,
  submitted_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_amb_month (ambassador_id, report_month),
  FOREIGN KEY (ambassador_id) REFERENCES school_ambassadors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 12. EVENTS
-- ----------------------------------------------------------------------------
CREATE TABLE events (
  id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title                 VARCHAR(190) NOT NULL,
  description           TEXT DEFAULT NULL,
  event_date            DATE NOT NULL,
  start_time            TIME DEFAULT NULL,
  end_time              TIME DEFAULT NULL,
  mode                  ENUM('virtual','physical','hybrid') NOT NULL DEFAULT 'virtual',
  venue                 VARCHAR(190) DEFAULT NULL,
  meeting_url           VARCHAR(255) DEFAULT NULL,
  speaker               VARCHAR(160) DEFAULT NULL,
  category              VARCHAR(80)  DEFAULT NULL,
  min_plan_slug         VARCHAR(60) NOT NULL DEFAULT 'explorer',
  max_participants      INT UNSIGNED DEFAULT NULL,
  registration_deadline DATETIME DEFAULT NULL,
  status                ENUM('draft','published','cancelled','completed') NOT NULL DEFAULT 'published',
  created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_events_date (event_date)
) ENGINE=InnoDB;

CREATE TABLE event_registrations (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id     INT UNSIGNED NOT NULL,
  student_id   INT UNSIGNED NOT NULL,
  status       ENUM('registered','cancelled') NOT NULL DEFAULT 'registered',
  registered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_event_student (event_id, student_id),
  FOREIGN KEY (event_id)   REFERENCES events(id)   ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE event_attendance (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  registration_id INT UNSIGNED NOT NULL UNIQUE,
  attended        TINYINT(1) NOT NULL DEFAULT 0,
  attended_at     DATETIME DEFAULT NULL,
  FOREIGN KEY (registration_id) REFERENCES event_registrations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 13. CERTIFICATES
-- ----------------------------------------------------------------------------
CREATE TABLE certificates (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  certificate_number VARCHAR(40) NOT NULL UNIQUE,          -- YCBN-2026-000001
  student_id        INT UNSIGNED NOT NULL,
  cert_type         ENUM('foundation','leadership','career_readiness','young_leader') NOT NULL,
  title             VARCHAR(190) NOT NULL,
  programme_level   VARCHAR(40) DEFAULT NULL,
  signatory         VARCHAR(120) DEFAULT NULL,
  issued_by         INT UNSIGNED DEFAULT NULL,
  issued_at         DATETIME NOT NULL,
  status            ENUM('valid','revoked') NOT NULL DEFAULT 'valid',
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (issued_by)  REFERENCES users(id)    ON DELETE SET NULL,
  INDEX idx_cert_student (student_id)
) ENGINE=InnoDB;

CREATE TABLE certificate_verifications (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  certificate_number VARCHAR(40) NOT NULL,
  ip_address    VARCHAR(45) DEFAULT NULL,
  verified_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cv_code (certificate_number)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 14. POINTS & BADGES
-- ----------------------------------------------------------------------------
CREATE TABLE points (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id     INT UNSIGNED NOT NULL,
  points         INT NOT NULL,
  reason         VARCHAR(190) NOT NULL,
  reference_type VARCHAR(40) DEFAULT NULL,
  reference_id   INT UNSIGNED DEFAULT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  INDEX idx_points_student (student_id)
) ENGINE=InnoDB;

CREATE TABLE badges (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  slug        VARCHAR(60)  NOT NULL UNIQUE,
  description VARCHAR(255) DEFAULT NULL,
  icon        VARCHAR(60)  DEFAULT NULL,
  points_required INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE student_badges (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  badge_id   INT UNSIGNED NOT NULL,
  awarded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_student_badge (student_id, badge_id),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (badge_id)   REFERENCES badges(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 15. ALUMNI
-- ----------------------------------------------------------------------------
CREATE TABLE alumni (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id        INT UNSIGNED NOT NULL UNIQUE,
  graduation_year   YEAR NOT NULL,
  programme_completed VARCHAR(160) DEFAULT NULL,
  skills            TEXT DEFAULT NULL,
  career_interests  TEXT DEFAULT NULL,
  achievements      TEXT DEFAULT NULL,
  current_status    VARCHAR(190) DEFAULT NULL,             -- e.g. "University student, Makerere"
  is_public         TINYINT(1) NOT NULL DEFAULT 1,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 16. NOTIFICATIONS, ANNOUNCEMENTS, SAFEGUARDING, SETTINGS, AUDIT
-- ----------------------------------------------------------------------------
CREATE TABLE notifications (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  title      VARCHAR(190) NOT NULL,
  message    TEXT DEFAULT NULL,
  type       VARCHAR(40) NOT NULL DEFAULT 'info',          -- payment, lesson, event, ...
  link       VARCHAR(255) DEFAULT NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notif_user (user_id, is_read)
) ENGINE=InnoDB;

CREATE TABLE announcements (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(190) NOT NULL,
  body       TEXT NOT NULL,
  audience   VARCHAR(50) NOT NULL DEFAULT 'all',           -- all, students, mentors, parents
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE safeguarding_reports (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reporter_id  INT UNSIGNED DEFAULT NULL,                  -- NULL = anonymous
  subject      VARCHAR(190) NOT NULL,
  details      TEXT NOT NULL,
  status       ENUM('open','in_review','resolved') NOT NULL DEFAULT 'open',
  handled_by   INT UNSIGNED DEFAULT NULL,
  resolution   TEXT DEFAULT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (handled_by)  REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE system_settings (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key   VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED DEFAULT NULL,
  action     VARCHAR(120) NOT NULL,
  entity     VARCHAR(60)  DEFAULT NULL,
  entity_id  VARCHAR(60)  DEFAULT NULL,
  ip_address VARCHAR(45)  DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_user (user_id),
  INDEX idx_audit_time (created_at)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
