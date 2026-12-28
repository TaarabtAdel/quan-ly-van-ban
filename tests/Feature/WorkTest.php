<?php

namespace Tests\Feature;

use App\Models\Record;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkTest extends TestCase
{
    use RefreshDatabase;

    public function test_directive_catalog_filters_and_linked_progress(): void
    {
        $admin = User::factory()->create(['role' => 'Quản trị']);
        $staff = User::factory()->create(['role' => 'Nhân viên']);
        $category = ['category' => 'Hướng dẫn thử', 'operation' => 'add'];
        $this->actingAs($staff)->post(route('in.categories'), $category)->assertForbidden();
        $this->actingAs($admin)->post(route('in.categories'), $category)->assertSessionHasNoErrors();
        $this->get('/van-ban-den')->assertOk()->assertSee('Hướng dẫn thử');
        foreach (range(1, 8) as $i) {
            Record::create(['kind' => 'in', 'title' => 'Văn bản '.$i, 'author' => $admin->id, 'status' => 'Chờ bút phê', 'people' => [], 'files' => [], 'details' => ['dated' => '2026-12-01', 'type' => 'Hướng dẫn thử'], 'reads' => []]);
        }
        $this->get('/van-ban-den?p=2')->assertOk()->assertViewHas('rows', fn ($list) => $list->count() === 2);
        DB::table('missions')->insert(['record_id' => 1, 'title' => 'Hồ sơ', 'stage' => 'done']);
        DB::table('missions')->insert(['record_id' => 2, 'title' => 'Số hóa', 'owner' => $staff->id]);
        DB::table('mission_links')->insert(['mission_id' => 2, 'record_id' => 1]);
        $this->get('/van-ban-den?implementation=active&year=2026')->assertOk()->assertViewHas('list', fn ($list) => $list->count() === 2);
        DB::table('missions')->where('id', 2)->update(['stage' => 'done']);
        $this->get('/van-ban-den/1')->assertOk()->assertSee('2 / 2 hoàn thành');
        $this->get('/van-ban-den?implementation=done')->assertViewHas('list', fn ($list) => $list->count() === 2);
        $this->post(route('in.categories'), ['operation' => 'hide'] + $category)->assertSessionHasNoErrors();
        $this->get('/van-ban-den?type='.urlencode($category['category']))->assertViewHas('list', fn ($list) => $list->count() === 8);
        $this->assertStringStartsWith('PK', $this->get('/van-ban-den?excel=1&implementation=done')->assertOk()->getContent());
    }

    public function test_department_workflow(): void
    {
        Storage::fake('local');
        $this->withoutExceptionHandling([\Symfony\Component\HttpKernel\Exception\HttpException::class, \Illuminate\Validation\ValidationException::class]);
        $user = fn ($role, $unit = 'Kinh tế') => User::factory()->create(['role' => $role, 'department' => $unit]);
        $chief = $user('Lãnh đạo');
        $head = $user('Trưởng phòng');
        $staff = $user('Nhân viên');
        $other = $user('Nhân viên', 'Văn phòng');
        $this->actingAs($chief);
        $doc = Record::create(['kind' => 'in', 'title' => 'Kế hoạch', 'author' => $chief->id, 'reviewer' => $chief->id, 'status' => 'Chờ bút phê', 'people' => [], 'files' => [], 'details' => [], 'reads' => []]);
        $this->get('/work?record_id=1')->assertOk();
        DB::table('report_months')->insert(['month' => '2026-12', 'closed' => true]);
        $this->post('/missions', ['month' => '2026-12', 'op' => 'create', 'record_id' => 1, 'title' => 'Kiểm tra'])->assertSessionHasNoErrors();
        $this->get('/work')->assertOk()->assertSee('Giao phòng');
        $post = fn ($person, $action, $version, $args = []) => $this->actingAs($person)->post('/work/1', compact('action', 'version') + $args);
        $post($chief, 'delegate', 0, ['head' => $head->id, 'due' => today()->toDateString(), 'product' => 'Báo cáo'])->assertSessionHasNoErrors();
        $this->actingAs($head)->get('/work?filter=mine')->assertOk()->assertSee('Phân công');
        $post($head, 'allocate', 1, ['owner' => $other->id])->assertForbidden();
        $post($head, 'allocate', 1, ['owner' => $staff->id])->assertSessionHasNoErrors();
        $post($other, 'send', 2, ['note' => 'Không có quyền'])->assertForbidden();
        $post($staff, 'progress', 2, ['progress' => 60, 'note' => 'Đang làm'])->assertSessionHasNoErrors();
        $this->get('/work?filter=mine')->assertOk()->assertSee('60%');
        $this->get('/work?view=board&q=NV-1')->assertOk()->assertSee('task-tile')->assertSee('60%')->assertSee('#job-1');
        $this->get('/work?view=board&q=ZZZ')->assertOk()->assertDontSee('class="task-tile"');
        $this->get('/work?view=timeline&days=60&person='.$staff->id)->assertOk()->assertSee('class="time-row"', false)->assertSee('60%');
        $this->get('/work?view=timeline&days=90&person='.$other->id)->assertOk()->assertDontSee('class="time-row"', false);
        $post($staff, 'send', 3, ['note' => 'Đã làm', 'proof' => UploadedFile::fake()->create('file.pdf', 4, 'application/pdf')])->assertSessionHasNoErrors();
        $this->get('/work/1/3')->assertOk();
        $post($staff, 'finish', 4)->assertForbidden();
        $post($chief, 'redo', 4)->assertSessionHasErrors('note');
        $post($chief, 'redo', 4, ['note' => 'Bổ sung'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('missions', ['progress' => 60, 'stage' => 'returned']);
        $post($staff, 'send', 5, ['note' => 'Bản cuối'])->assertSessionHasNoErrors();
        $post($chief, 'finish', 4)->assertSessionHasErrors('version');
        $post($chief, 'finish', 6)->assertSessionHasNoErrors();
        $this->get('/work?filter=ontime')->assertOk()->assertSee('Bản cuối');
        $this->get(route('in.show', $doc))->assertOk()->assertSee('1 / 1 hoàn thành');
        $this->get('/')->assertOk()->assertSee('Xong đúng hạn');
    }

    public function test_ai_drafts_require_confirmation(): void
    {
        config(['committee.enabled' => false]); // AI is optional outside committee mode.
        $chief = User::factory()->create(['role' => 'Lãnh đạo']);
        $doc = Record::create(['kind' => 'in', 'title' => 'Kế hoạch', 'author' => $chief->id, 'status' => 'Chờ bút phê', 'people' => [], 'files' => [], 'details' => [], 'reads' => []]);
        config(['work.host' => 'http://local-model', 'work.model' => 'local']);
        Http::fake(['*' => Http::response(['response' => json_encode(['tasks' => [['title' => 'Soạn báo cáo'], ['title' => 'Rà soát']]])])]);
        $this->actingAs($chief)->post('/work/suggest/1', ['content' => 'Kế hoạch'])->assertRedirect();
        $this->get('/work?record_id=1')->assertOk()->assertSee('Soạn báo cáo')->assertSee('Rà soát');
        $this->assertDatabaseCount('missions', 0);
        config(['work.host' => null]);
        $this->post('/work/suggest/1', ['content' => "1. Rà soát\n2. Lập báo cáo"])->assertRedirect();
        $this->get('/work?record_id=1')->assertOk()->assertSee('Lập báo cáo');
        $this->post('/missions', ['op' => 'create', 'month' => '2026-12', 'draft' => 0, 'title' => 'Rà soát', 'record_id' => 1, 'work' => 1])->assertSessionHasNoErrors();
        $this->get('/work?record_id=1')->assertOk()->assertSee('Lập báo cáo');
        $this->assertDatabaseCount('missions', 1);
        $doc->update(['secret' => true]);
        $this->post('/work/suggest/1', ['content' => 'Mật'])->assertForbidden();
        Http::assertSentCount(1);
    }
}
