-- Public demo catalogue, pages and media for Suchane-last. Import after the Laravel schema.
SET NAMES utf8mb4;
SET @demo_previous_sql_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = CONCAT_WS(',', NULLIF(@demo_previous_sql_mode, ''), 'NO_BACKSLASH_ESCAPES');
START TRANSACTION;
INSERT INTO courses (code, title_bn, title_en, summary_bn, summary_en, position, is_active, created_at, updated_at)
SELECT 'demo-english', 'কর্মক্ষেত্রের ইংরেজি', 'English for Work', 'পরিচয়, সাক্ষাৎকার এবং কর্মক্ষেত্রের কথোপকথন অনুশীলন।', 'Practise introductions, interviews and conversations at work.', 2, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE code = 'demo-english');

INSERT INTO courses (code, title_bn, title_en, summary_bn, summary_en, position, is_active, created_at, updated_at)
SELECT 'demo-housekeeping', 'হাউসকিপিং ও অতিথিসেবা', 'Housekeeping and Guest Service', 'পরিচ্ছন্নতা পরিকল্পনা, কক্ষ প্রস্তুতি ও অতিথিসেবা অনুশীলন।', 'Practise cleaning schedules, room preparation and guest service.', 3, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE code = 'demo-housekeeping');

INSERT INTO courses (code, title_bn, title_en, summary_bn, summary_en, position, is_active, created_at, updated_at)
SELECT 'demo-first-aid', 'প্রাথমিক চিকিৎসা ও কর্মস্থলের নিরাপত্তা', 'First Aid and Workplace Safety', 'ঝুঁকি শনাক্তকরণ, জরুরি অবস্থায় সহায়তা ডাকা ও প্রাথমিক চিকিৎসার অনুশীলন।', 'Practise spotting risks, calling for help and basic first aid procedures.', 4, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE code = 'demo-first-aid');

INSERT INTO courses (code, title_bn, title_en, summary_bn, summary_en, position, is_active, created_at, updated_at)
SELECT 'demo-driving', 'ড্রাইভিং প্রশিক্ষণ', 'Driving training', 'কোর্সের বিষয়, সময়সূচি ও ভর্তির তথ্য দেখুন।', 'View course topics, schedules and enrolment details.', 15, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE code = 'demo-driving');

INSERT INTO courses (code, title_bn, title_en, summary_bn, summary_en, position, is_active, created_at, updated_at)
SELECT 'demo-training', 'কম্পিউটার ও অফিস অ্যাপ্লিকেশন', 'Computer and Office Applications', 'কোর্সের বিষয়, সময়সূচি ও ভর্তির তথ্য দেখুন।', 'View course topics, schedules and enrolment details.', 16, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE code = 'demo-training');

INSERT INTO branches (code, name_bn, name_en, position, is_active, created_at, updated_at)
SELECT 'demo-sylhet', 'সিলেট শাখা', 'Sylhet Branch', 17, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM branches WHERE code = 'demo-sylhet');

INSERT INTO branches (code, name_bn, name_en, position, is_active, created_at, updated_at)
SELECT 'demo-chattogram', 'চট্টগ্রাম শাখা', 'Chattogram Branch', 18, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM branches WHERE code = 'demo-chattogram');

INSERT INTO branches (code, name_bn, name_en, position, is_active, created_at, updated_at)
SELECT 'demo-rajshahi', 'রাজশাহী শাখা', 'Rajshahi Branch', 19, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM branches WHERE code = 'demo-rajshahi');

