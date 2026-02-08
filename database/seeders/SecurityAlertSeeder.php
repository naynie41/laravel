<?php

namespace Database\Seeders;

use App\Models\SecurityAlert;
use App\Models\State;
use App\Models\Lga;
use App\Models\User;
use Illuminate\Database\Seeder;
use Faker\Factory as Faker;

class SecurityAlertSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create();
        
        // Get admin or coordinator users for created_by
        $adminUsers = User::whereIn('role', ['super_admin', 'coordinator'])->get();
        if ($adminUsers->isEmpty()) {
            $adminUsers = User::take(1)->get();
        }
        
        // Get available states and LGAs
        $states = State::all();
        $lgas = Lga::all();
        
        if ($states->isEmpty() || $lgas->isEmpty()) {
            $this->command->warn('No states or LGAs found. Please run StateSeeder and LgaSeeder first.');
            return;
        }

        // Alert types (6 types, distributed evenly: 3, 3, 2, 2, 3, 2)
        $alertTypes = [
            'movement_restriction', 'movement_restriction', 'movement_restriction',
            'patrol_update', 'patrol_update', 'patrol_update',
            'security_downgrade', 'security_downgrade',
            'security_upgrade', 'security_upgrade',
            'field_advisory', 'field_advisory', 'field_advisory',
            'incident_report', 'incident_report',
        ];

        // Severity distribution: 30% low (5), 40% medium (6), 20% high (3), 10% critical (1)
        $severities = [
            'low', 'low', 'low', 'low', 'low',
            'medium', 'medium', 'medium', 'medium', 'medium', 'medium',
            'high', 'high', 'high',
            'critical',
        ];

        // Status distribution: 80% active (12), 15% resolved (2), 5% expired (1)
        $statuses = [
            'active', 'active', 'active', 'active', 'active', 'active', 'active', 'active', 'active', 'active', 'active', 'active',
            'resolved', 'resolved',
            'expired',
        ];

        // Sources
        $sources = ['UNDSS', 'Field Team', 'Partner Report', 'UNDSS', 'Field Team', 'Partner Report', 'UNDSS', 'Field Team', 'Partner Report', 'UNDSS', 'Field Team', 'Partner Report', 'UNDSS', 'Field Team', 'Partner Report'];

        // Realistic alert titles based on type (adapted for Zamfara State LGAs)
        $alertTitles = [
            'movement_restriction' => [
                'Movement Restriction Imposed on Gusau–Anka Road',
                'Temporary Road Closure: Talata Mafara to Maradun Route',
                'Restricted Movement in Shinkafi LGA Due to Security Concerns',
            ],
            'patrol_update' => [
                'Security Patrol Update: Increased Presence in Tsafe LGA',
                'UN Patrol Schedule Update for Zamfara State',
                'Enhanced Security Patrols in High-Risk Areas',
            ],
            'security_downgrade' => [
                'Security Level Downgraded in Maru Area',
                'Reduced Security Presence in Zurmi LGA',
                'Security Downgrade: Bukkuyum Region',
            ],
            'security_upgrade' => [
                'Security Level Upgraded in Gusau Metropolitan Area',
                'Enhanced Security Measures in Gummi LGA',
                'Security Upgrade: Bakura Area',
            ],
            'field_advisory' => [
                'Field Advisory: Exercise Caution in Remote Areas',
                'Security Advisory for Humanitarian Operations',
                'Field Safety Advisory: Zamfara State Operations',
            ],
            'incident_report' => [
                'Security Incident Reported in Kaura Namoda LGA',
                'Incident Report: Security Breach in Birnin Magaji',
                'Security Incident: Bungudu Area',
            ],
        ];

        // Shuffle arrays for randomness
        shuffle($alertTypes);
        shuffle($severities);
        shuffle($statuses);
        shuffle($sources);

        // Create 15 alerts
        for ($i = 0; $i < 15; $i++) {
            $alertType = $alertTypes[$i];
            $severity = $severities[$i];
            $status = $statuses[$i];
            $source = $sources[$i];
            
            // Get random alert date in last 2 months
            $alertDate = $faker->dateTimeBetween('-2 months', 'now');
            
            // Set expiry date based on status and severity
            $expiryDate = null;
            if ($status === 'active') {
                // Active alerts: expiry 1-30 days from alert date
                $expiryDate = $faker->dateTimeBetween($alertDate, '+30 days');
            } elseif ($status === 'expired') {
                // Expired alerts: expiry in the past
                $expiryDate = $faker->dateTimeBetween($alertDate, '-1 day');
            }
            
            // Select random states (1-3 states)
            $selectedStates = $states->random($faker->numberBetween(1, min(3, $states->count())));
            $affectedStates = $selectedStates->pluck('id')->toArray();
            
            // Select random LGAs from selected states (2-5 LGAs)
            $availableLgas = $lgas->whereIn('state_id', $affectedStates);
            if ($availableLgas->isEmpty()) {
                $availableLgas = $lgas->take(5); // Fallback to any LGAs if none match
            }
            $lgaCount = min($faker->numberBetween(2, 5), $availableLgas->count());
            $selectedLgas = $availableLgas->random($lgaCount);
            $affectedLgas = $selectedLgas->pluck('id')->toArray();
            
            // Get title based on alert type
            $titleOptions = $alertTitles[$alertType];
            $title = $titleOptions[array_rand($titleOptions)];
            
            // Generate description using Faker
            $description = $this->generateDescription($faker, $alertType, $severity);
            
            // Generate recommendations
            $recommendations = $this->generateRecommendations($faker, $alertType, $severity);
            
            // For critical alerts, include contact person and phone
            $contactPerson = null;
            $contactPhone = null;
            if ($severity === 'critical') {
                $contactPerson = $faker->name();
                $contactPhone = '+234-803-' . $faker->numerify('###-####');
            }
            
            // Get random admin/coordinator user
            $createdBy = $adminUsers->random();
            
            SecurityAlert::create([
                'title' => $title,
                'alert_type' => $alertType,
                'severity' => $severity,
                'description' => $description,
                'alert_date' => $alertDate->format('Y-m-d'),
                'expiry_date' => $expiryDate ? $expiryDate->format('Y-m-d') : null,
                'status' => $status,
                'affected_states' => $affectedStates,
                'affected_lgas' => $affectedLgas,
                'recommendations' => $recommendations,
                'contact_person' => $contactPerson,
                'contact_phone' => $contactPhone,
                'source' => $source,
                'created_by' => $createdBy->id,
            ]);
        }
    }

    /**
     * Generate realistic description based on alert type and severity
     */
    private function generateDescription($faker, $alertType, $severity): string
    {
        $baseDescriptions = [
            'movement_restriction' => [
                'Movement restrictions have been imposed due to ongoing security operations in the area. All humanitarian movements are temporarily suspended until further notice.',
                'Road closures are in effect following security assessments. Alternative routes may be available but require prior authorization.',
                'Temporary movement restrictions are in place to ensure the safety of humanitarian personnel and beneficiaries.',
            ],
            'patrol_update' => [
                'Security patrol schedules have been updated to enhance coverage in high-risk areas. Increased presence expected in the coming days.',
                'UN security patrols have been adjusted to respond to changing security dynamics in the region.',
                'Enhanced patrol activities are being conducted to maintain security and support humanitarian operations.',
            ],
            'security_downgrade' => [
                'Security level has been downgraded following improved conditions in the area. Standard operating procedures apply.',
                'Reduced security presence is now in effect due to stabilized security situation.',
                'Security assessment indicates improved conditions, resulting in downgraded security level.',
            ],
            'security_upgrade' => [
                'Security level has been upgraded due to emerging threats. Enhanced security measures are now in effect.',
                'Increased security presence and additional safety measures have been implemented in response to security concerns.',
                'Security upgrade is in effect following recent security assessments. All personnel should exercise increased caution.',
            ],
            'field_advisory' => [
                'Field advisory issued for humanitarian operations in the area. All field staff should review and adhere to updated security protocols.',
                'Security advisory provides guidance for safe humanitarian operations. Please ensure all team members are briefed.',
                'Field safety advisory contains important information for field operations. Compliance is mandatory for all personnel.',
            ],
            'incident_report' => [
                'Security incident has been reported in the area. Investigation is ongoing and additional information will be provided as available.',
                'Incident report details security-related event. All personnel should remain vigilant and report any suspicious activities.',
                'Security incident has been documented and is under review. Appropriate response measures are being implemented.',
            ],
        ];

        $base = $baseDescriptions[$alertType][array_rand($baseDescriptions[$alertType])];
        
        $severityNotes = [
            'low' => ' The situation is being monitored closely.',
            'medium' => ' Exercise caution and maintain regular communication with security focal points.',
            'high' => ' This is a high-priority security concern. All movements should be coordinated with security teams.',
            'critical' => ' CRITICAL: Immediate attention required. All non-essential movements should be suspended until further notice.',
        ];

        return $base . $severityNotes[$severity];
    }

    /**
     * Generate recommendations based on alert type and severity
     */
    private function generateRecommendations($faker, $alertType, $severity): string
    {
        $recommendations = [
            'movement_restriction' => [
                'Coordinate all movements with security focal points. Use alternative routes where available. Maintain communication during travel.',
                'Obtain necessary clearances before any field movements. Ensure vehicles are in good condition and communication equipment is functional.',
            ],
            'patrol_update' => [
                'Align field activities with updated patrol schedules. Maintain regular contact with security teams.',
                'Coordinate field operations with security patrols to maximize safety and coverage.',
            ],
            'security_downgrade' => [
                'Continue to follow standard security protocols. Maintain situational awareness.',
                'While security has improved, remain vigilant and report any concerns immediately.',
            ],
            'security_upgrade' => [
                'Review and update security plans. Ensure all personnel are briefed on new security measures.',
                'Implement additional safety measures as required. Limit non-essential movements.',
            ],
            'field_advisory' => [
                'Review field advisory with all team members. Ensure compliance with recommended security measures.',
                'Implement advisory recommendations immediately. Update security plans accordingly.',
            ],
            'incident_report' => [
                'Remain vigilant and report any suspicious activities. Follow established incident reporting procedures.',
                'Review incident details and adjust security protocols as necessary. Ensure all personnel are informed.',
            ],
        ];

        $base = $recommendations[$alertType][array_rand($recommendations[$alertType])];
        
        if ($severity === 'critical' || $severity === 'high') {
            $base .= ' Immediate action required. Contact security focal point for further guidance.';
        }

        return $base;
    }
}
