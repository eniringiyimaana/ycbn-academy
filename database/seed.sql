-- ============================================================================
-- YCBN Academy — Seed Data (demo accounts & starter content)
-- All demo accounts use password:  password   (bcrypt hash below)
-- *** DEMO DATA — change/remove demo accounts before going live ***
-- ============================================================================
USE ycbn_academy;

-- ROLES ----------------------------------------------------------------------
INSERT INTO roles (id, name, label) VALUES
 (1,'super_admin','Super Admin'),
 (2,'programme_admin','Programme Admin'),
 (3,'finance_officer','Finance Officer'),
 (4,'mentor','Mentor'),
 (5,'school_admin','School Admin'),
 (6,'school_ambassador','School Ambassador'),
 (7,'student','Student'),
 (8,'parent','Parent/Guardian');

-- PERMISSIONS -----------------------------------------------------------------
INSERT INTO permissions (name, label) VALUES
 ('manage_users','Manage users'),('manage_students','Manage students'),
 ('manage_schools','Manage schools'),('manage_programmes','Manage programmes'),
 ('manage_payments','Manage payments'),('verify_payments','Verify payments'),
 ('manage_certificates','Manage certificates'),('manage_mentors','Manage mentors'),
 ('manage_opportunities','Manage opportunities'),('manage_content','Manage content'),
 ('view_reports','View reports'),('view_revenue','View revenue reports'),
 ('manage_settings','Manage settings'),('manage_safeguarding','Manage safeguarding');

-- super_admin gets everything
INSERT INTO role_permissions (role_id, permission_id) SELECT 1, id FROM permissions;
-- programme_admin
INSERT INTO role_permissions (role_id, permission_id)
 SELECT 2, id FROM permissions WHERE name IN
 ('manage_students','manage_schools','manage_programmes','manage_certificates',
  'manage_mentors','manage_opportunities','manage_content','view_reports');
-- finance_officer
INSERT INTO role_permissions (role_id, permission_id)
 SELECT 3, id FROM permissions WHERE name IN ('manage_payments','verify_payments','view_revenue','view_reports');