INSERT INTO branches (code, name_bn, name_en, position, is_active, created_at, updated_at)
SELECT 'demo-khulna', 'খুলনা শাখা', 'Khulna Branch', 20, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM branches WHERE code = 'demo-khulna');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'about', 'demo-institute', 'আমাদের প্রতিষ্ঠান ও প্রশিক্ষণ', 'Our institute and training', 'সূচনা মেডিকেল অ্যান্ড টেকনিক্যাল ট্রেনিং ইনস্টিটিউটে দক্ষতা শেখার জন্য ব্যবহারিক অনুশীলন, প্রশিক্ষকের নির্দেশনা এবং কর্মক্ষেত্রের প্রস্তুতি গুরুত্ব পায়। কোর্স, শাখা ও আবেদনের তথ্য পোর্টাল থেকে দেখা যায়।', 'Suchana Medical and Technical Training Institute emphasizes practical learning, guided practice and preparation for work. Browse the portal for courses, branches and admission information.', 'https://suchana.bd/courses', NULL, 100, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'about' AND slug = 'demo-institute');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'about', 'demo-learning-approach', 'প্রশিক্ষণের ধরন', 'How training works', 'ক্লাসে প্রথমে প্রশিক্ষক কাজটি দেখান। এরপর দলগত অনুশীলন, ব্যক্তিগত কাজ ও মতামতের মাধ্যমে শেখা যাচাই করা হয়।', 'A trainer demonstrates the task before learners practise in groups, work independently and receive feedback.', 'https://suchana.bd/courses', NULL, 119, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'about' AND slug = 'demo-learning-approach');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'about', 'demo-branch-network', 'প্রশিক্ষণ শাখার পরিচিতি', 'Training branch network', 'শাখার পাতায় ছবি, ঠিকানা, ফোন ও ম্যাপ পাওয়া যায়। নিবন্ধনের আগে যে শাখায় ক্লাস করতে চান সেটি দেখে নিন।', 'Browse campus photos, addresses, phone numbers and maps before selecting a branch at registration.', 'https://suchana.bd/branches', NULL, 120, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'about' AND slug = 'demo-branch-network');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'banners', 'demo-campus', 'সূচনার প্রশিক্ষণ কার্যক্রম', 'Training at Suchana', NULL, NULL, NULL, NULL, 3, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'banners' AND slug = 'demo-campus');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/fccf9fd4ae68bf0ac11fa8a9d375ce22de08863e51c747c2191de53982d14b9d.jpg', NULL, NULL, 'সূচনার প্রশিক্ষণ কার্যক্রম', 'Training at Suchana', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'banners' AND slug = 'demo-campus'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/fccf9fd4ae68bf0ac11fa8a9d375ce22de08863e51c747c2191de53982d14b9d.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'branch-photo', 'demo-sylhet', 'সিলেট', 'Sylhet', NULL, NULL, NULL, NULL, 17, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'branch-photo' AND slug = 'demo-sylhet');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/29aa20b1af3fd89620cdcb193d303a244a78987bd31f38936d61ea4c1d81bb76.jpg', NULL, NULL, 'সিলেট', 'Sylhet', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'branch-photo' AND slug = 'demo-sylhet'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/29aa20b1af3fd89620cdcb193d303a244a78987bd31f38936d61ea4c1d81bb76.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'branch-photo', 'demo-chattogram', 'চট্টগ্রাম শাখা', 'Chattogram branch', NULL, NULL, NULL, NULL, 18, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'branch-photo' AND slug = 'demo-chattogram');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/d36e67dbf2d1eb877de04e4616215bcf72e692c94afe65fb7bb030b19499b0ab.jpg', NULL, NULL, 'চট্টগ্রাম শাখা', 'Chattogram branch', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'branch-photo' AND slug = 'demo-chattogram'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/d36e67dbf2d1eb877de04e4616215bcf72e692c94afe65fb7bb030b19499b0ab.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'branch-photo', 'demo-rajshahi', 'রাজশাহী শাখা', 'Rajshahi branch', NULL, NULL, NULL, NULL, 19, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'branch-photo' AND slug = 'demo-rajshahi');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/0967f88830ac78e6906eaa3ea102e4add7768d0a1588aa4900f19a0a1f76c6de.jpg', NULL, NULL, 'রাজশাহী শাখা', 'Rajshahi branch', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'branch-photo' AND slug = 'demo-rajshahi'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/0967f88830ac78e6906eaa3ea102e4add7768d0a1588aa4900f19a0a1f76c6de.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'branch-photo', 'demo-khulna', 'খুলনা শাখা', 'Khulna branch', NULL, NULL, NULL, NULL, 20, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'branch-photo' AND slug = 'demo-khulna');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/4a1ee209e7814c071a94b050c1e8163762a502570dfd0e6287a4ccaffd09ab3e.jpg', NULL, NULL, 'খুলনা শাখা', 'Khulna branch', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'branch-photo' AND slug = 'demo-khulna'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/4a1ee209e7814c071a94b050c1e8163762a502570dfd0e6287a4ccaffd09ab3e.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'branding', 'suchana-logo', 'সূচনা লোগো', 'Suchana logo', NULL, NULL, NULL, NULL, 0, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'branding' AND slug = 'suchana-logo');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/1d4fd839f89e3cbe0dd9bdfec8a290e158cd55fa5eaab356d47b918eb795e288.jpg', NULL, NULL, 'সূচনা লোগো', 'Suchana logo', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'branding' AND slug = 'suchana-logo'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/1d4fd839f89e3cbe0dd9bdfec8a290e158cd55fa5eaab356d47b918eb795e288.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'branding', 'sfdb-logo', 'এসএফডিবি লোগো', 'SFDB logo', NULL, NULL, NULL, NULL, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'branding' AND slug = 'sfdb-logo');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/6ff161180be8d0cbea9142d31eaeff2def1fd65cc8a836faf3f24364350b7d30.jpg', NULL, NULL, 'এসএফডিবি লোগো', 'SFDB logo', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'branding' AND slug = 'sfdb-logo'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/6ff161180be8d0cbea9142d31eaeff2def1fd65cc8a836faf3f24364350b7d30.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'branding', 'apple-touch-icon', 'সূচনা অ্যাপ আইকন', 'Suchana app icon', NULL, NULL, NULL, NULL, 2, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'branding' AND slug = 'apple-touch-icon');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/d8c7f12273b1854f91b9b142b804c77b44792d31ded455ece90e08814ec96c75.png', NULL, NULL, 'সূচনা অ্যাপ আইকন', 'Suchana app icon', 'image/png', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'branding' AND slug = 'apple-touch-icon'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/d8c7f12273b1854f91b9b142b804c77b44792d31ded455ece90e08814ec96c75.png' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'certificate-information', 'demo-verification-help', 'সার্টিফিকেট নম্বর দিয়ে যাচাই', 'Verify by certificate number', 'সনদে দেওয়া নম্বর বা QR ব্যবহার করে প্রকাশিত রেকর্ড যাচাই করুন। সনদের নম্বর ও কোর্সের তথ্য মিলিয়ে নিন।', 'Use the printed certificate number or QR to verify an issued record. Compare the number and course with the record shown.', 'https://suchana.bd/verify', NULL, 109, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'certificate-information' AND slug = 'demo-verification-help');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'certificate-information', 'demo-certificate-qr', 'QR দিয়ে সনদ যাচাই', 'Verify a certificate using its QR code', 'সনদে থাকা QR স্ক্যান করলে যাচাই পেজ খুলবে। সেখানে দেখানো তথ্য সনদের সঙ্গে মিলিয়ে নিন।', 'Scan the certificate QR and compare the verification details with the printed certificate.', 'https://suchana.bd/verify', NULL, 140, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'certificate-information' AND slug = 'demo-certificate-qr');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'certificate-information', 'demo-verification-result', 'যাচাইয়ের ফল বুঝবেন যেভাবে', 'Understanding certificate verification results', 'নম্বর পাওয়া না গেলে বানান বা ফাঁক পরীক্ষা করুন। বাতিল রেকর্ডের বার্তা পেলে অফিসে যোগাযোগ করুন।', 'Check the spelling and spacing for an unmatched number. Contact the office if the portal reports a revoked record.', 'https://suchana.bd/contact#support-form', NULL, 141, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'certificate-information' AND slug = 'demo-verification-result');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'certificate-issuance', 'demo-course-completion', 'প্রশিক্ষণ শেষে সনদ পাওয়ার ধাপ', 'How course completion certificates are issued', 'কোর্স ও প্রয়োজনীয় উপস্থিতি সম্পন্ন হলে অফিস রেকর্ড যাচাই করে সনদ প্রকাশ করতে পারে। প্রকাশিত সনদ শিক্ষার্থীর অ্যাকাউন্টে পাওয়া যায়।', 'After course and attendance requirements are completed, the office reviews the record and can issue a certificate. Issued certificates appear in the student account.', 'https://suchana.bd/student', NULL, 108, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'certificate-issuance' AND slug = 'demo-course-completion');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'certificate-issuance', 'demo-certificate-pdf', 'সনদের PDF নামাবেন যেভাবে', 'Download a certificate PDF', 'ড্যাশবোর্ডের সনদ অংশে PDF ডাউনলোড বাটন চাপুন। প্রিন্ট দরকার হলে সনদের প্রিন্ট ভিউ খুলুন।', 'Use the PDF download button in the dashboard, or open the print view when you need a paper copy.', 'https://suchana.bd/student#my-certificates', NULL, 138, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'certificate-issuance' AND slug = 'demo-certificate-pdf');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'certificate-issuance', 'demo-name-review', 'সনদে নামের বানান যাচাই', 'Review the name on a certificate', 'নাম ও কোর্স বাংলায় এবং ইংরেজিতে মিলিয়ে নিন। ভুল হলে সনদ নম্বরসহ অফিসে জানান।', 'Check the name and course in both languages. Contact the office with the certificate number if a correction is needed.', 'https://suchana.bd/contact#support-form', NULL, 139, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'certificate-issuance' AND slug = 'demo-name-review');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'certificate-showcase', 'demo-certificate-english', 'কর্মক্ষেত্রে ইংরেজি সনদের বিন্যাস', 'English for Work certificate design', NULL, NULL, NULL, NULL, 11, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'certificate-showcase' AND slug = 'demo-certificate-english');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/1a879ce7d94c5786ab498c1146face21cd097941d01dacb00999c88c43c03ca9.jpg', NULL, NULL, 'কর্মক্ষেত্রে ইংরেজি সনদের বিন্যাস', 'English for Work certificate design', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'certificate-showcase' AND slug = 'demo-certificate-english'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/1a879ce7d94c5786ab498c1146face21cd097941d01dacb00999c88c43c03ca9.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'certificate-showcase', 'demo-certificate-japanese', 'জাপানি ভাষা সনদের বিন্যাস', 'Japanese language certificate design', NULL, NULL, NULL, NULL, 12, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'certificate-showcase' AND slug = 'demo-certificate-japanese');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/d125205b7d50120f038777091cfe77094f159ad3d8b4ccb9651bcd052f6eebd0.jpg', NULL, NULL, 'জাপানি ভাষা সনদের বিন্যাস', 'Japanese language certificate design', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'certificate-showcase' AND slug = 'demo-certificate-japanese'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/d125205b7d50120f038777091cfe77094f159ad3d8b4ccb9651bcd052f6eebd0.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'certificate-showcase', 'demo-certificate-housekeeping', 'হাউসকিপিং সনদের বিন্যাস', 'Housekeeping certificate design', NULL, NULL, NULL, NULL, 13, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'certificate-showcase' AND slug = 'demo-certificate-housekeeping');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/0d022b36a41c78c91918223eff2c69ef71cb1dc0313d78ea47976681ac59cf8b.jpg', NULL, NULL, 'হাউসকিপিং সনদের বিন্যাস', 'Housekeeping certificate design', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'certificate-showcase' AND slug = 'demo-certificate-housekeeping'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/0d022b36a41c78c91918223eff2c69ef71cb1dc0313d78ea47976681ac59cf8b.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'certificate-showcase', 'demo-certificate-entrepreneur', 'উদ্যোক্তা সনদের বিন্যাস', 'Entrepreneurship certificate design', NULL, NULL, NULL, NULL, 14, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'certificate-showcase' AND slug = 'demo-certificate-entrepreneur');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/4fb88c46ef392cbff71a53af4015efda071f7f38ab1280fc84da8c298f50f52d.jpg', NULL, NULL, 'উদ্যোক্তা সনদের বিন্যাস', 'Entrepreneurship certificate design', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'certificate-showcase' AND slug = 'demo-certificate-entrepreneur'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/4fb88c46ef392cbff71a53af4015efda071f7f38ab1280fc84da8c298f50f52d.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'citizens-charter', 'demo-online-admission', 'অনলাইন ভর্তি সেবা', 'Online admission charter', 'আবেদন গ্রহণ, কাগজপত্র যাচাই ও অফিসের সিদ্ধান্ত সম্পর্কে তথ্য আবেদন ট্র্যাকিংয়ে পাওয়া যায়।', 'Application receipt, document review and office decisions can be followed through application tracking.', 'https://suchana.bd/track', '{"service_documents_bn":"ছবি, স্বাক্ষর ও পরিচয়পত্রের ফাইল","service_documents_en":"Photo, signature and identity document","service_fees_bn":"ফি প্রযোজ্য হলে কোর্সের পাতায় দেখুন","service_fees_en":"See the course page for any applicable fee","service_timing_bn":"আবেদনের অবস্থা ট্র্যাকিংয়ে দেখুন","service_timing_en":"Check the tracking page for review progress","service_contact_bn":"ভর্তি সহায়তা ফর্ম","service_contact_en":"Admission support form"}', 107, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'citizens-charter' AND slug = 'demo-online-admission');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'citizens-charter', 'demo-student-support', 'শিক্ষার্থী সহায়তা সেবা', 'Student support charter', 'লগইন, নথি আপলোড বা আবেদন সংশোধনে সহায়তার জন্য সমস্যা ও প্রাসঙ্গিক আবেদন নম্বর উল্লেখ করুন।', 'Request help with sign-in, document uploads or corrections. Include a description and any relevant application reference.', 'https://suchana.bd/contact#support-form', '{"service_documents_bn":"সমস্যার বিবরণ এবং প্রযোজ্য হলে আবেদন নম্বর","service_documents_en":"Issue description and application reference when applicable","service_fees_bn":"বিনামূল্যে","service_fees_en":"Free","service_timing_bn":"সেবা ডেস্কে সময় জেনে নিন","service_timing_en":"Ask the service desk for the current response time","service_contact_bn":"শিক্ষার্থী সহায়তা ফর্ম","service_contact_en":"Student support form"}', 136, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'citizens-charter' AND slug = 'demo-student-support');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'citizens-charter', 'demo-certificate-service', 'সনদ যাচাই সেবা', 'Certificate verification charter', 'সনদ নম্বর ব্যবহার করে প্রকাশিত রেকর্ড যাচাই করুন। নম্বর না মিললে সনদের কপি দেখে নম্বরটি আবার লিখুন।', 'Use the certificate number to verify an issued record. If no match is found, check the number on your copy.', 'https://suchana.bd/verify', '{"service_documents_bn":"\u09b8\u09a8\u09a6 \u09a8\u09ae\u09cd\u09ac\u09b0 \u09ac\u09be QR","service_documents_en":"Certificate number or QR code","service_fees_bn":"\u09ac\u09bf\u09a8\u09be\u09ae\u09c2\u09b2\u09cd\u09af\u09c7","service_fees_en":"Free","service_timing_bn":"\u0985\u09a8\u09b2\u09be\u0987\u09a8\u09c7 \u09a4\u09be\u09ce\u0995\u09cd\u09b7\u09a3\u09bf\u0995","service_timing_en":"Immediately online","service_contact_bn":"\u09b8\u09a8\u09a6 \u09af\u09be\u099a\u09be\u0987 \u09aa\u09c7\u099c","service_contact_en":"Certificate verification page"}', 137, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'citizens-charter' AND slug = 'demo-certificate-service');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'contact', 'demo-office-help', 'ভর্তি ও প্রশিক্ষণ সহায়তা', 'Admission and training support', 'আবেদন, ছবি আপলোড বা সনদ বিষয়ে সহায়তা চাইলে এই পাতার ফর্মে লিখুন। আগের আবেদন থাকলে আবেদন নম্বর উল্লেখ করুন।', 'Use the form on this page for help with admission, document uploads or certificates. Include your application reference when available.', 'https://suchana.bd/contact#support-form', NULL, 110, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'contact' AND slug = 'demo-office-help');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'contact', 'demo-account-support', 'অ্যাকাউন্ট সহায়তা', 'Account support', 'লগইন সমস্যা হলে ব্যবহারকারীর নাম, ইমেইল বা নিবন্ধিত মোবাইল দিয়ে চেষ্টা করুন। পাসওয়ার্ড ভুলে গেলে পুনরুদ্ধার অপশন ব্যবহার করুন।', 'Try your username, email or registered mobile number. Use password recovery if you cannot remember your password.', 'https://suchana.bd/forgot-password', NULL, 142, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'contact' AND slug = 'demo-account-support');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'contact', 'demo-campus-visit', 'শাখায় যাওয়ার ঠিকানা', 'Find a training campus', 'শাখার তালিকা থেকে ঠিকানা, ফোন ও ম্যাপ দেখুন। কোন শাখায় আপনার ব্যাচ তা আগে নিশ্চিত করুন।', 'Open the branch listing for the address, phone and map. Confirm which branch hosts your batch before travelling.', 'https://suchana.bd/branches', NULL, 143, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'contact' AND slug = 'demo-campus-visit');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'course-photo', 'demo-driving', 'ড্রাইভিং প্রশিক্ষণ', 'Driving training', NULL, NULL, NULL, NULL, 15, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'course-photo' AND slug = 'demo-driving');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/9372305fc7fcc8426e81faa323a120787ba26a771df06c389d37532a3cd4f91c.jpg', NULL, NULL, 'ড্রাইভিং প্রশিক্ষণ', 'Driving training', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'course-photo' AND slug = 'demo-driving'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/9372305fc7fcc8426e81faa323a120787ba26a771df06c389d37532a3cd4f91c.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'course-photo', 'demo-training', 'প্রশিক্ষণ কার্যক্রম', 'Training programme', NULL, NULL, NULL, NULL, 16, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'course-photo' AND slug = 'demo-training');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/97d4c75f5198f41109794e992d724db6b0ce540ecc6fb92446a3e0e948433248.jpg', NULL, NULL, 'প্রশিক্ষণ কার্যক্রম', 'Training programme', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'course-photo' AND slug = 'demo-training'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/97d4c75f5198f41109794e992d724db6b0ce540ecc6fb92446a3e0e948433248.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'downloads', 'demo-admission-checklist', 'ভর্তি প্রস্তুতির তালিকা', 'Admission checklist', '১. কোর্স, শাখা ও ব্যাচ নির্বাচন করুন।
২. নাম ও ঠিকানা বাংলা ও ইংরেজিতে প্রস্তুত করুন।
৩. ছবি, স্বাক্ষর ও পরিচয়পত্রের ফাইল প্রস্তুত রাখুন।
৪. জমা দেওয়ার আগে সব তথ্য মিলিয়ে নিন।', '1. Choose a course, branch and batch.
2. Prepare names and addresses in Bangla and English.
3. Prepare your photo, signature and identity attachment.
4. Review the information before submitting.', 'https://suchana.bd/apply', NULL, 104, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'downloads' AND slug = 'demo-admission-checklist');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'downloads', 'demo-photo-guide', 'ছবি ও স্বাক্ষর প্রস্তুতের নিয়ম', 'Photo and signature guide', '১. ছবির জন্য ৩০০×৩০০ পিক্সেল।
২. স্বাক্ষরের জন্য ১০০×৮০ পিক্সেল।
৩. আপলোডের পাশে দেখানো ফাইলের ধরন ও আকার যাচাই করুন।', '1. Prepare a 300×300 pixel photo.
2. Prepare a 100×80 pixel signature.
3. Check the file type and size shown beside each upload.', 'https://suchana.bd/apply', NULL, 129, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'downloads' AND slug = 'demo-photo-guide');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'downloads', 'demo-attendance-guide', 'উপস্থিতি চেক-ইন নির্দেশিকা', 'Attendance check-in guide', '১. প্রশিক্ষকের QR লিংক খুলুন।
২. শিক্ষার্থী হিসেবে লগইন করুন।
৩. চেক-ইনের ফল ড্যাশবোর্ডে মিলিয়ে নিন।', '1. Open the trainer’s QR link.
2. Sign in as a student.
3. Check the result in your dashboard.', 'https://suchana.bd/attendance/scan', NULL, 130, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'downloads' AND slug = 'demo-attendance-guide');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'downloads', 'demo-certificate-guide', 'সনদ যাচাইয়ের নির্দেশিকা', 'Certificate verification guide', '১. ড্যাশবোর্ড থেকে সনদের নম্বর নিন।
২. যাচাই পেজে নম্বর দিন।
৩. প্রদর্শিত কোর্স ও ইস্যুর তথ্য মিলিয়ে নিন।', '1. Copy the certificate number from your dashboard.
2. Enter it on the verification page.
3. Check the course and issuance details.', 'https://suchana.bd/verify', NULL, 131, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'downloads' AND slug = 'demo-certificate-guide');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'faq', 'demo-apply', 'কীভাবে অনলাইনে আবেদন করব?', 'How do I apply online?', 'শিক্ষার্থী অ্যাকাউন্ট খুলে নিজের শাখা, কোর্স ও ব্যাচ নির্বাচন করুন। এরপর ধাপে ধাপে আবেদন পূরণ করুন।', 'Create a student account and choose your branch, course and batch. Then complete the application.', 'https://suchana.bd/apply', NULL, 111, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'faq' AND slug = 'demo-apply');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'faq', 'demo-documents', 'ছবি ও স্বাক্ষর কত পিক্সেল লাগবে?', 'What sizes should the photo and signature be?', 'ছবি ৩০০×৩০০ পিক্সেল এবং স্বাক্ষর ১০০×৮০ পিক্সেল। ফর্মে দেখানো নিয়ম অনুযায়ী পরিচয়পত্রের ফাইল দিন।', 'Use a 300×300 pixel photo and a 100×80 pixel signature. Follow the form’s instructions for the identity attachment.', 'https://suchana.bd/downloads/demo-admission-checklist', NULL, 112, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'faq' AND slug = 'demo-documents');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'faq', 'demo-track', 'আবেদনের অবস্থা কোথায় দেখব?', 'Where can I check my application status?', 'আবেদন জমার পর পাওয়া নম্বর দিয়ে ট্র্যাকিং পেজে সর্বশেষ অবস্থা দেখুন।', 'Use the reference you receive after submitting to check the latest status on the tracking page.', 'https://suchana.bd/track', NULL, 113, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'faq' AND slug = 'demo-track');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'faq', 'demo-branch-registration', 'নিবন্ধনের সময় শাখা কীভাবে বাছব?', 'How do I select a branch at registration?', 'কোর্স ও ঠিকানা দেখে যে শাখায় ক্লাস করতে পারবেন সেটি নিবন্ধন ফর্মে নির্বাচন করুন।', 'Check the location and courses, then choose the branch you can attend when registering.', 'https://suchana.bd/branches', NULL, 144, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'faq' AND slug = 'demo-branch-registration');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'faq', 'demo-saved-draft', 'খসড়া আবেদন আবার কীভাবে খুলব?', 'How do I resume a saved draft?', 'ড্যাশবোর্ডের আমার আবেদন অংশে খসড়াটি খুঁজে খসড়া চালু রাখুন বাটন চাপুন।', 'Find the draft under My applications and choose Continue draft.', 'https://suchana.bd/student#my-applications', NULL, 145, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'faq' AND slug = 'demo-saved-draft');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'faq', 'demo-payment-receipt', 'পেমেন্ট রসিদ কোথায় পাওয়া যায়?', 'Where can I find a payment receipt?', 'ফি প্রযোজ্য হলে যাচাইকৃত পেমেন্টের পরে সংশ্লিষ্ট আবেদনের পাশে রসিদের লিংক দেখা যায়।', 'When a fee applies, its receipt becomes available beside the application after payment is verified.', 'https://suchana.bd/student#my-applications', NULL, 146, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'faq' AND slug = 'demo-payment-receipt');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'faq', 'demo-password-recovery', 'পাসওয়ার্ড ভুলে গেলে কী করব?', 'What if I forget my password?', 'পাসওয়ার্ড পুনরুদ্ধার পেজে নিবন্ধিত তথ্য দিন এবং ইমেইলে পাওয়া নির্দেশনা অনুসরণ করুন।', 'Enter your registered details on the recovery page and follow the instructions sent by email.', 'https://suchana.bd/forgot-password', NULL, 147, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'faq' AND slug = 'demo-password-recovery');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'gallery', 'demo-gallery-01', 'সূচনার গ্যালারি', 'Suchana gallery', NULL, NULL, NULL, NULL, 4, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'gallery' AND slug = 'demo-gallery-01');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/3c1a8d42faa279f63291e3afb5c788f11c582fb0ea085e1a931d2c526c408936.jpg', NULL, NULL, 'সূচনার গ্যালারি', 'Suchana gallery', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'gallery' AND slug = 'demo-gallery-01'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/3c1a8d42faa279f63291e3afb5c788f11c582fb0ea085e1a931d2c526c408936.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'gallery', 'demo-gallery-02', 'প্রশিক্ষণ ক্লাস', 'Training class', NULL, NULL, NULL, NULL, 5, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'gallery' AND slug = 'demo-gallery-02');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/25a21d8f6f772c63f36bcd312847347935bcb6ecc2792688625ce430e99fd0dd.jpg', NULL, NULL, 'প্রশিক্ষণ ক্লাস', 'Training class', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'gallery' AND slug = 'demo-gallery-02'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/25a21d8f6f772c63f36bcd312847347935bcb6ecc2792688625ce430e99fd0dd.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'gallery', 'demo-gallery-03', 'গ্যালারির ছবি', 'Gallery photo', NULL, NULL, NULL, NULL, 6, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'gallery' AND slug = 'demo-gallery-03');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/cbcf5f87b573de9cbd933fb4c22df3b9fb5340bf5b19b9fb6546d95c929d4637.jpg', NULL, NULL, 'গ্যালারির ছবি', 'Gallery photo', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'gallery' AND slug = 'demo-gallery-03'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/cbcf5f87b573de9cbd933fb4c22df3b9fb5340bf5b19b9fb6546d95c929d4637.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'gallery', 'demo-gallery-04', 'ক্লাসরুম', 'Classroom', NULL, NULL, NULL, NULL, 7, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'gallery' AND slug = 'demo-gallery-04');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/f5917432d1a8e06482f24f00c61c9d3c2eb9caed08894ed8e0c49ae3cca6b767.jpg', NULL, NULL, 'ক্লাসরুম', 'Classroom', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'gallery' AND slug = 'demo-gallery-04'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/f5917432d1a8e06482f24f00c61c9d3c2eb9caed08894ed8e0c49ae3cca6b767.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'gallery', 'demo-gallery-05', 'শিক্ষার্থীরা', 'Learners', NULL, NULL, NULL, NULL, 8, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'gallery' AND slug = 'demo-gallery-05');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/eca20f65083ccfd6361e2d1b04ed2fc8c863c20c207241dbae5ae37f69d18654.jpg', NULL, NULL, 'শিক্ষার্থীরা', 'Learners', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'gallery' AND slug = 'demo-gallery-05'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/eca20f65083ccfd6361e2d1b04ed2fc8c863c20c207241dbae5ae37f69d18654.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'gallery', 'demo-gallery-06', 'প্রশিক্ষণ ল্যাব', 'Training lab', NULL, NULL, NULL, NULL, 9, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'gallery' AND slug = 'demo-gallery-06');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/8c0753010a603b18ba144bbe20ba59d876c1e742c67e591f2376d8e3290b6843.jpg', NULL, NULL, 'প্রশিক্ষণ ল্যাব', 'Training lab', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'gallery' AND slug = 'demo-gallery-06'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/8c0753010a603b18ba144bbe20ba59d876c1e742c67e591f2376d8e3290b6843.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'gallery', 'demo-gallery-07', 'গ্যালারির আরেকটি ছবি', 'Another gallery photo', NULL, NULL, NULL, NULL, 10, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'gallery' AND slug = 'demo-gallery-07');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/8580aa750209f3d31e64dc23a7e87e0ca20711ca3c8f01d48830dc85832f33df.jpg', NULL, NULL, 'গ্যালারির আরেকটি ছবি', 'Another gallery photo', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'gallery' AND slug = 'demo-gallery-07'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/8580aa750209f3d31e64dc23a7e87e0ca20711ca3c8f01d48830dc85832f33df.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'gallery', 'demo-gallery-sylhet', 'সিলেটের পরিচিত দৃশ্য', 'A landmark in Sylhet', NULL, NULL, NULL, NULL, 11, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'gallery' AND slug = 'demo-gallery-sylhet');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/036adbb65b7dcfaea695386418bab001c2d275ab8146d327ff470d453bbc8cf2.jpg', NULL, NULL, 'সিলেটের পরিচিত দৃশ্য', 'A landmark in Sylhet', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'gallery' AND slug = 'demo-gallery-sylhet'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/036adbb65b7dcfaea695386418bab001c2d275ab8146d327ff470d453bbc8cf2.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'gallery', 'demo-gallery-khulna', 'খুলনা শাখার প্রকাশিত ছবি', 'Photo from the Khulna branch listing', NULL, NULL, NULL, NULL, 12, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'gallery' AND slug = 'demo-gallery-khulna');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/ec4b8802bc2a32daedcb51da32c7bbd26d208e266f73ee3a847d30ba85b8ee6b.jpg', NULL, NULL, 'খুলনা শাখার প্রকাশিত ছবি', 'Photo from the Khulna branch listing', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'gallery' AND slug = 'demo-gallery-khulna'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/ec4b8802bc2a32daedcb51da32c7bbd26d208e266f73ee3a847d30ba85b8ee6b.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'gallery', 'demo-gallery-campus', 'সূচনার প্রশিক্ষণ কার্যক্রম', 'Training at Suchana', NULL, NULL, NULL, NULL, 13, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'gallery' AND slug = 'demo-gallery-campus');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/8e006fff71f2fd910877ef9bf0f6d60d702af207fb8aa14cd51033a842380be5.jpg', NULL, NULL, 'সূচনার প্রশিক্ষণ কার্যক্রম', 'Training at Suchana', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'gallery' AND slug = 'demo-gallery-campus'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/8e006fff71f2fd910877ef9bf0f6d60d702af207fb8aa14cd51033a842380be5.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'management', 'demo-abdul-karim', 'মো. আবদুল করিম', 'Md. Abdul Karim', NULL, NULL, NULL, '{"role_bn":"\u099a\u09c7\u09df\u09be\u09b0\u09ae\u09cd\u09af\u09be\u09a8","role_en":"Chairman","organization_bn":"\u09b8\u09c1\u099a\u09a8\u09be \u09ae\u09c7\u09a1\u09bf\u0995\u09c7\u09b2 \u0985\u09cd\u09af\u09be\u09a8\u09cd\u09a1 \u099f\u09c7\u0995\u09a8\u09bf\u0995\u09cd\u09af\u09be\u09b2 \u099f\u09cd\u09b0\u09c7\u09a8\u09bf\u0982 \u0987\u09a8\u09b8\u09cd\u099f\u09bf\u099f\u09bf\u0989\u099f","organization_en":"Suchana Medical & Technical Training Institute"}', 21, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'management' AND slug = 'demo-abdul-karim');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/9edcde06ee669973838cef81e003f0f26d53cf15b1db6d68441e4709bb2b6c72.jpg', NULL, NULL, 'মো. আবদুল করিম', 'Md. Abdul Karim', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'management' AND slug = 'demo-abdul-karim'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/9edcde06ee669973838cef81e003f0f26d53cf15b1db6d68441e4709bb2b6c72.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'management', 'demo-rahim-uddin', 'অধ্যাপক রহিম উদ্দিন', 'Prof. Rahim Uddin', NULL, NULL, NULL, '{"role_bn":"\u09ad\u09be\u0987\u09b8 \u099a\u09c7\u09df\u09be\u09b0\u09ae\u09cd\u09af\u09be\u09a8","role_en":"Vice Chairman","organization_bn":"\u09b8\u09c1\u099a\u09a8\u09be \u09ae\u09c7\u09a1\u09bf\u0995\u09c7\u09b2 \u0985\u09cd\u09af\u09be\u09a8\u09cd\u09a1 \u099f\u09c7\u0995\u09a8\u09bf\u0995\u09cd\u09af\u09be\u09b2 \u099f\u09cd\u09b0\u09c7\u09a8\u09bf\u0982 \u0987\u09a8\u09b8\u09cd\u099f\u09bf\u099f\u09bf\u0989\u099f","organization_en":"Suchana Medical & Technical Training Institute"}', 22, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'management' AND slug = 'demo-rahim-uddin');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/e61cf033b665188b45dbecaa42528e30de80d89847e9ac9b735a10a57b883818.jpg', NULL, NULL, 'অধ্যাপক রহিম উদ্দিন', 'Prof. Rahim Uddin', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'management' AND slug = 'demo-rahim-uddin'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/e61cf033b665188b45dbecaa42528e30de80d89847e9ac9b735a10a57b883818.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'management', 'demo-shahidul-islam', 'প্রকৌশলী শহিদুল ইসলাম', 'Engr. Shahidul Islam', NULL, NULL, NULL, '{"role_bn":"\u09ad\u09be\u0987\u09b8 \u099a\u09c7\u09df\u09be\u09b0\u09ae\u09cd\u09af\u09be\u09a8","role_en":"Vice Chairman","organization_bn":"\u09b8\u09c1\u099a\u09a8\u09be \u09ae\u09c7\u09a1\u09bf\u0995\u09c7\u09b2 \u0985\u09cd\u09af\u09be\u09a8\u09cd\u09a1 \u099f\u09c7\u0995\u09a8\u09bf\u0995\u09cd\u09af\u09be\u09b2 \u099f\u09cd\u09b0\u09c7\u09a8\u09bf\u0982 \u0987\u09a8\u09b8\u09cd\u099f\u09bf\u099f\u09bf\u0989\u099f","organization_en":"Suchana Medical & Technical Training Institute"}', 23, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'management' AND slug = 'demo-shahidul-islam');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/b8f8be1c2bf786af5ea28c35c6aed87baa75bd3c9878a35a40b69d28efb9c568.jpg', NULL, NULL, 'প্রকৌশলী শহিদুল ইসলাম', 'Engr. Shahidul Islam', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'management' AND slug = 'demo-shahidul-islam'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/b8f8be1c2bf786af5ea28c35c6aed87baa75bd3c9878a35a40b69d28efb9c568.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'management', 'demo-saidul-sarker', 'সাইদুল সরকার', 'Saidul Sarker', NULL, NULL, NULL, '{"role_bn":"\u09ac\u09cd\u09af\u09ac\u09b8\u09cd\u09a5\u09be\u09aa\u09a8\u09be \u09aa\u09b0\u09bf\u099a\u09be\u09b2\u0995","role_en":"Managing Director","organization_bn":"\u09b8\u09c1\u099a\u09a8\u09be \u09ae\u09c7\u09a1\u09bf\u0995\u09c7\u09b2 \u0985\u09cd\u09af\u09be\u09a8\u09cd\u09a1 \u099f\u09c7\u0995\u09a8\u09bf\u0995\u09cd\u09af\u09be\u09b2 \u099f\u09cd\u09b0\u09c7\u09a8\u09bf\u0982 \u0987\u09a8\u09b8\u09cd\u099f\u09bf\u099f\u09bf\u0989\u099f","organization_en":"Suchana Medical & Technical Training Institute"}', 24, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'management' AND slug = 'demo-saidul-sarker');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/f0ab45a5767aee23200bb01beae5f81fff440bc88c463a92438e09cc60521c83.jpg', NULL, NULL, 'সাইদুল সরকার', 'Saidul Sarker', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'management' AND slug = 'demo-saidul-sarker'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/f0ab45a5767aee23200bb01beae5f81fff440bc88c463a92438e09cc60521c83.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'management', 'demo-trainer', 'মো. ট্রেইনার', 'Md. Trainer', NULL, NULL, NULL, '{"role_bn":"\u09aa\u09b0\u09bf\u099a\u09be\u09b2\u0995","role_en":"Director","organization_bn":"\u09b8\u09c1\u099a\u09a8\u09be \u09ae\u09c7\u09a1\u09bf\u0995\u09c7\u09b2 \u0985\u09cd\u09af\u09be\u09a8\u09cd\u09a1 \u099f\u09c7\u0995\u09a8\u09bf\u0995\u09cd\u09af\u09be\u09b2 \u099f\u09cd\u09b0\u09c7\u09a8\u09bf\u0982 \u0987\u09a8\u09b8\u09cd\u099f\u09bf\u099f\u09bf\u0989\u099f","organization_en":"Suchana Medical & Technical Training Institute"}', 25, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'management' AND slug = 'demo-trainer');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/055d27427a7bb964491ff950308184dc4f548a1940b3bff78f960f6dd89702df.jpg', NULL, NULL, 'মো. ট্রেইনার', 'Md. Trainer', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'management' AND slug = 'demo-trainer'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/055d27427a7bb964491ff950308184dc4f548a1940b3bff78f960f6dd89702df.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'management', 'demo-lima-begum', 'লিমা বেগম', 'Lima begum', NULL, NULL, NULL, '{"role_bn":"\u09aa\u09b0\u09bf\u099a\u09be\u09b2\u0995","role_en":"Director","organization_bn":"\u09b8\u09c1\u099a\u09a8\u09be \u09ae\u09c7\u09a1\u09bf\u0995\u09c7\u09b2 \u0985\u09cd\u09af\u09be\u09a8\u09cd\u09a1 \u099f\u09c7\u0995\u09a8\u09bf\u0995\u09cd\u09af\u09be\u09b2 \u099f\u09cd\u09b0\u09c7\u09a8\u09bf\u0982 \u0987\u09a8\u09b8\u09cd\u099f\u09bf\u099f\u09bf\u0989\u099f","organization_en":"Suchana Medical & Technical Training Institute"}', 26, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'management' AND slug = 'demo-lima-begum');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/6fff8191949da69ba768dc88a586792e92d0ee2342bd51c27c96f759d050ed19.jpg', NULL, NULL, 'লিমা বেগম', 'Lima begum', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'management' AND slug = 'demo-lima-begum'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/6fff8191949da69ba768dc88a586792e92d0ee2342bd51c27c96f759d050ed19.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'management', 'demo-director-01', 'নাম প্রকাশিত হয়নি', 'Name unpublished', NULL, NULL, NULL, '{"role_bn":"\u09aa\u09b0\u09bf\u099a\u09be\u09b2\u0995","role_en":"Director","organization_bn":"\u09b8\u09c1\u099a\u09a8\u09be \u09ae\u09c7\u09a1\u09bf\u0995\u09c7\u09b2 \u0985\u09cd\u09af\u09be\u09a8\u09cd\u09a1 \u099f\u09c7\u0995\u09a8\u09bf\u0995\u09cd\u09af\u09be\u09b2 \u099f\u09cd\u09b0\u09c7\u09a8\u09bf\u0982 \u0987\u09a8\u09b8\u09cd\u099f\u09bf\u099f\u09bf\u0989\u099f","organization_en":"Suchana Medical & Technical Training Institute"}', 27, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'management' AND slug = 'demo-director-01');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/287f59d1c2efc0e016020773b14ca176d67c6edb97c3ba7a2c18f42afbe35f1f.jpg', NULL, NULL, 'নাম প্রকাশিত হয়নি', 'Name unpublished', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'management' AND slug = 'demo-director-01'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/287f59d1c2efc0e016020773b14ca176d67c6edb97c3ba7a2c18f42afbe35f1f.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'management', 'demo-director-02', 'নাম প্রকাশিত হয়নি', 'Name unpublished', NULL, NULL, NULL, '{"role_bn":"\u09aa\u09b0\u09bf\u099a\u09be\u09b2\u0995","role_en":"Director","organization_bn":"\u09b8\u09c1\u099a\u09a8\u09be \u09ae\u09c7\u09a1\u09bf\u0995\u09c7\u09b2 \u0985\u09cd\u09af\u09be\u09a8\u09cd\u09a1 \u099f\u09c7\u0995\u09a8\u09bf\u0995\u09cd\u09af\u09be\u09b2 \u099f\u09cd\u09b0\u09c7\u09a8\u09bf\u0982 \u0987\u09a8\u09b8\u09cd\u099f\u09bf\u099f\u09bf\u0989\u099f","organization_en":"Suchana Medical & Technical Training Institute"}', 28, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'management' AND slug = 'demo-director-02');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/3b70a590dadfc48cf40905a4c44b04fc33548bf3b296e943f1ca3952dedeada0.jpg', NULL, NULL, 'নাম প্রকাশিত হয়নি', 'Name unpublished', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'management' AND slug = 'demo-director-02'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/3b70a590dadfc48cf40905a4c44b04fc33548bf3b296e943f1ca3952dedeada0.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'management', 'demo-director-03', 'নাম প্রকাশিত হয়নি', 'Name unpublished', NULL, NULL, NULL, '{"role_bn":"\u09aa\u09b0\u09bf\u099a\u09be\u09b2\u0995","role_en":"Director","organization_bn":"\u09b8\u09c1\u099a\u09a8\u09be \u09ae\u09c7\u09a1\u09bf\u0995\u09c7\u09b2 \u0985\u09cd\u09af\u09be\u09a8\u09cd\u09a1 \u099f\u09c7\u0995\u09a8\u09bf\u0995\u09cd\u09af\u09be\u09b2 \u099f\u09cd\u09b0\u09c7\u09a8\u09bf\u0982 \u0987\u09a8\u09b8\u09cd\u099f\u09bf\u099f\u09bf\u0989\u099f","organization_en":"Suchana Medical & Technical Training Institute"}', 29, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'management' AND slug = 'demo-director-03');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/958ad11f010130adbca95b26a220734754df6dbc9707850193a7469814861959.jpg', NULL, NULL, 'নাম প্রকাশিত হয়নি', 'Name unpublished', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'management' AND slug = 'demo-director-03'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/958ad11f010130adbca95b26a220734754df6dbc9707850193a7469814861959.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'management', 'demo-director-04', 'নাম প্রকাশিত হয়নি', 'Name unpublished', NULL, NULL, NULL, '{"role_bn":"\u09aa\u09b0\u09bf\u099a\u09be\u09b2\u0995","role_en":"Director","organization_bn":"\u09b8\u09c1\u099a\u09a8\u09be \u09ae\u09c7\u09a1\u09bf\u0995\u09c7\u09b2 \u0985\u09cd\u09af\u09be\u09a8\u09cd\u09a1 \u099f\u09c7\u0995\u09a8\u09bf\u0995\u09cd\u09af\u09be\u09b2 \u099f\u09cd\u09b0\u09c7\u09a8\u09bf\u0982 \u0987\u09a8\u09b8\u09cd\u099f\u09bf\u099f\u09bf\u0989\u099f","organization_en":"Suchana Medical & Technical Training Institute"}', 30, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'management' AND slug = 'demo-director-04');

