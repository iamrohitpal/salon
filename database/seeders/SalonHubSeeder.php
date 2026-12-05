<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingService;
use App\Models\BookingStatusHistory;
use App\Models\City;
use App\Models\CmsPage;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Salon;
use App\Models\SalonHour;
use App\Models\SalonImage;
use App\Models\SalonQrCode;
use App\Models\SalonQrScan;
use App\Models\SalonService;
use App\Models\ServiceCategory;
use App\Models\ServiceType;
use App\Models\Setting;
use App\Models\User;
use App\Models\VendorEarning;
use App\Models\Worker;
use App\Models\WorkerSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SalonHubSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Settings
        $settings = [
            ['key' => 'global_commission_pct', 'value' => '10.00', 'group' => 'finance'],
            ['key' => 'gst_tax_pct', 'value' => '18', 'group' => 'finance'],
            ['key' => 'reservation_hold_minutes', 'value' => '10', 'group' => 'booking'],
            ['key' => 'default_advance_pct', 'value' => '20', 'group' => 'finance'],
            ['key' => 'cancellation_hours_before', 'value' => '2', 'group' => 'booking'],
        ];
        foreach ($settings as $s) {
            Setting::updateOrCreate(['key' => $s['key']], $s);
        }

        // 2. Cities
        $cities = [
            ['name_en' => 'Mumbai', 'name_hi' => 'मुंबई', 'state_en' => 'Maharashtra', 'state_hi' => 'महाराष्ट्र', 'latitude' => 19.0760, 'longitude' => 72.8777, 'sort_order' => 1],
            ['name_en' => 'New Delhi', 'name_hi' => 'नई दिल्ली', 'state_en' => 'Delhi', 'state_hi' => 'दिल्ली', 'latitude' => 28.6139, 'longitude' => 77.2090, 'sort_order' => 2],
            ['name_en' => 'Bengaluru', 'name_hi' => 'बेंगलुरु', 'state_en' => 'Karnataka', 'state_hi' => 'कर्नाटक', 'latitude' => 12.9716, 'longitude' => 77.5946, 'sort_order' => 3],
            ['name_en' => 'Pune', 'name_hi' => 'पुणे', 'state_en' => 'Maharashtra', 'state_hi' => 'महाराष्ट्र', 'latitude' => 18.5204, 'longitude' => 73.8567, 'sort_order' => 4],
            ['name_en' => 'Jaipur', 'name_hi' => 'जयपुर', 'state_en' => 'Rajasthan', 'state_hi' => 'राजस्थान', 'latitude' => 26.9124, 'longitude' => 75.7873, 'sort_order' => 5],
        ];
        foreach ($cities as $c) {
            City::updateOrCreate(['name_en' => $c['name_en']], $c);
        }

        // 3. Service Categories
        $categoriesData = [
            ['slug' => 'hair', 'name_en' => 'Hair & Styling', 'name_hi' => 'हेयर और स्टाइलिंग', 'icon' => 'scissors', 'sort_order' => 1],
            ['slug' => 'skin', 'name_en' => 'Skin & Facial', 'name_hi' => 'स्किन और फेशियल', 'icon' => 'sparkles', 'sort_order' => 2],
            ['slug' => 'grooming', 'name_en' => 'Beard & Grooming', 'name_hi' => 'दाढ़ी और ग्रूमिंग', 'icon' => 'user', 'sort_order' => 3],
            ['slug' => 'spa', 'name_en' => 'Spa & Massage', 'name_hi' => 'स्पा और मसाज', 'icon' => 'flower', 'sort_order' => 4],
            ['slug' => 'makeup', 'name_en' => 'Bridal & Makeup', 'name_hi' => 'ब्राइडल और मेकअप', 'icon' => 'heart', 'sort_order' => 5],
            ['slug' => 'nails', 'name_en' => 'Nail Care', 'name_hi' => 'नेल केयर', 'icon' => 'gem', 'sort_order' => 6],
        ];
        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = ServiceCategory::updateOrCreate(['slug' => $cat['slug']], $cat);
        }

        // 3b. Dynamic Service Types
        $serviceTypesData = [
            ['slug' => 'in-salon', 'name_en' => 'In-Salon', 'name_hi' => 'इन-सैलून', 'sort_order' => 1],
            ['slug' => 'express', 'name_en' => 'Express', 'name_hi' => 'एक्सप्रेस', 'sort_order' => 2],
            ['slug' => 'bridal-package', 'name_en' => 'Bridal & Package', 'name_hi' => 'ब्राइडल और पैकेज', 'sort_order' => 3],
            ['slug' => 'luxury-ritual', 'name_en' => 'Luxury Ritual', 'name_hi' => 'लग्ज़री रिचुअल', 'sort_order' => 4],
        ];
        foreach ($serviceTypesData as $st) {
            ServiceType::updateOrCreate(['slug' => $st['slug']], $st);
        }

        // 4. Users
        $admin = User::updateOrCreate(['email' => 'admin@salonhub.in'], [
            'name' => 'Aarav Sharma (Super Admin)',
            'phone' => '+91 98200 00001',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'locale' => 'en',
            'is_active' => true,
        ]);

        $customer1 = User::updateOrCreate(['email' => 'customer@salonhub.in'], [
            'name' => 'Ananya Verma',
            'phone' => '+91 98201 11223',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'locale' => 'en',
            'is_active' => true,
        ]);

        $customer2 = User::updateOrCreate(['email' => 'rohan@salonhub.in'], [
            'name' => 'रोहन गुप्ता',
            'phone' => '+91 98111 44556',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'locale' => 'hi',
            'is_active' => true,
        ]);

        // 5. Vendors & Salons
        $salonsSpec = [
            [
                'owner' => ['name' => 'Meera Kapoor', 'email' => 'vendor@salonhub.in', 'phone' => '+91 98202 22334'],
                'salon' => [
                    'slug' => 'atelier-lumiere-bandra',
                    'name_en' => 'Atelier Lumière Salon',
                    'name_hi' => 'एटेलियर ल्यूमियर सैलून',
                    'description_en' => 'Bandra West’s sanctuary for precision hair design, botanical keratin rituals, and bridal artistry.',
                    'description_hi' => 'बांद्रा वेस्ट का प्रीमियम सैलून — प्रिसिज़न हेयर कट, बॉटैनिकल केराटिन और ब्राइडल मेकअप के लिए प्रसिद्ध।',
                    'salon_type' => 'unisex',
                    'cover_image_url' => 'https://images.unsplash.com/photo-1560066984-138dadb4c035?auto=format&fit=crop&w=1200&q=80',
                    'logo_url' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=300&q=80',
                    'phone' => '+91 22 2640 8899',
                    'email' => 'concierge@atelierlumiere.in',
                    'address_line' => '14th Road, Pali Hill, Bandra West',
                    'area' => 'Bandra West',
                    'city' => 'Mumbai',
                    'pin_code' => '400050',
                    'latitude' => 19.0607,
                    'longitude' => 72.8295,
                    'commission_rate_pct' => 8.00,
                    'is_verified' => true,
                    'is_featured' => true,
                    'status' => 'active',
                    'policies_en' => 'Please arrive 10 minutes early. Free rescheduling up to 2 hours prior.',
                    'policies_hi' => 'कृपया अपॉइंटमेंट से 10 मिनट पहले पहुँचें। 2 घंटे पहले तक निःशुल्क रीशेड्यूल।',
                ],
                'services' => [
                    ['cat' => 'hair', 'name_en' => 'Signature Precision Haircut', 'name_hi' => 'सिग्नेचर प्रिसिज़न हेयरकट', 'description_en' => 'Consultation, luxury wash, precision cut & blowout.', 'description_hi' => 'कंसल्टेशन, लग्ज़री हेयर वॉश और ब्लो-ड्राई।', 'price' => 899, 'disc' => 699, 'dur' => 45],
                    ['cat' => 'hair', 'name_en' => 'Botanical Keratin Spa', 'name_hi' => 'बॉटैनिकल केराटिन हेयर स्पा', 'description_en' => 'Deep nourishing steam infusion for frizz-free shine.', 'description_hi' => 'मुलायम और चमकदार बालों के लिए डीप नरिशिंग स्पा।', 'price' => 1800, 'disc' => 1499, 'dur' => 60],
                    ['cat' => 'skin', 'name_en' => 'Hydra Glow Gold Facial', 'name_hi' => 'हाइड्रा ग्लो गोल्ड फेशियल', 'description_en' => '6-step radiance facial with lymphatic massage.', 'description_hi' => 'तुरंत निखार के लिए 6-स्टेप रेडिएंस फेशियल।', 'price' => 2400, 'disc' => 1999, 'dur' => 60],
                    ['cat' => 'makeup', 'name_en' => 'Editorial Party Makeup', 'name_hi' => 'पार्टी और एडिटोरियल मेकअप', 'description_en' => 'HD airbrush finish with hairstyling & draping.', 'description_hi' => 'एचडी एयरब्रश मेकअप, हेयरस्टाइलिंग और ड्रेपिंग।', 'price' => 4500, 'disc' => null, 'dur' => 90],
                ],
                'workers' => [
                    ['name' => 'Rhea Malhotra', 'des_en' => 'Creative Hair Director', 'des_hi' => 'क्रिएटिव हेयर डायरेक्टर', 'exp' => 8, 'spec_en' => 'Precision Cuts & Balayage', 'spec_hi' => 'हेयर कट और बैलायेज', 'photo' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=400&q=80'],
                    ['name' => 'Kabir Sen', 'des_en' => 'Senior Stylist', 'des_hi' => 'सीनियर स्टाइलिस्ट', 'exp' => 5, 'spec_en' => 'Keratin & Texture', 'spec_hi' => 'केराटिन और टेक्सचर', 'photo' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=400&q=80'],
                    ['name' => 'Naina Joshi', 'des_en' => 'Lead Dermal Aesthetician', 'des_hi' => 'लीड स्किन विशेषज्ञ', 'exp' => 6, 'spec_en' => 'Hydra Facials & Bridal', 'spec_hi' => 'फेशियल और ब्राइडल', 'photo' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=400&q=80'],
                ],
            ],
            [
                'owner' => ['name' => 'Vikram Rathore', 'email' => 'vikram@royalheritage.in', 'phone' => '+91 98112 33445'],
                'salon' => [
                    'slug' => 'royal-heritage-grooming-khan-market',
                    'name_en' => 'Royal Heritage Grooming Club',
                    'name_hi' => 'रॉयल हेरिटेज ग्रूमिंग क्लब',
                    'description_en' => 'Classic gentlemen’s grooming lounge featuring hot-towel shaves, beard sculpting & executive haircuts.',
                    'description_hi' => 'पुरुषों के लिए क्लासिक ग्रूमिंग लाउंज — हॉट टॉवल शेव, बियर्ड स्टाइलिंग और एग्जीक्यूटिव हेयरकट।',
                    'salon_type' => 'men',
                    'cover_image_url' => 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?auto=format&fit=crop&w=1200&q=80',
                    'logo_url' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=300&q=80',
                    'phone' => '+91 11 4175 2200',
                    'email' => 'desk@royalheritage.in',
                    'address_line' => '42 Middle Lane, Khan Market',
                    'area' => 'Khan Market',
                    'city' => 'New Delhi',
                    'pin_code' => '110003',
                    'latitude' => 28.6001,
                    'longitude' => 77.2270,
                    'commission_rate_pct' => 10.00,
                    'is_verified' => true,
                    'is_featured' => true,
                    'status' => 'active',
                    'policies_en' => 'Complimentary espresso with every booking.',
                    'policies_hi' => 'हर बुकिंग के साथ कॉम्प्लिमेंट्री एस्प्रेसो।',
                ],
                'services' => [
                    ['cat' => 'hair', 'name_en' => 'Executive Haircut & Wash', 'name_hi' => 'एग्जीक्यूटिव हेयरकट और वॉश', 'description_en' => 'Tailored clipper & scissor cut with scalp massage.', 'description_hi' => 'स्कैल्प मसाज के साथ टेलर्ड हेयरकट।', 'price' => 450, 'disc' => 350, 'dur' => 30],
                    ['cat' => 'grooming', 'name_en' => 'Royal Hot-Towel Beard Sculpt', 'name_hi' => 'रॉयल हॉट-टॉवल बियर्ड स्टाइलिंग', 'description_en' => 'Aromatic steam towel, razor line-up & beard oil.', 'description_hi' => 'स्टीम टॉवल, रेज़र लाइन-अप और बियर्ड ऑयल।', 'price' => 300, 'disc' => 249, 'dur' => 25],
                    ['cat' => 'skin', 'name_en' => 'Charcoal Detox Cleanup', 'name_hi' => 'चारकोल डिटॉक्स क्लीनअप', 'description_en' => 'Deep pore cleansing for urban skin.', 'description_hi' => 'डीप पोर क्लींजिंग और ग्लो ट्रीटमेंट।', 'price' => 900, 'disc' => null, 'dur' => 45],
                ],
                'workers' => [
                    ['name' => 'Arjun Chauhan', 'des_en' => 'Master Barber', 'des_hi' => 'मास्टर बार्बर', 'exp' => 9, 'spec_en' => 'Fades & Hot Towel Shaves', 'spec_hi' => 'फेड कट और शेव', 'photo' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=400&q=80'],
                    ['name' => 'Imran Khan', 'des_en' => 'Grooming Specialist', 'des_hi' => 'ग्रूमिंग विशेषज्ञ', 'exp' => 4, 'spec_en' => 'Beard Sculpt & Facials', 'spec_hi' => 'बियर्ड और फेशियल', 'photo' => 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=400&q=80'],
                ],
            ],
            [
                'owner' => ['name' => 'Dr. Kavya Nair', 'email' => 'kavya@kayacrown.in', 'phone' => '+91 98450 55667'],
                'salon' => [
                    'slug' => 'kaya-crown-spa-indiranagar',
                    'name_en' => 'Kaya & Crown Botanical Spa',
                    'name_hi' => 'काया एंड क्राउन बॉटैनिकल स्पा',
                    'description_en' => 'Serene Ayurvedic & modern spa retreat in Indiranagar offering aromatherapy, manicures & holistic hair rituals.',
                    'description_hi' => 'इंदिरानगर का शांत आयुर्वेदिक और मॉडर्न स्पा — अरोमाथेरेपी, मैनीक्योर और हेयर केयर।',
                    'salon_type' => 'spa',
                    'cover_image_url' => 'https://images.unsplash.com/photo-1540555700478-4be289fbecef?auto=format&fit=crop&w=1200&q=80',
                    'logo_url' => 'https://images.unsplash.com/photo-1519823551278-64ac92734fb1?auto=format&fit=crop&w=300&q=80',
                    'phone' => '+91 80 4123 9988',
                    'email' => 'care@kayacrown.in',
                    'address_line' => '100 Feet Road, HAL 2nd Stage, Indiranagar',
                    'area' => 'Indiranagar',
                    'city' => 'Bengaluru',
                    'pin_code' => '560038',
                    'latitude' => 12.9784,
                    'longitude' => 77.6408,
                    'commission_rate_pct' => 10.00,
                    'is_verified' => true,
                    'is_featured' => true,
                    'status' => 'active',
                    'policies_en' => 'Silent spa zone; please keep phones on silent.',
                    'policies_hi' => 'शांत स्पा ज़ोन; कृपया फ़ोन साइलेंट रखें।',
                ],
                'services' => [
                    ['cat' => 'spa', 'name_en' => 'Balinese Aromatherapy Massage', 'name_hi' => 'बाली अरोमाथेरेपी मसाज', 'description_en' => '60-minute full-body essential oil relaxation.', 'description_hi' => '60 मिनट की फुल-बॉडी रिलैक्सेशन मसाज।', 'price' => 2200, 'disc' => 1799, 'dur' => 60],
                    ['cat' => 'nails', 'name_en' => 'Luxury Gel Manicure & Pedicure', 'name_hi' => 'लग्ज़री जेल मैनीक्योर और पेडीक्योर', 'description_en' => 'Cuticle care, sea-salt scrub & gel polish.', 'description_hi' => 'क्यूटिकल केयर, स्क्रब और जेल पॉलिश।', 'price' => 1500, 'disc' => 1299, 'dur' => 60],
                    ['cat' => 'skin', 'name_en' => 'Ayurvedic Kumkumadi Facial', 'name_hi' => 'आयुर्वेदिक कुमकुमादि फेशियल', 'description_en' => 'Saffron-infused glow ritual for sensitive skin.', 'description_hi' => 'सेंसिटिव स्किन के लिए केसर युक्त ग्लो फेशियल।', 'price' => 1950, 'disc' => null, 'dur' => 50],
                ],
                'workers' => [
                    ['name' => 'Divya Menon', 'des_en' => 'Senior Holistic Therapist', 'des_hi' => 'सीनियर थेरेपिस्ट', 'exp' => 7, 'spec_en' => 'Balinese & Deep Tissue', 'spec_hi' => 'बाली और डीप टिशू मसाज', 'photo' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=400&q=80'],
                    ['name' => 'Sana Sheikh', 'des_en' => 'Nail & Skin Artist', 'des_hi' => 'नेल और स्किन आर्टिस्ट', 'exp' => 4, 'spec_en' => 'Gel Nails & Facials', 'spec_hi' => 'जेल नेल्स और फेशियल', 'photo' => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=400&q=80'],
                ],
            ],
            [
                'owner' => ['name' => 'Zoya Siddiqui', 'email' => 'zoya@zoyabridal.in', 'phone' => '+91 98204 77889'],
                'salon' => [
                    'slug' => 'zoya-bridal-studio-juhu',
                    'name_en' => 'Zoya Bridal & Beauty Lounge',
                    'name_hi' => 'ज़ोया ब्राइडल एंड ब्यूटी लाउंज',
                    'description_en' => 'Exclusive women’s beauty parlour & bridal studio near Juhu Tara Road.',
                    'description_hi' => 'जुहू तारा रोड पर महिलाओं का एक्सक्लूसिव ब्यूटी पार्लर और ब्राइडल स्टूडियो।',
                    'salon_type' => 'women',
                    'cover_image_url' => 'https://images.unsplash.com/photo-1521590832167-7bcbfaa6381f?auto=format&fit=crop&w=1200&q=80',
                    'logo_url' => 'https://images.unsplash.com/photo-1562322140-8baeececf3df?auto=format&fit=crop&w=300&q=80',
                    'phone' => '+91 22 2618 7700',
                    'email' => 'hello@zoyabridal.in',
                    'address_line' => 'Juhu Tara Road, Near JW Marriott',
                    'area' => 'Juhu',
                    'city' => 'Mumbai',
                    'pin_code' => '400049',
                    'latitude' => 19.0988,
                    'longitude' => 72.8264,
                    'commission_rate_pct' => 10.00,
                    'is_verified' => true,
                    'is_featured' => false,
                    'status' => 'active',
                    'policies_en' => 'Women-only studio. Bridal trial bookings available.',
                    'policies_hi' => 'केवल महिलाओं के लिए। ब्राइडल ट्रायल उपलब्ध।',
                ],
                'services' => [
                    ['cat' => 'makeup', 'name_en' => 'Signature Bridal Makeup', 'name_hi' => 'सिग्नेचर ब्राइडल मेकअप', 'description_en' => 'Complete luxury bridal look with lashes & hair.', 'description_hi' => 'लक्ज़री ब्राइडल लुक, हेयरस्टाइलिंग और लैशेज।', 'price' => 14999, 'disc' => 12999, 'dur' => 150],
                    ['cat' => 'hair', 'name_en' => 'Global Hair Colour & Gloss', 'name_hi' => 'ग्लोबल हेयर कलर और ग्लॉस', 'description_en' => 'Ammonia-free colour with bond repair.', 'description_hi' => 'अमोनिया-फ्री हेयर कलर और बॉन्ड रिपेयर।', 'price' => 3800, 'disc' => 3200, 'dur' => 90],
                    ['cat' => 'skin', 'name_en' => 'Vitamin C Radiance Cleanup', 'name_hi' => 'विटामिन C रेडिएंस क्लीनअप', 'description_en' => 'Gentle brightening cleanup for all skin types.', 'description_hi' => 'सभी प्रकार की त्वचा के लिए ब्राइटनिंग क्लीनअप।', 'price' => 850, 'disc' => 699, 'dur' => 40],
                ],
                'workers' => [
                    ['name' => 'Zoya Siddiqui', 'des_en' => 'Celebrity Makeup Artist', 'des_hi' => 'सेलिब्रिटी मेकअप आर्टिस्ट', 'exp' => 10, 'spec_en' => 'Bridal & Editorial', 'spec_hi' => 'ब्राइडल और एडिटोरियल', 'photo' => 'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?auto=format&fit=crop&w=400&q=80'],
                    ['name' => 'Pooja Deshmukh', 'des_en' => 'Senior Colourist', 'des_hi' => 'सीनियर हेयर कलरिस्ट', 'exp' => 6, 'spec_en' => 'Hair Colour & Styling', 'spec_hi' => 'हेयर कलर और स्टाइलिंग', 'photo' => 'https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?auto=format&fit=crop&w=400&q=80'],
                ],
            ],
            [
                'owner' => ['name' => 'Siddharth Jain', 'email' => 'pending@salonhub.in', 'phone' => '+91 98290 12345'],
                'salon' => [
                    'slug' => 'velvet-scissors-c-scheme',
                    'name_en' => 'Velvet Scissors Studio',
                    'name_hi' => 'वेलवेट सीज़र्स स्टूडियो',
                    'description_en' => 'Modern unisex hair & skin studio in C-Scheme, Jaipur (Awaiting Admin Verification).',
                    'description_hi' => 'सी-स्कीम, जयपुर में आधुनिक यूनिसेक्स हेयर और स्किन स्टूडियो।',
                    'salon_type' => 'unisex',
                    'cover_image_url' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=1200&q=80',
                    'logo_url' => null,
                    'phone' => '+91 141 237 8899',
                    'email' => 'hello@velvetscissors.in',
                    'address_line' => 'Ahinsa Circle, C-Scheme',
                    'area' => 'C-Scheme',
                    'city' => 'Jaipur',
                    'pin_code' => '302001',
                    'latitude' => 26.9065,
                    'longitude' => 75.7995,
                    'commission_rate_pct' => 10.00,
                    'is_verified' => false,
                    'is_featured' => false,
                    'status' => 'pending',
                    'policies_en' => 'Standard 2-hour cancellation policy.',
                    'policies_hi' => '2 घंटे की रद्दीकरण नीति।',
                ],
                'services' => [
                    ['cat' => 'hair', 'name_en' => 'Classic Haircut', 'name_hi' => 'क्लासिक हेयरकट', 'description_en' => 'Precision cut & style.', 'description_hi' => 'प्रिसिज़न कट और स्टाइल।', 'price' => 499, 'disc' => null, 'dur' => 30],
                ],
                'workers' => [
                    ['name' => 'Aman Verma', 'des_en' => 'Lead Stylist', 'des_hi' => 'लीड स्टाइलिस्ट', 'exp' => 4, 'spec_en' => 'Haircuts', 'spec_hi' => 'हेयरकट', 'photo' => null],
                ],
            ],
        ];

        $createdSalons = [];
        foreach ($salonsSpec as $idx => $item) {
            $owner = User::updateOrCreate(['email' => $item['owner']['email']], [
                'name' => $item['owner']['name'],
                'phone' => $item['owner']['phone'],
                'password' => Hash::make('password'),
                'role' => 'vendor',
                'locale' => 'en',
                'is_active' => true,
            ]);

            $salon = Salon::updateOrCreate(
                ['slug' => $item['salon']['slug']],
                array_merge($item['salon'], ['owner_id' => $owner->id])
            );

            // Opening Hours (Mon-Sun, 09:30 - 21:00)
            for ($d = 0; $d <= 6; $d++) {
                SalonHour::updateOrCreate(
                    ['salon_id' => $salon->id, 'day_of_week' => $d],
                    ['open_time' => '09:30:00', 'close_time' => '21:00:00', 'is_closed' => false]
                );
            }

            // Gallery
            if ($salon->images()->count() === 0) {
                SalonImage::create(['salon_id' => $salon->id, 'image_url' => $salon->cover_image_url, 'caption_en' => 'Main Studio Floor', 'caption_hi' => 'मुख्य स्टूडियो फ्लोर', 'sort_order' => 1]);
                SalonImage::create(['salon_id' => $salon->id, 'image_url' => 'https://images.unsplash.com/photo-1595476108010-b4d1f102b1b1?auto=format&fit=crop&w=900&q=80', 'caption_en' => 'Styling Lounge', 'caption_hi' => 'स्टाइलिंग लाउंज', 'sort_order' => 2]);
            }

            // Services
            $serviceModels = [];
            foreach ($item['services'] as $s) {
                $serviceModels[] = SalonService::updateOrCreate(
                    ['salon_id' => $salon->id, 'name_en' => $s['name_en']],
                    [
                        'category_id' => $categories[$s['cat']]->id,
                        'name_hi' => $s['name_hi'],
                        'description_en' => $s['description_en'],
                        'description_hi' => $s['description_hi'],
                        'price_inr' => $s['price'],
                        'discounted_price_inr' => $s['disc'],
                        'duration_minutes' => $s['dur'],
                        'buffer_minutes' => 0,
                        'is_active' => true,
                    ]
                );
            }
            $salon->refreshStartingPrice();

            // Workers + Schedules + Assign all salon services
            $workerModels = [];
            foreach ($item['workers'] as $w) {
                $worker = Worker::updateOrCreate(
                    ['salon_id' => $salon->id, 'name' => $w['name']],
                    [
                        'designation_en' => $w['des_en'],
                        'designation_hi' => $w['des_hi'],
                        'experience_years' => $w['exp'],
                        'specialization_en' => $w['spec_en'],
                        'specialization_hi' => $w['spec_hi'],
                        'photo_url' => $w['photo'],
                        'avg_rating' => 4.8,
                        'total_reviews' => 12,
                        'is_active' => true,
                    ]
                );
                $worker->services()->sync(collect($serviceModels)->pluck('id'));
                for ($d = 0; $d <= 6; $d++) {
                    WorkerSchedule::updateOrCreate(
                        ['worker_id' => $worker->id, 'day_of_week' => $d],
                        ['start_time' => '09:30:00', 'end_time' => '20:30:00', 'break_start_time' => '13:30:00', 'break_end_time' => '14:15:00', 'is_off' => false]
                    );
                }
                $workerModels[] = $worker;
            }

            // QR Code for approved salons
            if ($salon->status === 'active') {
                $qrCodeCode = 'SH-QR-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
                $qr = SalonQrCode::updateOrCreate(
                    ['salon_id' => $salon->id],
                    [
                        'qr_code_code' => $qrCodeCode,
                        'target_url' => url("/salon/{$salon->slug}?source=qr&qr={$qrCodeCode}"),
                        'stand_template' => 'atelier_gold_a5',
                        'is_active' => true,
                    ]
                );
                $createdSalons[] = ['salon' => $salon, 'services' => $serviceModels, 'workers' => $workerModels, 'qr' => $qr];
            }
        }

        // 6. Coupons
        Coupon::updateOrCreate(['code' => 'WELCOME20'], [
            'title_en' => '20% Off First Studio Booking',
            'title_hi' => 'पहली बुकिंग पर 20% छूट',
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'min_order_inr' => 500,
            'max_discount_inr' => 400,
            'usage_limit' => 500,
            'per_customer_limit' => 2,
            'is_active' => true,
        ]);

        Coupon::updateOrCreate(['code' => 'FESTIVE150'], [
            'title_en' => 'Flat ₹150 Off Above ₹999',
            'title_hi' => '₹999 से ऊपर फ्लैट ₹150 की छूट',
            'discount_type' => 'fixed',
            'discount_value' => 150,
            'min_order_inr' => 999,
            'usage_limit' => 300,
            'per_customer_limit' => 3,
            'is_active' => true,
        ]);

        // 7. Sample Completed & Upcoming Bookings + Reviews + QR Scans + Earnings
        if (Booking::count() === 0 && ! empty($createdSalons)) {
            foreach ($createdSalons as $idx => $bundle) {
                /** @var Salon $salon */
                $salon = $bundle['salon'];
                $service = $bundle['services'][0];
                $worker = $bundle['workers'][0];
                $qr = $bundle['qr'];

                // Completed QR booking
                $price = $service->effectivePrice();
                $tax = (int) round($price * 0.18);
                $total = $price + $tax;
                $startAt = now()->subDays(2 + $idx)->setTime(11, 0);
                $endAt = $startAt->copy()->addMinutes($service->duration_minutes);

                $completed = Booking::create([
                    'booking_code' => 'SHB-2026-' . (1001 + $idx * 2),
                    'salon_id' => $salon->id,
                    'customer_id' => $idx % 2 === 0 ? $customer1->id : $customer2->id,
                    'worker_id' => $worker->id,
                    'booking_date' => $startAt->toDateString(),
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                    'total_duration_minutes' => $service->duration_minutes,
                    'subtotal_inr' => $price,
                    'discount_inr' => 0,
                    'tax_inr' => $tax,
                    'total_amount_inr' => $total,
                    'paid_amount_inr' => $total,
                    'payment_method' => 'razorpay_full',
                    'payment_status' => 'paid',
                    'status' => 'completed',
                    'booking_source' => 'qr',
                    'qr_code_id' => $qr->id,
                ]);

                BookingService::create([
                    'booking_id' => $completed->id,
                    'salon_service_id' => $service->id,
                    'worker_id' => $worker->id,
                    'service_name_en' => $service->name_en,
                    'service_name_hi' => $service->name_hi,
                    'price_inr' => $price,
                    'duration_minutes' => $service->duration_minutes,
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                ]);

                BookingStatusHistory::create([
                    'booking_id' => $completed->id,
                    'changed_by' => $salon->owner_id,
                    'from_status' => 'confirmed',
                    'to_status' => 'completed',
                    'note' => 'Service completed cleanly',
                ]);

                Payment::create([
                    'booking_id' => $completed->id,
                    'gateway' => 'razorpay',
                    'gateway_order_id' => 'order_' . Str::random(10),
                    'gateway_payment_id' => 'pay_' . Str::random(10),
                    'amount_inr' => $total,
                    'status' => 'paid',
                ]);

                $comm = (int) round($total * ($salon->commission_rate_pct / 100));
                VendorEarning::create([
                    'salon_id' => $salon->id,
                    'booking_id' => $completed->id,
                    'gross_amount_inr' => $total,
                    'commission_rate_pct' => $salon->commission_rate_pct,
                    'commission_amount_inr' => $comm,
                    'net_earning_inr' => $total - $comm,
                    'status' => 'available',
                ]);

                Review::create([
                    'booking_id' => $completed->id,
                    'customer_id' => $completed->customer_id,
                    'salon_id' => $salon->id,
                    'worker_id' => $worker->id,
                    'salon_rating' => 5,
                    'worker_rating' => 5,
                    'comment' => $idx % 2 === 0
                        ? 'Immaculate studio ambiance and very attentive stylist. Zero wait time!'
                        : 'बहुत ही शानदार अनुभव और साफ-सुथरा सैलून। समय पर सेवा मिली।',
                    'status' => 'published',
                ]);

                // QR Scans (including converted)
                SalonQrScan::create([
                    'salon_id' => $salon->id,
                    'qr_code_id' => $qr->id,
                    'session_token' => Str::random(24),
                    'device_type' => 'mobile',
                    'converted_booking_id' => $completed->id,
                    'scanned_at' => $startAt->copy()->subHours(3),
                ]);
                for ($s = 0; $s < 4; $s++) {
                    SalonQrScan::create([
                        'salon_id' => $salon->id,
                        'qr_code_id' => $qr->id,
                        'session_token' => Str::random(24),
                        'device_type' => $s % 2 === 0 ? 'mobile' : 'desktop',
                        'scanned_at' => now()->subDays($s),
                    ]);
                }

                // Upcoming booking for today/tomorrow
                $upStart = now()->addDay()->setTime(15 + $idx, 0);
                $upEnd = $upStart->copy()->addMinutes($service->duration_minutes);
                $upcoming = Booking::create([
                    'booking_code' => 'SHB-2026-' . (1002 + $idx * 2),
                    'salon_id' => $salon->id,
                    'customer_id' => $customer1->id,
                    'worker_id' => $worker->id,
                    'booking_date' => $upStart->toDateString(),
                    'start_at' => $upStart,
                    'end_at' => $upEnd,
                    'total_duration_minutes' => $service->duration_minutes,
                    'subtotal_inr' => $price,
                    'discount_inr' => 0,
                    'tax_inr' => $tax,
                    'total_amount_inr' => $total,
                    'paid_amount_inr' => 0,
                    'payment_method' => 'pay_at_salon',
                    'payment_status' => 'pending',
                    'status' => 'confirmed',
                    'booking_source' => 'website',
                ]);

                BookingService::create([
                    'booking_id' => $upcoming->id,
                    'salon_service_id' => $service->id,
                    'worker_id' => $worker->id,
                    'service_name_en' => $service->name_en,
                    'service_name_hi' => $service->name_hi,
                    'price_inr' => $price,
                    'duration_minutes' => $service->duration_minutes,
                    'start_at' => $upStart,
                    'end_at' => $upEnd,
                ]);

                $salon->update([
                    'avg_rating' => 4.9 - ($idx * 0.1),
                    'total_reviews' => 1,
                    'total_bookings' => 2,
                ]);
            }
        }

        // 8. CMS Pages & FAQs
        CmsPage::updateOrCreate(['slug' => 'about-us'], [
            'title_en' => 'About SalonHub',
            'title_hi' => 'सैलूनहब के बारे में',
            'content_en' => 'SalonHub connects discerning customers with verified salons, transparent pricing, and real-time stylist booking across India.',
            'content_hi' => 'सैलूनहब ग्राहकों को सत्यापित सैलून, पारदर्शी कीमतों और रियल-टाइम स्टाइलिस्ट बुकिंग से जोड़ता है।',
        ]);
        CmsPage::updateOrCreate(['slug' => 'privacy-policy'], [
            'title_en' => 'Privacy Policy',
            'title_hi' => 'गोपनीयता नीति',
            'content_en' => 'Your location and booking details are used strictly to deliver nearby discovery and confirmed salon appointments.',
            'content_hi' => 'आपका स्थान और बुकिंग विवरण केवल नज़दीकी सैलून खोजने और अपॉइंटमेंट कन्फर्म करने के लिए उपयोग किए जाते हैं।',
        ]);

        Faq::updateOrCreate(['question_en' => 'How does QR code salon booking work?'], [
            'question_hi' => 'QR कोड सैलून बुकिंग कैसे काम करती है?',
            'answer_en' => 'Scan any salon’s counter QR stand with your phone camera to open their live service menu and book an instant slot without downloading an app.',
            'answer_hi' => 'किसी भी सैलून के काउंटर QR कोड को अपने फ़ोन कैमरे से स्कैन करें और बिना ऐप डाउनलोड किए तुरंत स्लॉट बुक करें।',
            'sort_order' => 1,
        ]);
        Faq::updateOrCreate(['question_en' => 'Can I reschedule or cancel my appointment?'], [
            'question_hi' => 'क्या मैं अपनी बुकिंग रीशेड्यूल या रद्द कर सकता हूँ?',
            'answer_en' => 'Yes, you can reschedule or cancel directly from your Customer Dashboard up to 2 hours before your slot.',
            'answer_hi' => 'हाँ, आप अपने ग्राहक डैशबोर्ड से स्लॉट से 2 घंटे पहले तक बुकिंग रीशेड्यूल या रद्द कर सकते हैं।',
            'sort_order' => 2,
        ]);
    }
}
