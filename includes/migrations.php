<?php
/**
 * AfriAsante: schema migrations.
 *
 * Adding a feature that needs a table or column?  Append a NEW entry to afMigrations().
 * Never edit or reorder an entry that has already shipped. Each one runs exactly once,
 * automatically, the first time any page loads after deployment (see ensureSchema()).
 * Migrations must be additive and safe on a live database that already holds real data.
 */
require_once __DIR__ . '/db.php';

function afMigrations(): array {
    return [

    // ── 001: base tables (no-op on a live database that already has them) ──
    '001_base_tables' => function () {
        $sql = [
        "CREATE TABLE IF NOT EXISTS `admins` (
          `id` INT AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(120) NOT NULL, `email` VARCHAR(180) NOT NULL UNIQUE,
          `password` VARCHAR(255) NOT NULL, `role` ENUM('superadmin','admin','staff') DEFAULT 'admin',
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS `talent` (
          `id` INT AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(150) NOT NULL, `email` VARCHAR(180), `phone` VARCHAR(30),
          `category` VARCHAR(100), `tier` ENUM('nano','micro','mid_tier','macro','mega','elite') DEFAULT 'micro',
          `bio` TEXT, `services` TEXT, `achievements` TEXT, `instagram` VARCHAR(255), `tiktok` VARCHAR(255),
          `youtube` VARCHAR(255), `twitter` VARCHAR(255), `portfolio_url` VARCHAR(500), `follower_count` INT DEFAULT 0,
          `photo` VARCHAR(500), `status` ENUM('active','inactive') DEFAULT 'active', `is_featured` TINYINT(1) DEFAULT 0,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS `talent_applications` (
          `id` INT AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(150) NOT NULL, `email` VARCHAR(180), `phone` VARCHAR(30),
          `category` VARCHAR(100), `tier` VARCHAR(30), `bio` TEXT, `services` TEXT, `instagram` VARCHAR(255),
          `tiktok` VARCHAR(255), `youtube` VARCHAR(255), `twitter` VARCHAR(255), `follower_count` INT DEFAULT 0,
          `photo` VARCHAR(500), `cv` VARCHAR(500), `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS `services` (
          `id` INT AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(150) NOT NULL, `description` TEXT,
          `icon` VARCHAR(60) DEFAULT 'bi-star', `sort_order` INT DEFAULT 0,
          `status` ENUM('active','inactive') DEFAULT 'active') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS `bookings` (
          `id` INT AUTO_INCREMENT PRIMARY KEY, `client_name` VARCHAR(150) NOT NULL, `client_email` VARCHAR(180),
          `client_phone` VARCHAR(30), `company` VARCHAR(150), `subject` VARCHAR(200), `message` TEXT,
          `talent_requested` VARCHAR(150), `status` ENUM('new','viewed','quoted','closed') DEFAULT 'new',
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS `rate_cards` (
          `id` INT AUTO_INCREMENT PRIMARY KEY, `talent_id` INT NOT NULL, `service_type` VARCHAR(120), `description` TEXT,
          `price` DECIMAL(10,2) DEFAULT 0, `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          FOREIGN KEY (`talent_id`) REFERENCES `talent`(`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS `quotations` (
          `id` INT AUTO_INCREMENT PRIMARY KEY, `ref` VARCHAR(40) UNIQUE, `client_name` VARCHAR(150), `client_email` VARCHAR(180),
          `client_phone` VARCHAR(30), `company` VARCHAR(150), `items_json` LONGTEXT, `total` DECIMAL(12,2) DEFAULT 0,
          `notes` TEXT, `valid_until` DATE, `status` ENUM('draft','sent','accepted','declined') DEFAULT 'draft',
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ];
        foreach ($sql as $s) getDB()->query($s);
    },

    // ── 002: security tables (login throttling + generic rate limiter) ──
    '002_security_tables' => function () {
        getDB()->query("CREATE TABLE IF NOT EXISTS `rate_limits` (
          `id` BIGINT AUTO_INCREMENT PRIMARY KEY, `bucket` VARCHAR(80) NOT NULL, `subject` VARCHAR(64) NOT NULL,
          `created_at` DATETIME NOT NULL, KEY `idx_lookup` (`bucket`,`subject`,`created_at`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        getDB()->query("CREATE TABLE IF NOT EXISTS `login_attempts` (
          `id` BIGINT AUTO_INCREMENT PRIMARY KEY, `ip_hash` CHAR(64) NOT NULL, `email_hash` CHAR(64) NOT NULL,
          `success` TINYINT(1) NOT NULL DEFAULT 0, `created_at` DATETIME NOT NULL,
          KEY `idx_ip` (`ip_hash`,`created_at`), KEY `idx_email` (`email_hash`,`created_at`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },

    // ── 003: campaigns ──
    '003_campaigns' => function () {
        getDB()->query("CREATE TABLE IF NOT EXISTS `campaigns` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `title` VARCHAR(180) NOT NULL,
          `slug` VARCHAR(200) NOT NULL,
          `client_name` VARCHAR(180) NOT NULL,
          `campaign_type` VARCHAR(100) DEFAULT NULL,
          `nature` VARCHAR(255) DEFAULT NULL,
          `summary` VARCHAR(400) DEFAULT NULL,
          `description` TEXT,
          `objective` VARCHAR(400) DEFAULT NULL,
          `results` TEXT,
          `timeline_label` VARCHAR(120) DEFAULT NULL,
          `start_date` DATE DEFAULT NULL,
          `end_date` DATE DEFAULT NULL,
          `is_ongoing` TINYINT(1) NOT NULL DEFAULT 0,
          `location` VARCHAR(150) DEFAULT NULL,
          `talent_names` TEXT,
          `cover_image` VARCHAR(500) DEFAULT NULL,
          `external_url` VARCHAR(500) DEFAULT NULL,
          `likes_count` INT NOT NULL DEFAULT 0,
          `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
          `status` ENUM('draft','published') NOT NULL DEFAULT 'draft',
          `sort_order` INT NOT NULL DEFAULT 0,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          UNIQUE KEY `uq_slug` (`slug`), KEY `idx_status` (`status`,`start_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        getDB()->query("CREATE TABLE IF NOT EXISTS `campaign_talent` (
          `campaign_id` INT NOT NULL, `talent_id` INT NOT NULL, `sort_order` INT NOT NULL DEFAULT 0,
          PRIMARY KEY (`campaign_id`,`talent_id`), KEY `idx_talent` (`talent_id`),
          FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        getDB()->query("CREATE TABLE IF NOT EXISTS `campaign_images` (
          `id` INT AUTO_INCREMENT PRIMARY KEY, `campaign_id` INT NOT NULL, `image` VARCHAR(500) NOT NULL,
          `caption` VARCHAR(200) DEFAULT NULL, `sort_order` INT NOT NULL DEFAULT 0, KEY `idx_campaign` (`campaign_id`),
          FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        getDB()->query("CREATE TABLE IF NOT EXISTS `campaign_likes` (
          `id` BIGINT AUTO_INCREMENT PRIMARY KEY, `campaign_id` INT NOT NULL, `voter_hash` CHAR(64) NOT NULL,
          `created_at` DATETIME NOT NULL, UNIQUE KEY `uq_vote` (`campaign_id`,`voter_hash`),
          FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },

    // ── 004: testimonials ──
    '004_testimonials' => function () {
        getDB()->query("CREATE TABLE IF NOT EXISTS `testimonials` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `author_name` VARCHAR(150) NOT NULL,
          `author_role` VARCHAR(150) DEFAULT NULL,
          `company` VARCHAR(150) DEFAULT NULL,
          `quote` TEXT NOT NULL,
          `rating` TINYINT NOT NULL DEFAULT 5,
          `photo` VARCHAR(500) DEFAULT NULL,
          `campaign_id` INT DEFAULT NULL,
          `source` ENUM('admin','visitor') NOT NULL DEFAULT 'admin',
          `email` VARCHAR(180) DEFAULT NULL,
          `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
          `status` ENUM('pending','published','rejected') NOT NULL DEFAULT 'pending',
          `sort_order` INT NOT NULL DEFAULT 0,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          KEY `idx_status` (`status`,`is_featured`), KEY `idx_campaign` (`campaign_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },

    // ── 005: team members (About page + home founder card) ──
    '005_team_members' => function () {
        getDB()->query("CREATE TABLE IF NOT EXISTS `team_members` (
          `id` INT AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(150) NOT NULL, `role` VARCHAR(150) NOT NULL,
          `bio` TEXT, `photo` VARCHAR(500) DEFAULT NULL, `photo_home` VARCHAR(500) DEFAULT NULL,
          `show_on_home` TINYINT(1) NOT NULL DEFAULT 0, `sort_order` INT NOT NULL DEFAULT 0,
          `status` ENUM('active','inactive') NOT NULL DEFAULT 'active', `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },

    // ── 006: site settings (stats, brands, contact details, section images) ──
    '006_site_settings' => function () {
        getDB()->query("CREATE TABLE IF NOT EXISTS `site_settings` (
          `setting_key` VARCHAR(80) NOT NULL PRIMARY KEY, `setting_value` TEXT,
          `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },

    // ── 007: seed the team (only if empty). The two former team members are intentionally NOT seeded. ──
    '007_seed_team' => function () {
        if ((int) dbValue('SELECT COUNT(*) FROM team_members', [], 0) > 0) return;
        $has = fn($p) => is_file(AF_ROOT . '/' . $p) ? $p : null;
        $rows = [
            ['Wendy Shabangu', 'CEO & Founder',
             'Highly experienced in Talent, Campaign Management and Influencer Marketing. Director for multiple companies with a focus on entertainment PR.',
             $has('uploads/team/wendy-shabangu-about.jpg'), $has('uploads/team/wendy-shabangu-home.jpg'), 1, 1],
            ['Mfundo Michael', 'Talent & Events Agent',
             'Connects brands with the right talent and manages event bookings with precision and care.',
             $has('uploads/team/mfundo-michael.jpg'), null, 0, 2],
            ['Philisiwe Michelle', 'Content & Creative Director',
             "Responsible for creating visually appealing content and managing the agency's creative output and social presence.",
             $has('uploads/team/philisiwe-michelle.jpg'), null, 0, 3],
        ];
        foreach ($rows as $r) {
            dbInsert('INSERT INTO team_members (name, role, bio, photo, photo_home, show_on_home, sort_order, status) VALUES (?,?,?,?,?,?,?,\'active\')', $r);
        }
    },

    // ── 008: seed default site settings (never overwrites existing values) ──
    '008_seed_settings' => function () {
        $has = fn($p) => is_file(AF_ROOT . '/' . $p) ? $p : '';
        $defaults = [
            'stat_1_num' => '10+',  'stat_1_label' => 'Years of Experience',
            'stat_2_num' => '50+',  'stat_2_label' => 'Talent on Roster',
            'stat_3_num' => '100+', 'stat_3_label' => 'Campaigns Delivered',
            'stat_4_num' => '20+',  'stat_4_label' => 'Brands Partnered',
            'brands_list' => "RocoMamas\nHeineken 0.0\nSpotOnBets\nViceroy\nSATMA Awards\nGold Series\nIthuba",
            'contact_phone' => '071 980 3684',
            'contact_email' => 'info@afriasante.co.za',
            'contact_instagram_url' => 'https://www.instagram.com/afriasante_za',
            'contact_instagram_handle' => '@afriasante_za',
            'contact_website' => 'https://www.afriasante.co.za',
            'contact_location' => 'Gauteng, South Africa',
            'home_about_image' => $has('uploads/site/about-home.jpg'),
            'about_page_image' => $has('uploads/site/about-home.jpg'),
        ];
        foreach ($defaults as $k => $v) {
            dbExecute('INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?,?)', [$k, $v]);
        }
    },

    // ── 009: repair text that older code stored HTML-escaped (e.g. "&amp;", "&#039;") ──
    '009_decode_stored_entities' => function () {
        $targets = [
            'talent'              => ['id', ['name','category','bio','services','achievements','instagram','tiktok','youtube','twitter','portfolio_url']],
            'services'            => ['id', ['name','description']],
            'bookings'            => ['id', ['client_name','company','subject','message','talent_requested']],
            'talent_applications' => ['id', ['name','category','bio','services','instagram','tiktok','youtube','twitter']],
            'rate_cards'          => ['id', ['service_type','description']],
            'quotations'          => ['id', ['client_name','company','notes']],
        ];
        foreach ($targets as $table => [$pk, $cols]) {
            if (!dbTableExists($table)) continue;
            $rows = dbFetchAll("SELECT `$pk`, `" . implode('`,`', $cols) . "` FROM `$table`");
            foreach ($rows as $row) {
                $set = []; $vals = [];
                foreach ($cols as $c) {
                    $v = $row[$c] ?? null;
                    if (is_string($v) && preg_match('/&(amp|lt|gt|quot|#0?39|#x27);/i', $v)) {
                        $set[] = "`$c` = ?"; $vals[] = html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    }
                }
                if ($set) { $vals[] = $row[$pk]; dbExecute("UPDATE `$table` SET " . implode(',', $set) . " WHERE `$pk` = ?", $vals); }
            }
        }
    },

    // ── 010: seed the client's five showcase campaigns (only if none exist). Editable in admin. ──
    '010_seed_campaigns' => function () {
        if ((int) dbValue('SELECT COUNT(*) FROM campaigns', [], 0) > 0) return;
        $c = [
          ['GOLD SERIES Perfume by AMKA', 'GOLD SERIES Perfume by AMKA', 'Brand Ambassadorship', '3yrs Brand Ambassadorship',
           'Three years as the face of GOLD SERIES Perfume by AMKA.', 'Brand Influencership', 'September 2019 – September 2021', '2019-09-01', '2021-09-30', 'Simz Ngema'],
          ['Ithuba Jackpot Campaign', 'GreySunmedia IYHUBA Campaign', 'Influencer Marketing', 'Celebrity Influencer Marketing',
           'A two-year celebrity influencer campaign promoting Ithuba jackpot tickets.', 'Jackpot tickets promotion', 'September 2023 – September 2025', '2023-09-01', '2025-09-30',
           'Phindile Gwala, Celeste Ntuli, Kwesta, Boity, Kayise Ngqula, Abdul Khoza, Sipho Ndlovu, Sannah Mchunu, DJ Mroza, Zakes Bantwini'],
          ['Viceroy Vul\'mlomo Conversations on Culture', 'Envision Brand', 'Brand Partnership', 'YouTube Talk Show',
           'A YouTube talk show, Viceroy Vul\'mlomo Conversations on Culture, hosted with Jessica Mbangeni.', 'Brand partnership', 'March 2022', '2022-03-01', null, 'Jessica Mbangeni'],
          ['Playground Children\'s Book Launch', 'Playground Children\'s Book by Greysunmedia', 'Book Launch', 'Book launch',
           'The launch of the Playground children\'s book and its children\'s YouTube channel.', 'Promoting the book and its children\'s YouTube channel', 'October 2025', '2025-10-01', null, 'Phindile Gwala'],
          ['RocoMamas New Meals Promotion', 'RocoMamas Restaurant', 'Social Media Campaign', 'New meals promotion',
           'Social media promo reels for the new RocoMamas meals.', 'Social media promo reels', 'October 2024', '2024-10-01', null, 'Summary the Comedian, Phindile Gwala, Thandi Gama, The Voshorist'],
        ];
        $order = 0;
        foreach ($c as [$title, $client, $type, $nature, $summary, $objective, $label, $start, $end, $names]) {
            $order++;
            $slug = afUniqueSlug('campaigns', $title);
            $id = dbInsert('INSERT INTO campaigns (title, slug, client_name, campaign_type, nature, summary, description, objective, timeline_label, start_date, end_date, talent_names, status, sort_order)
                            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,\'published\',?)',
                [$title, $slug, $client, $type, $nature, $summary, $summary, $objective, $label, $start, $end, $names, $order]);
            // Link talent who are already on the roster (matched by name); the rest stay as listed names.
            $remaining = [];
            foreach (array_filter(array_map('trim', explode(',', $names))) as $n) {
                $t = dbFetchOne('SELECT id FROM talent WHERE LOWER(name) = LOWER(?) LIMIT 1', [$n]);
                if ($t) dbExecute('INSERT IGNORE INTO campaign_talent (campaign_id, talent_id) VALUES (?,?)', [$id, (int)$t['id']]);
                else $remaining[] = $n;
            }
            dbExecute('UPDATE campaigns SET talent_names = ? WHERE id = ?', [implode(', ', $remaining), $id]);
        }
    },

    // ── 011: default services (only when none exist; replaces the old hard-coded fallback list) ──
    '011_seed_services' => function () {
        if ((int) dbValue('SELECT COUNT(*) FROM services', [], 0) > 0) return;
        $rows = [
            ['Brand Activations','High-energy activations that create memorable brand experiences and drive real consumer engagement in strategic locations across South Africa.','bi-lightning-charge-fill'],
            ['Voice-Over Artists','Professional voice-over talent in multiple South African languages for commercials, documentaries, e-learning, radio and corporate content.','bi-mic-fill'],
            ['Influencer Marketing','Connect with authentic South African influencers across all tiers, Nano to Elite, for campaigns that convert and resonate with your target audience.','bi-phone-fill'],
            ['Talent Management','End-to-end talent management including representation, contract negotiation, booking coordination and professional development.','bi-people-fill'],
            ['Social Media Campaigns','Strategic social media campaigns that grow your following, boost engagement and deliver measurable ROI with detailed performance reporting.','bi-camera-fill'],
            ['Events Promotions',"Experienced talent for hosting, MC'ing, product launches, red-carpet events, panel discussions and corporate activations.",'bi-calendar-event-fill'],
            ['Public Relations','Coordination and execution of PR activities including media communication, brand protection and promoter management.','bi-broadcast-pin'],
            ['Film & Advertising','Young, vibrant and experienced actors for film and advertising auditions. Quality talent passionate about showcasing good craft.','bi-film'],
            ['Brand Ambassadorships','Connect your brand with a long-term ambassador who embodies your values and authentically represents your products to their audience.','bi-megaphone-fill'],
        ];
        foreach ($rows as $i => [$n, $d, $ic]) dbInsert("INSERT INTO services (name, description, icon, sort_order, status) VALUES (?,?,?,?,'active')", [$n, $d, $ic, $i + 1]);
    },

    // ── 012: home page hero image setting (seeded with the founder photo; editable in Admin > Site Settings) ──
    '012_home_hero_image' => function () {
        $p = 'uploads/site/hero-home.jpg';
        dbExecute('INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?,?)', ['home_hero_image', is_file(AF_ROOT . '/' . $p) ? $p : '']);
    },

    // ── 013: invoices (same structure as quotations; quotation_id links an invoice to the quote it was converted from) ──
    '013_invoices' => function () {
        getDB()->query("CREATE TABLE IF NOT EXISTS `invoices` (
          `id` INT AUTO_INCREMENT PRIMARY KEY, `ref` VARCHAR(40) UNIQUE, `quotation_id` INT NULL, `quotation_ref` VARCHAR(40) NULL,
          `client_name` VARCHAR(150), `client_email` VARCHAR(180), `client_phone` VARCHAR(30), `company` VARCHAR(150),
          `items_json` LONGTEXT, `total` DECIMAL(12,2) DEFAULT 0, `notes` TEXT, `due_date` DATE NULL,
          `status` ENUM('draft','sent','paid','cancelled') DEFAULT 'draft',
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          UNIQUE KEY `uq_invoice_quotation` (`quotation_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },

    ];
}

/** URL-safe unique slug for a table that has a `slug` column. */
function afUniqueSlug(string $table, string $text, int $ignoreId = 0): string {
    $base = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text), '-'));
    $base = substr($base ?: 'item', 0, 80);
    $slug = $base; $n = 2;
    while (dbFetchOne("SELECT id FROM `$table` WHERE slug = ? AND id <> ?", [$slug, $ignoreId])) $slug = $base . '-' . $n++;
    return $slug;
}

/** Applies any migrations that have not run yet. Returns the ids that were applied. */
function runMigrations(): array {
    $db = getDB();
    $db->query("CREATE TABLE IF NOT EXISTS `schema_migrations` (`id` VARCHAR(80) PRIMARY KEY, `applied_at` DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $applied = array_column(dbFetchAll('SELECT id FROM schema_migrations'), 'id');
    $done = [];
    $locked = (int) dbValue("SELECT GET_LOCK('afriasante_migrate', 15)", [], 0);
    if (!$locked) return $done;
    try {
        $applied = array_column(dbFetchAll('SELECT id FROM schema_migrations'), 'id'); // re-read under the lock
        foreach (afMigrations() as $id => $fn) {
            if (in_array($id, $applied, true)) continue;
            $fn();
            dbExecute('INSERT IGNORE INTO schema_migrations (id) VALUES (?)', [$id]);
            $done[] = $id;
        }
    } finally {
        $db->query("SELECT RELEASE_LOCK('afriasante_migrate')");
    }
    return $done;
}

/** Cheap per-request check (one COUNT query) that upgrades the schema when new migrations exist. */
function ensureSchema(): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;
    try {
        $n = (int) dbValue('SELECT COUNT(*) FROM schema_migrations', [], 0);
    } catch (Throwable $e) {
        $n = -1; // table missing: first run
    }
    if ($n >= count(afMigrations())) return;
    try {
        runMigrations();
    } catch (Throwable $e) {
        error_log('AfriAsante migration failed: ' . $e->getMessage());
    }
}