INSERT INTO portal_assets (portal_entry_id, storage_key, caption_bn, caption_en, alt_bn, alt_en, media_type, position, created_at, updated_at)
SELECT e.id, 'demo/c40986c4e00af938a2763905488a7ccac0c9d4ce8e374d496e265d29b0622306.jpg', NULL, NULL, 'নাম প্রকাশিত হয়নি', 'Name unpublished', 'image/jpeg', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM portal_entries e WHERE kind = 'management' AND slug = 'demo-director-04'
AND NOT EXISTS (SELECT 1 FROM portal_assets a WHERE a.storage_key = 'demo/c40986c4e00af938a2763905488a7ccac0c9d4ce8e374d496e265d29b0622306.jpg' OR a.portal_entry_id = e.id);

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'notices', 'demo-upload-checklist', 'ভর্তি আবেদনের ছবি ও কাগজপত্র', 'Admission photo and document checklist', '৩০০×৩০০ পিক্সেলের ছবি, ১০০×৮০ পিক্সেলের স্বাক্ষর ও পরিচয়পত্র প্রস্তুত রাখুন। সংযুক্তি আপলোডের আগে ফাইলের ধরন ও আকার মিলিয়ে নিন।', 'Prepare a 300×300 pixel photo, a 100×80 pixel signature and an identity document. Check the file type and size before uploading.', 'https://suchana.bd/downloads/demo-admission-checklist', '{"notice_type":"general"}', 103, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'notices' AND slug = 'demo-upload-checklist');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'notices', 'demo-correction', 'আবেদনে সংশোধন চাইলে করণীয়', 'How to correct an application', 'ড্যাশবোর্ডে আবেদন খুলে অফিসের মন্তব্য পড়ুন। সংশোধন করে প্রিভিউতে তথ্য মিলিয়ে আবার জমা দিন।', 'Open the application in your dashboard, read the office note, make the correction and review before resubmitting.', 'https://suchana.bd/student#my-applications', '{"notice_type":"admission"}', 126, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'notices' AND slug = 'demo-correction');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'notices', 'demo-certificate-release', 'সনদ ডাউনলোড ও যাচাই', 'Downloading and verifying certificates', 'শিক্ষার্থী ড্যাশবোর্ডে সনদ দেখুন। যাচাইয়ের জন্য PDF-এ মুদ্রিত নম্বর ব্যবহার করুন।', 'Open your certificate in the student dashboard and use its printed number to verify the certificate record.', 'https://suchana.bd/verify', '{"notice_type":"certificate"}', 127, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'notices' AND slug = 'demo-certificate-release');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'partners', 'demo-skills-centre', 'দক্ষতা ও প্রশিক্ষণ কেন্দ্র', 'Skills and Training Centre', 'দক্ষতা প্রশিক্ষণের বিষয়, আবেদন সহায়তা ও প্রশিক্ষণসংক্রান্ত সেবা দেখুন।', 'Find information on skills training, admissions support and learner services.', 'https://suchana.bd/services', NULL, 116, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'partners' AND slug = 'demo-skills-centre');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'partners', 'demo-career-desk', 'ক্যারিয়ার সহায়তা ডেস্ক', 'Career Support Desk', 'কর্মক্ষেত্রের প্রস্তুতি ও দক্ষতা বিকাশের জন্য প্রশিক্ষণের তথ্য দেখুন।', 'Explore training information for workplace readiness and skills development.', 'https://suchana.bd/about', NULL, 117, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'partners' AND slug = 'demo-career-desk');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'partners', 'demo-assessment-centre', 'দক্ষতা মূল্যায়ন কেন্দ্র', 'Skills Assessment Centre', 'ব্যবহারিক অনুশীলন ও দক্ষতা মূল্যায়ন নিয়ে পাঠ ও গবেষণা দেখুন।', 'Read about practical learning and skills assessment.', 'https://suchana.bd/research', NULL, 118, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'partners' AND slug = 'demo-assessment-centre');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'partners', 'demo-community-learning', 'কমিউনিটি লার্নিং ডেস্ক', 'Community Learning Desk', 'স্থানীয় শিক্ষার্থীদের প্রশিক্ষণ, আবেদন ও সহায়তা সেবার তথ্য দেখুন।', 'Find training, admissions and learner support information.', 'https://suchana.bd/services', NULL, 150, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'partners' AND slug = 'demo-community-learning');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'policies', 'demo-admission', 'ভর্তি নির্দেশিকা', 'Admission guidelines', 'আবেদন সেশনের নির্ধারিত সময়ে জমা দিতে হয়। অফিস আবেদন ও সংযুক্তি দেখে সিদ্ধান্ত নেয়। বর্তমান আসন ও সময়সূচি কোর্সের পাতা থেকে দেখে নিন।', 'Apply during the intake window. The office reviews applications and attachments before recording a decision. Check the course page for current capacity and schedules.', 'https://suchana.bd/notices', NULL, 105, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'policies' AND slug = 'demo-admission');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'policies', 'demo-attendance', 'উপস্থিতি রেকর্ডের নিয়ম', 'Attendance recording policy', 'প্রশিক্ষক প্রতিটি ক্লাসের উপস্থিতি নথিভুক্ত করেন। ভুল দেখা গেলে ক্লাসের তারিখ ও ব্যাচ জানিয়ে যোগাযোগ করুন।', 'Trainers record attendance for each class. Report a discrepancy with the class date and batch.', 'https://suchana.bd/contact#support-form', NULL, 132, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'policies' AND slug = 'demo-attendance');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'policies', 'demo-document-handling', 'ভর্তি নথি ব্যবহারের নিয়ম', 'Admission document policy', 'ফর্মে চাওয়া নথিগুলোই সংযুক্ত করুন। প্রয়োজনের অতিরিক্ত ব্যক্তিগত বা ব্যাংক তথ্য যোগ করবেন না।', 'Attach only the documents requested by the form. Avoid supplying extra personal or banking information.', 'https://suchana.bd/downloads/demo-admission-checklist', NULL, 133, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'policies' AND slug = 'demo-document-handling');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'privacy', 'demo-privacy-policy', 'গোপনীয়তা ও তথ্য ব্যবহার', 'Privacy and use of information', 'আবেদনের জন্য ফর্মে চাওয়া তথ্যই ব্যবহার করুন। এই স্থানীয় পরিবেশে বাস্তব জাতীয় পরিচয়পত্র, ব্যাংক তথ্য বা ব্যক্তিগত নথি আপলোড করবেন না।', 'Provide only the information requested by the form. Keep real identity, banking and private documents out of this local environment.', NULL, NULL, 114, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'privacy' AND slug = 'demo-privacy-policy');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'research', 'demo-practical-learning', 'ব্যবহারিক প্রশিক্ষণ ও দক্ষতা মূল্যায়ন', 'Practical training and skills assessment', 'ছোট অনুশীলন, পর্যবেক্ষণ ও প্রশিক্ষকের মতামত দিয়ে শেখার অগ্রগতি কীভাবে যাচাই করা যায়, এখানে তা তুলে ধরা হয়েছে।', 'Short exercises, observation and trainer feedback can help assess skills and track learner progress.', 'https://suchana.bd/services', '{"research_date":"2026-11-30"}', 106, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'research' AND slug = 'demo-practical-learning');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'research', 'demo-digital-skills', 'অফিস সফটওয়্যারে শেখার অগ্রগতি', 'Learning progress in office software', 'ফাইল তৈরি, স্প্রেডশিট ও ইমেইল লেখার কাজ আলাদা ধাপে মূল্যায়ন করলে কোন দক্ষতায় অনুশীলন দরকার তা বোঝা যায়।', 'Assess file creation, spreadsheets and email composition separately to identify where learners need more practice.', 'https://suchana.bd/courses/demo-training', '{"research_date":"2026-12-02"}', 134, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'research' AND slug = 'demo-digital-skills');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'research', 'demo-feedback-practice', 'অনুশীলনে প্রশিক্ষকের মতামত', 'Trainer feedback during practice', 'একই কাজের প্রথম ও দ্বিতীয় চেষ্টার ফল লিখে রাখলে প্রশিক্ষক শেখার পরিবর্তন শনাক্ত করতে পারেন।', 'Trainers can track learning progress by recording the differences between first and second attempts at the same task.', 'https://suchana.bd/services', '{"research_date":"2026-12-02"}', 135, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'research' AND slug = 'demo-feedback-practice');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'services', 'demo-admission-help', 'অনলাইন ভর্তি ও শিক্ষার্থী সেবা', 'Online admission and student services', 'কোর্স ও শাখা বেছে ড্রাফট তৈরি করুন। প্রয়োজনীয় কাগজপত্র জমা দিয়ে আবেদন নম্বর দিয়ে অগ্রগতি দেখুন।', 'Choose a course and branch, start a draft, attach the required documents and track progress using your application reference.', 'https://suchana.bd/apply', NULL, 101, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'services' AND slug = 'demo-admission-help');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'services', 'demo-document-support', 'কাগজপত্র আপলোড সহায়তা', 'Document upload support', 'ছবি বা স্বাক্ষরের মাপের সমস্যা হলে ফর্মে দেখা বার্তাটি পড়ুন। ফাইল ঠিক করে আবার আপলোড করুন।', 'If a photo or signature is rejected, check the message beside the upload, adjust the file and try again.', 'https://suchana.bd/downloads/demo-photo-guide', NULL, 121, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'services' AND slug = 'demo-document-support');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'services', 'demo-attendance-support', 'উপস্থিতি ও QR সহায়তা', 'Attendance and QR support', 'প্রশিক্ষকের দেওয়া QR খুলে চেক-ইন করুন। শেষ রেকর্ডটি ড্যাশবোর্ডের উপস্থিতি অংশে দেখুন।', 'Open the trainer’s QR link to check in and review the resulting record in your dashboard.', 'https://suchana.bd/student#my-attendance', NULL, 122, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'services' AND slug = 'demo-attendance-support');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'services', 'demo-certificate-support', 'সনদ ও প্রিন্ট সহায়তা', 'Certificate and print support', 'সনদ ইস্যু হলে ড্যাশবোর্ড থেকে PDF নামান। সনদ নম্বর মেলাতে যাচাই পেজ ব্যবহার করুন।', 'Download issued certificates in your dashboard and use the verification page to check certificate numbers.', 'https://suchana.bd/verify', NULL, 123, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'services' AND slug = 'demo-certificate-support');

INSERT INTO portal_entries (kind, slug, title_bn, title_en, body_bn, body_en, destination_url, details, position, published_at, created_at, updated_at)
SELECT 'terms', 'demo-terms-conditions', 'আবেদনের শর্তাবলি', 'Application terms and conditions', 'আবেদন জমা দেওয়ার পর অফিসের সিদ্ধান্ত ড্যাশবোর্ডে দেখুন। আসন ও ব্যাচ নিশ্চিত হওয়ার আগে কোর্সের সময়সূচি এবং প্রযোজ্য শর্ত দেখে নিন।', 'After submitting, check the dashboard for the office decision. Review the schedule and applicable requirements before confirming a seat or batch.', NULL, NULL, 115, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM portal_entries WHERE kind = 'terms' AND slug = 'demo-terms-conditions');

COMMIT;
SET SESSION sql_mode = @demo_previous_sql_mode;
