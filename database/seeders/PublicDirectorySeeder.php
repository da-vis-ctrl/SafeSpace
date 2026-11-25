<?php

namespace Database\Seeders;

use App\Models\WellnessResource;
use Illuminate\Database\Seeder;

/**
 * REAL public helplines, hospitals and public clinics for Kenya (not demo data: is_seed stays false).
 *
 * Every entry names the public page it was checked against and the date. Nothing here is invented: where a phone
 * number, address or opening time could not be confirmed it is left empty rather than guessed.
 *
 * NEEDS CONFIRMATION (counselling office, Gate C): numbers and hours change. Re-check them before the pilot and
 * whenever an entry is older than a few months. Admins can edit or switch off any entry under Admin > Help entries.
 *
 * Safe to run again at any time (it updates by title). On a live server use:
 *     php artisan db:seed --class=PublicDirectorySeeder --force
 * Run the app's tests after changing this list.
 */
class PublicDirectorySeeder extends Seeder
{
    public const CHECKED_ON = '2026-11-22';

    public function run(): void
    {
        $directory = 'https://findahelpline.com/countries/ke';

        $entries = [
            // ---- Helplines (also shown on the "Get help now" page) ----------------------------------------------
            [
                'title' => 'Emergency services (police, ambulance, fire)',
                'category' => 'emergency', 'service_type' => 'helpline', 'show_in_crisis_panel' => true,
                'description' => 'For danger right now. 999 is the main number; 112 also works.',
                'phone' => '999', 'opening_hours' => '24 hours, every day',
                'source_url' => 'https://standardmedia.co.ke/ureport/story/2001257538/emergency-lines-for-kenya',
            ],
            [
                'title' => 'Kenya Red Cross counselling line',
                'category' => 'counselling', 'service_type' => 'helpline', 'show_in_crisis_panel' => true,
                'description' => 'Toll-free emotional support and psychosocial first aid, nationwide.',
                'phone' => '1199', 'opening_hours' => '24 hours, every day',
                'source_url' => 'https://kenya.unfpa.org/en/node/136613',
            ],
            [
                'title' => 'Befrienders Kenya',
                'category' => 'counselling', 'service_type' => 'helpline', 'show_in_crisis_panel' => true,
                'description' => 'Free, confidential emotional support for anyone in distress or thinking about suicide. Call, text or WhatsApp.',
                'phone' => '+254 722 178 177', 'whatsapp' => '+254 722 178 177', 'opening_hours' => 'Weekdays, 9am to 5pm',
                'source_url' => 'https://befrienders.org/find-support-now/befrienders-kenya/',
            ],
            [
                'title' => 'National Child Helpline (116)',
                'category' => 'counselling', 'service_type' => 'helpline', 'show_in_crisis_panel' => false,
                'description' => 'Free, confidential support for children and young people.',
                'phone' => '116', 'opening_hours' => '24 hours, every day',
                'source_url' => $directory,
            ],
            [
                'title' => 'NACADA alcohol and drug helpline',
                'category' => 'counselling', 'service_type' => 'helpline', 'show_in_crisis_panel' => false,
                'description' => 'Free telephone counselling and referral for alcohol and drug problems.',
                'phone' => '1192', 'opening_hours' => '24 hours, every day',
                'source_url' => $directory,
            ],
            [
                'title' => 'Gender violence helpline (1195)',
                'category' => 'counselling', 'service_type' => 'helpline', 'show_in_crisis_panel' => false,
                'description' => 'National helpline for people affected by gender-based violence, run by Healthcare Assistance Kenya.',
                'phone' => '1195',
                'source_url' => 'https://kenya.unfpa.org/en/node/77252',
            ],

            // ---- Hospitals and public clinics --------------------------------------------------------------------
            [
                'title' => 'Mathari National Teaching and Referral Hospital',
                'category' => 'counselling', 'service_type' => 'hospital',
                'description' => 'Kenya\'s national mental health hospital, with an outpatient clinic. Call the enquiries line to arrange an appointment. This is not a crisis line.',
                'phone' => '+254 20 2337694', 'address' => 'Thika Road, Nairobi', 'latitude' => -1.259229, 'longitude' => 36.845459,
                'opening_hours' => 'Outpatient clinic, Monday to Friday',
                'source_url' => 'https://www.therapyroute.com/directory/kenya/nairobi/teen-psychologist',
            ],
            [
                'title' => 'Kenyatta National Hospital',
                'category' => 'counselling', 'service_type' => 'hospital',
                'description' => 'National referral hospital in Nairobi.',
                'address' => 'Hospital Road, off Ngong Road, Nairobi',
                'source_url' => 'https://www.kenyans.co.ke/news/38871-list-contacts-everyone-should-have-kenya',
            ],
            [
                'title' => 'Thika Level 5 Hospital',
                'category' => 'counselling', 'service_type' => 'hospital',
                'description' => 'Public referral hospital in Thika, Kiambu County.',
                'address' => 'Thika Level 5 Hospital, Thika, Kiambu County',
                'source_url' => 'https://ir-library.ku.ac.ke/handle/123456789/22745',
            ],
            [
                'title' => 'Mama Lucy Kibaki Hospital: counselling and mental wellness',
                'category' => 'counselling', 'service_type' => 'therapy',
                'description' => 'Public hospital listed as offering free psychotherapy, counselling and mental wellness services in Nairobi.',
                'address' => 'Mama Lucy Kibaki Hospital, Nairobi', 'opening_hours' => 'Monday to Friday (check before you go)',
                'source_url' => 'https://www.standardmedia.co.ke/health/amp/mental-health/article/2001458686/30-centres-that-offer-free-mental-health-services-in-nairobi',
            ],
            [
                'title' => 'Mutuini Hospital: psychotherapy and counselling',
                'category' => 'counselling', 'service_type' => 'therapy',
                'description' => 'Public hospital listed as offering free psychotherapy and counselling in Nairobi.',
                'address' => 'Mutuini Hospital, Kikuyu', 'opening_hours' => 'Monday, Tuesday and Thursday (check before you go)',
                'source_url' => 'https://www.standardmedia.co.ke/health/amp/mental-health/article/2001458686/30-centres-that-offer-free-mental-health-services-in-nairobi',
            ],
            [
                'title' => 'Mbagathi Hospital: psychiatric clinic',
                'category' => 'counselling', 'service_type' => 'clinic',
                'description' => 'Public hospital listed as offering a free psychiatric clinic in Nairobi.',
                'address' => 'Mbagathi Hospital, Lang\'ata, Nairobi', 'opening_hours' => 'Tuesday and Thursday (check before you go)',
                'source_url' => 'https://www.standardmedia.co.ke/health/amp/mental-health/article/2001458686/30-centres-that-offer-free-mental-health-services-in-nairobi',
            ],
        ];

        foreach ($entries as $position => $entry) {
            $resource = WellnessResource::firstOrNew(['title' => $entry['title']]);
            $resource->forceFill($entry + [
                'show_in_crisis_panel' => false,
                'is_verified' => true,                 // cleared for display: checked against the public source named on the entry
                'verified_at' => $resource->verified_at ?? now(),
                'is_active' => $resource->exists ? $resource->is_active : true,   // an admin who switched one off keeps it off
                'listing_basis' => 'public',
                'last_checked_on' => self::CHECKED_ON,
                'sort_order' => $position + 1,
                'is_seed' => false,
            ])->save();
        }

        \App\Support\OfflineKit::build();   // keep the offline safety kit in step with the list
    }
}