-- DEMO USERS  (password = "password") ----------------------------------------
-- hash: password_hash('password', PASSWORD_DEFAULT) equivalent $2y$10$...
INSERT INTO users (id, role_id, first_name, last_name, email, phone, password_hash, status) VALUES
 (1, 1, 'System',  'Admin',    'admin@ycbn.test',    '0700000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
 (2, 2, 'Programe','Admin',    'programme@ycbn.test','0700000002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
 (3, 3, 'Finance', 'Officer',  'finance@ycbn.test',  '0700000003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
 (4, 4, 'Sarah',   'Nakato',   'mentor@ycbn.test',   '0700000004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
 (5, 5, 'School',  'Admin',    'school@ycbn.test',   '0700000005', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
 (6, 7, 'Brian',   'Okello',   'student@ycbn.test',  '0700000006', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active'),
 (7, 8, 'Grace',   'Namono',   'parent@ycbn.test',   '0700000007', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active');

-- SCHOOL ----------------------------------------------------------------------
INSERT INTO schools (id, name, location, district, contact_person, phone, email, partnership_status, partnership_date, admin_user_id) VALUES
 (1, 'Kampala High School (Demo)', 'Kampala', 'Kampala', 'Mr. Musoke David', '0711000000', 'info@kampalahigh.example', 'active', '2026-01-15', 5);

-- DEMO STUDENT ----------------------------------------------------------------
INSERT INTO students (id, user_id, middle_name, date_of_birth, gender, country, district, sub_county,
  school_id, class_level, education_level, career_interests, subjects_of_interest, skills, hobbies,
  leadership_experience, entrepreneurship_interest, digital_skills_level,
  emergency_contact_name, emergency_contact_phone, academy_level, journey_stage, onboarding_step, points_total, status) VALUES
 (1, 6, 'Musa', '2009-05-14', 'male', 'Uganda', 'Kampala', 'Makindye',
  1, 'S.3', 'o_level', 'ICT, Engineering', 'Mathematics, Physics', 'Public speaking, coding basics',
  'Debating, football', 'Class prefect', 'yes', 'intermediate',
  'Grace Namono', '0700000007', 'discover', 'assessed', 5, 120, 'active');

INSERT INTO parents_guardians (id, user_id, occupation) VALUES (1, 7, 'Teacher');
INSERT INTO student_guardians (student_id, guardian_id, guardian_name, guardian_phone, guardian_email, relationship, consent_status, consent_date) VALUES
 (1, 1, 'Grace Namono', '0700000007', 'parent@ycbn.test', 'Mother', 'approved', NOW());

-- MEMBERSHIP PLANS -------------------------------------------------------------
INSERT INTO membership_plans (id, name, slug, description, price, currency, billing_cycle, benefits, is_active, sort_order) VALUES
 (1,'Explorer','explorer','Free starter access to the Academy.',0,'UGX','free',
  'Public lessons\nSelected events\nSelected opportunities',1,1),
 (2,'Academy Member','academy_member','Full weekly academy experience.',10000,'UGX','monthly',
  'Weekly lessons\nMentorship sessions\nResources\nChallenges',1,2),
 (3,'Leadership Plus','leadership_plus','Premium leadership coaching track.',25000,'UGX','monthly',
  'All Academy Member benefits\nSmall-group mentorship\nCareer planning\nLeadership coaching',1,3),
 (4,'Career Direction Package','career_direction','One-off personal career guidance package.',50000,'UGX','one_off',
  'Career assessment\nCareer planning session\nIndividual guidance',1,4),
 (5,'Holiday Bootcamp','holiday_bootcamp','1–2 week intensive career & leadership programme.',50000,'UGX','one_off',
  'Intensive bootcamp\nPractical projects\nCertificate of participation',1,5);

INSERT INTO memberships (student_id, plan_id, status, starts_at, ends_at) VALUES
 (1, 2, 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY));

INSERT INTO membership_payments (payment_ref, student_id, plan_id, category, amount, currency, payment_method,
  payer_reference, transaction_id, status, paid_at, verified_by, verified_at, receipt_number) VALUES
 ('YCBN-PAY-DEMO0001', 1, 2, 'membership', 10000, 'UGX', 'mtn_momo',
  'YCBN-ACADEMY', 'MM12345678', 'verified', NOW(), 3, NOW(), 'YCBN-RCT-000001');

INSERT INTO payment_receipts (receipt_number, payment_id, issued_by) VALUES ('YCBN-RCT-000001', 1, 3);

-- CAREER CATEGORIES ------------------------------------------------------------
INSERT INTO career_categories (id, name, description, icon) VALUES
 (1,'ICT','Software, data, networks and digital careers','💻'),
 (2,'Engineering','Civil, electrical, mechanical and more','⚙️'),
 (3,'Medicine & Health','Medicine, nursing, public health','🩺'),
 (4,'Business & Finance','Accounting, banking, management','💼'),
 (5,'Agriculture','Agribusiness and modern farming','🌱'),
 (6,'Education','Teaching and education leadership','📚'),
 (7,'Law','Legal practice and paralegal careers','⚖️'),
 (8,'Media & Communication','Journalism, PR, digital media','🎙️'),
 (9,'Design & Creative Industries','Graphics, fashion, arts','🎨'),
 (10,'Entrepreneurship','Starting and growing ventures','🚀'),
 (11,'Skilled Trades','Electrical, plumbing, carpentry, mechanics','🔧'),
 (12,'Environmental Careers','Conservation and green jobs','🌍');

INSERT INTO career_profiles (category_id, title, summary, content_type, body, status) VALUES
 (1,'Software Engineer','Builds applications and systems that power the digital economy.','profile',
  'Software engineers design, build and maintain software. Pathways: university CS, TVET software programmes, or self-taught with portfolios. Key skills: problem-solving, programming, teamwork.','published'),
 (3,'Nurse','Provides front-line patient care in hospitals and communities.','profile',
  'Nursing requires compassion, science subjects (Biology, Chemistry) and accredited training. High demand across Uganda and the region.','published'),
 (5,'Agribusiness Entrepreneur','Turns farming into a profitable modern business.','profile',
  'Agribusiness combines agriculture with business skills: value addition, marketing, record keeping and access to finance.','published'),
 (10,'Social Entrepreneur','Builds ventures that solve community problems.','profile',
  'Social entrepreneurs blend business thinking with community impact. Start small, validate ideas, and grow sustainably.','published');

-- BASELINE ASSESSMENT ----------------------------------------------------------
INSERT INTO career_assessments (id, title, description, retake_days, is_active) VALUES
 (1,'Career & Leadership Baseline Assessment',
  'Discover your interests, strengths and preferred activities. Results are guidance — not a fixed verdict on your future.',
  90, 1);

INSERT INTO assessment_questions (id, assessment_id, question, section, sort_order) VALUES
 (1,1,'Which activity sounds most enjoyable to you?','Interests',1),
 (2,1,'Which school subject do you enjoy most?','Interests',2),
 (3,1,'What are you naturally good at?','Skills & Strengths',3),
 (4,1,'How do you prefer to learn?','Learning Preferences',4),
 (5,1,'Have you ever led a team, club or class activity?','Leadership Interests',5),
 (6,1,'Would you like to start your own business one day?','Entrepreneurship',6),
 (7,1,'How comfortable are you with digital tools (computers, apps, internet)?','Digital Interests',7),
 (8,1,'Which statement best describes your dream future?','Career Aspirations',8);

-- options: weights JSON maps career_category names to points
INSERT INTO assessment_options (question_id, label, weights, sort_order) VALUES
 (1,'Building or fixing things with tools','{"Engineering":3,"Skilled Trades":2}',1),
 (1,'Using a computer to create something','{"ICT":3,"Design & Creative Industries":1}',2),
 (1,'Helping people who are sick or in need','{"Medicine & Health":3,"Education":1}',3),
 (1,'Selling, negotiating or organising money','{"Business & Finance":3,"Entrepreneurship":2}',4),
 (2,'Mathematics or Physics','{"Engineering":2,"ICT":2,"Business & Finance":1}',1),
 (2,'Biology or Chemistry','{"Medicine & Health":3,"Agriculture":1,"Environmental Careers":1}',2),
 (2,'Literature, History or Languages','{"Law":2,"Media & Communication":2,"Education":1}',3),
 (2,'Agriculture or Entrepreneurship','{"Agriculture":2,"Entrepreneurship":2}',4),
 (3,'Solving logical problems','{"ICT":2,"Engineering":2}',1),
 (3,'Speaking and persuading people','{"Law":2,"Media & Communication":2,"Business & Finance":1}',2),
 (3,'Caring for and organising people','{"Medicine & Health":2,"Education":2}',3),
 (3,'Making things with my hands','{"Skilled Trades":2,"Design & Creative Industries":2}',4),
 (4,'Watching videos and demonstrations','{"ICT":1,"Media & Communication":1}',1),
 (4,'Reading and writing notes','{"Law":1,"Education":1}',2),
 (4,'Learning by doing practical tasks','{"Skilled Trades":2,"Agriculture":1}',3),
 (4,'Discussing in groups','{"Business & Finance":1,"Education":1}',4),
 (5,'Yes, many times — I enjoy leading','{"Entrepreneurship":2,"Education":1}',1),
 (5,'Once or twice','{"Business & Finance":1}',2),
 (5,'Not yet, but I would like to','{"Education":1}',3),
 (5,'I prefer supporting from behind the scenes','{"ICT":1,"Skilled Trades":1}',4),
 (6,'Definitely yes','{"Entrepreneurship":3,"Business & Finance":1}',1),
 (6,'Maybe, if I find a good idea','{"Entrepreneurship":2}',2),
 (6,'I would rather work for an organisation','{"Business & Finance":1,"Medicine & Health":1}',3),
 (6,'I have not decided yet','{"Education":1}',4),
 (7,'Very comfortable — I learn new apps fast','{"ICT":3,"Design & Creative Industries":1}',1),
 (7,'Fairly comfortable','{"ICT":2}',2),
 (7,'Basic use only','{"Skilled Trades":1}',3),
 (7,'I rarely use digital tools','{"Agriculture":1,"Skilled Trades":1}',4),
 (8,'Invent or build something new','{"Engineering":2,"ICT":2,"Entrepreneurship":1}',1),
 (8,'Serve and improve my community','{"Medicine & Health":2,"Education":2,"Environmental Careers":1}',2),
 (8,'Run a successful company','{"Entrepreneurship":3,"Business & Finance":2}',3),
 (8,'Be a respected professional','{"Law":2,"Medicine & Health":1,"Business & Finance":1}',4);

-- COURSES / MODULES / LESSONS --------------------------------------------------
INSERT INTO courses (id, title, slug, description, category, level, status) VALUES
 (1,'Leadership Academy','leadership-academy','Twelve modules that grow you from self-leadership to community leadership.','leadership','all','published'),
 (2,'Career Discovery','career-discovery','Explore careers, pathways and planning for your future.','career','discover','published');

INSERT INTO modules (id, course_id, title, description, sort_order) VALUES
 (1,1,'Self-Leadership','Know yourself, set goals, manage your time.',1),
 (2,1,'Communication & Public Speaking','Speak with clarity and confidence.',2),
 (3,1,'Teamwork & Decision-Making','Work with others and make sound choices.',3),
 (4,2,'Exploring Career Paths','Career fields, subjects and pathways.',1);

INSERT INTO lessons (id, module_id, course_id, title, description, content, estimated_minutes, level, category, min_plan_slug, status) VALUES
 (1,1,1,'Knowing Yourself: Strengths & Values','Start your leadership journey by understanding who you are.',
  '<p>Self-leadership begins with self-awareness. In this lesson you will identify your top strengths, your core values and how they shape your choices.</p><h3>Activity</h3><p>Write down three strengths and one value that matters most to you.</p>',
  20,'discover','Self-leadership','explorer','published'),
 (2,1,1,'Goal Setting with SMART Goals','Turn dreams into clear, achievable goals.',
  '<p>A SMART goal is Specific, Measurable, Achievable, Relevant and Time-bound. This lesson walks you through setting one academic and one personal goal.</p>',
  25,'discover','Self-leadership','academy_member','published'),
 (3,2,1,'Speaking with Confidence','Practical techniques for clear public speaking.',
  '<p>Great speakers are made, not born. Learn the 3Ps — Prepare, Practise, Present — and how to manage nerves.</p>',
  30,'develop','Communication','academy_member','published'),
 (4,3,1,'Making Good Decisions','A simple framework for better choices.',
  '<p>Use the STOP method: Stop, Think, Options, Pick. Apply it to a real decision you are facing this term.</p>',
  25,'develop','Decision-making','academy_member','published'),
 (5,4,2,'Career Fields of the Future','Emerging careers and how to prepare for them.',
  '<p>From renewable energy to data science, explore where opportunities are growing in Uganda and beyond — and the subjects that open those doors.</p>',
  30,'discover','Career exploration','explorer','published');

-- quiz for lesson 1
INSERT INTO quizzes (id, lesson_id, title, pass_mark) VALUES (1, 1, 'Self-Leadership Check', 70);
INSERT INTO quiz_questions (id, quiz_id, question, sort_order) VALUES
 (1,1,'Self-leadership begins with:','1'),(2,1,'Which of these is a SMART goal?','2');
INSERT INTO quiz_options (question_id, label, is_correct) VALUES
 (1,'Waiting for others to direct you',0),(1,'Self-awareness',1),(1,'Avoiding feedback',0),
 (2,'I will read more books',0),(2,'I will read one career article every week this term',1),(2,'I will be the best someday',0);

-- WEEKLY PROGRAMME ---------------------------------------------------------------
INSERT INTO weekly_activities (day_of_week, theme, title, description, status) VALUES
 (1,'Career Monday','Short career lesson','Kick off the week with a bite-size career insight.','published'),
 (2,'Skills Tuesday','Communication & digital skills','CVs, digital skills, entrepreneurship and related skills.','published'),
 (3,'Leadership Challenge','Weekly practical challenge','Put leadership into practice with a real-world task.','published'),
 (4,'Mentor Thursday','Professional mentorship session','45–60 minute session with a verified professional.','published'),
 (5,'Opportunity Friday','Scholarships & competitions','Curated scholarships, internships and youth opportunities.','published'),
 (6,'Academy Live','Virtual masterclass','60–90 minute live masterclass with guest speakers.','published'),
 (7,'Reflection Sunday','Assignment & recognition','Reflect, submit assignments, celebrate top participants.','published');

-- CHALLENGES ---------------------------------------------------------------------
INSERT INTO leadership_challenges (id, title, description, instructions, start_date, end_date, level, points, submission_type, status) VALUES
 (1,'Lead a 15-Minute Study Group','Organise and lead a short study group in your class or community.',
  '1. Pick a subject. 2. Invite 3–5 classmates. 3. Lead a 15-minute session. 4. Write a short reflection on what went well and what you would improve.',
  CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'discover', 50, 'text', 'open');

-- OPPORTUNITIES ------------------------------------------------------------------
INSERT INTO opportunities (title, organisation, description, category, eligibility, location, application_url, deadline, status) VALUES
 ('Mastercard Foundation Scholars Program','Mastercard Foundation',
  'Full scholarships for academically talented young Africans to study at partner universities.',
  'scholarship','Secondary school leavers with strong academics and leadership.','Uganda / Partner universities',
  'https://mastercardfdn.org', DATE_ADD(CURDATE(), INTERVAL 60 DAY), 'published'),
 ('National ICT Innovation Challenge','Ministry of ICT (Demo)',
  'A national competition for student tech innovators with mentorship and prizes.',
  'competition','Students aged 14–25 with an ICT idea.','Kampala',
  'https://example.com/ict-challenge', DATE_ADD(CURDATE(), INTERVAL 45 DAY), 'published'),
 ('Junior Achievers Internship','YCBN Partners (Demo)',
  'Two-week workplace exposure internship during school holidays.',
  'internship','Academy Members in S.3 and above.','Kampala',
  'https://example.com/internship', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'published');

-- EVENTS -------------------------------------------------------------------------
INSERT INTO events (title, description, event_date, start_time, end_time, mode, meeting_url, speaker, category, min_plan_slug, max_participants, registration_deadline, status) VALUES
 ('Academy Live: Careers in Technology','A live masterclass with software engineers sharing their journeys.',
  DATE_ADD(CURDATE(), INTERVAL 7 DAY), '10:00', '11:30', 'virtual', 'https://meet.example.com/ycbn-tech',
  'Eng. Sarah Nakato', 'Academy Live', 'explorer', 200, DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'published'),
 ('CV Writing Workshop','Hands-on workshop to build your first professional CV.',
  DATE_ADD(CURDATE(), INTERVAL 12 DAY), '14:00', '16:00', 'hybrid', 'https://meet.example.com/ycbn-cv',
  'YCBN Programme Team', 'Skills', 'academy_member', 60, DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'published');

-- MENTOR -------------------------------------------------------------------------
INSERT INTO mentors (id, user_id, profession, organisation, biography, career_category_id, availability, verification_status) VALUES
 (1, 4, 'Software Engineer', 'TechHub Uganda',
  'Sarah is a senior software engineer with 8 years of experience building fintech products. She mentors students interested in ICT careers.',
  1, 'Thursdays 4–6pm EAT', 'verified');
INSERT INTO mentor_expertise (mentor_id, expertise) VALUES (1,'Software development'),(1,'Career planning'),(1,'Digital skills');
INSERT INTO mentorship_members (mentor_id, student_id) VALUES (1, 1);
INSERT INTO mentor_sessions (mentor_id, title, scheduled_at, duration_minutes, meeting_url, status) VALUES
 (1, 'Introduction & Goal Setting', DATE_ADD(NOW(), INTERVAL 3 DAY), 60, 'https://meet.example.com/ycbn-mentor', 'scheduled');

-- BADGES -------------------------------------------------------------------------
INSERT INTO badges (id, name, slug, description, icon, points_required) VALUES
 (1,'Career Explorer','career_explorer','Completed the baseline career assessment.','🧭',0),
 (2,'Skill Builder','skill_builder','Completed 5 lessons.','🛠️',0),
 (3,'Young Speaker','young_speaker','Completed a communication module.','🎤',0),
 (4,'Team Player','team_player','Participated in a group challenge.','🤝',0),
 (5,'Challenge Champion','challenge_champion','Won or was recognised in a leadership challenge.','🏆',0),
 (6,'Opportunity Seeker','opportunity_seeker','Applied for an opportunity.','🔭',0),
 (7,'Young Leader','young_leader','Reached Level 3 — LEAD.','⭐',0),
 (8,'Community Builder','community_builder','Completed a community project.','🏘️',0);

-- POINTS for demo student
INSERT INTO points (student_id, points, reason, reference_type) VALUES
 (1, 50, 'Completed baseline assessment', 'assessment'),
 (1, 20, 'Completed lesson: Knowing Yourself', 'lesson'),
 (1, 50, 'Challenge participation', 'challenge');

-- ASSIGNMENT ---------------------------------------------------------------------
INSERT INTO assignments (title, description, instructions, deadline, max_score, course_id, level, status) VALUES
 ('My Career Vision Statement','Write a one-page career vision statement.',
  'Describe the career you are exploring, why it fits you, and three steps you will take this year. Submit as text below.',
  DATE_ADD(NOW(), INTERVAL 10 DAY), 100, 2, 'discover', 'published');

-- CERTIFICATE TYPES use certificates table; demo certificate:
INSERT INTO certificates (certificate_number, student_id, cert_type, title, programme_level, signatory, issued_by, issued_at, status) VALUES
 ('YCBN-2026-000001', 1, 'foundation', 'YCBN Career & Leadership Foundation Certificate', 'Level 1 — DISCOVER', 'Executive Director, YCBN', 1, NOW(), 'valid');

-- ANNOUNCEMENT -------------------------------------------------------------------
INSERT INTO announcements (title, body, audience, created_by) VALUES
 ('Welcome to the YCBN Academy!',
  'We are excited to have you on board. Start with your baseline assessment, then explore Level 1 — DISCOVER lessons.',
  'all', 1);

-- SYSTEM SETTINGS ------------------------------------------------------------------
INSERT INTO system_settings (setting_key, setting_value) VALUES
 ('org_name','Youth Capacity Building Network (YCBN)'),
 ('programme_name','YCBN Student Career & Leadership Academy'),
 ('slogan','Discover Your Path. Build Your Skills. Lead Your Future.'),
  ('strapline','Sustainable WASH & youth empowerment for communities and schools in Uganda.'),
  ('website','https://ycbn.org'),
  ('founding_year','2025'),
  ('org_short_name','YCBN'),
  ('org_description','Youth Capacity Building Network (YCBN) is a youth-led organisation working with young people, communities and schools on WASH, digital skills, innovation, entrepreneurship, environmental sustainability and community development in Uganda.'),
  ('mission','To improve quality of life by delivering sustainable WASH infrastructure, strengthening educational environments, advancing hygiene and menstrual health systems, and equipping youth with innovative skills for community transformation.'),
  ('vision','A nation where every community has access to safe water, dignified sanitation, resilient infrastructure, and youth-driven innovations that accelerate sustainable development.'),
 ('contact_email','info@ycbn.org'),
 ('contact_phone','+256 760 315 494'),
  ('whatsapp_number','+256 760 315 494'),
 ('address','P.O Box 117751, Wakiso, Uganda'),
 ('currency','UGX'),
 ('certificate_prefix','YCBN'),
 ('payment_instructions','Pay only to the official YCBN merchant number published on ycbn.org. Use your Payment Reference as the reason for payment. If the number shown here does not match the one published on ycbn.org, confirm with info@ycbn.org before paying. Never pay into personal accounts.'),
 ('merchant_reference','YCBN-ACADEMY'),
 ('safeguarding_contact','info@ycbn.org / +256 760 315 494'),
 ('assessment_retake_days','90'),
 ('points_lesson','10'),
 ('points_quiz','15'),
 ('points_event','10'),
 ('points_assignment','5'),
 ('points_mentorship','10'),
 ('level2_threshold','300'),
 ('level3_threshold','800'),
 ('session_timeout_minutes','30'),
 ('social_facebook','https://www.facebook.com/profile.php?id=61579627535321'),('social_twitter','https://x.com/YCBNetwork'),('social_instagram','https://www.instagram.com/youthcapacitybuildingnetwork'),('social_linkedin','https://www.linkedin.com/company/tiny-bit-wiser/'),('social_youtube','https://youtube.com/@youthcapacitybuildingnetwork'),('social_tiktok','https://www.tiktok.com/@youth.capacity.bu'),
 ('terms','By joining the YCBN Academy you agree to participate respectfully and follow the programme code of conduct.'),
 ('privacy_policy','YCBN collects only the information needed to run the Academy. Student personal details, contacts and assessment data are never shared publicly.');
