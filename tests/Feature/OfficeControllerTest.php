<?php

namespace Tests\Feature;

use App\Models\Record;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OfficeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_short_login_preserves_intended_destination_and_logout_revokes_access(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.test',
            'password' => Hash::make('test-password'),
        ]);

        $this->get('/tasks')->assertRedirect('/login');
        $this->post('/login', ['email' => 'member', 'password' => 'test-password'])
            ->assertRedirect('/tasks');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/tasks')->assertRedirect('/login');
    }

    public function test_account_changes_cannot_grant_the_current_user_a_new_role(): void
    {
        $user = User::factory()->create(['role' => 'Nhân viên', 'department' => 'Văn phòng']);
        $this->actingAs($user)->get('/users')->assertNotFound();
        $this->get('/settings')->assertOk();
        $this->post('/account', [
            'id' => $user->id,
            'name' => 'Tên mới',
            'email' => $user->email,
            'department' => 'Kế toán',
            'role' => 'Quản trị',
            'password' => '',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('Tên mới', $user->fresh()->name);
        $this->assertSame('Nhân viên', $user->fresh()->role);
        $this->assertSame('Văn phòng', $user->fresh()->department);
        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_administrator_can_create_an_account_and_cannot_duplicate_its_email(): void
    {
        $admin = User::factory()->create(['role' => 'Quản trị']);
        $payload = [
            'name' => 'Cán bộ văn thư',
            'email' => 'clerk@example.test',
            'role' => 'Văn thư',
            'department' => 'Hành chính',
            'password' => 'test-password',
        ];

        $this->actingAs($admin)->post('/account', $payload)->assertSessionHasNoErrors();
        $account = User::whereEmail($payload['email'])->firstOrFail();
        $this->assertSame('Văn thư', $account->role);
        $this->assertTrue(Hash::check($payload['password'], $account->password));
        $this->post('/account', $payload)->assertSessionHasErrors('email');
    }

    public function test_dashboard_search_and_report_share_visibility_and_date_filters(): void
    {
        config(['committee.enabled'=>false]); // Includes confidential legacy records.
        $clerk = User::factory()->create(['role' => 'Văn thư']);
        $viewer = User::factory()->create();
        $leader = User::factory()->create(['role' => 'Lãnh đạo']);
        $this->actingAs($clerk);
        foreach (['Công khai', 'Riêng tư', 'Kỳ trước'] as $index => $title) {
            $this->post(route('in.store'), [
                'title' => $title,
                'symbol' => 'BC-'.$index,
                'sender' => 'Văn phòng',
                'dated' => today()->toDateString(),
                'reviewer' => $leader->id,
                'secret' => $index === 1,
            ])->assertSessionHasNoErrors()->assertRedirect();
        }
        Record::where('symbol', 'BC-2')->update(['created_at' => today()->subDay()]);

        $this->actingAs($viewer);
        foreach (['/', '/home', '/report', '/search', '/van-ban-den'] as $path) {
            $this->get($path.'?from='.today()->toDateString())
                ->assertOk()
                ->assertViewHas('list', fn ($list) => $list->pluck('title')->all() === ['Công khai'])
                ->assertDontSee('Riêng tư');
        }
        $this->get('/search?q=BC-2')->assertViewHas('list', fn ($list) => $list->sole()->symbol === 'BC-2');
        $this->get('/report?from=2026-11-02&to=2026-11-01')->assertSessionHasErrors('to');
        $this->get('/unknown')->assertNotFound();
    }

    public function test_only_opening_an_internal_document_records_a_receipt(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $this->actingAs($sender)->post(route('internal.store'), [
            'title' => 'Lịch làm việc',
            'people' => [$recipient->id],
        ])->assertSessionHasNoErrors();
        $document = Record::sole();
        $this->actingAs($recipient);
        foreach (['/van-ban-noi-bo', '/tasks', '/report', '/van-ban-noi-bo?table=1', '/van-ban-noi-bo?excel=1'] as $path) {
            $this->get($path)->assertOk();
            $this->assertSame([], $document->fresh()->reads);
        }
        $this->get(route('internal.show', $document))->assertOk();
        $this->assertArrayHasKey($recipient->id, $document->fresh()->reads);
        $this->assertNotNull($document->fresh()->finished);
    }
}
