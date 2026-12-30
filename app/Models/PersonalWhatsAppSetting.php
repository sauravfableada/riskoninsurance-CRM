<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PersonalWhatsAppSetting extends Model
{
    protected $table = 'personal_whatsapp_settings';

    public const SEND_API = 'api';
    public const SEND_PERSONAL = 'personal';

    public const DEFAULT_TEMPLATE = "Greetings from {Firm_Name}\nWe are pleased to have you as a valuable customer. Please find the details of your transaction.\n\n{Transaction_Type} :\nInvoice Amount: {Invoice_Amount}\nBalance: {Transaction_Balance}\n\nThanks for doing business with us.\nRegards,\n{Firm_Name}";


    public const NOTIFICATION_TEMPLATES = [
        'lead' => "Hello {Staff_Name},\nA lead has been assigned to you.\nName: {Lead_Name}\nPhone: {Lead_Phone}\nEmail: {Lead_Email}\nSource: {Lead_Source}\n- {Firm_Name}",
        'followup' => "Hello {Staff_Name},\nA follow-up has been scheduled for you.\nLead/Client: {Client_Name}\nDate: {Followup_Date}\nNotes: {Notes}\n- {Firm_Name}",
        'meeting' => "Hello {Staff_Name},\nA meeting has been scheduled for you.\nTitle: {Title}\nDate/Time: {Meeting_Date}\nLocation: {Location}\n- {Firm_Name}",
        'task' => "Hello {Staff_Name},\nA task has been assigned to you.\nTask: {Task_Title}\nDue Date: {Due_Date}\n- {Firm_Name}",
    ];

    public function notificationTemplate(string $event): string
    {
        return $this->{"{$event}_template"} ?: self::NOTIFICATION_TEMPLATES[$event];
    }

    public function notificationSettings(): array
    {
        $settings = ['document_enabled' => $this->document_enabled ?? true];
        foreach (self::NOTIFICATION_TEMPLATES as $event => $default) {
            $settings["{$event}_enabled"] = (bool) $this->{"{$event}_enabled"};
            $settings["{$event}_template"] = $this->notificationTemplate($event);
        }

        return $settings;
    }

    public static function notificationRules(): array
    {
        $rules = ['document_enabled' => 'sometimes|boolean'];
        foreach (self::NOTIFICATION_TEMPLATES as $event => $default) {
            $rules["{$event}_enabled"] = 'sometimes|boolean';
            $rules["{$event}_template"] = 'nullable|string|max:4000';
        }

        return $rules;
    }

    protected $fillable = [
        'document_enabled',
        'lead_enabled',
        'lead_template',
        'followup_enabled',
        'followup_template',
        'meeting_enabled',
        'meeting_template',
        'task_enabled',
        'task_template',
        'branch_id',
        'send_method',
        'instance_id',
        'api_token',
        'api_url',
        'media_url',
        'connected_phone',
        'message_template',
        'send_to_party',
        'copy_to_self',
        'attach_pdf',
    ];

    protected $hidden = [
        'api_token',
    ];

    protected $casts = [
        'document_enabled' => 'boolean',
        'lead_enabled' => 'boolean',
        'followup_enabled' => 'boolean',
        'meeting_enabled' => 'boolean',
        'task_enabled' => 'boolean',
        'send_to_party' => 'boolean',
        'copy_to_self' => 'boolean',
        'attach_pdf' => 'boolean',
    ];

    public static function ensureTable(): void
    {
        if (Schema::hasTable('personal_whatsapp_settings')) {
            return;
        }

        try {
            Schema::create('personal_whatsapp_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->unique();
                $table->string('send_method', 20)->default('api');
                $table->string('instance_id')->nullable();
                $table->text('api_token')->nullable();
                $table->string('api_url')->nullable();
                $table->string('media_url')->nullable();
                $table->string('connected_phone')->nullable();
                $table->text('message_template')->nullable();
                $table->boolean('send_to_party')->default(true);
                $table->boolean('copy_to_self')->default(false);
                $table->boolean('attach_pdf')->default(true);
                $table->timestamps();
            });
        } catch (\Throwable $e) {
            Log::error('Could not create personal_whatsapp_settings table', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function isPersonalSelected(): bool
    {
        return ($this->send_method ?: self::SEND_API) === self::SEND_PERSONAL;
    }

    public function hasCredentials(): bool
    {
        return ! empty($this->instance_id) || ! empty($this->api_token);
    }

    public function sessionId(): string
    {
        if (! empty($this->instance_id) && str_starts_with((string) $this->instance_id, 'wa_sess_')) {
            return (string) $this->instance_id;
        }

        return 'wa_sess_main_crm_'.(int) $this->branch_id;
    }

    public function templateText(): string
    {
        $text = trim((string) $this->message_template);

        return $text !== '' ? $this->message_template : self::DEFAULT_TEMPLATE;
    }
}
