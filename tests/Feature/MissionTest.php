<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_split_and_link_respect_document_visibility(): void
    {
        config(['committee.enabled'=>false]); // Legacy visibility rules.
        $admin = User::factory()->create(['role' => 'Quản trị']);
        $other = User::factory()->create();
        $doc = \App\Models\Record::create(['kind' => 'in', 'title' => 'Tài liệu mật', 'author' => $admin->id, 'status' => 'Chờ bút phê', 'secret' => true, 'people' => [], 'files' => [], 'details' => [], 'reads' => []]);
        $this->actingAs($admin);
        $base = ['op' => 'create', 'month' => '2026-12'];
        foreach (['Một', 'Hai'] as $title) {
            $this->post('/missions', $base + ['record_id' => $doc->id, 'title' => $title])->assertSessionHasNoErrors();
        }
        $this->post('/missions', $base + ['title' => 'Việc chung'])->assertSessionHasNoErrors();
        $this->post('/missions', ['op' => 'link', 'mission' => 3, 'record_id' => $doc->id] + $base)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('mission_links', 1);
        $this->get('/missions')->assertOk()->assertSee('Tài liệu mật')->assertSee('Liên kết việc đã có');
        $this->actingAs($other)->get('/missions')->assertOk()->assertSee('Việc chung')->assertDontSee('Tài liệu mật');
    }

    public function test_monthly_cycle(): void
    {
        Storage::fake('local');
        $chief = User::factory()->create(['role' => 'Lãnh đạo']);
        $owner = User::factory()->create();
        $send = fn ($user, $op, $fields = []) => $this->actingAs($user)->post('/missions', $fields + ['month' => '2026-12', 'op' => $op]);
        $send($chief, 'create', ['title' => 'Hồ sơ'])->assertSessionHasNoErrors();
        $send($chief, 'create', ['title' => 'Hồ   sơ'])->assertSessionHasErrors('title');
        $job = ['mission' => 1, 'product' => 'Bảng tổng hợp', 'due' => '2026-12-30'];
        $send($chief, 'assign', $job + ['owner' => $chief->id])->assertSessionHasErrors('owner');
        $send($chief, 'assign', $job + ['owner' => $owner->id])->assertSessionHasNoErrors();
        $send($chief, 'metric', ['mission' => 1, 'name' => 'Đã trả', 'source' => 'Sổ', 'measure' => 'hồ sơ', 'month' => '2026-11'])->assertSessionHasNoErrors();
        $input = ['metric' => 1, 'result' => 'Hoàn thành', 'quality' => 'confirmed', 'amount' => 8, 'total' => 10];
        $send($owner, 'submit', ['month' => '2026-11'] + $input)->assertSessionHasNoErrors();
        $send($chief, 'approve', ['metric' => 1, 'version' => 1, 'month' => '2026-11'])->assertSessionHasNoErrors();
        $send($owner, 'submit', ['amount' => 6] + $input)->assertSessionHasErrors('mission');
        $send($owner, 'submit', ['quality' => 'missing', 'reason' => 'Chưa nhận'] + $input)->assertSessionHasErrors('amount');
        $send($owner, 'submit', $input + ['proof' => UploadedFile::fake()->create('test.pdf', 5, 'application/pdf')])->assertSessionHasNoErrors();
        $this->get('/missions?month=2026-12')->assertOk()->assertSee('80%');
        $this->get('/missions/2/0')->assertOk();
        $review = ['metric' => 1, 'version' => 1];
        $send($owner, 'approve', $review)->assertForbidden();
        $send($chief, 'close')->assertSessionHasErrors('mission');
        $send($chief, 'return', $review)->assertSessionHasErrors('reason');
        $send($chief, 'return', $review + ['reason' => 'Sai số'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->get('/missions?month=2026-12')->assertOk()->assertSee('Sai số');
        $send($owner, 'submit', $input)->assertSessionHasNoErrors();
        $send($chief, 'approve', $review)->assertSessionHasErrors('mission');
        $send($chief, 'approve', ['metric' => 1, 'version' => 3])->assertSessionHasNoErrors();
        $send($chief, 'close')->assertSessionHasNoErrors();
        $send($owner, 'submit', $input)->assertSessionHasErrors('mission');
        foreach (['xlsx', 'docx'] as $type) {
            $file = $this->get('/missions?month=2026-12&export='.$type)->assertOk()->getContent();
            $this->assertStringStartsWith('PK', $file);
            $this->assertStringContainsString($type === 'docx' ? 'word/document.xml' : 'xl/workbook.xml', $file);
        }
        $send($chief, 'reopen')->assertSessionHasErrors('reason');
        $send($chief, 'reopen', ['reason' => 'Điều chỉnh'])->assertSessionHasNoErrors();
        $send($owner, 'submit', $input)->assertSessionHasErrors('mission');
        $send($owner, 'submit', $input + ['correction' => 'Bổ sung'])->assertSessionHasNoErrors();
        $this->assertCount(5, json_decode(DB::table('indicator_results')->find(2)->history));
    }
}
