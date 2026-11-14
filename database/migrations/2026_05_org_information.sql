-- ============================================================================
-- 2026_05_org_information.sql
--
-- Brings an ALREADY-INSTALLED database in line with the official YCBN
-- organisation record published at https://ycbn.org.
--
-- Safe to run more than once (plain INSERT ... ON DUPLICATE KEY UPDATE).
-- It only ever touches `system_settings`; no business data is modified.
--
-- Usage:
--   mysql -u USER -p DBNAME < database/migrations/2026_05_org_information.sql
--   (or paste into phpMyAdmin -> SQL)
-- ============================================================================

-- Organisation identity
INSERT INTO system_settings (setting_key, setting_value) VALUES
  ('org_name','Youth Capacity Building Network (YCBN)'),
  ('org_short_name','YCBN'),
  ('strapline','Sustainable WASH & youth empowerment for communities and schools in Uganda.'),
  ('website','https://ycbn.org'),
  ('founding_year','2025'),
  ('org_description','Youth Capacity Building Network (YCBN) is a youth-led organisation working with young people, communities and schools on WASH, digital skills, innovation, entrepreneurship, environmental sustainability and community development in Uganda.'),
  ('mission','To improve quality of life by delivering sustainable WASH infrastructure, strengthening educational environments, advancing hygiene and menstrual health systems, and equipping youth with innovative skills for community transformation.'),
  ('vision','A nation where every community has access to safe water, dignified sanitation, resilient infrastructure, and youth-driven innovations that accelerate sustainable development.')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- Contact details (replace the .example / 0700 000 000 placeholders)
INSERT INTO system_settings (setting_key, setting_value) VALUES
  ('contact_email','info@ycbn.org'),
  ('contact_phone','+256 760 315 494'),
  ('whatsapp_number','+256 760 315 494'),
  ('address','P.O Box 117751, Wakiso, Uganda'),
  ('safeguarding_contact','info@ycbn.org / +256 760 315 494'),
  ('payment_instructions','Pay only to the official YCBN merchant number published on ycbn.org. Use your Payment Reference as the reason for payment. If the number shown here does not match the one published on ycbn.org, confirm with info@ycbn.org before paying. Never pay into personal accounts.')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- Official social profiles (these keys were empty, and YouTube/TikTok did not exist yet)
INSERT INTO system_settings (setting_key, setting_value) VALUES
  ('social_facebook','https://www.facebook.com/profile.php?id=61579627535321'),
  ('social_twitter','https://x.com/YCBNetwork'),
  ('social_instagram','https://www.instagram.com/youthcapacitybuildingnetwork'),
  ('social_linkedin','https://www.linkedin.com/company/tiny-bit-wiser/'),
  ('social_youtube','https://youtube.com/@youthcapacitybuildingnetwork'),
  ('social_tiktok','https://www.tiktok.com/@youth.capacity.bu')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);