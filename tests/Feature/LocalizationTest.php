<?php

namespace Tests\Feature;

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

    public function test_bell_notifications_follow_the_readers_language(): void
    {
        $data = ['title' => 'Approval needed: :number', 'params' => ['number' => 'CLR-2026-00009', 'department' => 'IT Department', 'department_ar' => 'إدارة تقنية المعلومات']];

        $this->assertSame('Approval needed: CLR-2026-00009', WorkflowNotification::text($data, 'title'));
        app()->setLocale('ar');
        $this->assertSame('مطلوب موافقتك: CLR-2026-00009', WorkflowNotification::text($data, 'title'));
        $this->assertSame('إدارة تقنية المعلومات', WorkflowNotification::localize($data['params'])['department']);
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
