<?php

namespace Tests\Feature;

use App\Models\ClearanceRequest;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_switches_to_arabic_right_to_left(): void
    {
        $this->get('/login')->assertSee('dir="ltr"', false)->assertSee('العربية');

        $this->get('/locale/ar')->assertRedirect();
        $this->get('/login')->assertSee('dir="rtl"', false)->assertSee('تسجيل الدخول')->assertSee('app-rtl', false);
    }

    public function test_signed_in_choice_is_saved_on_the_user(): void
    {
        $admin = $this->userWithRoles(Access::ROLE_ADMIN);

        $this->actingAs($admin)->get('/locale/ar');
        $this->assertSame('ar', $admin->fresh()->locale);
        $this->actingAs($admin->fresh())->get('/dashboard')->assertSee('لوحة التحكم')->assertSee('إجمالي الطلبات');

        $this->actingAs($admin->fresh())->get('/locale/en');
        $this->actingAs($admin->fresh())->get('/dashboard')->assertSee('Total Requests');
    }

    public function test_unknown_languages_are_refused(): void
    {
        $this->get('/locale/fr')->assertNotFound();
    }

    public function test_email_uses_the_recipients_language(): void
    {
        $user = User::factory()->create(['locale' => 'ar']);
        $this->assertSame('ar', $user->preferredLocale());
        $this->assertSame(config('app.locale'), User::factory()->create()->preferredLocale());

        $request = new ClearanceRequest(['request_number' => 'CLR-2026-00009', 'employee_name' => 'Ahmed', 'employee_code' => 'E1', 'clearance_reason' => 'resignation']);
        $n = new WorkflowNotification('approval_needed', 'Approval needed: :number', 'The clearance request for :employee is waiting for your approval as reporting manager.', ['number' => 'CLR-2026-00009', 'employee' => 'Ahmed'], 'http://localhost/x', 'Review and approve', $request);

        app()->setLocale('ar');
        $mail = $n->toMail($user);
        $this->assertSame('مطلوب موافقتك: CLR-2026-00009', $mail->subject);
        $this->assertSame('مراجعة واعتماد', $mail->actionText);
    }

    public function test_every_text_in_the_code_has_an_arabic_translation(): void
    {
        $arabic = json_decode(file_get_contents(lang_path('ar.json')), true);
        $missing = [];

        $files = array_merge(
            glob(app_path('{,*/,*/*/,*/*/*/}*.php'), GLOB_BRACE),
            glob(resource_path('views/{,*/,*/*/,*/*/*/}*.blade.php'), GLOB_BRACE),
        );

        foreach ($files as $file) {
            preg_match_all("/(?:__|trans_choice)\\(\\s*'((?:\\\\'|[^'])*)'/", file_get_contents($file), $m);
            foreach ($m[1] as $key) {
                $key = str_replace("\\'", "'", $key);
                if (! array_key_exists($key, $arabic)) {
                    $missing[] = basename($file).': '.$key;
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)));
    }
}
