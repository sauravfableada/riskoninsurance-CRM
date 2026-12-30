<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappEventAutomation extends Model
{
    protected $guarded = [];
    protected $casts = ['is_enabled' => 'boolean', 'personal_enabled' => 'boolean', 'meta_enabled' => 'boolean'];

    public const EVENTS = [
        'policy_created' => 'Policy created (client + PDF)',
        'policy_expiring' => 'Daily policy expiry reminder (10 to 1 days left)',
        'followup_created' => 'Follow-up created (client + staff, sub-agent and admins)',
        'meeting_created' => 'Meeting created (client + staff, sub-agent and admins)',
        'birthday' => 'Client birthday',
        'anniversary' => 'Client anniversary',
    ];

    public static function defaults(string $key): array
    {
        return match ($key) {
            'policy_created' => ["Dear {client_name},\nYour insurance policy has been issued successfully.\nPolicy number: {policy_number}\nPolicy type: {policy_type}\nInsurance company: {insurance_company}\nPremium: ₹{premium_amount}\nCoverage starts: {start_date}\nExpiry date: {expiry_date}\nThe policy PDF is attached for your records. Please keep it for future reference.\nFor help with your policy, reply to this message or contact {company_name}.\nRegards,\n{company_name}.", 'Policy Created'],
            'policy_expiring' => ["Dear {client_name},\nPolicy renewal reminder: your {policy_type} policy {policy_number} with {insurance_company} expires in {days_remaining_text}, on {expiry_date}.\nPremium: ₹{premium_amount}\nPlease contact {company_name} today to review your renewal options and keep your coverage continuous. Reply to this message or call our office for assistance.\nRegards,\n{company_name}.", 'Policy Expiry Reminder'],
            'followup_created' => ["Dear {client_name},\nA follow-up has been scheduled for you.\nDate and time: {date}\nPurpose: {purpose}\nNotes: {notes}\nPriority: {priority}\nStatus: {status}\nAssigned team member: {staff_name}\nPlease reply here if you need to reschedule.\nRegards,\n{company_name}.", 'Follow-up Created'],
            'meeting_created' => ["Dear {client_name},\nYour meeting has been scheduled. Please keep these details handy.\nMeeting: {title}\nDate and time: {date}\nMeeting type: {meeting_type}\nLocation or meeting link: {location}\nAgenda: {agenda}\nStatus: {status}\nAssigned team member: {staff_name}\nPlease reply here if you need to reschedule.\nRegards,\n{company_name}.", 'Meeting Scheduled'],
            'birthday' => ["Dear {client_name},\nWishing you a very happy birthday! May the year ahead bring you happiness, good health, and success.\nWarm wishes,\n{company_name}\n{occasion_date}", 'Birthday Wish'],
            default => ["Dear {client_name},\nWishing you a very happy anniversary! May the year ahead bring you happiness and many wonderful moments.\nWarm wishes,\n{company_name}\n{occasion_date}", 'Anniversary Wish'],
        };
    }

    public static function teamDefaults(string $key): array
    {
        return match ($key) {
            'followup_created' => ["Dear {recipient_name},\nA follow-up has been scheduled for your client/lead {client_name}.\nDate and time: {date}\nPurpose: {purpose}\nNotes: {notes}\nPriority: {priority}\nStatus: {status}\nRecipient role: {recipient_role}\nPlease coordinate with the client and update the CRM after the follow-up.\nRegards,\n{company_name}.", 'Follow-up Team Alert'],
            'meeting_created' => ["Dear {recipient_name},\nA meeting has been scheduled for your client/lead {client_name}.\nMeeting: {title}\nDate and time: {date}\nMeeting type: {meeting_type}\nLocation or meeting link: {location}\nAgenda: {agenda}\nStatus: {status}\nRecipient role: {recipient_role}\nPlease coordinate with the client and update the CRM if anything changes.\nRegards,\n{company_name}.", 'Meeting Team Alert'],
            default => self::defaults($key),
        };
    }

    public static function placeholders(string $key): array
    {
        return match ($key) {
            'policy_created' => ['client_name', 'policy_number', 'policy_type', 'insurance_company', 'premium_amount', 'start_date', 'expiry_date', 'company_name'],
            'policy_expiring' => ['client_name', 'policy_type', 'policy_number', 'insurance_company', 'days_remaining_text', 'expiry_date', 'premium_amount', 'company_name'],
            'followup_created' => ['client_name', 'date', 'purpose', 'notes', 'priority', 'status', 'staff_name', 'company_name'],
            'meeting_created' => ['client_name', 'title', 'date', 'meeting_type', 'location', 'agenda', 'status', 'staff_name', 'company_name'],
            'birthday', 'anniversary' => ['client_name', 'occasion_date', 'company_name'],
            default => [],
        };
    }

    public static function teamPlaceholders(string $key): array
    {
        return match ($key) {
            'followup_created' => ['recipient_name', 'recipient_role', 'client_name', 'date', 'purpose', 'notes', 'priority', 'status', 'company_name'],
            'meeting_created' => ['recipient_name', 'recipient_role', 'client_name', 'title', 'date', 'meeting_type', 'location', 'agenda', 'status', 'company_name'],
            default => self::placeholders($key),
        };
    }
}
