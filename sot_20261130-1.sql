# Host: localhost  (Version 8.0.42)
# Date: 2026-11-30 16:31:47
# Generator: MySQL-Front 6.1  (Build 1.26)


#
# Structure for table "sot_batch_evaluations"
#

CREATE TABLE `sot_batch_evaluations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `batch_id` bigint unsigned NOT NULL,
  `evaluation_id` bigint unsigned NOT NULL,
  `delivery_mode` enum('online_lms','live_zoom','hybrid') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'online_lms',
  `is_required_before_quiz_cert` tinyint(1) NOT NULL DEFAULT '1',
  `require_all_lessons_done` tinyint(1) NOT NULL DEFAULT '1',
  `instructor_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_batch_eval` (`batch_id`,`evaluation_id`),
  KEY `idx_course_batch` (`course_id`,`batch_id`),
  KEY `idx_eval_id` (`evaluation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_batch_evaluations"
#


#
# Structure for table "sot_companies"
#

CREATE TABLE `sot_companies` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tax_type` enum('personal','corporate') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'corporate',
  `company_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ชื่อบริษัท/องค์กร',
  `branch` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'สำนักงานใหญ่',
  `tax_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'เลขประจำตัวผู้เสียภาษี',
  `address` text COLLATE utf8mb4_unicode_ci COMMENT 'ที่อยู่',
  `province` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amphoe` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zipcode` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'เบอร์โทรศัพท์บริษัท',
  `billing_email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'อีเมลสำหรับออกบิล',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ตารางข้อมูลบริษัทและองค์กร';

#
# Data for table "sot_companies"
#

INSERT INTO `sot_companies` VALUES (1,'corporate','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่','1234567890123','เลขที่ 1/999 ถ.เพือทดสอบ ซ.รุ่งเรื่อง 9','กรุงเทพมหานคร','ดอนเมือง','สนามบิน','10210','081-234-5678','admin@sot.com','2026-11-17 15:08:36','2026-11-21 15:57:37');

#
# Structure for table "sot_course_categories"
#

CREATE TABLE `sot_course_categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('active','trashed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `trashed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_course_categories"
#

INSERT INTO `sot_course_categories` VALUES (1,'การพัฒนาเว็บและโปรแกรม','web-development',1,'2026-10-28 16:05:37','active',NULL),(2,'การจัดการธุรกิจและการเงิน','business-finance',2,'2026-10-28 16:05:37','active',NULL),(3,'ปัญญาประดิษฐ์ (AI) และ Data','ai-data',3,'2026-10-28 16:05:37','active',NULL);

#
# Structure for table "sot_courses"
#

