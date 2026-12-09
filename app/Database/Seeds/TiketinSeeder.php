<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TiketinSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // 1. Seed 4 Roles
        $roles = [
            ['role_name' => 'admin', 'description' => 'Super Admin dengan akses penuh sistem'],
            ['role_name' => 'organizer', 'description' => 'Event Organizer pengelola acara dan tiket'],
            ['role_name' => 'officer', 'description' => 'Ticket Officer pemindai QR & validasi check-in'],
            ['role_name' => 'customer', 'description' => 'Customer pemesan tiket acara'],
        ];

        $roleMap = [];
        foreach ($roles as $r) {
            $existing = $this->db->table('roles')->where('role_name', $r['role_name'])->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('roles')->insert($r);
                $roleMap[$r['role_name']] = (int) $this->db->insertID();
            } else {
                $roleMap[$r['role_name']] = (int) $existing['id'];
            }
        }

        // 2. Seed Default Users for All 4 Roles
        $users = [
            [
                'role_id'    => $roleMap['admin'],
                'name'       => 'Super Admin TIKETIN',
                'email'      => 'admin@tiketin.id',
                'password'   => password_hash('Admin123!', PASSWORD_DEFAULT),
                'phone'      => '081200000001',
                'status'     => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'role_id'    => $roleMap['organizer'],
                'name'       => 'Nusantara Event Organizer',
                'email'      => 'organizer@tiketin.id',
                'password'   => password_hash('Organizer123!', PASSWORD_DEFAULT),
                'phone'      => '081200000002',
                'status'     => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'role_id'    => $roleMap['officer'],
                'name'       => 'Petugas Check-In Gate A',
                'email'      => 'officer@tiketin.id',
                'password'   => password_hash('Officer123!', PASSWORD_DEFAULT),
                'phone'      => '081200000003',
                'status'     => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'role_id'    => $roleMap['customer'],
                'name'       => 'Andra Pratama',
                'email'      => 'customer@tiketin.id',
                'password'   => password_hash('Customer123!', PASSWORD_DEFAULT),
                'phone'      => '081234567890',
                'status'     => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        $userMap = [];
        foreach ($users as $u) {
            $existing = $this->db->table('users')->where('email', $u['email'])->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('users')->insert($u);
                $userMap[$u['email']] = (int) $this->db->insertID();
            } else {
                $userMap[$u['email']] = (int) $existing['id'];
            }
        }

        // 3. Seed 8 Event Categories
        $categories = [
            ['category_name' => 'Seminar & Workshop', 'description' => 'Seminar teknologi, bisnis, dan pelatihan praktik langsung.'],
            ['category_name' => 'Konser & Pertunjukan', 'description' => 'Konser musik, teater, dan pertunjukan seni.'],
            ['category_name' => 'Kegiatan Pendidikan', 'description' => 'Kuliah umum, bootcamp, dan konferensi akademik.'],
            ['category_name' => 'Festival & Pameran', 'description' => 'Expo, pameran kreatif, dan festival kuliner/budaya.'],
            ['category_name' => 'Kegiatan Komunitas', 'description' => 'Meetup developer, komunitas hobi, dan acara sosial.'],
            ['category_name' => 'Olahraga & E-Sports', 'description' => 'Turnamen e-sports, fun run, dan kompetisi olahraga.'],
            ['category_name' => 'Kuliner & Gaya Hidup', 'description' => 'Festival kopi, kelas memasak, dan pameran lifestyle.'],
            ['category_name' => 'Bisnis & Karier', 'description' => 'Job fair, forum startup, dan networking profesional.'],
        ];

        $catMap = [];
        foreach ($categories as $c) {
            $existing = $this->db->table('event_categories')->where('category_name', $c['category_name'])->get()->getRowArray();
            if ($existing === null) {
                $c['created_at'] = $now;
                $c['updated_at'] = $now;
                $this->db->table('event_categories')->insert($c);
                $catMap[$c['category_name']] = (int) $this->db->insertID();
            } else {
                $catMap[$c['category_name']] = (int) $existing['id'];
            }
        }

        // 4. Seed Sample Events + Ticket Categories + Event Officer Assignment
        $events = [
            [
                'organizer_id' => $userMap['organizer@tiketin.id'],
                'category_id'  => $catMap['Seminar & Workshop'],
                'event_name'   => 'Indonesia Web & Cloud Summit 2026',
                'slug'         => 'indonesia-web-cloud-summit-2026',
                'description'  => 'Konferensi tahunan membahas arsitektur web modern, CodeIgniter 4, keamanan aplikasi, dan skala cloud bersama praktisi industri.',
                'poster'       => '/assets/poster-placeholder.svg',
                'event_date'   => date('Y-m-d', strtotime('+20 days')),
                'start_time'   => '09:00:00',
                'end_time'     => '17:00:00',
                'venue'        => 'Graha ITS Surabaya',
                'address'      => 'Jl. Raya ITS, Sukolilo, Surabaya, Jawa Timur',
                'status'       => 'published',
                'tickets'      => [
                    ['ticket_name' => 'Early Bird', 'price' => 125000, 'quota' => 50, 'max_per_order' => 4],
                    ['ticket_name' => 'Regular', 'price' => 175000, 'quota' => 120, 'max_per_order' => 5],
                    ['ticket_name' => 'VIP', 'price' => 250000, 'quota' => 30, 'max_per_order' => 3],
                ],
            ],
            [
                'organizer_id' => $userMap['organizer@tiketin.id'],
                'category_id'  => $catMap['Konser & Pertunjukan'],
                'event_name'   => 'Harmoni Senja Orchestra Night',
                'slug'         => 'harmoni-senja-orchestra-night',
                'description'  => 'Malam pertunjukan orkestra simfoni membawakan karya klasik dan aransemen musik nusantara.',
                'poster'       => '/assets/poster-placeholder.svg',
                'event_date'   => date('Y-m-d', strtotime('+30 days')),
                'start_time'   => '18:30:00',
                'end_time'     => '22:00:00',
                'venue'        => 'Balai Pemuda Auditorium',
                'address'      => 'Jl. Gubernur Suryo No. 15, Surabaya',
                'status'       => 'published',
                'tickets'      => [
                    ['ticket_name' => 'Tribun', 'price' => 150000, 'quota' => 100, 'max_per_order' => 5],
                    ['ticket_name' => 'VIP Front Row', 'price' => 350000, 'quota' => 40, 'max_per_order' => 4],
                ],
            ],
            [
                'organizer_id' => $userMap['organizer@tiketin.id'],
                'category_id'  => $catMap['Festival & Pameran'],
                'event_name'   => 'Nusantara Creative & Tech Expo',
                'slug'         => 'nusantara-creative-tech-expo',
                'description'  => 'Pameran inovasi startup digital, produk kreatif lokal, dan sesi networking lintas industri.',
                'poster'       => '/assets/poster-placeholder.svg',
                'event_date'   => date('Y-m-d', strtotime('+45 days')),
                'start_time'   => '10:00:00',
                'end_time'     => '20:00:00',
                'venue'        => 'Grand City Convex',
                'address'      => 'Jl. Walikota Mustajab No. 1, Surabaya',
                'status'       => 'published',
                'tickets'      => [
                    ['ticket_name' => 'Daily Pass', 'price' => 50000, 'quota' => 300, 'max_per_order' => 6],
                    ['ticket_name' => 'All-Access Pass', 'price' => 120000, 'quota' => 80, 'max_per_order' => 4],
                ],
            ],
            [
                'organizer_id' => $userMap['organizer@tiketin.id'],
                'category_id'  => $catMap['Kegiatan Pendidikan'],
                'event_name'   => 'Bootcamp Fullstack PHP & AI Engineering',
                'slug'         => 'bootcamp-fullstack-php-ai-engineering',
                'description'  => 'Pelatihan intensif 2 hari membangun aplikasi web modern dengan CodeIgniter 4, REST API, dan integrasi AI.',
                'poster'       => '/assets/poster-placeholder.svg',
                'event_date'   => date('Y-m-d', strtotime('+12 days')),
                'start_time'   => '08:30:00',
                'end_time'     => '16:30:00',
                'venue'        => 'Gedung Riset & Inovasi ITB',
                'address'      => 'Jl. Ganesha No. 10, Bandung, Jawa Barat',
                'status'       => 'published',
                'tickets'      => [
                    ['ticket_name' => 'Mahasiswa', 'price' => 75000, 'quota' => 80, 'max_per_order' => 2],
                    ['ticket_name' => 'Umum', 'price' => 150000, 'quota' => 60, 'max_per_order' => 4],
                    ['ticket_name' => 'Mentoring VIP', 'price' => 275000, 'quota' => 20, 'max_per_order' => 2],
                ],
            ],
            [
                'organizer_id' => $userMap['organizer@tiketin.id'],
                'category_id'  => $catMap['Kegiatan Komunitas'],
                'event_name'   => 'Surabaya Open Source & Dev Meetup #14',
                'slug'         => 'surabaya-open-source-dev-meetup-14',
                'description'  => 'Temu komunitas developer membahas kontribusi open-source, DevOps praktis, dan sesi lightning talk.',
                'poster'       => '/assets/poster-placeholder.svg',
                'event_date'   => date('Y-m-d', strtotime('+16 days')),
                'start_time'   => '13:00:00',
                'end_time'     => '17:30:00',
                'venue'        => 'Koridor Coworking Space',
                'address'      => 'Gedung Siola Lt. 3, Jl. Tunjungan No. 1, Surabaya',
                'status'       => 'published',
                'tickets'      => [
                    ['ticket_name' => 'Community Pass', 'price' => 35000, 'quota' => 100, 'max_per_order' => 3],
                    ['ticket_name' => 'Supporter + Merch', 'price' => 95000, 'quota' => 40, 'max_per_order' => 3],
                ],
            ],
            [
                'organizer_id' => $userMap['organizer@tiketin.id'],
                'category_id'  => $catMap['Olahraga & E-Sports'],
                'event_name'   => 'Nusantara Campus E-Sports Championship',
                'slug'         => 'nusantara-campus-esports-championship',
                'description'  => 'Babak grand final turnamen e-sports antar kampus se-Indonesia dengan panggung utama dan cosplay showcase.',
                'poster'       => '/assets/poster-placeholder.svg',
                'event_date'   => date('Y-m-d', strtotime('+25 days')),
                'start_time'   => '11:00:00',
                'end_time'     => '21:00:00',
                'venue'        => 'Tennis Indoor Senayan',
                'address'      => 'Jl. Pintu Satu Senayan, Jakarta Pusat',
                'status'       => 'published',
                'tickets'      => [
                    ['ticket_name' => 'Arena Regular', 'price' => 85000, 'quota' => 250, 'max_per_order' => 5],
                    ['ticket_name' => 'VIP Stage View', 'price' => 220000, 'quota' => 60, 'max_per_order' => 4],
                ],
            ],
            [
                'organizer_id' => $userMap['organizer@tiketin.id'],
                'category_id'  => $catMap['Kuliner & Gaya Hidup'],
                'event_name'   => 'Jogja Coffee & Artisan Culinary Week',
                'slug'         => 'jogja-coffee-artisan-culinary-week',
                'description'  => 'Festival kopi nusantara, kompetisi latte art, dan tenant kuliner artisan pilihan.',
                'poster'       => '/assets/poster-placeholder.svg',
                'event_date'   => date('Y-m-d', strtotime('+33 days')),
                'start_time'   => '10:00:00',
                'end_time'     => '21:00:00',
                'venue'        => 'Jogja Expo Center (JEC)',
                'address'      => 'Jl. Raya Janti, Banguntapan, Yogyakarta',
                'status'       => 'published',
                'tickets'      => [
                    ['ticket_name' => 'Entry Pass', 'price' => 40000, 'quota' => 400, 'max_per_order' => 6],
                    ['ticket_name' => 'Tasting Workshop', 'price' => 135000, 'quota' => 50, 'max_per_order' => 3],
                ],
            ],
            [
                'organizer_id' => $userMap['organizer@tiketin.id'],
                'category_id'  => $catMap['Bisnis & Karier'],
                'event_name'   => 'Indonesia Startup & Tech Career Fair 2026',
                'slug'         => 'indonesia-startup-tech-career-fair-2026',
                'description'  => 'Bursa karier teknologi bersama 50+ perusahaan, sesi review CV langsung, dan panel founder startup.',
                'poster'       => '/assets/poster-placeholder.svg',
                'event_date'   => date('Y-m-d', strtotime('+40 days')),
                'start_time'   => '09:00:00',
                'end_time'     => '17:00:00',
                'venue'        => 'Balai Kartini Jakarta',
                'address'      => 'Jl. Jenderal Gatot Subroto Kav. 37, Jakarta Selatan',
                'status'       => 'published',
                'tickets'      => [
                    ['ticket_name' => 'Job Seeker Pass', 'price' => 30000, 'quota' => 500, 'max_per_order' => 2],
                    ['ticket_name' => 'Fast-Track + CV Clinic', 'price' => 110000, 'quota' => 100, 'max_per_order' => 2],
                ],
            ],
            [
                'organizer_id' => $userMap['organizer@tiketin.id'],
                'category_id'  => $catMap['Konser & Pertunjukan'],
                'event_name'   => 'Bali Sunset Acoustic & Jazz Festival',
                'slug'         => 'bali-sunset-acoustic-jazz-festival',
                'description'  => 'Festival musik akustik dan jazz tepi pantai menampilkan musisi indie dan kolaborasi internasional.',
                'poster'       => '/assets/poster-placeholder.svg',
                'event_date'   => date('Y-m-d', strtotime('+52 days')),
                'start_time'   => '16:00:00',
                'end_time'     => '23:00:00',
                'venue'        => 'Garuda Wisnu Kencana Cultural Park',
                'address'      => 'Jl. Raya Uluwatu, Ungasan, Badung, Bali',
                'status'       => 'published',
                'tickets'      => [
                    ['ticket_name' => 'Early Bird Festival', 'price' => 185000, 'quota' => 150, 'max_per_order' => 4],
                    ['ticket_name' => 'Regular Festival', 'price' => 260000, 'quota' => 300, 'max_per_order' => 5],
                    ['ticket_name' => 'VIP Lounge', 'price' => 550000, 'quota' => 50, 'max_per_order' => 4],
                ],
            ],
        ];

        $saleStart = date('Y-m-d H:i:s', strtotime('-1 day'));
        $saleEnd   = date('Y-m-d H:i:s', strtotime('+60 days'));

        foreach ($events as $ev) {
            $tickets  = $ev['tickets'];
            unset($ev['tickets']);
            $existing = $this->db->table('events')->where('slug', $ev['slug'])->get()->getRowArray();

            if ($existing === null) {
                $ev['created_at'] = $now;
                $ev['updated_at'] = $now;
                $this->db->table('events')->insert($ev);
                $eventId = (int) $this->db->insertID();

                foreach ($tickets as $t) {
                    $this->db->table('ticket_categories')->insert([
                        'event_id'      => $eventId,
                        'ticket_name'   => $t['ticket_name'],
                        'price'         => $t['price'],
                        'quota'         => $t['quota'],
                        'reserved_qty'  => 0,
                        'sold_qty'      => 0,
                        'max_per_order' => $t['max_per_order'],
                        'sale_start'    => $saleStart,
                        'sale_end'      => $saleEnd,
                        'status'        => 'active',
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);
                }

                // Assign default Ticket Officer to every seeded event
                $this->db->table('event_officers')->insert([
                    'event_id'    => $eventId,
                    'officer_id'  => $userMap['officer@tiketin.id'],
                    'assigned_at' => $now,
                ]);
            }
        }
    }
}
