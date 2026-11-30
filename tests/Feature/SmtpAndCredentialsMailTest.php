<?php

namespace Tests\Feature;

use App\Jobs\SendAccountCredentialsEmailJob;
use App\Mail\AccountCredentialsMail;
use App\Models\User;
use App\Services\MailService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SmtpAndCredentialsMailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'mail.default' => 'smtp',
        ]);

        $this->createSchema();
        $this->withoutMiddleware(\App\Http\Middleware\CheckSubscriptionNotExpired::class);
    }

    private function createSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('type')->default('staff');
            $table->integer('role')->default(5);
            $table->string('password');
            $table->string('phone')->nullable();
            $table->string('country_code')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('whatsapp_country_code')->nullable();
            $table->string('address')->nullable();
            $table->string('designation')->nullable();
            $table->string('avatar_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('modified_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });

        Schema::create('users_permission', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('module_id');
            $table->boolean('view')->default(false);
            $table->boolean('create')->default(false);
            $table->boolean('edit')->default(false);
            $table->boolean('delete')->default(false);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->nullable();
            $table->string('type')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('modified_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->text('notification_text');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        Schema::create('user_logs', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('action')->nullable();
            $table->text('message')->nullable();
            $table->unsignedBigInteger('actioned_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
    }

    private function createAdmin(): User
    {
        $adminRole = Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'staff', 'guard_name' => 'web']);

        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@riskon.test',
            'type' => 'admin',
            'role' => 1,
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $admin->assignRole($adminRole);

        return $admin;
    }

    public function test_verify_connection_logs_failure_when_smtp_host_missing(): void
    {
        Config::set('mail.mailers.smtp.host', '');
        Log::spy();

        $result = app(MailService::class)->verifyConnection('smtp');

        $this->assertFalse($result['ok']);
        $this->assertNotEmpty($result['error']);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_credentials_mailable_renders_html_and_plain_text(): void
    {
        $mailable = new AccountCredentialsMail(
            userName: 'Rajan Chouhan',
            userEmail: 'rajan@riskon.test',
            userPhone: '+919876543210',
            plainPassword: 'TempPass@123',
            roleLabel: 'Team Member',
            loginUrl: 'https://crm.riskon.test/login',
            supportEmail: 'support@riskon.test'
        );

        $html = $mailable->render();
        $text = view('emails.account-credentials-text', [
            'userName' => 'Rajan Chouhan',
            'userEmail' => 'rajan@riskon.test',
            'userPhone' => '+919876543210',
            'plainPassword' => 'TempPass@123',
            'roleLabel' => 'Team Member',
            'loginUrl' => 'https://crm.riskon.test/login',
            'supportEmail' => 'support@riskon.test',
        ])->render();

        $this->assertStringContainsString('Rajan Chouhan', $html);
        $this->assertStringContainsString('rajan@riskon.test', $html);
        $this->assertStringContainsString('+919876543210', $html);
        $this->assertStringContainsString('TempPass@123', $html);
        $this->assertStringContainsString('Team Member', $html);
        $this->assertStringContainsString('Login to Riskon', $html);
        $this->assertStringContainsString('https://crm.riskon.test/login', $html);
        $this->assertStringContainsString('change this temporary password', $html);

        $this->assertStringContainsString('TempPass@123', $text);
        $this->assertStringContainsString('https://crm.riskon.test/login', $text);
    }

    public function test_creating_team_member_dispatches_credentials_email_job(): void
    {
        Bus::fake();
        $admin = $this->createAdmin();

        $res = $this->actingAs($admin)->postJson('/team-members/store', [
            'first_name' => 'Amit',
            'last_name' => 'Patel',
            'email' => 'amit@riskon.test',
            'password' => 'Secret@123',
            'country_code' => '+91',
            'mobile' => '9876543210',
            'status' => 'Active',
        ]);

        $res->assertStatus(200)->assertJsonPath('status', true);

        Bus::assertDispatched(SendAccountCredentialsEmailJob::class, function (SendAccountCredentialsEmailJob $job) {
            return $job->toEmail === 'amit@riskon.test'
                && $job->mailable->plainPassword === 'Secret@123'
                && $job->mailable->roleLabel === 'Team Member';
        });
    }

    public function test_creating_agent_dispatches_credentials_email_and_does_not_fail_on_mail_error(): void
    {
        $admin = $this->createAdmin();

        $limitMock = $this->mock(\App\Services\SubscriptionStaffLimitService::class);
        $limitMock->shouldReceive('subAgentReachedForUser')->andReturn(null);

        $mailMock = $this->mock(MailService::class);
        $mailMock->shouldReceive('sendAccountCredentialsEmail')
            ->once()
            ->andReturn([
                'dispatched' => false,
                'warning' => 'Account created, but the credentials email could not be queued. Please share login details manually.',
            ]);

        $res = $this->actingAs($admin)->postJson('/api/users', [
            'name' => 'Agent One',
            'email' => 'agent1@riskon.test',
            'password' => 'Agent@1234',
            'country_code' => '+91',
            'phone' => '9123456789',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('warning', 'Account created, but the credentials email could not be queued. Please share login details manually.');

        $this->assertDatabaseHas('users', [
            'email' => 'agent1@riskon.test',
            'type' => 'sub_agents',
        ]);
    }
}