CREATE TABLE `sot_courses` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int unsigned DEFAULT NULL,
  `title` varchar(250) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(250) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` enum('live_online','clip_vdo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'live_online',
  `summary` text COLLATE utf8mb4_unicode_ci,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `cover_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brochure_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','open','closed','cancelled','trashed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `price_mode` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'multi' COMMENT 'รูปแบบราคา: free, single, multi',
  `single_price` decimal(10,2) DEFAULT '0.00' COMMENT 'ราคาเดียวหรือราคาตั้งต้น',
  `trashed_at` datetime DEFAULT NULL,
  `trashed_prev_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `trashed_by` int unsigned DEFAULT NULL,
  `category_ids` text COLLATE utf8mb4_unicode_ci,
  `published_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  UNIQUE KEY `code` (`code`),
  KEY `fk_course_category` (`category_id`),
  CONSTRAINT `fk_course_category` FOREIGN KEY (`category_id`) REFERENCES `sot_course_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_courses"
#

INSERT INTO `sot_courses` VALUES (1,1,'เจ้าหน้าที่ความปลอดภัยในการทำงานระดับหัวหน้างาน (จป.หัวหน้างาน)','deep-dive-php-85','PHP-850','live_online','หลักสูตรอบรมตามกฎหมายกระทรวงแรงงาน รับรองวุฒิบัตรถูกต้อง 100%','<p>หลักสูตรเข้มข้นสำหรับนักพัฒนาเว็บ ยกระดับทักษะการเขียนโปรแกรมด้วย <strong class=\"hl\">PHP 8.5</strong> แบบ OOP เชิงลึก ออกแบบสถาปัตยกรรมแบบ Modular พร้อมระบบออกใบเสนอราคา/ใบแจ้งหนี้ PDF และระบบจัดการ LMS ครบวงจร</p>',NULL,NULL,'open','2026-10-28 16:05:37','2026-10-29 09:03:31','multi',0.00,NULL,NULL,NULL,NULL,NULL),(2,2,'AI Prompt Engineering สำหรับการทำงานองค์กร','financial-statement-tax','TAX-101','live_online','เจาะลึกการใช้ AI ช่วยเพิ่มประสิทธิภาพในการทำงานยุคดิจิทัล','<p>เรียนรู้กฎหมายภาษีอากรที่เกี่ยวข้องกับธุรกิจดิจิทัล การออกเอกสารใบกำกับภาษีอิเล็กทรอนิกส์ และเทคนิคการลดภาระภาษีอย่างถูกกฎหมาย โดยวิทยากรผู้เชี่ยวชาญด้านบัญชีและการเงิน</p>',NULL,NULL,'open','2026-10-28 16:05:37','2026-10-29 09:03:31','multi',0.00,NULL,NULL,NULL,NULL,NULL),(3,3,'การจัดทำงบการเงินและภาษีอากรยุคดิจิทัล','ai-prompt-engineering','AI-202','clip_vdo','อัปเดตกฎหมายภาษีและเทคนิคการทำงบการเงินสำหรับนักบัญชียุคใหม่','<p>หลักสูตร <strong class=\"hl\">Clip VDO</strong> เรียนได้ทันทีตลอด 24 ชั่วโมง รวบรวมเทคนิคการสั่งงาน AI ยอดฮิต ทบทวนได้ตลอด 15 วันหลังอนุมัติ</p>',NULL,NULL,'open','2026-10-28 16:05:37','2026-10-29 09:03:31','multi',0.00,NULL,NULL,NULL,NULL,NULL),(4,1,'การดับเพลิงขั้นสูงและการซ้อมแผนระงับอัคคีภัยในโรงงานอุตสาหกรรม (เต็มแล้ว)','advanced-firefighting','SOT-TR-04','live_online','หลักสูตรภาคทฤษฎีและฝึกปฏิบัติบัญชาการเหตุการณ์ฉุกเฉินระดับองค์กร','รายละเอียดหลักสูตรดับเพลิง...','',NULL,'closed','2026-10-29 09:03:31','2026-10-29 09:03:31','multi',0.00,NULL,NULL,NULL,NULL,NULL),(5,3,'ประเด็นกฎหมาย การจัดการขยะ-ของเสีย อันตรายและไม่อันตราย ที่ต้องเข้าใจ จัดการขยะ-ของเสียอย่างไร? ไม่ให้ถูกปรับหนัก','legal-waste-management','SOT-TR-05','live_online','หลักสูตรเจาะลึกข้อกฎหมายสิ่งแวดล้อมและการจัดการของเสียในโรงงานอุตสาหกรรมแบบครบวงจร','รายละเอียดหลักสูตรกฎหมายสิ่งแวดล้อม...','',NULL,'open','2026-10-29 09:03:31','2026-10-29 09:03:31','multi',0.00,NULL,NULL,NULL,NULL,NULL),(6,1,'หลักสูตรทดสอบแบบ 2 เรทราคา (สมาชิก / ทั่วไป)','test-two-prices','SOT-TEST-06','live_online','หลักสูตรทดสอบระบบแสดงผล 2 ราคา','<p>รายละเอียดหลักสูตรทดสอบ 2 ราคา...</p>',NULL,NULL,'open','2026-10-29 15:14:01','2026-10-29 15:14:01','multi',0.00,NULL,NULL,NULL,NULL,NULL),(7,3,'หลักสูตรอบรมการใช้งานระบบฐานข้อมูลกลางองค์กร (ฟรี)','free-database-training','SOT-FREE-07','clip_vdo','หลักสูตรอบรมออนไลน์สำหรับบุคลากรภายในและสมาชิกสมาคม','<p>เรียนรู้การจัดการฐานข้อมูลขั้นพื้นฐาน การเชื่อมต่อระบบ และการรักษาความปลอดภัยของข้อมูล</p>',NULL,NULL,'open','2026-10-29 15:20:42','2026-10-29 15:20:42','multi',0.00,NULL,NULL,NULL,NULL,NULL),(8,3,'หลักสูตรอบรมการใช้งาน AI พื้นฐาน (ฟรีสำหรับทุกคน)','free-ai-everyone','SOT-FREE-08','clip_vdo','หลักสูตรเปิดกว้างสำหรับสมาชิกและบุคคลทั่วไป ฟรีไม่มีค่าใช้จ่าย','<p>รายละเอียดหลักสูตร AI พื้นฐาน...</p>',NULL,NULL,'open','2026-10-29 15:40:22','2026-10-29 15:40:22','multi',0.00,NULL,NULL,NULL,NULL,NULL),(9,NULL,'หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี)','member-free-tax','SOT-MEM-09','live_online','','<i>หลักสูตรเทคนิคการทดสอบ</i>',NULL,NULL,'open','2026-10-29 15:40:23','2026-11-10 14:35:23','multi',0.00,NULL,NULL,NULL,'[]','2026-11-10 13:11:00'),(12,NULL,'ทดสอบตั้งหลักสูตรแบบ Clip VDO','clip-vdo-test01',NULL,'clip_vdo','ทดสอบตั้งหลักสูตรแบบ Clip VDO','ทดสอบตั้งหลักสูตรแบบ Clip VDO',NULL,NULL,'open','2026-11-10 11:53:24','2026-11-10 15:44:31','multi',0.00,NULL,NULL,NULL,'[]','2026-11-10 11:52:00');

#
# Structure for table "sot_course_sessions"
#

CREATE TABLE `sot_course_sessions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int unsigned NOT NULL,
  `session_no` int unsigned NOT NULL DEFAULT '1',
  `name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_date` date NOT NULL,
  `date_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `end_date` date NOT NULL,
  `time_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `capacity` int unsigned NOT NULL DEFAULT '0',
  `status` enum('open','full','closed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `capacity_member` int unsigned DEFAULT '0' COMMENT 'จำนวนที่รับสำหรับสมาชิก',
  `capacity_standard` int unsigned DEFAULT '0' COMMENT 'จำนวนที่รับสำหรับบุคคลทั่วไป',
  PRIMARY KEY (`id`),
  KEY `fk_session_course` (`course_id`),
  CONSTRAINT `fk_session_course` FOREIGN KEY (`course_id`) REFERENCES `sot_courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_course_sessions"
#

INSERT INTO `sot_course_sessions` VALUES (1,1,1,NULL,'2026-11-05','รุ่นที่ 10 : วันพฤหัสบดีที่ 5 พ.ย. 2569<br><span style=\"color:red;text-decoration:line-through;font-size:0.8rem;\">เปลี่ยนวัน</span> พุธที่ 4 พ.ย. 2569','2026-11-06','09:00 - 16:00 น.',0,'open','2026-10-29 11:11:33',0,0),(2,2,1,NULL,'2026-06-10','วันจันทร์ที่ 10 มิถุนายน 2569','2026-06-10','09:00 - 16:00 น.',0,'open','2026-10-29 11:11:33',0,0),(3,3,1,NULL,'2026-06-20','วันเสาร์ที่ 20 มิถุนายน 2569','2026-06-20','09:00 - 16:00 น.',0,'open','2026-10-29 11:11:33',0,0),(4,4,1,NULL,'2026-10-25','วันอาทิตย์ที่ 25 ตุลาคม 2569 (รุ่นประจำเดือน)','2026-10-25','09:00 - 16:00 น.',0,'closed','2026-10-29 11:11:33',0,0),(5,5,1,NULL,'2026-12-01','วันอังคารที่ 1 ธันวาคม 2569','2026-12-02','09:00 - 12:00 น.',0,'open','2026-10-29 11:11:33',0,0),(6,3,10,'รุ่นที่ 10','2026-12-15','วันอังคารที่ 15 ธันวาคม 2569','2026-12-15','09:00 - 16:00 น.',50,'open','2026-10-29 14:58:30',0,0),(7,6,1,'รุ่นที่ 1','2026-12-20','วันอาทิตย์ที่ 20 ธันวาคม 2569','2026-12-20','09:00 - 16:00 น.',30,'open','2026-10-29 15:14:01',0,0),(8,7,1,'รุ่นพิเศษ เปิดอบรมตลอดชีพ','2026-11-01','เปิดให้เรียนได้ตลอด 24 ชั่วโมง','2026-12-31','ตามอัธยาศัย',100,'open','2026-10-29 15:22:00',0,0),(9,8,1,'รุ่นที่ 1','2026-11-10','เปิดตลอดชีพ','2026-12-31','ตามอัธยาศัย',100,'open','2026-10-29 15:40:22',40,60),(10,9,1,'รุ่นที่ 1','2026-11-20','วันศุกร์ที่ 20 พฤศจิกายน 2569','2026-11-20','09:00 - 16:00 น.',80,'open','2026-10-29 15:40:42',30,50);

#
# Structure for table "sot_course_documents"
#

CREATE TABLE `sot_course_documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int unsigned NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_doc_course` (`course_id`),
  CONSTRAINT `fk_doc_course` FOREIGN KEY (`course_id`) REFERENCES `sot_courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_course_documents"
#

INSERT INTO `sot_course_documents` VALUES (1,1,'รายละเอียดหลักสูตรและกำหนดการ (Brochure)','brochure-php85.pdf','2.4 MB','2026-10-28 16:05:38'),(2,1,'คู่มือการติดตั้งสภาพแวดล้อมการพัฒนา','setup-guide.pdf','1.1 MB','2026-10-28 16:05:38'),(3,2,'เอกสารประกอบการบรรยายภาษีอากร','tax-handbook.pdf','4.5 MB','2026-10-28 16:05:38');

#
# Structure for table "sot_course_category_maps"
#

CREATE TABLE `sot_course_category_maps` (
  `course_id` int unsigned NOT NULL,
  `category_id` int unsigned NOT NULL,
  PRIMARY KEY (`course_id`,`category_id`),
  KEY `fk_ccm_cat` (`category_id`),
  CONSTRAINT `fk_ccm_cat` FOREIGN KEY (`category_id`) REFERENCES `sot_course_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ccm_course` FOREIGN KEY (`course_id`) REFERENCES `sot_courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_course_category_maps"
#


#
# Structure for table "sot_course_batches"
#

CREATE TABLE `sot_course_batches` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int unsigned NOT NULL,
  `batch_no` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'รุ่นที่ 1',
  `date_start` date DEFAULT NULL COMMENT 'วันที่เริ่มอบรมวันแรก',
  `date_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration_text` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `location_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price_type` enum('single','member_split') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'single',
  `payment_type` enum('single','days_before') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'single',
  `status` enum('draft','open','full','closed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `topics_json` longtext COLLATE utf8mb4_unicode_ci,
  `evaluation_id` int unsigned DEFAULT NULL,
  `survey_id` int unsigned DEFAULT NULL,
  `cert_template` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cert_settings` text COLLATE utf8mb4_unicode_ci,
  `time_text` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brochure_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gallery_images` text COLLATE utf8mb4_unicode_ci,
  `document_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price_1` decimal(10,2) NOT NULL DEFAULT '0.00',
  `price_2` decimal(10,2) NOT NULL DEFAULT '0.00',
  `price_3` decimal(10,2) NOT NULL DEFAULT '0.00',
  `price_4` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status_1` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_2` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_3` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_4` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `limit_enabled_1` tinyint(1) NOT NULL DEFAULT '0',
  `limit_enabled_2` tinyint(1) NOT NULL DEFAULT '0',
  `limit_enabled_3` tinyint(1) NOT NULL DEFAULT '0',
  `limit_enabled_4` tinyint(1) NOT NULL DEFAULT '0',
  `capacity_1` int NOT NULL DEFAULT '0',
  `capacity_2` int NOT NULL DEFAULT '0',
  `capacity_3` int NOT NULL DEFAULT '0',
  `capacity_4` int NOT NULL DEFAULT '0',
  `remark` text COLLATE utf8mb4_unicode_ci,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `published_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_course_batches` (`course_id`),
  CONSTRAINT `fk_batches_course` FOREIGN KEY (`course_id`) REFERENCES `sot_courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_course_batches"
#

INSERT INTO `sot_course_batches` VALUES (1,9,'รุ่นที่ 1','2026-11-01','อบรมวันอาทิตย์ที่ 1 พ.ย. 2569','6 ชั่วโมง','อบรม Live สดผ่าน Zoom Application','ทดสอบ Naja','single','single','open','2026-11-03 13:12:55','[{\"title\":\"หัวข้อที่1\",\"summary\":\"\",\"lessons\":[{\"uid\":\"5431f00336f9e8f1\",\"title\":\"แบบทดสอบหลังอบรม\",\"type\":\"quiz\",\"description\":\"{\\\"desc\\\":\\\"\\\",\\\"time\\\":0,\\\"pass_grade\\\":70,\\\"attempts\\\":10,\\\"auto_start\\\":0,\\\"q_layout\\\":\\\"การแบ่งหน้าคำถาม\\\",\\\"q_sort\\\":\\\"ตามที่กำหนด\\\",\\\"show_q_num\\\":1,\\\"questions\\\":[{\\\"text\\\":\\\"1+1=?\\\",\\\"type\\\":\\\"ตัวเลือกเดี่ยว\\\",\\\"answers\\\":[{\\\"text\\\":\\\"ก. 1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ข. 2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"ค. 3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ง. 4\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]},{\\\"text\\\":\\\"อะไรมีค่าเท่ากับ 4\\\",\\\"type\\\":\\\"หลายตัวเลือก\\\",\\\"answers\\\":[{\\\"text\\\":\\\"1+1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"2+2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"2*2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"1*1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]},{\\\"text\\\":\\\"ถ้า 1<2 แล้วข้อใดถูกต้อง\\\",\\\"type\\\":\\\"ตัวเลือกเดี่ยว\\\",\\\"answers\\\":[{\\\"text\\\":\\\"2<2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"3>3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"1>2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"5>3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true}]}]}\"}]}]',0,0,NULL,'{\"name_x\":450,\"name_y\":450,\"date_x\":450,\"date_y\":1045}','เวลา 09.00 - 16.00 น.','courses/brochures/20261124-db693db6b197.jpg','[\"courses\\/gallery\\/20261124-78a71de81c89.jpg\",\"courses\\/gallery\\/20261124-30d6add8f1fd.jpg\"]',NULL,'เอกสาร download',3900.00,0.00,0.00,0.00,'open','open','open','open',0,0,0,0,0,0,0,0,NULL,'2026-11-30 14:29:55','2026-11-06 11:08:00'),(3,12,'Clip-01',NULL,'เข้ารับอบรมได้ทันที','6 ชั่วโมง',NULL,'2 บท','single','single','open','2026-11-10 11:55:30','[{\"title\":\"หัวข้อที่1\",\"summary\":\"\",\"lessons\":[{\"title\":\"บทที่1\",\"type\":\"video_mp4\",\"description\":\"{\\\"file_path\\\":\\\"courses\\\\\\/lessons\\\\\\/c12\\\\\\/mp4\\\\\\/20261127-0eca38a3c9c7.mp4\\\",\\\"file_name\\\":\\\"SOT-Intro.mp4\\\",\\\"file_size\\\":639121,\\\"duration_sec\\\":10,\\\"min_watch_pct\\\":99}\"},{\"title\":\"บทที่2\",\"type\":\"video_mp4\",\"description\":\"{\\\"file_path\\\":\\\"courses\\\\\\/lessons\\\\\\/c12\\\\\\/mp4\\\\\\/20261127-c87e760fb8b2.mp4\\\",\\\"file_name\\\":\\\"SOT-Outro.mp4\\\",\\\"file_size\\\":1262676,\\\"duration_sec\\\":10,\\\"min_watch_pct\\\":99}\"},{\"title\":\"สรุป\",\"type\":\"document_pdf\",\"description\":\"{\\\"file_path\\\":\\\"courses\\\\\\/lessons\\\\\\/c12\\\\\\/pdf\\\\\\/20261127-0b6dbd128804.pdf\\\",\\\"file_name\\\":\\\"t_0014.pdf\\\",\\\"file_size\\\":215549,\\\"require_scroll_end\\\":1,\\\"require_confirm\\\":1}\"}]}]',0,0,'courses/certs/20261127-ed104a7ec463.jpg','{\"name_x\":350,\"name_y\":25,\"date_x\":80,\"date_y\":270}','ไม่กำหนด','courses/brochures/20261127-caf5dd36e275.jpg','[\"courses\\/gallery\\/20261127-e520aa98b44d.jpg\"]',NULL,NULL,1000.00,0.00,0.00,0.00,'open','open','open','open',0,0,0,0,0,0,0,0,NULL,'2026-11-27 09:29:04','2026-11-10 11:54:00'),(4,9,'รุ่นที่ 2','2026-11-02','อบรมวันที่ 2 พ.ย. 2569','6 ชั่วโมง','อบรม Live สดผ่าน Zoom Application','ทดสอบ Naja','member_split','single','open','2026-11-10 13:30:28','[{\"title\":\"หัวข้อที่1\",\"summary\":\"\",\"lessons\":[{\"uid\":\"eb87047503063f0a\",\"title\":\"แบบทดสอบก่อนอบรม\",\"type\":\"quiz\",\"description\":\"{\\\"desc\\\":\\\"\\\",\\\"time\\\":0,\\\"pass_grade\\\":0,\\\"attempts\\\":1,\\\"auto_start\\\":0,\\\"q_layout\\\":\\\"คำถามเดียว\\\",\\\"q_sort\\\":\\\"สุ่ม\\\",\\\"show_q_num\\\":0,\\\"questions\\\":[{\\\"text\\\":\\\"1\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ถูก\\\"]},{\\\"text\\\":\\\"2\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ผิด\\\"]},{\\\"text\\\":\\\"3\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ถูก\\\"]},{\\\"text\\\":\\\"4\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ผิด\\\"]},{\\\"text\\\":\\\"5\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ถูก\\\"]},{\\\"text\\\":\\\"6\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ผิด\\\"]},{\\\"text\\\":\\\"7\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ถูก\\\"]},{\\\"text\\\":\\\"8\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ผิด\\\"]}]}\"},{\"uid\":\"6bcddb00b58fe1d2\",\"title\":\"บทที่1\",\"type\":\"lesson\",\"description\":\"โปรดอ่าน\\r\\nรายละเอียดก่อนการทำระบบ\\r\\n\\r\\nTEST\"},{\"uid\":\"bb95d1640275b68e\",\"title\":\"บทที่2\",\"type\":\"document_pdf\",\"description\":\"{\\\"file_path\\\":\\\"courses\\\\\\/lessons\\\\\\/c9\\\\\\/pdf\\\\\\/20261127-b3eb9290ec12.pdf\\\",\\\"file_name\\\":\\\"law01lawcontentkl001.pdf\\\",\\\"file_size\\\":601606,\\\"require_scroll_end\\\":1,\\\"require_confirm\\\":1}\"},{\"uid\":\"24a9ea69cfc4bfb5\",\"title\":\"แบบทดสอบหลังอบรม\",\"type\":\"quiz\",\"description\":\"{\\\"desc\\\":\\\"\\\",\\\"time\\\":0,\\\"pass_grade\\\":70,\\\"attempts\\\":10,\\\"auto_start\\\":0,\\\"q_layout\\\":\\\"คำถามเดียว\\\",\\\"q_sort\\\":\\\"สุ่ม\\\",\\\"show_q_num\\\":1,\\\"questions\\\":[{\\\"text\\\":\\\"1\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ถูก\\\"]},{\\\"text\\\":\\\"2\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ผิด\\\"]},{\\\"text\\\":\\\"3\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ถูก\\\"]},{\\\"text\\\":\\\"4\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ผิด\\\"]},{\\\"text\\\":\\\"5\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ถูก\\\"]},{\\\"text\\\":\\\"6\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ผิด\\\"]},{\\\"text\\\":\\\"7\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ถูก\\\"]},{\\\"text\\\":\\\"8\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ผิด\\\"]}]}\"}]}]',1,1,'courses/certs/20261130-14a1120299bb.jpg','{\"name_x\":450,\"name_y\":450,\"date_x\":450,\"date_y\":1045}','เวลา 09.00 - 16.00 น.',NULL,'[]',NULL,NULL,2000.00,1000.00,0.00,0.00,'open','open','open','open',0,0,0,0,0,0,0,0,NULL,'2026-11-30 16:28:06','2026-11-10 13:30:00'),(5,9,'รุ่นที่ 3','2026-11-03','อบรมวันที่ 3 พ.ย. 2569','6 ชั่วโมง','อบรม Live สดผ่าน Zoom Application','ทดสอบ Naja','single','days_before','full','2026-11-10 16:25:45','[{\"title\":\"หัวข้อที่1\",\"summary\":\"\",\"lessons\":[{\"uid\":\"2e5086be2847217a\",\"title\":\"แบบทดสอบหลังอบรม\",\"type\":\"quiz\",\"description\":\"{\\\"desc\\\":\\\"\\\",\\\"time\\\":0,\\\"pass_grade\\\":80,\\\"attempts\\\":0,\\\"auto_start\\\":0,\\\"q_layout\\\":\\\"การแบ่งหน้าคำถาม\\\",\\\"q_sort\\\":\\\"ตามที่กำหนด\\\",\\\"show_q_num\\\":1,\\\"questions\\\":[{\\\"text\\\":\\\"1+1=?\\\",\\\"type\\\":\\\"ตัวเลือกเดี่ยว\\\",\\\"answers\\\":[{\\\"text\\\":\\\"ก. 1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ข. 2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"ค. 3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ง. 4\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]},{\\\"text\\\":\\\"อะไรมีค่าเท่ากับ 4\\\",\\\"type\\\":\\\"หลายตัวเลือก\\\",\\\"answers\\\":[{\\\"text\\\":\\\"1+1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"2+2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"2*2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"1*1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]}]}\"}]}]',0,0,NULL,'{\"name_x\":450,\"name_y\":450,\"date_x\":450,\"date_y\":1045}','เวลา 09.00 - 16.00 น.',NULL,'[]',NULL,NULL,2000.00,0.00,1900.00,0.00,'open','open','open','open',0,0,0,0,0,0,0,0,NULL,'2026-11-30 14:30:05','2026-11-10 16:25:00'),(6,9,'รุ่นที่ 4','2026-11-08','อบรมวันอาทิตย์ที่ 8 พ.ย. 2569','6 ชั่วโมง','อบรม Live สดผ่าน Zoom Application','ทดสอบ Naja','member_split','days_before','open','2026-11-10 16:26:15','[{\"title\":\"หัวข้อที่1\",\"summary\":\"\",\"lessons\":[{\"uid\":\"0a709f45ef5787bc\",\"title\":\"แบบทดสอบหลังอบรม\",\"type\":\"quiz\",\"description\":\"{\\\"desc\\\":\\\"\\\",\\\"time\\\":0,\\\"pass_grade\\\":70,\\\"attempts\\\":10,\\\"auto_start\\\":0,\\\"q_layout\\\":\\\"การแบ่งหน้าคำถาม\\\",\\\"q_sort\\\":\\\"ตามที่กำหนด\\\",\\\"show_q_num\\\":1,\\\"questions\\\":[{\\\"text\\\":\\\"1+1=?\\\",\\\"type\\\":\\\"ตัวเลือกเดี่ยว\\\",\\\"answers\\\":[{\\\"text\\\":\\\"ก. 1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ข. 2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"ค. 3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ง. 4\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]},{\\\"text\\\":\\\"อะไรมีค่าเท่ากับ 4\\\",\\\"type\\\":\\\"หลายตัวเลือก\\\",\\\"answers\\\":[{\\\"text\\\":\\\"1+1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"2+2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"2*2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"1*1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]}]}\"}]}]',0,0,'courses/certs/20261124-0f08d6c10dfe.jpg','{\"name_x\":450,\"name_y\":450,\"date_x\":440,\"date_y\":1175}','เวลา 09.00 - 16.00 น.',NULL,'[]',NULL,NULL,2000.00,1500.00,1900.00,1000.00,'open','open','open','open',0,0,0,0,0,0,0,0,NULL,'2026-11-30 14:30:11','2026-11-10 16:26:00'),(7,9,'รุ่นที่ 5','2026-11-29','อบรมวันอาทิตย์ที่ 29 พ.ย. 2569','6 ชั่วโมง','อบรม Live สดผ่าน Zoom Application','ทดสอบ Naja','member_split','single','open','2026-11-10 16:32:44','[{\"title\":\"หัวข้อที่1\",\"summary\":\"\",\"lessons\":[{\"uid\":\"538e27b5edee2faf\",\"title\":\"แบบทดสอบหลังอบรม\",\"type\":\"quiz\",\"description\":\"{\\\"desc\\\":\\\"\\\",\\\"time\\\":0,\\\"pass_grade\\\":70,\\\"attempts\\\":10,\\\"auto_start\\\":0,\\\"q_layout\\\":\\\"การแบ่งหน้าคำถาม\\\",\\\"q_sort\\\":\\\"ตามที่กำหนด\\\",\\\"show_q_num\\\":1,\\\"questions\\\":[{\\\"text\\\":\\\"1+1=?\\\",\\\"type\\\":\\\"ตัวเลือกเดี่ยว\\\",\\\"answers\\\":[{\\\"text\\\":\\\"ก. 1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ข. 2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"ค. 3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ง. 4\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]},{\\\"text\\\":\\\"อะไรมีค่าเท่ากับ 4\\\",\\\"type\\\":\\\"หลายตัวเลือก\\\",\\\"answers\\\":[{\\\"text\\\":\\\"1+1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"2+2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"2*2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"1*1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]},{\\\"text\\\":\\\"ทดสอบเพิ่มคำถามแบบเปิดกว้างให้พิมพ์ตอบ\\\",\\\"type\\\":\\\"คำถามเปิด\\/เรียความ\\\",\\\"answers\\\":[]},{\\\"text\\\":\\\"1+1=2 ใช่หรือไม่\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ถูก\\\"]},{\\\"text\\\":\\\"เมื่อมีเขา ก็ต้องมี___\\\",\\\"type\\\":\\\"เติมคำในช่องว่าง\\\",\\\"answers\\\":[\\\"ฉัน\\\"]},{\\\"text\\\":\\\"จงจับคู่ให้ถูกต้อง คู่อาจเป็นรูปก็ได้ โดยสุ่มฝั่งซ้าย และสุ่มฝั่งขวา\\\",\\\"type\\\":\\\"การจับคู่\\\",\\\"answers\\\":[{\\\"leftText\\\":\\\"1\\\",\\\"leftImg\\\":\\\"\\\",\\\"rightText\\\":\\\"1\\\",\\\"rightImg\\\":\\\"\\\"},{\\\"leftText\\\":\\\"2\\\",\\\"leftImg\\\":\\\"\\\",\\\"rightText\\\":\\\"2\\\",\\\"rightImg\\\":\\\"\\\"},{\\\"leftText\\\":\\\"3\\\",\\\"leftImg\\\":\\\"\\\",\\\"rightText\\\":\\\"3\\\",\\\"rightImg\\\":\\\"\\\"}]},{\\\"text\\\":\\\"การเรียงให้สุ่มการแสดง\\\",\\\"type\\\":\\\"การเรียงลำดับ\\\",\\\"answers\\\":[{\\\"text\\\":\\\"1\\\",\\\"image\\\":\\\"\\\"},{\\\"text\\\":\\\"2\\\",\\\"image\\\":\\\"\\\"},{\\\"text\\\":\\\"3\\\",\\\"image\\\":\\\"\\\"}]}]}\"}]}]',0,0,NULL,'{\"name_x\":450,\"name_y\":450,\"date_x\":450,\"date_y\":1045}','เวลา 09.00 - 16.00 น.',NULL,'[]',NULL,NULL,1000.00,0.00,0.00,0.00,'open','open','open','open',1,0,0,0,200,0,0,0,NULL,'2026-11-30 14:35:21','2026-11-10 16:32:00'),(8,9,'รุ่นที่ 6','2026-11-15','อบรมวันอาทิตย์ที่ 15 พ.ย. 2569','6 ชั่วโมง','อบรม Live สดผ่าน Zoom Application','ทดสอบ Naja','member_split','single','open','2026-11-10 16:33:34','[{\"title\":\"หัวข้อที่1\",\"summary\":\"\",\"lessons\":[{\"uid\":\"fef1a9d220d3943e\",\"title\":\"แบบทดสอบหลังอบรม\",\"type\":\"quiz\",\"description\":\"{\\\"desc\\\":\\\"\\\",\\\"time\\\":0,\\\"pass_grade\\\":70,\\\"attempts\\\":10,\\\"auto_start\\\":0,\\\"q_layout\\\":\\\"การแบ่งหน้าคำถาม\\\",\\\"q_sort\\\":\\\"ตามที่กำหนด\\\",\\\"show_q_num\\\":1,\\\"questions\\\":[{\\\"text\\\":\\\"1+1=?\\\",\\\"type\\\":\\\"ตัวเลือกเดี่ยว\\\",\\\"answers\\\":[{\\\"text\\\":\\\"ก. 1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ข. 2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"ค. 3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ง. 4\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]},{\\\"text\\\":\\\"อะไรมีค่าเท่ากับ 4\\\",\\\"type\\\":\\\"หลายตัวเลือก\\\",\\\"answers\\\":[{\\\"text\\\":\\\"1+1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"2+2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"2*2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"1*1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]},{\\\"text\\\":\\\"1+9=10\\\",\\\"type\\\":\\\"ถูก\\/ผิด\\\",\\\"answers\\\":[\\\"ถูก\\\"]}]}\"}]}]',0,0,NULL,'{\"name_x\":450,\"name_y\":450,\"date_x\":450,\"date_y\":1045}','เวลา 09.00 - 16.00 น.',NULL,'[]',NULL,NULL,0.00,0.00,0.00,0.00,'open','open','open','open',1,1,0,0,200,500,0,0,NULL,'2026-11-30 13:07:43','2026-11-10 16:33:00'),(9,5,'รุ่นที่ 1','2026-12-05','อบรมวันเสาร์ที่ 5 ธ.ค. 2569','3 ชั่วโมง','อบรม Live สดผ่าน Zoom Application','','member_split','single','open','2026-11-10 20:20:24','[]',1,1,'courses/certs/20261127-60414017a972.jpg','{\"name_x\":450,\"name_y\":450,\"date_x\":450,\"date_y\":1040}','เวลา 09.00 - 12.00 น.','courses/brochures/20261127-8325cd3910d4.jpg','[\"courses\\/gallery\\/20261127-1c1235af3dfc.jpg\",\"courses\\/gallery\\/20261127-8acfc1daa72f.jpg\"]','courses/docs/20261124-4e3cf3be0a25.pdf','เอกสาร download',2500.00,2000.00,0.00,0.00,'open','open','open','open',0,0,0,0,0,0,0,0,NULL,'2026-11-27 14:49:25','2026-11-10 20:19:00'),(10,8,'Clip-02',NULL,'เข้ารับอบรมได้ทันที',NULL,NULL,'','member_split','single','open','2026-11-27 15:30:18','[{\"title\":\"หัวข้อที่1\",\"summary\":\"\",\"lessons\":[{\"uid\":\"51069a3629298626\",\"title\":\"บทที่1\",\"type\":\"video_mp4\",\"description\":\"{\\\"file_path\\\":\\\"courses\\\\\\/lessons\\\\\\/c8\\\\\\/mp4\\\\\\/20261127-3e78914758cb.mp4\\\",\\\"file_name\\\":\\\"snake.mp4\\\",\\\"file_size\\\":11986321,\\\"duration_sec\\\":0,\\\"min_watch_pct\\\":99}\"},{\"uid\":\"205246e3d429ab52\",\"title\":\"แบบทดสอบหลังอบรม\",\"type\":\"quiz\",\"description\":\"{\\\"desc\\\":\\\"\\\",\\\"time\\\":0,\\\"pass_grade\\\":70,\\\"attempts\\\":10,\\\"auto_start\\\":0,\\\"q_layout\\\":\\\"คำถามเดียว\\\",\\\"q_sort\\\":\\\"ตามที่กำหนด\\\",\\\"show_q_num\\\":1,\\\"questions\\\":[{\\\"text\\\":\\\"1+1=?\\\",\\\"type\\\":\\\"ตัวเลือกเดี่ยว\\\",\\\"answers\\\":[{\\\"text\\\":\\\"1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"4\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]},{\\\"text\\\":\\\"2+2=?\\\",\\\"type\\\":\\\"ตัวเลือกเดี่ยว\\\",\\\"answers\\\":[{\\\"text\\\":\\\"1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"4\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true}]},{\\\"text\\\":\\\"1+2=?\\\",\\\"type\\\":\\\"ตัวเลือกเดี่ยว\\\",\\\"answers\\\":[{\\\"text\\\":\\\"1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"4\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]},{\\\"text\\\":\\\"2+1=?\\\",\\\"type\\\":\\\"ตัวเลือกเดี่ยว\\\",\\\"answers\\\":[{\\\"text\\\":\\\"1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"4\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]}]}\"}]}]',0,0,'courses/certs/20261127-76b02e2db858.jpg','{\"name_x\":450,\"name_y\":450,\"date_x\":450,\"date_y\":1040}','ไม่กำหนด',NULL,'[]',NULL,NULL,0.00,0.00,0.00,0.00,'open','open','open','open',0,0,0,0,0,0,0,0,NULL,'2026-11-30 14:30:25','2026-11-27 15:28:00'),(11,9,'รุ่นที่ 7','2026-12-31','อบรมวันพฤหัสบดีที่ 8 ธ.ค. 2569','6 ชั่วโมง','อบรม Live สดผ่าน Zoom Application','ทดสอบ','member_split','days_before','open','2026-11-30 14:32:32','[{\"title\":\"หัวข้อที่1\",\"summary\":\"\",\"lessons\":[{\"uid\":\"0a709f45ef5787bc\",\"title\":\"แบบทดสอบหลังอบรม\",\"type\":\"quiz\",\"description\":\"{\\\"desc\\\":\\\"\\\",\\\"time\\\":0,\\\"pass_grade\\\":70,\\\"attempts\\\":10,\\\"auto_start\\\":0,\\\"q_layout\\\":\\\"การแบ่งหน้าคำถาม\\\",\\\"q_sort\\\":\\\"ตามที่กำหนด\\\",\\\"show_q_num\\\":1,\\\"questions\\\":[{\\\"text\\\":\\\"1+1=?\\\",\\\"type\\\":\\\"ตัวเลือกเดี่ยว\\\",\\\"answers\\\":[{\\\"text\\\":\\\"ก. 1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ข. 2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"ค. 3\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"ง. 4\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]},{\\\"text\\\":\\\"อะไรมีค่าเท่ากับ 4\\\",\\\"type\\\":\\\"หลายตัวเลือก\\\",\\\"answers\\\":[{\\\"text\\\":\\\"1+1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false},{\\\"text\\\":\\\"2+2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"2*2\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":true},{\\\"text\\\":\\\"1*1\\\",\\\"image\\\":\\\"\\\",\\\"correct\\\":false}]}]}\"}]}]',0,0,NULL,'{\"name_x\":450,\"name_y\":450,\"date_x\":440,\"date_y\":1175}','เวลา 09.00 - 16.00 น.',NULL,'[]',NULL,NULL,2000.00,1500.00,1900.00,1000.00,'open','open','open','open',0,0,0,0,0,0,0,0,NULL,'2026-11-30 15:13:34','2026-12-01 14:32:00');

#
# Structure for table "sot_doc_sequences"
#

CREATE TABLE `sot_doc_sequences` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `doc_type` enum('order','invoice','quotation') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'order',
  `prefix` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'เช่น # หรือ IVE-',
  `year_yy` char(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ปี ค.ศ. หรือ พ.ศ. 2 หลัก เช่น 26',
  `last_number` int unsigned NOT NULL DEFAULT '0' COMMENT 'เลขรันล่าสุดของปีนั้น',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_doc_type_year` (`doc_type`,`year_yy`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ตัวรันเลขที่คำสั่งซื้อและใบแจ้งหนี้รายปี';

#
# Data for table "sot_doc_sequences"
#

INSERT INTO `sot_doc_sequences` VALUES (1,'order','','26',35,'2026-11-23 11:20:25'),(2,'invoice','IVE-','26',35,'2026-11-23 11:20:25'),(3,'quotation','QUO-','26',35,'2026-11-23 11:20:25');

#
# Structure for table "sot_enrollments"
#

CREATE TABLE `sot_enrollments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned DEFAULT NULL,
  `course_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `participant_id` int unsigned NOT NULL,
  `learner_user_id` int unsigned DEFAULT NULL COMMENT 'บัญชีผู้เรียน sot_users',
  `payer_user_id` int unsigned DEFAULT NULL COMMENT 'ผู้ประสานงานที่สมัครให้',
  `payment_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'pending' COMMENT 'pending, paid',
  `exam_score` decimal(5,2) DEFAULT '0.00' COMMENT 'คะแนนสอบ',
  `certificate_code` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'รหัสใบเซอร์',
  `attendance_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'enrolled' COMMENT 'enrolled, passed, failed',
  `participation_status` enum('pending','joined','not_joined') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT 'เข้าร่วม / ไม่เข้าร่วม (ใช้งานเมื่อคำสั่งซื้อเป็น paid=อนุมัติ)',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_enrollments_order_id` (`order_id`),
  KEY `idx_enrollments_learner_user` (`learner_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ตารางลงทะเบียนอบรม';

#
# Data for table "sot_enrollments"
#

INSERT INTO `sot_enrollments` VALUES (1,24,9,8,1,1,1,'pending',0.00,NULL,'enrolled','pending','2026-11-24 12:07:33','2026-11-24 16:51:48'),(2,26,5,9,6,NULL,1,'pending',0.00,NULL,'enrolled','pending','2026-11-24 16:07:33','2026-11-24 16:53:41'),(3,26,5,9,7,NULL,1,'pending',0.00,NULL,'enrolled','pending','2026-11-24 16:07:33','2026-11-24 16:53:41'),(4,26,9,6,1,1,1,'pending',0.00,NULL,'enrolled','pending','2026-11-24 16:07:38','2026-11-24 16:53:46'),(5,26,9,6,8,NULL,1,'pending',0.00,NULL,'enrolled','pending','2026-11-24 16:07:38','2026-11-24 16:53:46'),(6,26,9,6,6,NULL,1,'pending',0.00,NULL,'enrolled','pending','2026-11-24 16:07:38','2026-11-24 16:53:46'),(7,25,5,9,1,1,1,'pending',0.00,NULL,'enrolled','pending','2026-11-24 16:31:17','2026-11-24 16:32:36'),(8,25,5,9,2,NULL,1,'pending',0.00,NULL,'enrolled','pending','2026-11-24 16:31:17','2026-11-24 16:32:36'),(9,25,9,4,3,NULL,1,'pending',0.00,NULL,'enrolled','pending','2026-11-24 16:31:26','2026-11-24 16:32:24'),(10,25,9,4,4,NULL,1,'pending',0.00,NULL,'enrolled','pending','2026-11-24 16:31:26','2026-11-24 16:32:24'),(11,25,9,4,5,NULL,1,'pending',0.00,NULL,'enrolled','pending','2026-11-24 16:31:26','2026-11-24 16:32:24'),(12,32,9,4,1,1,1,'paid',0.00,NULL,'enrolled','pending','2026-11-25 16:04:18','2026-11-25 16:04:18'),(13,32,9,4,10,NULL,1,'paid',0.00,NULL,'enrolled','pending','2026-11-25 16:04:18','2026-11-25 16:04:18');

#
# Structure for table "sot_evaluation_submissions"
#

CREATE TABLE `sot_evaluation_submissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `batch_evaluation_id` bigint unsigned NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `batch_id` bigint unsigned NOT NULL,
  `evaluation_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `attendee_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attendee_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `submission_scope` enum('individual','batch_summary') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'individual',
  `respondent_count` int unsigned NOT NULL DEFAULT '1',
  `answers_json` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `avg_course_score` decimal(5,2) NOT NULL DEFAULT '0.00',
  `avg_instructor_score` decimal(5,2) NOT NULL DEFAULT '0.00',
  `avg_overall_score` decimal(5,2) NOT NULL DEFAULT '0.00',
  `comment_course` text COLLATE utf8mb4_unicode_ci,
  `comment_instructor` text COLLATE utf8mb4_unicode_ci,
  `comment_general` text COLLATE utf8mb4_unicode_ci,
  `submitted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_batch_eval_scope` (`batch_evaluation_id`,`submission_scope`),
  KEY `idx_batch_user` (`batch_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_evaluation_submissions"
#


#
# Structure for table "sot_evaluations"
#

CREATE TABLE `sot_evaluations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `eval_type` enum('course_instructor','course_only','instructor_only') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'course_instructor',
  `description` text COLLATE utf8mb4_unicode_ci,
  `questions_json` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_eval_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_evaluations"
#

INSERT INTO `sot_evaluations` VALUES (1,'EVAL-STD-2PART-S14','แบบประเมินผลการฝึกอบรมและสัมมนา (วิทยากร หัวข้อ และหลักสูตรภาพรวม)','course_instructor','เกณฑ์การให้คะแนน: 4 = ดีมาก, 3 = ดี, 2 = พอใช้, 1 = ปรับปรุง','[{\"id\":\"q_1\",\"group\":\"instructor\",\"group_label\":\"ความคิดเห็นเกี่ยวกับวิทยากร\",\"target\":\"instructor\",\"type\":\"rating_4\",\"text\":\"ความรู้ของวิทยากร\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_2\",\"group\":\"instructor\",\"group_label\":\"ความคิดเห็นเกี่ยวกับวิทยากร\",\"target\":\"instructor\",\"type\":\"rating_4\",\"text\":\"การถ่ายทอดความรู้\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_3\",\"group\":\"instructor\",\"group_label\":\"ความคิดเห็นเกี่ยวกับวิทยากร\",\"target\":\"instructor\",\"type\":\"rating_4\",\"text\":\"การจัดลำดับในการเสนอเนื้อหา\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_4\",\"group\":\"instructor\",\"group_label\":\"ความคิดเห็นเกี่ยวกับวิทยากร\",\"target\":\"instructor\",\"type\":\"rating_4\",\"text\":\"การใช้สื่อการสอน\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_5\",\"group\":\"instructor\",\"group_label\":\"ความคิดเห็นเกี่ยวกับวิทยากร\",\"target\":\"instructor\",\"type\":\"rating_4\",\"text\":\"ความสามารถในการตอบคำถาม\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_6\",\"group\":\"instructor\",\"group_label\":\"ความคิดเห็นเกี่ยวกับวิทยากร\",\"target\":\"instructor\",\"type\":\"rating_4\",\"text\":\"การบริหารเวลา\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_7\",\"group\":\"instructor\",\"group_label\":\"ความคิดเห็นเกี่ยวกับวิทยากร\",\"target\":\"instructor\",\"type\":\"rating_4\",\"text\":\"การเปิดโอกาสให้ซักถามปัญหาและการตอบข้อซักถาม\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_8\",\"group\":\"instructor\",\"group_label\":\"ความคิดเห็นเกี่ยวกับวิทยากร\",\"target\":\"instructor\",\"type\":\"rating_4\",\"text\":\"ความรู้ ความเข้าใจ ที่ได้รับหลังการฝึกอบรม\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_9\",\"group\":\"instructor\",\"group_label\":\"ความคิดเห็นเกี่ยวกับวิทยากร\",\"target\":\"instructor\",\"type\":\"rating_4\",\"text\":\"ประโยชน์ของเนื้อหาที่นำไปประยุกต์ใช้งาน\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_10\",\"group\":\"instructor\",\"group_label\":\"ความคิดเห็นเกี่ยวกับวิทยากร\",\"target\":\"instructor\",\"type\":\"rating_4\",\"text\":\"การสรุปประเด็นสำคัญเมื่อจบการบรรยาย\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_11\",\"group\":\"instructor\",\"group_label\":\"ความคิดเห็นเกี่ยวกับวิทยากร\",\"target\":\"instructor\",\"type\":\"text\",\"text\":\"ข้อเสนอแนะเพิ่มเติมเกี่ยวกับวิทยากร\",\"options\":[],\"required\":0},{\"id\":\"q_12\",\"group\":\"course\",\"group_label\":\"ความคิดเห็นเกี่ยวกับหลักสูตร\",\"target\":\"course\",\"type\":\"rating_4\",\"text\":\"เนื้อหาการอบรมตรงกับหัวข้อหลักสูตรที่ระบุไว้\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_13\",\"group\":\"course\",\"group_label\":\"ความคิดเห็นเกี่ยวกับหลักสูตร\",\"target\":\"course\",\"type\":\"rating_4\",\"text\":\"เอกสาร \\/ ตำราที่ใช้ประกอบการฝึกอบรมเหมาะสมตามหัวข้ออบรม\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_14\",\"group\":\"course\",\"group_label\":\"ความคิดเห็นเกี่ยวกับหลักสูตร\",\"target\":\"course\",\"type\":\"rating_4\",\"text\":\"สอดคล้องกับความต้องการในการเรียนรู้\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_15\",\"group\":\"course\",\"group_label\":\"ความคิดเห็นเกี่ยวกับหลักสูตร\",\"target\":\"course\",\"type\":\"rating_4\",\"text\":\"ระยะเวลาที่ใช้ในการฝึกอบรมมีความเหมาะสม\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_16\",\"group\":\"course\",\"group_label\":\"ความคิดเห็นเกี่ยวกับหลักสูตร\",\"target\":\"course\",\"type\":\"rating_4\",\"text\":\"การประสานงาน \\/ บริการของเจ้าหน้าที่ในการฝึกอบรม (เจ้าหน้าที่ของ Siamsafety)\",\"options\":[],\"required\":1,\"scale_text\":\"สเกล 1-4\"},{\"id\":\"q_17\",\"group\":\"course\",\"group_label\":\"ความคิดเห็นเกี่ยวกับหลักสูตร\",\"target\":\"course\",\"type\":\"text\",\"text\":\"ข้อเสนอแนะอื่นๆเพิ่มเติม เกี่ยวกับการฝึกอบรม, การให้บริการ \\/ สิ่งที่ควรปรับปรุงและพัฒนา\",\"options\":[],\"required\":0},{\"id\":\"q_18\",\"group\":\"course\",\"group_label\":\"ความคิดเห็นเกี่ยวกับหลักสูตร\",\"target\":\"course\",\"type\":\"text\",\"text\":\"หัวข้อ\\/หลักสูตร การอบรมที่ท่านสนใจควรมีการจัดอบรม\",\"options\":[],\"required\":0}]',1,'2026-11-27 11:37:52','2026-11-27 14:24:49');

#
# Structure for table "sot_exam_attempts"
#

CREATE TABLE `sot_exam_attempts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `lesson_uid` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `score` decimal(5,2) NOT NULL DEFAULT '0.00',
  `is_passed` tinyint(1) NOT NULL DEFAULT '0',
  `answers_json` longtext COLLATE utf8mb4_unicode_ci,
  `started_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_batch` (`user_id`,`batch_id`),
  KEY `idx_lesson` (`lesson_uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_exam_attempts"
#


#
# Structure for table "sot_lms_access_log"
#

CREATE TABLE `sot_lms_access_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `lesson_uid` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action` enum('open_course','view_video','download_pdf','click_live','start_quiz','complete_lesson') COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_action` (`user_id`,`action`,`created_at`),
  KEY `idx_batch` (`batch_id`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Log การเข้าใช้งาน LMS';

#
# Data for table "sot_lms_access_log"
#

INSERT INTO `sot_lms_access_log` VALUES (1,1,4,'ff18c55104c3569a','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 14:43:47'),(2,1,4,'ff18c55104c3569a','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 14:43:58'),(3,1,4,'ff18c55104c3569a','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 14:47:52'),(4,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 15:55:00'),(5,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 15:55:19'),(6,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 15:59:39'),(7,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:00:46'),(8,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:00:52'),(9,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:01:10'),(10,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:01:19'),(11,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:09:20'),(12,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:11:28'),(13,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:11:39'),(14,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:11:48'),(15,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:12:17'),(16,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:12:18'),(17,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:12:23'),(18,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:12:25'),(19,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:12:31'),(20,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:12:33'),(21,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:12:42'),(22,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:13:03'),(23,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:14:33'),(24,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:14:47'),(25,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:14:58'),(26,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:15:06'),(27,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:15:37'),(28,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:15:43'),(29,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:15:56'),(30,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:17:00'),(31,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:17:37'),(32,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:17:53'),(33,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:17:58'),(34,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:18:36'),(35,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:18:40'),(36,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:18:48'),(37,1,4,'bb95d1640275b68e','download_pdf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-11-30 16:19:30');

#
# Structure for table "sot_lms_progress"
#

CREATE TABLE `sot_lms_progress` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `lesson_uid` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'UID ของบทเรียนจาก topics_json',
  `lesson_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'video' COMMENT 'video, pdf, quiz',
  `status` enum('not_started','in_progress','completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_started',
  `progress_percent` tinyint unsigned NOT NULL DEFAULT '0',
  `last_position_sec` int unsigned NOT NULL DEFAULT '0',
  `duration_sec` int unsigned NOT NULL DEFAULT '0',
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_batch_lesson` (`user_id`,`batch_id`,`lesson_uid`),
  KEY `idx_batch` (`batch_id`),
  KEY `idx_user_batch` (`user_id`,`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ความคืบหน้าการเรียน LMS';

#
# Data for table "sot_lms_progress"
#


#
# Structure for table "sot_order_payments"
#

CREATE TABLE `sot_order_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned DEFAULT NULL,
  `reference_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payer_user_id` bigint unsigned DEFAULT NULL,
  `payer_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payer_phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_name` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `account_no_last4` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transfer_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `transfer_date` date DEFAULT NULL,
  `transfer_time` time DEFAULT NULL,
  `transfer_datetime_text` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slip_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slip_original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slip_mime` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slip_size` bigint unsigned DEFAULT '0',
  `note` text COLLATE utf8mb4_unicode_ci,
  `review_status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reject_reason` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_payments_order_id` (`order_id`),
  KEY `idx_order_payments_review_status` (`review_status`),
  KEY `idx_order_payments_created_at` (`created_at`),
  KEY `idx_order_payments_reference_no` (`reference_no`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_order_payments"
#

INSERT INTO `sot_order_payments` VALUES (2,23,'260023',1,'Administrator System','081-234-5678','ไพโรจน์ คิดจะทดสอบ','ธนาคารกสิกรไทย (KBANK)',NULL,2080.00,'2026-11-20','14:39:00','2026-11-20 14:39','storage/uploads/slips/2026/11/slip_0_20261120144006_0640f1993533.pdf','C224e_Spec_Sheet.pdf','application/pdf',1092062,NULL,'pending',NULL,1,'2026-11-20 14:40:06','2026-11-20 14:40:06','2026-11-20 14:40:06'),(3,23,'260023',1,'Administrator System','081-234-5678','ไพโรจน์ คิดจะทดสอบ','ธนาคารกสิกรไทย (KBANK)',NULL,2080.00,'2026-11-20','15:00:00','2026-11-20 15:00','storage/uploads/slips/2026/11/slip_0_20261120150053_17f8560f3c3b.pdf','C224e_Spec_Sheet.pdf','application/pdf',1092062,NULL,'approved',NULL,1,'2026-11-21 11:02:10','2026-11-20 15:00:53','2026-11-21 11:02:10'),(4,21,'260021',1,'Administrator System','081-234-5678','ไพโรจน์ คิดจะทดสอบ','ธนาคารกสิกรไทย (KBANK)',NULL,1000.00,'2026-11-20','15:02:00','2026-11-20 15:02','storage/uploads/slips/2026/11/slip_0_20261120150257_8a52e312a662.pdf','C224e_Spec_Sheet.pdf','application/pdf',1092062,NULL,'pending',NULL,NULL,NULL,'2026-11-20 15:02:57',NULL),(5,14,'#260014',1,'Administrator System','081-234-5678','ไพโรจน์ คิดจะทดสอบ','ธนาคารไทยพาณิชย์ (SCB)',NULL,2080.00,'2026-11-20','15:13:00','2026-11-20 15:13','storage/uploads/slips/2026/11/slip_5_20261120151408_33a01132f97d.pdf','C224e_Spec_Sheet.pdf','application/pdf',1092062,NULL,'pending',NULL,1,'2026-11-20 16:49:54','2026-11-20 15:14:08','2026-11-20 16:49:54');

#
# Structure for table "sot_order_status_logs"
#

CREATE TABLE `sot_order_status_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned DEFAULT NULL,
  `enrollment_id` bigint unsigned DEFAULT NULL,
  `payment_id` bigint unsigned DEFAULT NULL,
  `action_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'status_change',
  `from_status` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `old_value` longtext COLLATE utf8mb4_unicode_ci,
  `new_value` longtext COLLATE utf8mb4_unicode_ci,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `actor_id` bigint unsigned DEFAULT NULL,
  `actor_role` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_status_logs_order_id` (`order_id`),
  KEY `idx_order_status_logs_enrollment_id` (`enrollment_id`),
  KEY `idx_order_status_logs_action_type` (`action_type`),
  KEY `idx_order_status_logs_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=97 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_order_status_logs"
#

INSERT INTO `sot_order_status_logs` VALUES (1,23,1,2,'admin_status_change','pending','awaiting_verification','{\"payment_status\":\"pending\"}','{\"payment_status\":\"awaiting_verification\"}','ลูกค้าแจ้งชำระเงินผ่านแบบฟอร์ม (อ้างอิง: 260023, Payment #2)',1,'admin','2026-11-20 14:40:06'),(2,23,NULL,2,'admin_status_change','pending','awaiting_verification','{\"payment_status\":\"pending\"}','{\"payment_status\":\"awaiting_verification\"}','ลูกค้าแจ้งชำระเงินผ่านแบบฟอร์ม (อ้างอิง: 260023, Payment #2)',1,'admin','2026-11-20 14:40:06'),(3,23,NULL,3,'standalone_slip_submitted','pending','pending',NULL,'{\"reference_no\":\"260023\",\"payer_name\":\"Administrator System\",\"transfer_amount\":2080,\"slip_path\":\"storage\\/uploads\\/slips\\/2026\\/11\\/slip_0_20261120150053_17f8560f3c3b.pdf\"}','ลูกค้าแจ้งชำระเงินผ่านแบบฟอร์ม (ไม่เปลี่ยนสถานะอัตโนมัติ รอเจ้าหน้าที่ตรวจสอบ อ้างอิง: 260023)',1,'user','2026-11-20 15:00:53'),(4,21,NULL,4,'standalone_slip_submitted','pending_approval','pending_approval',NULL,'{\"reference_no\":\"260021\",\"payer_name\":\"Administrator System\",\"transfer_amount\":1000,\"slip_path\":\"storage\\/uploads\\/slips\\/2026\\/11\\/slip_0_20261120150257_8a52e312a662.pdf\"}','ลูกค้าแจ้งชำระเงินผ่านแบบฟอร์ม (ไม่เปลี่ยนสถานะอัตโนมัติ รอเจ้าหน้าที่ตรวจสอบ อ้างอิง: 260021)',1,'user','2026-11-20 15:02:57'),(5,14,NULL,5,'standalone_slip_submitted','pending','pending',NULL,'{\"reference_no\":\"#260014\",\"payer_name\":\"Administrator System\",\"transfer_amount\":2080,\"slip_path\":\"storage\\/uploads\\/slips\\/2026\\/11\\/slip_0_20261120151408_b899aa04b31e.pdf\"}','ลูกค้าแจ้งชำระเงินผ่านแบบฟอร์ม (ไม่เปลี่ยนสถานะอัตโนมัติ รอเจ้าหน้าที่ตรวจสอบ อ้างอิง: #260014)',1,'user','2026-11-20 15:14:08'),(6,14,NULL,5,'admin_status_change','pending','pending','{\"payment_status\":\"pending\"}','{\"payment_status\":\"pending\"}','Admin ผูกสลิป #5 กับ order_id #14 และเปลี่ยนสถานะเป็น pending',1,'admin','2026-11-20 16:49:20'),(7,14,NULL,5,'admin_status_change','pending','pending','{\"payment_status\":\"pending\"}','{\"payment_status\":\"pending\"}','Admin ผูกสลิป #5 กับ order_id #14 และเปลี่ยนสถานะเป็น pending',1,'admin','2026-11-20 16:49:27'),(8,14,NULL,5,'admin_status_change','pending','awaiting_verification','{\"payment_status\":\"pending\"}','{\"payment_status\":\"awaiting_verification\"}','Admin ผูกสลิป #5 กับ order_id #14 และเปลี่ยนสถานะเป็น awaiting_verification',1,'admin','2026-11-20 16:49:54'),(9,23,NULL,3,'order_payment_status_change','pending','paid','{\"payment_status\":\"pending\"}','{\"payment_status\":\"paid\"}','Admin ผูกสลิป #3 กับ order_id #23 และเปลี่ยนสถานะการชำระเงินเป็น ชำระเงินแล้ว',1,'admin','2026-11-21 11:02:10'),(10,26,NULL,NULL,'order_created',NULL,'pending',NULL,'{\"order_no\":\"260026\",\"invoice_no\":\"IVE-260026\",\"quotation_no\":\"QUO-260026\",\"grand_total\":7280}','ยืนยันคำสั่งซื้อเลขที่ 260026 (ใบแจ้งหนี้ IVE-260026, ใบเสนอราคา QUO-260026)',1,'customer','2026-11-21 15:57:37'),(11,27,NULL,NULL,'order_created',NULL,'pending',NULL,'{\"order_no\":\"260027\",\"invoice_no\":\"IVE-260027\",\"quotation_no\":\"QUO-260027\",\"grand_total\":2600}','ยืนยันคำสั่งซื้อเลขที่ 260027 (ใบแจ้งหนี้ IVE-260027, ใบเสนอราคา QUO-260027)',1,'customer','2026-11-21 16:23:09'),(12,28,NULL,NULL,'order_created',NULL,'pending',NULL,'{\"order_no\":\"260028\",\"invoice_no\":\"IVE-260028\",\"quotation_no\":\"QUO-260028\",\"grand_total\":2600}','ยืนยันคำสั่งซื้อเลขที่ 260028 (ใบแจ้งหนี้ IVE-260028, ใบเสนอราคา QUO-260028)',1,'customer','2026-11-21 16:29:13'),(13,29,NULL,NULL,'order_created',NULL,'pending',NULL,'{\"order_no\":\"260029\",\"invoice_no\":\"IVE-260029\",\"quotation_no\":\"QUO-260029\",\"grand_total\":2600}','ยืนยันคำสั่งซื้อเลขที่ 260029 (ใบแจ้งหนี้ IVE-260029, ใบเสนอราคา QUO-260029)',1,'customer','2026-11-21 16:31:13'),(14,30,NULL,NULL,'order_created',NULL,'pending',NULL,'{\"order_no\":\"260030\",\"invoice_no\":\"IVE-260030\",\"quotation_no\":\"QUO-260030\",\"grand_total\":2080}','ยืนยันคำสั่งซื้อเลขที่ 260030 (ใบแจ้งหนี้ IVE-260030, ใบเสนอราคา QUO-260030)',1,'customer','2026-11-21 16:33:30'),(15,31,NULL,NULL,'order_created',NULL,'pending',NULL,'{\"order_no\":\"260031\",\"invoice_no\":\"IVE-260031\",\"quotation_no\":\"QUO-260031\",\"grand_total\":4160}','ยืนยันคำสั่งซื้อเลขที่ 260031 (ใบแจ้งหนี้ IVE-260031, ใบเสนอราคา QUO-260031)',1,'customer','2026-11-21 16:44:09'),(16,32,NULL,NULL,'order_created',NULL,'pending',NULL,'{\"order_no\":\"260032\",\"invoice_no\":\"IVE-260032\",\"quotation_no\":\"QUO-260032\",\"grand_total\":2080}','ยืนยันคำสั่งซื้อเลขที่ 260032 (ใบแจ้งหนี้ IVE-260032, ใบเสนอราคา QUO-260032)',1,'customer','2026-11-21 16:53:27'),(17,33,NULL,NULL,'order_created',NULL,'pending',NULL,'{\"order_no\":\"260033\",\"invoice_no\":\"IVE-260033\",\"quotation_no\":\"QUO-260033\",\"grand_total\":4160}','ยืนยันคำสั่งซื้อเลขที่ 260033 (ใบแจ้งหนี้ IVE-260033, ใบเสนอราคา QUO-260033)',1,'customer','2026-11-23 10:28:35'),(18,34,NULL,NULL,'order_created',NULL,'pending',NULL,'{\"order_no\":\"260034\",\"invoice_no\":\"IVE-260034\",\"quotation_no\":\"QUO-260034\",\"grand_total\":4160}','ยืนยันคำสั่งซื้อเลขที่ 260034 (ใบแจ้งหนี้ IVE-260034, ใบเสนอราคา QUO-260034)',1,'customer','2026-11-23 11:08:52'),(19,35,NULL,NULL,'order_created',NULL,'pending',NULL,'{\"order_no\":\"260035\",\"invoice_no\":\"IVE-260035\",\"quotation_no\":\"QUO-260035\",\"grand_total\":7280}','ยืนยันคำสั่งซื้อเลขที่ 260035 (ใบแจ้งหนี้ IVE-260035, ใบเสนอราคา QUO-260035)',1,'customer','2026-11-23 11:20:25'),(20,35,NULL,NULL,'order_updated_and_invoice_reissued','pending','pending','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','{\"wht_rate\":1.5,\"total_wht\":105,\"grand_total\":7385,\"invoice_no\":\"IVE-260035\"}','อัปเดตข้อมูลใบกำกับภาษี (sot_order_invoices) และ WHT (1.5% = 105.00 บาท, ยอดสุทธิใหม่ 7,385.00 บาท) — ปริ้น/ใช้เลขที่ใบแจ้งหนี้เดิม IVE-260035',1,'admin','2026-11-23 13:05:21'),(21,35,NULL,NULL,'order_updated_and_invoice_reissued','pending','pending','{\"wht_rate\":1.5,\"total_wht\":105,\"grand_total\":7385,\"invoice_no\":\"IVE-260035\"}','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','อัปเดตข้อมูลใบกำกับภาษี (sot_order_invoices) และ WHT (3% = 210.00 บาท, ยอดสุทธิใหม่ 7,280.00 บาท) — ปริ้น/ใช้เลขที่ใบแจ้งหนี้เดิม IVE-260035',1,'admin','2026-11-23 13:05:39'),(22,35,NULL,NULL,'order_updated_and_invoice_reissued','pending','pending','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','อัปเดตข้อมูลใบกำกับภาษี (sot_order_invoices) และ WHT (3% = 210.00 บาท, ยอดสุทธิใหม่ 7,280.00 บาท) — ปริ้น/ใช้เลขที่ใบแจ้งหนี้เดิม IVE-260035',1,'admin','2026-11-23 13:34:23'),(23,35,NULL,NULL,'order_updated_and_invoice_reissued','pending','pending','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','อัปเดตข้อมูลใบกำกับภาษี (sot_order_invoices) และ WHT (3% = 210.00 บาท, ยอดสุทธิใหม่ 7,280.00 บาท) — ปริ้น/ใช้เลขที่ใบแจ้งหนี้เดิม IVE-260035',1,'admin','2026-11-23 13:35:31'),(24,35,NULL,NULL,'order_updated_and_invoice_reissued','pending','pending','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','อัปเดตข้อมูลใบกำกับภาษี (sot_order_invoices) และ WHT (3% = 210.00 บาท, ยอดสุทธิใหม่ 7,280.00 บาท) — ปริ้น/ใช้เลขที่ใบแจ้งหนี้เดิม IVE-260035',1,'admin','2026-11-23 13:35:37'),(25,35,NULL,NULL,'order_updated_and_invoice_reissued','pending','pending','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','อัปเดตข้อมูลใบกำกับภาษี (sot_order_invoices) และ WHT (3% = 210.00 บาท, ยอดสุทธิใหม่ 7,280.00 บาท) — ปริ้น/ใช้เลขที่ใบแจ้งหนี้เดิม IVE-260035',1,'admin','2026-11-23 13:43:32'),(26,35,NULL,NULL,'order_updated_and_invoice_reissued','pending','pending','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','อัปเดตข้อมูลใบกำกับภาษี (sot_order_invoices) และ WHT (3% = 210.00 บาท, ยอดสุทธิใหม่ 7,280.00 บาท) — ปริ้น/ใช้เลขที่ใบแจ้งหนี้เดิม IVE-260035',1,'admin','2026-11-23 13:47:11'),(27,35,NULL,NULL,'order_updated_and_invoice_reissued','pending','pending','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','อัปเดตข้อมูลใบกำกับภาษี (sot_order_invoices) และ WHT (3% = 210.00 บาท, ยอดสุทธิใหม่ 7,280.00 บาท) — ปริ้น/ใช้เลขที่ใบแจ้งหนี้เดิม IVE-260035',1,'admin','2026-11-23 13:50:34'),(28,35,NULL,NULL,'order_updated_and_invoice_reissued','pending','pending','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','{\"wht_rate\":3,\"total_wht\":210,\"grand_total\":7280,\"invoice_no\":\"IVE-260035\"}','อัปเดตข้อมูลใบกำกับภาษี (sot_order_invoices) และ WHT (3% = 210.00 บาท, ยอดสุทธิใหม่ 7,280.00 บาท) — ปริ้น/ใช้เลขที่ใบแจ้งหนี้เดิม IVE-260035',1,'admin','2026-11-23 13:52:24'),(29,35,NULL,NULL,'order_payment_status_change','pending','cancelled','{\"payment_status\":\"pending\"}','{\"payment_status\":\"cancelled\"}','อัปเดตสถานะการชำระเงินเป็น \"ยกเลิก\"',1,'admin','2026-11-23 13:53:28'),(30,35,NULL,NULL,'order_payment_status_change','cancelled','paid','{\"payment_status\":\"cancelled\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-23 13:53:59'),(31,34,NULL,NULL,'batch_approved_and_mailed','pending','pending','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":37,\"course_id\":5,\"batch_id\":9,\"batch_approval_status\":\"approved\",\"attendees\":2,\"synced_enrollments\":1,\"attachments\":0}','อนุมัติรุ่น \"ประเด็นกฎหมาย การจัดการขยะ-ของเสีย อันตรายและไม่อันตราย ที่ต้องเข้าใจ จัดการขยะ-ของเสียอย่างไร? ไม่ให้ถูกปรับหนัก - รุ่นที่ 1\" (ผู้เข้าอบรม 2 คน, ซิงก์สิทธิ์เรียน 1 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-23 14:55:59'),(32,34,NULL,NULL,'order_payment_status_change','pending','pending_approval','{\"payment_status\":\"pending\"}','{\"payment_status\":\"pending_approval\"}','อัปเดตสถานะการชำระเงินเป็น \"รออนุมัติ\"',1,'admin','2026-11-23 15:06:30'),(33,34,NULL,NULL,'order_payment_status_change','pending_approval','paid','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-23 15:06:50'),(34,35,NULL,NULL,'order_payment_status_change','paid','awaiting_verification','{\"payment_status\":\"paid\"}','{\"payment_status\":\"awaiting_verification\"}','อัปเดตสถานะการชำระเงินเป็น \"กำลังตรวจสอบ\"',1,'admin','2026-11-23 15:11:51'),(35,18,NULL,NULL,'order_payment_status_change','paid','cancelled','{\"payment_status\":\"paid\"}','{\"payment_status\":\"cancelled\"}','อัปเดตสถานะการชำระเงินเป็น \"ยกเลิก\"',1,'admin','2026-11-23 15:12:18'),(36,23,NULL,NULL,'order_payment_status_change','paid','pending_approval','{\"payment_status\":\"paid\"}','{\"payment_status\":\"pending_approval\"}','อัปเดตสถานะการชำระเงินเป็น \"รออนุมัติ\"',1,'admin','2026-11-23 15:14:10'),(37,24,NULL,NULL,'order_payment_status_change','awaiting_verification','pending_approval','{\"payment_status\":\"awaiting_verification\"}','{\"payment_status\":\"pending_approval\"}','อัปเดตสถานะการชำระเงินเป็น \"รออนุมัติ\"',1,'admin','2026-11-23 15:15:45'),(38,24,NULL,NULL,'batch_approved_and_mailed','pending_approval','pending_approval','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":25,\"course_id\":9,\"batch_id\":8,\"batch_approval_status\":\"approved\",\"attendees\":1,\"synced_enrollments\":1,\"attachments\":0}','อนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 6 ฟรี\" (ผู้เข้าอบรม 1 คน, ซิงก์สิทธิ์เรียน 1 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-23 15:16:23'),(39,22,NULL,NULL,'order_payment_status_change','awaiting_verification','pending_approval','{\"payment_status\":\"awaiting_verification\"}','{\"payment_status\":\"pending_approval\"}','อัปเดตสถานะการชำระเงินเป็น \"รออนุมัติ\"',1,'admin','2026-11-23 15:52:19'),(40,24,NULL,NULL,'batch_approval_revoked','pending_approval','pending_approval','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":25,\"batch_id\":8,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":1,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 6 ฟรี\" (ระงับสิทธิ์เรียน 1 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-23 15:53:11'),(41,22,NULL,NULL,'order_payment_status_change','pending_approval','cancelled','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"cancelled\"}','อัปเดตสถานะการชำระเงินเป็น \"ยกเลิก\"',1,'admin','2026-11-23 15:55:23'),(42,19,NULL,NULL,'order_payment_status_change','pending_approval','refunded','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"refunded\"}','อัปเดตสถานะการชำระเงินเป็น \"คืนเงิน\"',1,'admin','2026-11-23 15:56:06'),(43,17,NULL,NULL,'order_payment_status_change','pending_approval','pending','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"pending\"}','อัปเดตสถานะการชำระเงินเป็น \"รอการชำระ\"',1,'admin','2026-11-23 16:00:45'),(44,16,NULL,NULL,'order_payment_status_change','pending_approval','pending','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"pending\"}','อัปเดตสถานะการชำระเงินเป็น \"รอการชำระ\"',1,'admin','2026-11-23 16:01:15'),(45,15,NULL,NULL,'order_payment_status_change','pending_approval','pending','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"pending\"}','อัปเดตสถานะการชำระเงินเป็น \"รอการชำระ\"',1,'admin','2026-11-23 16:01:24'),(46,13,NULL,NULL,'order_payment_status_change','pending_approval','pending','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"pending\"}','อัปเดตสถานะการชำระเงินเป็น \"รอการชำระ\"',1,'admin','2026-11-23 16:01:36'),(47,11,NULL,NULL,'order_payment_status_change','pending_approval','pending','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"pending\"}','อัปเดตสถานะการชำระเงินเป็น \"รอการชำระ\"',1,'admin','2026-11-23 16:01:55'),(48,10,NULL,NULL,'order_payment_status_change','pending_approval','cancelled','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"cancelled\"}','อัปเดตสถานะการชำระเงินเป็น \"ยกเลิก\"',1,'admin','2026-11-23 16:02:03'),(49,8,NULL,NULL,'order_payment_status_change','pending_approval','refunded','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"refunded\"}','อัปเดตสถานะการชำระเงินเป็น \"คืนเงิน\"',1,'admin','2026-11-23 16:02:11'),(50,6,NULL,NULL,'order_payment_status_change','pending_approval','awaiting_verification','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"awaiting_verification\"}','อัปเดตสถานะการชำระเงินเป็น \"กำลังตรวจสอบ\"',1,'admin','2026-11-23 16:02:20'),(51,4,NULL,NULL,'order_payment_status_change','pending_approval','awaiting_verification','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"awaiting_verification\"}','อัปเดตสถานะการชำระเงินเป็น \"กำลังตรวจสอบ\"',1,'admin','2026-11-23 16:02:31'),(52,2,NULL,NULL,'order_payment_status_change','pending_approval','cancelled','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"cancelled\"}','อัปเดตสถานะการชำระเงินเป็น \"ยกเลิก\"',1,'admin','2026-11-23 16:02:40'),(53,1,NULL,NULL,'order_payment_status_change','pending_approval','paid','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-23 16:02:50'),(54,14,NULL,NULL,'order_payment_status_change','awaiting_verification','paid','{\"payment_status\":\"awaiting_verification\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-23 16:04:21'),(55,23,NULL,NULL,'order_payment_status_change','pending_approval','paid','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-23 16:04:40'),(56,21,NULL,NULL,'order_payment_status_change','pending_approval','paid','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-23 16:04:55'),(57,3,NULL,NULL,'order_payment_status_change','paid','pending_approval','{\"payment_status\":\"paid\"}','{\"payment_status\":\"pending_approval\"}','อัปเดตสถานะการชำระเงินเป็น \"รออนุมัติ\"',1,'admin','2026-11-23 16:05:07'),(58,1,NULL,NULL,'order_payment_status_change','paid','pending_approval','{\"payment_status\":\"paid\"}','{\"payment_status\":\"pending_approval\"}','อัปเดตสถานะการชำระเงินเป็น \"รออนุมัติ\"',1,'admin','2026-11-23 16:05:21'),(59,34,NULL,NULL,'batch_approval_revoked','paid','paid','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":37,\"batch_id\":9,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":1,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"ประเด็นกฎหมาย การจัดการขยะ-ของเสีย อันตรายและไม่อันตราย ที่ต้องเข้าใจ จัดการขยะ-ของเสียอย่างไร? ไม่ให้ถูกปรับหนัก - รุ่นที่ 1\" (ระงับสิทธิ์เรียน 1 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-23 16:07:07'),(60,34,NULL,NULL,'order_payment_status_change','paid','awaiting_verification','{\"payment_status\":\"paid\"}','{\"payment_status\":\"awaiting_verification\"}','อัปเดตสถานะการชำระเงินเป็น \"กำลังตรวจสอบ\"',1,'admin','2026-11-23 16:10:39'),(61,34,NULL,NULL,'order_payment_status_change','awaiting_verification','paid','{\"payment_status\":\"awaiting_verification\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-23 16:10:54'),(62,21,NULL,NULL,'batch_approved_and_mailed','paid','paid','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":22,\"course_id\":9,\"batch_id\":4,\"batch_approval_status\":\"approved\",\"attendees\":1,\"synced_enrollments\":0,\"attachments\":0}','อนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 2\" (ผู้เข้าอบรม 1 คน, ซิงก์สิทธิ์เรียน 0 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-23 16:12:39'),(63,21,NULL,NULL,'batch_approval_revoked','paid','paid','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":22,\"batch_id\":4,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":0,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 2\" (ระงับสิทธิ์เรียน 0 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-23 16:13:24'),(64,34,NULL,NULL,'order_payment_status_change','paid','awaiting_verification','{\"payment_status\":\"paid\"}','{\"payment_status\":\"awaiting_verification\"}','อัปเดตสถานะการชำระเงินเป็น \"กำลังตรวจสอบ\"',1,'admin','2026-11-23 16:15:20'),(65,34,NULL,NULL,'order_payment_status_change','awaiting_verification','paid','{\"payment_status\":\"awaiting_verification\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-23 16:15:26'),(66,21,NULL,NULL,'batch_approved_and_mailed','paid','paid','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":22,\"course_id\":9,\"batch_id\":4,\"batch_approval_status\":\"approved\",\"attendees\":1,\"synced_enrollments\":0,\"attachments\":0}','อนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 2\" (ผู้เข้าอบรม 1 คน, ซิงก์สิทธิ์เรียน 0 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-23 16:18:28'),(67,21,NULL,NULL,'batch_approval_revoked','paid','paid','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":22,\"batch_id\":4,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":0,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 2\" (ระงับสิทธิ์เรียน 0 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-23 16:18:43'),(68,24,NULL,NULL,'batch_approved_and_mailed','pending_approval','pending_approval','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":25,\"course_id\":9,\"batch_id\":8,\"batch_approval_status\":\"approved\",\"attendees\":1,\"synced_enrollments\":1,\"attachments\":0}','อนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 6 ฟรี\" (ผู้เข้าอบรม 1 คน, ซิงก์สิทธิ์เรียน 1 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-24 11:21:02'),(69,24,NULL,NULL,'batch_approval_revoked','pending_approval','pending_approval','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":25,\"batch_id\":8,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":1,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 6 ฟรี\" (ระงับสิทธิ์เรียน 1 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-24 11:21:19'),(70,24,NULL,NULL,'order_payment_status_change','pending_approval','paid','{\"payment_status\":\"pending_approval\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-24 11:21:33'),(71,24,NULL,NULL,'order_payment_status_change','paid','pending_approval','{\"payment_status\":\"paid\"}','{\"payment_status\":\"pending_approval\"}','อัปเดตสถานะการชำระเงินเป็น \"รออนุมัติ\"',1,'admin','2026-11-24 11:21:49'),(72,34,NULL,NULL,'order_payment_status_change','paid','pending_approval','{\"payment_status\":\"paid\"}','{\"payment_status\":\"pending_approval\"}','อัปเดตสถานะการชำระเงินเป็น \"รออนุมัติ\"',1,'admin','2026-11-24 11:22:01'),(73,23,NULL,NULL,'batch_approved_and_mailed','paid','paid','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":24,\"course_id\":5,\"batch_id\":9,\"batch_approval_status\":\"approved\",\"attendees\":1,\"synced_enrollments\":0,\"attachments\":0}','อนุมัติรุ่น \"ประเด็นกฎหมาย การจัดการขยะ-ของเสีย อันตรายและไม่อันตราย ที่ต้องเข้าใจ จัดการขยะ-ของเสียอย่างไร? ไม่ให้ถูกปรับหนัก - รุ่นที่ 1\" (ผู้เข้าอบรม 1 คน, ซิงก์สิทธิ์เรียน 0 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-24 11:59:34'),(74,23,NULL,NULL,'batch_approval_revoked','paid','paid','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":24,\"batch_id\":9,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":0,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"ประเด็นกฎหมาย การจัดการขยะ-ของเสีย อันตรายและไม่อันตราย ที่ต้องเข้าใจ จัดการขยะ-ของเสียอย่างไร? ไม่ให้ถูกปรับหนัก - รุ่นที่ 1\" (ระงับสิทธิ์เรียน 0 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-24 12:05:20'),(75,24,NULL,NULL,'batch_approved_and_mailed','pending_approval','pending_approval','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":25,\"course_id\":9,\"batch_id\":8,\"batch_approval_status\":\"approved\",\"attendees\":1,\"synced_enrollments\":1,\"attachments\":0}','อนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 6 ฟรี\" (ผู้เข้าอบรม 1 คน, ซิงก์สิทธิ์เรียน 1 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-24 12:07:33'),(76,24,NULL,NULL,'batch_approval_revoked','pending_approval','pending_approval','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":25,\"batch_id\":8,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":1,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 6 ฟรี\" (ระงับสิทธิ์เรียน 1 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-24 13:23:16'),(77,26,NULL,NULL,'order_payment_status_change','pending','paid','{\"payment_status\":\"pending\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-24 16:07:26'),(78,26,NULL,NULL,'batch_approved_and_mailed','paid','paid','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":28,\"course_id\":5,\"batch_id\":9,\"batch_approval_status\":\"approved\",\"attendees\":2,\"synced_enrollments\":2,\"attachments\":0}','อนุมัติรุ่น \"ประเด็นกฎหมาย การจัดการขยะ-ของเสีย อันตรายและไม่อันตราย ที่ต้องเข้าใจ จัดการขยะ-ของเสียอย่างไร? ไม่ให้ถูกปรับหนัก - รุ่นที่ 1\" (ผู้เข้าอบรม 2 คน, ซิงก์สิทธิ์เรียน 2 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-24 16:07:33'),(79,26,NULL,NULL,'batch_approved_and_mailed','paid','paid','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":29,\"course_id\":9,\"batch_id\":6,\"batch_approval_status\":\"approved\",\"attendees\":3,\"synced_enrollments\":3,\"attachments\":0}','อนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 4\" (ผู้เข้าอบรม 3 คน, ซิงก์สิทธิ์เรียน 3 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-24 16:07:38'),(80,26,NULL,NULL,'batch_approval_revoked','paid','paid','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":28,\"batch_id\":9,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":2,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"ประเด็นกฎหมาย การจัดการขยะ-ของเสีย อันตรายและไม่อันตราย ที่ต้องเข้าใจ จัดการขยะ-ของเสียอย่างไร? ไม่ให้ถูกปรับหนัก - รุ่นที่ 1\" (ระงับสิทธิ์เรียน 2 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-24 16:09:08'),(81,26,NULL,NULL,'batch_approval_revoked','paid','paid','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":29,\"batch_id\":6,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":3,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 4\" (ระงับสิทธิ์เรียน 3 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-24 16:09:13'),(82,26,NULL,NULL,'order_payment_status_change','paid','pending','{\"payment_status\":\"paid\"}','{\"payment_status\":\"pending\"}','อัปเดตสถานะการชำระเงินเป็น \"รอการชำระ\"',1,'admin','2026-11-24 16:09:54'),(83,25,NULL,NULL,'order_payment_status_change','pending','paid','{\"payment_status\":\"pending\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-24 16:31:03'),(84,25,NULL,NULL,'batch_approved_and_mailed','paid','paid','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":26,\"course_id\":5,\"batch_id\":9,\"batch_approval_status\":\"approved\",\"attendees\":2,\"synced_enrollments\":2,\"attachments\":0}','อนุมัติรุ่น \"ประเด็นกฎหมาย การจัดการขยะ-ของเสีย อันตรายและไม่อันตราย ที่ต้องเข้าใจ จัดการขยะ-ของเสียอย่างไร? ไม่ให้ถูกปรับหนัก - รุ่นที่ 1\" (ผู้เข้าอบรม 2 คน, ซิงก์สิทธิ์เรียน 2 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-24 16:31:17'),(85,25,NULL,NULL,'batch_approved_and_mailed','paid','paid','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":27,\"course_id\":9,\"batch_id\":4,\"batch_approval_status\":\"approved\",\"attendees\":3,\"synced_enrollments\":3,\"attachments\":0}','อนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 2\" (ผู้เข้าอบรม 3 คน, ซิงก์สิทธิ์เรียน 3 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-24 16:31:26'),(86,25,NULL,NULL,'batch_approval_revoked','paid','paid','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":27,\"batch_id\":4,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":3,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 2\" (ระงับสิทธิ์เรียน 3 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-24 16:32:24'),(87,25,NULL,NULL,'batch_approval_revoked','paid','paid','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":26,\"batch_id\":9,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":2,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"ประเด็นกฎหมาย การจัดการขยะ-ของเสีย อันตรายและไม่อันตราย ที่ต้องเข้าใจ จัดการขยะ-ของเสียอย่างไร? ไม่ให้ถูกปรับหนัก - รุ่นที่ 1\" (ระงับสิทธิ์เรียน 2 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-24 16:32:36'),(88,24,NULL,NULL,'batch_approved_and_mailed','pending_approval','pending_approval','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":25,\"course_id\":9,\"batch_id\":8,\"batch_approval_status\":\"approved\",\"attendees\":1,\"synced_enrollments\":2,\"attachments\":0}','อนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 6\" (ผู้เข้าอบรม 1 คน, ซิงก์สิทธิ์เรียน 2 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-24 16:51:21'),(89,24,NULL,NULL,'batch_approval_revoked','pending_approval','pending_approval','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":25,\"batch_id\":8,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":1,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 6\" (ระงับสิทธิ์เรียน 1 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-24 16:51:48'),(90,26,NULL,NULL,'order_payment_status_change','pending','paid','{\"payment_status\":\"pending\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-24 16:52:55'),(91,26,NULL,NULL,'batch_approved_and_mailed','paid','paid','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":28,\"course_id\":5,\"batch_id\":9,\"batch_approval_status\":\"approved\",\"attendees\":2,\"synced_enrollments\":4,\"attachments\":0}','อนุมัติรุ่น \"ประเด็นกฎหมาย การจัดการขยะ-ของเสีย อันตรายและไม่อันตราย ที่ต้องเข้าใจ จัดการขยะ-ของเสียอย่างไร? ไม่ให้ถูกปรับหนัก - รุ่นที่ 1\" (ผู้เข้าอบรม 2 คน, ซิงก์สิทธิ์เรียน 4 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-24 16:53:11'),(92,26,NULL,NULL,'batch_approved_and_mailed','paid','paid','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":29,\"course_id\":9,\"batch_id\":6,\"batch_approval_status\":\"approved\",\"attendees\":3,\"synced_enrollments\":6,\"attachments\":0}','อนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 4\" (ผู้เข้าอบรม 3 คน, ซิงก์สิทธิ์เรียน 6 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-24 16:53:16'),(93,26,NULL,NULL,'batch_approval_revoked','paid','paid','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":28,\"batch_id\":9,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":2,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"ประเด็นกฎหมาย การจัดการขยะ-ของเสีย อันตรายและไม่อันตราย ที่ต้องเข้าใจ จัดการขยะ-ของเสียอย่างไร? ไม่ให้ถูกปรับหนัก - รุ่นที่ 1\" (ระงับสิทธิ์เรียน 2 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-24 16:53:41'),(94,26,NULL,NULL,'batch_approval_revoked','paid','paid','{\"batch_approval_status\":\"approved\"}','{\"order_item_id\":29,\"batch_id\":6,\"batch_approval_status\":\"pending\",\"revoked_enrollments\":3,\"mail_sent\":false}','ยกเลิกอนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 4\" (ระงับสิทธิ์เรียน 3 รายการ · ไม่ส่งอีเมล)',1,'admin','2026-11-24 16:53:46'),(95,32,NULL,NULL,'order_payment_status_change','pending','paid','{\"payment_status\":\"pending\"}','{\"payment_status\":\"paid\"}','อัปเดตสถานะการชำระเงินเป็น \"ชำระเงินแล้ว\"',1,'admin','2026-11-25 15:40:14'),(96,32,NULL,NULL,'batch_approved_and_mailed','paid','paid','{\"batch_approval_status\":\"pending\"}','{\"order_item_id\":35,\"course_id\":9,\"batch_id\":4,\"batch_approval_status\":\"approved\",\"attendees\":2,\"synced_enrollments\":2,\"attachments\":0}','อนุมัติรุ่น \"หลักสูตรเทคนิคการบริหารบัญชีภาษีขั้นสูง (สมาชิกฟรี) - รุ่นที่ 2\" (ผู้เข้าอบรม 2 คน, ซิงก์สิทธิ์เรียน 2 รายการ, แนบไฟล์ 0 ไฟล์)',1,'admin','2026-11-25 16:04:18');

#
# Structure for table "sot_orders"
#

CREATE TABLE `sot_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_no` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_no` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'รูปแบบ IVE-YYAuto4',
  `quotation_no` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'รูปแบบ QUO-YYAuto4 (เลขเดียวกับ IVE-)',
  `user_id` bigint unsigned DEFAULT NULL,
  `company_id` int unsigned DEFAULT NULL,
  `customer_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `send_attendee_direct_email` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1 = ส่งเมลให้ผู้เข้าอบรมโดยตรงเมื่ออนุมัติ',
  `total_subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `total_vat` decimal(10,2) NOT NULL DEFAULT '0.00',
  `wht_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `total_wht` decimal(10,2) NOT NULL DEFAULT '0.00',
  `grand_total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `special_requirements` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payment_status` enum('pending','awaiting_verification','pending_approval','paid','cancelled','refunded') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT 'pending=รอการชำระ, awaiting_verification=กำลังตรวจสอบ, pending_approval=รออนุมัติ, paid=อนุมัติ, cancelled=ยกเลิก, refunded=คืนเงิน',
  `slip_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_orders_order_no` (`order_no`),
  UNIQUE KEY `uk_orders_invoice_no` (`invoice_no`),
  UNIQUE KEY `uk_orders_quotation_no` (`quotation_no`),
  KEY `idx_orders_user_id` (`user_id`),
  KEY `idx_orders_payment_status` (`payment_status`),
  KEY `idx_orders_company_id` (`company_id`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_orders"
#

INSERT INTO `sot_orders` VALUES (1,'#260001','IVE-260001',NULL,1,1,'Administrator System','admin@sot.com','081-234-5678',1,2500.00,0.00,175.00,0.00,75.00,2600.00,NULL,'pending_approval',NULL,NULL,NULL,'2026-11-17 15:08:36','2026-11-23 16:05:21'),(2,'#260002','IVE-260002','QUO-260002',1,1,'Administrator System','admin@sot.com','081-234-5678',1,9800.00,0.00,686.00,0.00,294.00,10192.00,NULL,'cancelled',NULL,NULL,NULL,'2026-11-17 16:40:13','2026-11-23 16:02:40'),(3,'#260003','IVE-260003','QUO-260003',1,1,'Administrator System','admin@sot.com','081-234-5678',1,0.00,0.00,0.00,0.00,0.00,0.00,NULL,'pending_approval',NULL,NULL,NULL,'2026-11-18 15:21:07','2026-11-23 16:05:07'),(4,'#260004','IVE-260004','QUO-260004',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2000.00,0.00,140.00,0.00,60.00,2080.00,NULL,'awaiting_verification',NULL,NULL,NULL,'2026-11-18 15:30:51','2026-11-23 16:02:31'),(5,'#260005','IVE-260005','QUO-260005',1,1,'Administrator System','admin@sot.com','081-234-5678',1,4000.00,0.00,280.00,0.00,120.00,4160.00,NULL,'pending',NULL,NULL,NULL,'2026-11-18 15:45:17','2026-11-20 14:50:21'),(6,'#260006','IVE-260006','QUO-260006',1,1,'Administrator System','admin@sot.com','081-234-5678',1,5000.00,0.00,350.00,0.00,150.00,5200.00,NULL,'awaiting_verification',NULL,NULL,NULL,'2026-11-18 15:57:55','2026-11-23 16:02:20'),(7,'#260007','IVE-260007','QUO-260007',1,1,'Administrator System','admin@sot.com','081-234-5678',1,5000.00,0.00,350.00,0.00,150.00,5200.00,NULL,'pending',NULL,NULL,NULL,'2026-11-18 16:17:24','2026-11-20 14:50:18'),(8,'#260008','IVE-260008','QUO-260008',1,1,'Administrator System','admin@sot.com','081-234-5678',1,5000.00,0.00,350.00,0.00,150.00,5200.00,NULL,'refunded',NULL,NULL,NULL,'2026-11-18 16:38:34','2026-11-23 16:02:11'),(9,'#260009','IVE-260009','QUO-260009',1,1,'Administrator System','admin@sot.com','081-234-5678',1,5000.00,0.00,350.00,0.00,150.00,5200.00,NULL,'refunded',NULL,NULL,NULL,'2026-11-18 16:42:51','2026-11-19 16:47:59'),(10,'#260010','IVE-260010','QUO-260010',1,1,'Administrator System','admin@sot.com','081-234-5678',1,5000.00,0.00,350.00,0.00,150.00,5200.00,NULL,'cancelled',NULL,NULL,NULL,'2026-11-18 16:44:21','2026-11-23 16:02:03'),(11,'#260011','IVE-260011','QUO-260011',1,1,'Administrator System','admin@sot.com','081-234-5678',1,5000.00,0.00,350.00,0.00,150.00,5200.00,NULL,'pending',NULL,NULL,NULL,'2026-11-18 16:49:14','2026-11-23 16:01:55'),(12,'#260012','IVE-260012','QUO-260012',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2500.00,0.00,175.00,0.00,75.00,2600.00,NULL,'pending',NULL,NULL,NULL,'2026-11-19 10:39:00','2026-11-20 14:50:15'),(13,'#260013','IVE-260013','QUO-260013',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2500.00,0.00,175.00,0.00,75.00,2600.00,NULL,'pending',NULL,NULL,NULL,'2026-11-19 10:49:45','2026-11-23 16:01:36'),(14,'#260014','IVE-260014','QUO-260014',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2000.00,0.00,140.00,0.00,60.00,2080.00,NULL,'paid',NULL,NULL,NULL,'2026-11-19 10:54:50','2026-11-23 16:04:21'),(15,'#260015','IVE-260015','QUO-260015',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2500.00,0.00,175.00,0.00,75.00,2600.00,NULL,'pending',NULL,NULL,NULL,'2026-11-19 11:00:53','2026-11-23 16:01:24'),(16,'#260016','IVE-260016','QUO-260016',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2500.00,0.00,175.00,0.00,75.00,2600.00,NULL,'pending',NULL,NULL,NULL,'2026-11-19 11:04:22','2026-11-23 16:01:15'),(17,'#260017','IVE-260017','QUO-260017',1,1,'Administrator System','admin@sot.com','081-234-5678',1,4000.00,7.00,280.00,3.00,120.00,4160.00,NULL,'pending',NULL,NULL,NULL,'2026-11-19 11:46:43','2026-11-23 16:00:45'),(18,'#260018','IVE-260018','QUO-260018',1,1,'Administrator System','admin@sot.com','081-234-5678',1,1900.00,7.00,133.00,3.00,57.00,1976.00,NULL,'cancelled',NULL,NULL,NULL,'2026-11-19 11:53:56','2026-11-23 15:12:18'),(19,'260019','260019','260019',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2500.00,7.00,175.00,3.00,75.00,2600.00,NULL,'refunded',NULL,NULL,NULL,'2026-11-19 13:15:48','2026-11-23 15:56:06'),(20,'ORD-260020','IVE-260020','QUO-260020',1,1,'Administrator System','admin@sot.com','081-234-5678',1,4000.00,7.00,280.00,3.00,120.00,4160.00,NULL,'cancelled',NULL,NULL,NULL,'2026-11-19 13:24:59','2026-11-19 16:47:50'),(21,'260021','IVE-260019','QUO-260019',1,1,'Administrator System','admin@sot.com','081-234-5678',1,1000.00,7.00,70.00,3.00,30.00,1040.00,NULL,'paid',NULL,NULL,NULL,'2026-11-19 13:33:44','2026-11-23 16:04:55'),(22,'260022','IVE-260022','QUO-260022',1,1,'Administrator System','admin@sot.com','081-234-5678',1,0.00,7.00,0.00,3.00,0.00,0.00,NULL,'cancelled',NULL,NULL,NULL,'2026-11-19 13:45:56','2026-11-23 15:55:23'),(23,'260023','IVE-260023','QUO-260023',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2000.00,7.00,140.00,3.00,60.00,2080.00,NULL,'paid',NULL,NULL,NULL,'2026-11-19 16:44:53','2026-11-23 16:04:40'),(24,'260024','IVE-260024','QUO-260024',1,1,'Administrator System','admin@sot.com','081-234-5678',1,0.00,7.00,0.00,3.00,0.00,0.00,NULL,'pending_approval',NULL,NULL,NULL,'2026-11-19 16:45:41','2026-11-24 11:21:49'),(25,'260025','IVE-260025','QUO-260025',1,1,'Administrator System','admin@sot.com','081-234-5678',1,7000.00,7.00,490.00,3.00,210.00,7280.00,NULL,'paid',NULL,NULL,NULL,'2026-11-21 11:19:51','2026-11-24 16:31:03'),(26,'260026','IVE-260026','QUO-260026',1,1,'Administrator System','admin@sot.com','081-234-5678',1,7000.00,7.00,490.00,3.00,210.00,7280.00,'ทดสอบ ขอเอกวสร ภพ.20','paid',NULL,NULL,NULL,'2026-11-21 15:57:37','2026-11-24 16:52:55'),(27,'260027','IVE-260027','QUO-260027',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2500.00,7.00,175.00,3.00,75.00,2600.00,NULL,'pending',NULL,NULL,NULL,'2026-11-21 16:23:09','2026-11-21 16:23:09'),(28,'260028','IVE-260028','QUO-260028',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2500.00,7.00,175.00,3.00,75.00,2600.00,NULL,'pending',NULL,NULL,NULL,'2026-11-21 16:29:13','2026-11-21 16:29:13'),(29,'260029','IVE-260029','QUO-260029',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2500.00,7.00,175.00,3.00,75.00,2600.00,NULL,'pending',NULL,NULL,NULL,'2026-11-21 16:31:13','2026-11-21 16:31:13'),(30,'260030','IVE-260030','QUO-260030',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2000.00,7.00,140.00,3.00,60.00,2080.00,NULL,'pending',NULL,NULL,NULL,'2026-11-21 16:33:30','2026-11-21 16:33:30'),(31,'260031','IVE-260031','QUO-260031',1,1,'Administrator System','admin@sot.com','081-234-5678',1,4000.00,7.00,280.00,3.00,120.00,4160.00,'ไม่มีอะไร ขอ ภพ.20 ส่งมาให่ด้วย\r\nถ้าไม่มีก็ไม่มี\r\nแค่ทดสอบระบบ','pending',NULL,NULL,NULL,'2026-11-21 16:44:09','2026-11-21 16:44:09'),(32,'260032','IVE-260032','QUO-260032',1,1,'Administrator System','admin@sot.com','081-234-5678',1,2000.00,7.00,140.00,3.00,60.00,2080.00,'เพื่อทดสอบว่าข้อมูล\r\nในส่วนนี้จะออกมาด้วย\r\nหรือไม่\r\nแค่เท่านั้น','paid',NULL,NULL,NULL,'2026-11-21 16:53:27','2026-11-25 15:40:14'),(33,'260033','IVE-260033','QUO-260033',1,1,'Administrator System','admin@sot.com','081-234-5678',1,4000.00,7.00,280.00,3.00,120.00,4160.00,'ทดสอบอื่นๆในหน้า\r\nภาพรวม','pending',NULL,NULL,NULL,'2026-11-23 10:28:35','2026-11-23 10:28:35'),(34,'260034','IVE-260034','QUO-260034',1,1,'Administrator System','admin@sot.com','081-234-5678',1,4000.00,7.00,280.00,3.00,120.00,4160.00,'ไม่มีอะไร\r\nแค่ทดสอบ\r\nให้ถูกต้อง','pending_approval',NULL,NULL,NULL,'2026-11-23 11:08:52','2026-11-24 11:22:01'),(35,'260035','IVE-260035','QUO-260035',1,1,'Administrator System','admin@sot.com','081-234-5678',1,7000.00,7.00,490.00,3.00,210.00,7280.00,'TEST เพื่อทดสอบ ให้ถูกต้อง ตามสิ่งที่น่าจะเป็น','awaiting_verification',NULL,NULL,NULL,'2026-11-23 11:20:25','2026-11-23 15:11:51');

#
# Structure for table "sot_order_items"
#

CREATE TABLE `sot_order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `batch_id` bigint unsigned NOT NULL,
  `rate_tier` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `batch_approval_status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `batch_approved_at` datetime DEFAULT NULL,
  `batch_approved_by` int DEFAULT NULL,
  `batch_mail_sent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order_id` (`order_id`),
  KEY `idx_order_items_batch_id` (`batch_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `sot_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_order_items"
#

INSERT INTO `sot_order_items` VALUES (1,1,5,9,'p1',2500.00,1,2500.00,'pending',NULL,NULL,NULL,'2026-11-17 15:08:36'),(2,2,5,9,'p2',2000.00,1,2000.00,'pending',NULL,NULL,NULL,'2026-11-17 16:40:13'),(3,2,9,1,'p1',3900.00,2,7800.00,'pending',NULL,NULL,NULL,'2026-11-17 16:40:13'),(4,3,9,8,'p1',0.00,1,0.00,'pending',NULL,NULL,NULL,'2026-11-18 15:21:07'),(5,4,5,9,'p2',2000.00,1,2000.00,'pending',NULL,NULL,NULL,'2026-11-18 15:30:51'),(6,5,5,9,'p2',2000.00,2,4000.00,'pending',NULL,NULL,NULL,'2026-11-18 15:45:17'),(7,6,5,9,'p1',2500.00,2,5000.00,'pending',NULL,NULL,NULL,'2026-11-18 15:57:55'),(8,7,5,9,'p1',2500.00,2,5000.00,'pending',NULL,NULL,NULL,'2026-11-18 16:17:24'),(9,8,5,9,'p1',2500.00,2,5000.00,'pending',NULL,NULL,NULL,'2026-11-18 16:38:34'),(10,9,5,9,'p1',2500.00,2,5000.00,'pending',NULL,NULL,NULL,'2026-11-18 16:42:51'),(11,10,5,9,'p1',2500.00,2,5000.00,'pending',NULL,NULL,NULL,'2026-11-18 16:44:21'),(12,11,5,9,'p1',2500.00,2,5000.00,'pending',NULL,NULL,NULL,'2026-11-18 16:49:14'),(13,12,5,9,'p1',2500.00,1,2500.00,'pending',NULL,NULL,NULL,'2026-11-19 10:39:00'),(14,13,5,9,'p1',2500.00,1,2500.00,'pending',NULL,NULL,NULL,'2026-11-19 10:49:45'),(15,14,5,9,'p2',2000.00,1,2000.00,'pending',NULL,NULL,NULL,'2026-11-19 10:54:50'),(16,15,5,9,'p1',2500.00,1,2500.00,'pending',NULL,NULL,NULL,'2026-11-19 11:00:53'),(17,16,5,9,'p1',2500.00,1,2500.00,'pending',NULL,NULL,NULL,'2026-11-19 11:04:22'),(18,17,5,9,'p2',2000.00,2,4000.00,'pending',NULL,NULL,NULL,'2026-11-19 11:46:43'),(19,18,9,5,'p3',1900.00,1,1900.00,'pending',NULL,NULL,NULL,'2026-11-19 11:53:56'),(20,19,5,9,'p1',2500.00,1,2500.00,'pending',NULL,NULL,NULL,'2026-11-19 13:15:48'),(21,20,5,9,'p2',2000.00,2,4000.00,'pending',NULL,NULL,NULL,'2026-11-19 13:24:59'),(22,21,9,4,'p2',1000.00,1,1000.00,'pending',NULL,NULL,'2026-11-23 16:18:28','2026-11-19 13:33:44'),(23,22,9,8,'p1',0.00,1,0.00,'pending',NULL,NULL,NULL,'2026-11-19 13:45:56'),(24,23,5,9,'p2',2000.00,1,2000.00,'pending',NULL,NULL,'2026-11-24 11:59:34','2026-11-19 16:44:53'),(25,24,9,8,'p1',0.00,1,0.00,'pending',NULL,NULL,'2026-11-24 16:51:20','2026-11-19 16:45:41'),(26,25,5,9,'p2',2000.00,2,4000.00,'pending',NULL,NULL,'2026-11-24 16:31:17','2026-11-21 11:19:51'),(27,25,9,4,'p2',1000.00,3,3000.00,'pending',NULL,NULL,'2026-11-24 16:31:26','2026-11-21 11:19:51'),(28,26,5,9,'p2',2000.00,2,4000.00,'pending',NULL,NULL,'2026-11-24 16:53:11','2026-11-21 15:57:37'),(29,26,9,6,'p4',1000.00,3,3000.00,'pending',NULL,NULL,'2026-11-24 16:53:16','2026-11-21 15:57:37'),(30,27,5,9,'p1',2500.00,1,2500.00,'pending',NULL,NULL,NULL,'2026-11-21 16:23:09'),(31,28,5,9,'p1',2500.00,1,2500.00,'pending',NULL,NULL,NULL,'2026-11-21 16:29:13'),(32,29,5,9,'p1',2500.00,1,2500.00,'pending',NULL,NULL,NULL,'2026-11-21 16:31:13'),(33,30,9,4,'p1',2000.00,1,2000.00,'pending',NULL,NULL,NULL,'2026-11-21 16:33:30'),(34,31,5,9,'p2',2000.00,2,4000.00,'pending',NULL,NULL,NULL,'2026-11-21 16:44:09'),(35,32,9,4,'p2',1000.00,2,2000.00,'approved','2026-11-25 16:04:18',1,'2026-11-25 16:04:18','2026-11-21 16:53:27'),(36,33,5,9,'p2',2000.00,2,4000.00,'pending',NULL,NULL,NULL,'2026-11-23 10:28:35'),(37,34,5,9,'p2',2000.00,2,4000.00,'pending',NULL,NULL,'2026-11-23 14:55:59','2026-11-23 11:08:52'),(38,35,9,4,'p2',1000.00,1,1000.00,'pending',NULL,NULL,NULL,'2026-11-23 11:20:25'),(39,35,5,9,'p2',2000.00,2,4000.00,'pending',NULL,NULL,NULL,'2026-11-23 11:20:25'),(40,35,9,6,'p4',1000.00,2,2000.00,'pending',NULL,NULL,NULL,'2026-11-23 11:20:25');

#
# Structure for table "sot_order_attendees"
#

CREATE TABLE `sot_order_attendees` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_item_id` bigint unsigned NOT NULL,
  `participant_id` int unsigned DEFAULT NULL COMMENT 'อ้างอิงผู้เข้าอบรมหลักใน sot_participants',
  `user_id` bigint unsigned DEFAULT NULL,
  `prefix` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'ว่างได้กรณีไม่มีอีเมล (ใช้ pin_code ใน sot_participants)',
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `other_requirements` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'ความต้องการอื่นๆ รายบุคคล',
  `is_self_enrollment` tinyint(1) NOT NULL DEFAULT '0',
  `attendance_status` enum('pending','joined','not_joined') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT 'pending=รอเข้าร่วม, joined=เข้าร่วม, not_joined=ไม่เข้าร่วม',
  `certificate_status` enum('pending','issued') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attendees_item_id` (`order_item_id`),
  KEY `idx_attendees_email` (`email`),
  KEY `idx_attendees_participant_id` (`participant_id`),
  CONSTRAINT `fk_attendees_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `sot_order_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_order_attendees"
#

INSERT INTO `sot_order_attendees` VALUES (1,1,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-17 15:08:36'),(2,2,1,1,'นาย','ไพโรจน์','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-17 16:40:13'),(3,3,2,3,'นาย','ทดสอบ','ระบบ','test@sot.com',NULL,NULL,0,'pending','pending','2026-11-17 16:40:13'),(4,3,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-17 16:40:13'),(5,4,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-18 15:21:07'),(6,5,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-18 15:30:51'),(7,6,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-18 15:45:17'),(8,6,2,3,'นาย','ทดสอบ','ระบบ','test@sot.com',NULL,NULL,0,'pending','pending','2026-11-18 15:45:17'),(9,7,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-18 15:57:55'),(10,7,2,3,'นาย','ทดสอบ','ระบบ','test@sot.com',NULL,NULL,0,'pending','pending','2026-11-18 15:57:55'),(11,8,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-18 16:17:24'),(12,8,2,3,'นาย','ทดสอบ','ระบบ','test@sot.com',NULL,NULL,0,'pending','pending','2026-11-18 16:17:24'),(13,9,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-18 16:38:34'),(14,9,2,3,'นาย','ทดสอบ','ระบบ','test@sot.com',NULL,NULL,0,'pending','pending','2026-11-18 16:38:34'),(15,10,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-18 16:42:51'),(16,10,2,3,'นาย','ทดสอบ','ระบบ','test@sot.com',NULL,NULL,0,'pending','pending','2026-11-18 16:42:51'),(17,11,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-18 16:44:21'),(18,11,2,3,'นาย','ทดสอบ','ระบบ','test@sot.com',NULL,NULL,0,'pending','pending','2026-11-18 16:44:21'),(19,12,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-18 16:49:14'),(20,12,2,3,'นาย','ทดสอบ','ระบบ','test@sot.com',NULL,NULL,0,'pending','pending','2026-11-18 16:49:14'),(21,13,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-19 10:39:00'),(22,14,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-19 10:49:45'),(23,15,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-19 10:54:50'),(24,16,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-19 11:00:53'),(25,17,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-19 11:04:22'),(26,18,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-19 11:46:43'),(27,18,2,3,'นาย','ทดสอบ','ระบบ','test@sot.com',NULL,NULL,0,'pending','pending','2026-11-19 11:46:43'),(28,19,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-19 11:53:56'),(29,20,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-19 13:15:48'),(30,21,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-19 13:24:59'),(31,21,2,3,'นาย','ทดสอบ','ระบบ','test@sot.com',NULL,NULL,0,'pending','pending','2026-11-19 13:24:59'),(32,22,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'','pending','2026-11-19 13:33:44'),(33,23,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'pending','pending','2026-11-19 13:45:56'),(34,24,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'','pending','2026-11-19 16:44:53'),(35,25,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'','pending','2026-11-19 16:45:41'),(36,26,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'','pending','2026-11-21 11:19:51'),(37,26,2,NULL,'นาย','ทดสอบ','ระบบ',NULL,NULL,NULL,0,'','pending','2026-11-21 11:19:51'),(38,27,3,NULL,'นาย','a1','a2',NULL,NULL,NULL,0,'','pending','2026-11-21 11:19:51'),(39,27,4,NULL,'นางสาว','bq','b2',NULL,NULL,NULL,0,'','pending','2026-11-21 11:19:51'),(40,27,5,NULL,'นาย','ทดสอบ','test',NULL,NULL,NULL,0,'','pending','2026-11-21 11:19:51'),(41,28,6,NULL,'นางสาว','ขอ','ขวด',NULL,NULL,NULL,0,'','pending','2026-11-21 15:57:37'),(42,28,7,NULL,'นางสาว','ยอ','หญิง',NULL,NULL,NULL,0,'','pending','2026-11-21 15:57:37'),(43,29,1,1,'นาย','Administrator','System','admin@sot.com',NULL,NULL,1,'','pending','2026-11-21 15:57:37'),(44,29,8,NULL,'นาย','นายกไก่','ไก่กา',NULL,NULL,NULL,0,'','pending','2026-11-21 15:57:37'),(45,29,6,NULL,'นางสาว','ขอ','ขวด',NULL,NULL,NULL,0,'','pending','2026-11-21 15:57:37'),(46,30,1,1,'นาย','Administrator','System','admin@sot.com','018',NULL,1,'pending','pending','2026-11-21 16:23:09'),(47,31,1,1,'นาย','Administrator','System','admin@sot.com','018',NULL,1,'pending','pending','2026-11-21 16:29:13'),(48,32,1,1,'นาย','Administrator','System','admin@sot.com','018',NULL,1,'pending','pending','2026-11-21 16:31:13'),(49,33,1,1,'นาย','Administrator','System','admin@sot.com','081',NULL,1,'pending','pending','2026-11-21 16:33:30'),(50,34,9,NULL,'นางสาว','สมหญิง','แน่นอน',NULL,'0189',NULL,0,'pending','pending','2026-11-21 16:44:09'),(51,34,1,1,'นาย','Administrator','System','admin@sot.com','0811111111',NULL,1,'pending','pending','2026-11-21 16:44:09'),(52,35,1,1,'นาย','Administrator','System','admin@sot.com','081',NULL,1,'','pending','2026-11-21 16:53:27'),(53,35,10,NULL,'นางสาว','สมหญิง','น่ารัก',NULL,'0811111111',NULL,0,'','pending','2026-11-21 16:53:27'),(54,36,2,NULL,'นางสาว','ทดสอบ','ระบบ',NULL,'0189',NULL,0,'pending','pending','2026-11-23 10:28:35'),(55,36,1,1,'นาย','Administrator','System','admin@sot.com','0811111111',NULL,1,'pending','pending','2026-11-23 10:28:35'),(56,37,2,NULL,'นางสาว','ทดสอบ','ระบบ',NULL,'0189','ไม่มี',0,'','pending','2026-11-23 11:08:52'),(57,37,1,1,NULL,'Administrator','System','admin@sot.com','0811111111','ทดสอบระบบ',1,'','pending','2026-11-23 11:08:52'),(58,38,2,NULL,'นางสาว','ทดสอบ','ระบบ',NULL,'081','ไม่มีอะไร',0,'pending','pending','2026-11-23 11:20:25'),(59,39,2,NULL,'นางสาว','ทดสอบ','ระบบ',NULL,'0189','ไม่มี',0,'pending','pending','2026-11-23 11:20:25'),(60,39,11,NULL,'นาย','ทดสอบ','ทดสอบ',NULL,'0811111111','ทดสอบระบบ',0,'pending','pending','2026-11-23 11:20:25'),(61,40,11,NULL,'นาย','ทดสอบ','ทดสอบ',NULL,'08888888','-',0,'pending','pending','2026-11-23 11:20:25'),(62,40,1,1,'นาย','Administrator','System','admin@sot.com','08912345678','TEST',1,'pending','pending','2026-11-23 11:20:25');

#
# Structure for table "sot_order_invoices"
#

CREATE TABLE `sot_order_invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `tax_type` enum('personal','corporate') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'personal',
  `tax_id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `branch` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `po_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `province` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amphoe` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zipcode` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `billing_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_invoices_order_id` (`order_id`),
  CONSTRAINT `fk_invoices_order` FOREIGN KEY (`order_id`) REFERENCES `sot_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_order_invoices"
#

INSERT INTO `sot_order_invoices` VALUES (1,1,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง แพรกษาใหม่ อ./เขต เมืองสมุทรปราการ จ.สมุทรปราการ 10280',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-17 15:08:36','2026-11-21 15:45:52'),(2,2,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง แพรกษาใหม่ อ./เขต เมืองสมุทรปราการ จ.สมุทรปราการ 10280',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-17 16:40:13','2026-11-21 15:45:52'),(3,3,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-18 15:21:07','2026-11-21 15:45:52'),(4,4,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-18 15:30:51','2026-11-21 15:45:52'),(5,5,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-18 15:45:17','2026-11-21 15:45:52'),(6,6,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-18 15:57:55','2026-11-21 15:45:52'),(7,7,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-18 16:17:24','2026-11-21 15:45:52'),(8,8,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-18 16:38:34','2026-11-21 15:45:52'),(9,9,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-18 16:42:51','2026-11-21 15:45:52'),(10,10,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-18 16:44:21','2026-11-21 15:45:52'),(11,11,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-18 16:49:14','2026-11-21 15:45:52'),(12,12,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 10:39:00','2026-11-21 15:45:52'),(13,13,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 10:49:45','2026-11-21 15:45:52'),(14,14,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 10:54:50','2026-11-21 15:45:52'),(15,15,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 11:00:53','2026-11-21 15:45:52'),(16,16,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 11:04:22','2026-11-21 15:45:52'),(17,17,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 11:46:43','2026-11-21 15:45:52'),(18,18,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 11:53:56','2026-11-21 15:45:52'),(19,19,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 13:15:48','2026-11-21 15:45:52'),(20,20,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 13:24:59','2026-11-21 15:45:52'),(21,21,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 13:33:44','2026-11-21 15:45:52'),(22,22,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 13:45:56','2026-11-21 15:45:52'),(23,23,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 16:44:53','2026-11-21 15:45:52'),(24,24,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-19 16:45:41','2026-11-21 15:45:52'),(25,25,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'555 ต./แขวง คลองตัน อ./เขต คลองเตย จ.กรุงเทพมหานคร 10110',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-21 11:19:51','2026-11-21 15:45:52'),(26,26,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่','26-999-001','เลขที่ 1/999 ถ.เพือทดสอบ ซ.รุ่งเรื่อง 9 ต./แขวง สนามบิน อ./เขต ดอนเมือง จ.กรุงเทพมหานคร 10210\nPO Number: 26-999-001','กรุงเทพมหานคร','ดอนเมือง','สนามบิน','10210','081-234-5678','admin@sot.com','2026-11-21 15:57:37','2026-11-21 15:57:37'),(27,27,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'เลขที่ 1/999 ถ.เพือทดสอบ ซ.รุ่งเรื่อง 9','กรุงเทพมหานคร','ดอนเมือง','สนามบิน','10210','081-234-5678','admin@sot.com','2026-11-21 16:23:09','2026-11-21 16:23:09'),(28,28,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'เลขที่ 1/999 ถ.เพือทดสอบ ซ.รุ่งเรื่อง 9','กรุงเทพมหานคร','ดอนเมือง','สนามบิน','10210','081-234-5678','admin@sot.com','2026-11-21 16:29:13','2026-11-21 16:29:13'),(29,29,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'เลขที่ 1/999 ถ.เพือทดสอบ ซ.รุ่งเรื่อง 9','กรุงเทพมหานคร','ดอนเมือง','สนามบิน','10210','081-234-5678','admin@sot.com','2026-11-21 16:31:13','2026-11-21 16:31:13'),(30,30,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'เลขที่ 1/999 ถ.เพือทดสอบ ซ.รุ่งเรื่อง 9','กรุงเทพมหานคร','ดอนเมือง','สนามบิน','10210','081-234-5678','admin@sot.com','2026-11-21 16:33:30','2026-11-21 16:33:30'),(31,31,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'เลขที่ 1/999 ถ.เพือทดสอบ ซ.รุ่งเรื่อง 9','กรุงเทพมหานคร','ดอนเมือง','สนามบิน','10210','081-234-5678','admin@sot.com','2026-11-21 16:44:09','2026-11-21 16:44:09'),(32,32,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'เลขที่ 1/999 ถ.เพือทดสอบ ซ.รุ่งเรื่อง 9','กรุงเทพมหานคร','ดอนเมือง','สนามบิน','10210','081-234-5678','admin@sot.com','2026-11-21 16:53:27','2026-11-21 16:53:27'),(33,33,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'เลขที่ 1/999 ถ.เพือทดสอบ ซ.รุ่งเรื่อง 9','กรุงเทพมหานคร','ดอนเมือง','สนามบิน','10210','081-234-5678','admin@sot.com','2026-11-23 10:28:35','2026-11-23 10:28:35'),(34,34,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่','26-999-001','เลขที่ 1/999 ถ.เพือทดสอบ ซ.รุ่งเรื่อง 9','กรุงเทพมหานคร','ดอนเมือง','สนามบิน','10210','081-234-5678','admin@sot.com','2026-11-23 11:08:52','2026-11-23 11:08:52'),(35,35,'corporate','1234567890123','ไพโรจน์ คิดจะทดสอบ','สำนักงานใหญ่',NULL,'เลขที่ 1/999 ถ.เพือทดสอบ ซ.รุ่งเรื่อง 9 ต.แพรกษาใหม่ อ.เมืองสมุทรปราการ จ.สมุทรปราการ 10280','สมุทรปราการ','เมืองสมุทรปราการ','แพรกษาใหม่','10280','081-234-5678','admin@sot.com','2026-11-23 11:20:25','2026-11-23 13:52:24');

#
# Structure for table "sot_participants"
#

CREATE TABLE `sot_participants` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int unsigned DEFAULT NULL COMMENT 'รหัสบริษัท (ถ้ามี)',
  `user_id` int unsigned DEFAULT NULL COMMENT 'รหัสผู้ประสานงาน sot_users (ถ้ามี)',
  `learner_user_id` int unsigned DEFAULT NULL COMMENT 'บัญชีผู้เรียน sot_users ที่ผูกแล้ว',
  `prefix_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'คำนำหน้า',
  `first_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ชื่อจริงผู้เข้าอบรม',
  `last_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'นามสกุลผู้เข้าอบรม',
  `id_card` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'เลขบัตรประชาชน',
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'อีเมล (รองรับกรณีไม่มี)',
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'เบอร์โทร',
  `position` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'ตำแหน่ง',
  `department` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'แผนก',
  `pin_code` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'PIN 7 หลักสำหรับคนไม่มีอีเมล',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pin_code` (`pin_code`),
  KEY `idx_participants_learner_user` (`learner_user_id`),
  KEY `idx_participants_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ตารางผู้เข้าอบรมจริง';

#
# Data for table "sot_participants"
#

INSERT INTO `sot_participants` VALUES (1,1,1,1,'สิบโท','ผู้ดูแลระบบ','สูงสุด','123456789000','admin@sot.com','081-234-5678','Programmer',NULL,'4168204','2026-11-17 15:08:36','2026-11-25 13:03:05'),(2,1,1,3,'นาย','ทดสอบ','ระบบ','123','test@sot.com',NULL,NULL,NULL,'3963030','2026-11-17 16:40:13','2026-11-23 10:28:35'),(3,1,1,NULL,'นาย','a1','a2',NULL,NULL,NULL,'ทดสอบ',NULL,'6858015','2026-11-21 11:19:51','2026-11-25 13:34:05'),(4,1,1,NULL,'นางสาว','b1','b2',NULL,NULL,NULL,'ทดสอบ',NULL,'0586617','2026-11-21 11:19:51','2026-11-25 13:24:31'),(5,1,1,NULL,'นาย','ทดสอบ','test',NULL,NULL,NULL,NULL,NULL,'1031279','2026-11-21 11:19:51','2026-11-21 11:19:51'),(6,1,1,NULL,'นางสาว','ขอ','ขวด',NULL,NULL,NULL,NULL,NULL,'3116765','2026-11-21 15:57:37','2026-11-21 15:57:37'),(7,1,1,NULL,'นางสาว','ยอ','หญิง',NULL,NULL,NULL,NULL,NULL,'7510782','2026-11-21 15:57:37','2026-11-21 15:57:37'),(8,1,1,NULL,'นาย','นายกไก่','ไก่กา',NULL,NULL,NULL,NULL,NULL,'1751452','2026-11-21 15:57:37','2026-11-21 15:57:37'),(9,1,1,NULL,'นางสาว','สมหญิง','แน่นอน','123',NULL,'0189','บัญชี',NULL,'3198866','2026-11-21 16:44:09','2026-11-21 16:44:09'),(10,1,1,NULL,'นางสาว','สมหญิง','น่ารัก','1234567890000',NULL,'0811111111','บัญชี',NULL,'6268307','2026-11-21 16:53:27','2026-11-21 16:53:27'),(11,1,1,NULL,'นาย','ทดสอบ','ทดสอบ',NULL,NULL,'0811111111',NULL,NULL,'7245009','2026-11-23 11:20:25','2026-11-23 11:20:25');

#
# Structure for table "sot_settings"
#

CREATE TABLE `sot_settings` (
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci,
  `value_type` enum('string','int','float','bool','json') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'string',
  `setting_group` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `label` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`),
  KEY `idx_settings_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

#
# Data for table "sot_settings"
#

INSERT INTO `sot_settings` VALUES ('clip_access_days','15','int','learning','จำนวนวันเข้าเรียน/พิมพ์ใบเซอร์ หลักสูตร Clip นับจากวันอนุมัติ','2026-11-25 13:42:34'),('contact_address','123 ถนนตัวอย่าง แขวงตัวอย่าง เขตตัวอย่าง กรุงเทพฯ 10000','string','contact','ที่อยู่','2026-11-25 13:42:34'),('contact_email','siridev.com@gmail.com','string','contact','อิเมล','2026-11-25 13:42:34'),('contact_line','','string','contact','LINE ID','2026-11-25 13:42:34'),('contact_phone','02-000-0000','string','contact','เบอร์โทร','2026-11-25 13:42:34'),('default_cert_date_x','440','int','general','พิกัด X วันที่ออกใบเซอร์','2026-11-25 13:42:34'),('default_cert_date_y','1175','int','general','พิกัด Y วันที่ออกใบเซอร์','2026-11-25 13:42:34'),('default_cert_name_x','450','int','general','พิกัด X ชื่อ-นามสกุล บนใบเซอร์','2026-11-25 13:42:34'),('default_cert_name_y','450','int','general','พิกัด Y ชื่อ-นามสกุล บนใบเซอร์','2026-11-25 13:42:34'),('default_payment_days','20','int','general','จำนวนวันก่อนวันอบรมวันแรก สำหรับราคาชำระก่อน (Live Online)','2026-11-25 13:42:34'),('footer_about','ผู้ให้บริการหลักสูตรฝึกอบรม Live Online และ Clip VDO พร้อมระบบสอบและใบรับรองอิเล็กทรอนิกส์','string','site','ข้อความท้ายเว็บ','2026-11-25 13:42:34'),('lms.pdf_max_size_mb','50','int','learning','ขนาดไฟล์ PDF สูงสุด (MB)','2026-11-26 15:36:36'),('lms.pdf_storage_path','storage/lms/pdf','string','learning','โฟลเดอร์เก็บเอกสาร PDF','2026-11-26 15:36:36'),('lms.progress_update_interval','10','int','learning','ความถี่การบันทึก Progress (วินาที)','2026-11-26 15:36:36'),('lms.video_max_size_mb','2048','int','learning','ขนาดไฟล์วิดีโอสูงสุด (MB)','2026-11-26 15:36:36'),('lms.video_storage_path','storage/lms/video','string','learning','โฟลเดอร์เก็บวิดีโอ','2026-11-26 15:36:36'),('logo_path','','string','site','ไฟล์โลโก้ (ว่าง = ใช้โลโก้เริ่มต้น)','2026-11-25 13:42:34'),('office_hours','จันทร์–เสาร์ 08:00–17:00 น.','string','contact','เวลาทำการ','2026-11-25 13:42:34'),('site_name','SIAM Online Training','string','site','ชื่อเว็บไซต์','2026-11-25 13:42:34'),('site_tagline','อบรมออนไลน์กับ Siridev.com','string','site','คำโปรย','2026-11-25 13:42:34'),('vat_rate','7','float','finance','อัตรา VAT (%)','2026-11-25 13:42:34'),('wht_rate','3','float','finance','อัตราหัก ณ ที่จ่ายเริ่มต้น (%)','2026-11-25 13:42:34');

#
# Structure for table "sot_users"
#

CREATE TABLE `sot_users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `prefix` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'คำนำหน้า',
  `firstname` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ชื่อผู้เข้ารับอบรม',
  `lastname` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'นามสกุลผู้เข้ารับอบรม',
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'อีเมลสำหรับเข้าสู่ระบบ (เว้นว่างได้หากเข้าผ่าน PIN)',
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'เบอร์โทรศัพท์',
  `id_card` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'เลขบัตรประชาชน 13 หลัก',
  `position` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'ตำแหน่งงาน',
  `other_requirements` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'ความต้องการอื่นๆ',
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'รหัสผ่านที่เข้ารหัส Hash แล้ว',
  `password_locked` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1 = เจ้าตัวตั้งรหัสผ่านเองหรือมีบัญชีอยู่แล้ว ห้ามระบบสุ่มทับ',
  `created_by_order` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1 = สร้างอัตโนมัติจากคำสั่งซื้อ',
  `role` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'user' COMMENT 'ระดับผู้ใช้งาน เช่น user, admin',
  `reset_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Token สำหรับรีเซ็ตรหัสผ่าน',
  `reset_expires` datetime DEFAULT NULL COMMENT 'วันเวลาหมดอายุของ Token รีเซ็ตรหัสผ่าน',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่สร้างบัญชี',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'วันที่อัปเดตข้อมูลล่าสุด',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ตารางเก็บข้อมูลสมาชิกเว็บไซต์';

#
# Data for table "sot_users"
#

INSERT INTO `sot_users` VALUES (1,'สิบโท','ผู้ดูแลระบบ','สูงสุด','admin@sot.com','081-234-5678','1-2345-67890-12-3','Programmer','','$2y$12$mDOCaKeykcRxuhqqsaFBGu5s9aY.UQoP75rHCCypSczLgzILhQm36',0,0,'admin',NULL,NULL,'2026-10-30 09:57:40','2026-11-25 13:03:05'),(2,NULL,'AAA','BBB','aaa@sot.com',NULL,NULL,NULL,NULL,'$2y$12$mDOCaKeykcRxuhqqsaFBGu5s9aY.UQoP75rHCCypSczLgzILhQm36',0,0,'user',NULL,NULL,'2026-10-30 16:22:48','2026-11-23 13:28:27'),(3,'นาย','ทดสอบ','ระบบ','test@sot.com',NULL,NULL,NULL,NULL,'$2y$12$mDOCaKeykcRxuhqqsaFBGu5s9aY.UQoP75rHCCypSczLgzILhQm36',0,1,'learner',NULL,NULL,'2026-11-17 16:40:13','2026-11-25 13:26:00');

#
# Structure for table "sot_company_users"
#

CREATE TABLE `sot_company_users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_company_user` (`company_id`,`user_id`),
  KEY `idx_company_users_user_id` (`user_id`),
  CONSTRAINT `fk_company_users_company` FOREIGN KEY (`company_id`) REFERENCES `sot_companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_company_users_user` FOREIGN KEY (`user_id`) REFERENCES `sot_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ตารางเชื่อมผู้ประสานงานกับบริษัท';

#
# Data for table "sot_company_users"
#

INSERT INTO `sot_company_users` VALUES (1,1,1,1,'2026-11-17 15:08:36');
