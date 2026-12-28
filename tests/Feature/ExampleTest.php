<?php

namespace Tests\Feature;

use App\Models\Record;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected $member;

    protected $chief;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        config(['services.drive.folder' => null]);
        $this->admin = User::factory()->create(['role' => 'Quản trị']);
        $this->member = User::factory()->create();
        $this->chief = User::factory()->create(['role' => 'Lãnh đạo']);
    }

    public function createDoc($kind, $fields = [])
    {
        $this->post(route($kind.'.store'), $fields + ['title' => 'Lịch làm việc'])->assertSessionHasNoErrors()->assertRedirect();

        return Record::latest('id')->firstOrFail();
    }

    public function step($d, $action, $fields = [])
    {
        $this->post("/step/$d->id/$action", $fields + ['note' => 'Đã kiểm tra'])->assertSessionHasNoErrors()->assertRedirect();
        $d->refresh();
    }

    public function test_drive_and_permissions()
    {
        config(['services.drive.folder' => 'example']);
        \Illuminate\Support\Facades\Http::fake([
            'oauth2.googleapis.com/*' => \Illuminate\Support\Facades\Http::response(['access_token' => 'test']),
            'www.googleapis.com/upload/*' => \Illuminate\Support\Facades\Http::response('', 200, ['Location' => 'https://www.googleapis.com/session']),
            'www.googleapis.com/session' => \Illuminate\Support\Facades\Http::response(['id' => '123']),
            'www.googleapis.com/drive/*' => \Illuminate\Support\Facades\Http::response('PDF'),
        ]);
        $this->actingAs($this->admin);
        $x = $this->createDoc('form', ['files' => [UploadedFile::fake()->create('x.pdf', 3, 'application/pdf')]]);
        $this->assertSame('123', $x->files[0]['drive']);
        $this->assertSame('PDF', $this->get("/file/$x->id/0")->assertOk()->streamedContent());
        $this->actingAs($this->member)->post(route('in.store'))->assertForbidden();
        $this->post('/account', ['id' => $this->admin->id])->assertForbidden();
    }

    public function test_record_routes_preserve_filters_and_reject_the_wrong_kind(): void
    {
        $this->actingAs($this->admin);
        $document = $this->createDoc('in', [
            'symbol' => '52/BC',
            'sender' => 'Văn phòng',
            'dated' => today()->toDateString(),
            'reviewer' => $this->chief->id,
        ]);

        $url = "/van-ban-den/{$document->id}";
        $this->get("/in?id={$document->id}&p=1")->assertRedirect($url.'?p=1');
        $this->get('/in')->assertRedirect('/van-ban-den');
        $this->get($url)->assertOk()->assertViewHas('d', fn ($selected) => $selected->is($document));
        $this->get('/van-ban-den?q=52')->assertSee(route('in.show', ['record' => $document, 'q' => '52']));
        $this->get(route('out.show', $document))->assertNotFound();
        $this->get('/van-ban-den/999999')->assertNotFound();
        $this->get('/van-ban-den/bad-id')->assertNotFound();
    }

    public function test_incoming_metadata_and_private_bookmarks(): void
    {
        $this->actingAs($this->admin);
        $document = $this->createDoc('in', [
            'symbol' => '86/CV',
            'sender' => 'Văn phòng',
            'dated' => today()->toDateString(),
            'reviewer' => $this->chief->id,
            'priority' => 'Hỏa tốc',
            'signer' => 'Trần Quốc Toàn',
            'field' => 'Hành chính',
            'pages' => 9,
            'due' => today()->addDays(12)->toDateString(),
        ]);
        $this->get(route('in.show', $document))->assertOk()
            ->assertSeeText('Trần Quốc Toàn')->assertSeeText('Hành chính')
            ->assertSeeText('Hỏa tốc')->assertSeeText('Còn 12 ngày');
        $bookmark = route('in.bookmark', $document);
        $saved = route('in.index', ['saved' => 1]);
        $this->put($bookmark, ['saved' => 1])->assertRedirect();
        $this->put($bookmark, ['saved' => 1])->assertRedirect();
        $this->assertDatabaseCount('record_bookmarks', 1);
        $this->get($saved)->assertSeeText('86/CV');
        $this->actingAs($this->member)->get($saved)->assertDontSeeText('86/CV');
        $this->actingAs($this->admin)->put($bookmark, ['saved' => 0])->assertRedirect();
        $this->assertDatabaseCount('record_bookmarks', 0);
        $this->assertSame('Chờ bút phê', $document->fresh()->status);
        $document->update(['secret' => true]);
        $this->actingAs($this->member)->put($bookmark, ['saved' => 1])->assertNotFound();
    }

    public function test_incoming_register_uses_received_year_and_keeps_the_audit_timestamp(): void
    {
        $this->actingAs($this->admin);
        $fields = [
            'title' => 'Đối chiếu số liệu',
            'symbol' => '245/CCT-KK',
            'type' => 'Công văn',
            'sender' => 'Chi cục Thuế khu vực',
            'dated' => '2024-12-22',
            'received_on' => '2024-12-23',
            'field' => 'Tài chính – Thuế',
            'body' => 'Ghi chú khi tiếp nhận',
            'reviewer' => $this->chief->id,
            'links' => ['https://example.org/a', 'https://example.org/b'],
        ];
        $first = $this->createDoc('in', $fields);
        $this->assertSame('001/ĐẾN-2024', $first->code);
        $this->assertTrue($first->created_at->isToday());
        $this->post(route('in.store'), $fields)->assertSessionHasErrors('symbol');
        $second = $this->createDoc('in', ['received_on' => '2025-01-02', 'parent_id' => $first->id] + $fields);
        $this->assertSame('001/ĐẾN-2025', $second->code);
        $this->assertSame($first->id, $second->parent_id);
        $this->get(route('in.show', $first))->assertOk()
            ->assertSee('23/12/2024')->assertSeeText($fields['body'])
            ->assertSee($fields['links'][0])->assertSee($fields['links'][1]);
        $this->get('/report?from=2024-12-01&to=2024-12-31')->assertViewHas('in',
            fn ($records) => $records->sole()->is($first));
        $this->post(route('in.store'), ['links' => ['javascript:invalid']] + $fields)
            ->assertSessionHasErrors('links.0');
        $first->update(['secret' => true]);
        $this->actingAs($this->member)->get(route('in.show', $first))->assertNotFound();
    }

    public function test_incoming_table_paginates_filtered_records_and_opens_the_right_mailbox_page(): void
    {
        $this->actingAs($this->admin);
        $document = $this->createDoc('in', [
            'symbol' => '01/TT',
            'sender' => 'UBND',
            'dated' => today()->toDateString(),
            'reviewer' => $this->chief->id,
        ]);
        foreach (range(2, 22) as $number) {
            $copy = $document->replicate();
            $copy->code = $number.'/TT';
            $copy->symbol = $copy->code;
            $copy->save();
        }

        $filters = ['table' => 1, 'q' => 'UBND'];
        $this->get(route('in.index', $filters))
            ->assertOk()
            ->assertSeeText('Hiển thị 1–21 / 22')
            ->assertSee(route('in.index', ['p' => 2] + $filters))
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 21 && ! $rows->contains($document));
        $this->get(route('in.index', ['p' => 2] + $filters))
            ->assertOk()
            ->assertSeeText('Hiển thị 22–22 / 22')
            ->assertSee(route('in.show', ['record' => $document, 'p' => 2, 'q' => 'UBND']));
    }

    public function test_incoming()
    {
        config(['committee.enabled'=>false]); // Legacy confidential correspondence workflow.
        $this->get('/')->assertRedirect('/login');
        $this->actingAs($this->admin);
        $fields = ['symbol' => '102/BC', 'sender' => 'UBND', 'dated' => '2026-01-01', 'reviewer' => $this->chief->id, 'secret' => 1, 'files' => [UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')]];
        $d = $this->createDoc('in', $fields);
        $this->assertStringStartsWith('001/', $d->code);
        $this->post(route('in.store'), $fields + ['title' => 'Trùng'])->assertSessionHasErrors('symbol');
        $this->actingAs($this->member)->get(route('in.show', $d))->assertNotFound();
        $this->get("/file/$d->id/0")->assertForbidden();
        $this->post("/step/$d->id/assign")->assertForbidden();
        $this->actingAs($this->chief)->get(route('in.show', $d))
            ->assertOk()
            ->assertViewHas('waiting', ['person' => $this->chief->name, 'action' => 'Bút phê, giao xử lý'])
            ->assertSeeText('Vào sổ / soạn mới')
            ->assertSeeText('Ý kiến bút phê')
            ->assertSeeText('Nghiên cứu, tham mưu trả lời');
        $this->step($d, 'assign', [
            'owner' => $this->member->id,
            'due' => today()->toDateString(),
            'files' => [
                UploadedFile::fake()->create('huong-dan.pdf', 8, 'application/pdf'),
                UploadedFile::fake()->create('ghi-chu.docx', 35, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            ],
        ]);
        $this->get(route('in.show', $d))->assertDontSee('data-open="submit"', false);
        $this->actingAs($this->member)->get(route('in.show', $d))
            ->assertSeeText('huong-dan.pdf')
            ->assertSeeText('ghi-chu.docx')
            ->assertSee('bi-file-earmark-word-fill')
            ->assertSee(route('attachments.show', [$d, 2, 'download' => 1]))
            ->assertSeeText('Đổi người xử lý')
            ->assertSee('data-open="submit"', false)
            ->assertSee('aria-current="step"', false);
        $this->actingAs($this->member)->get('/tasks')->assertOk()->assertSee('102/BC')
            ->assertViewHas('waiting', ['person' => $this->member->name, 'action' => 'Báo cáo kết quả'])
            ->assertSeeText('hạn '.today()->format('d/m/Y'));
        $this->get("/file/$d->id/0")->assertOk();
        $this->step($d, 'submit');
        $this->actingAs($this->chief);
        $this->get(route('in.show', $d))
            ->assertViewHas('waiting', ['person' => $this->chief->name, 'action' => 'Duyệt kết quả']);
        $this->step($d, 'redo');
        $this->actingAs($this->member);
        $this->step($d, 'submit');
        $this->actingAs($this->chief);
        $this->step($d, 'finish');
        $this->assertDatabaseCount('steps', 6);
        $this->get(route('in.show', $d))->assertDontSee('workflow-waiting');
        $reply = $this->createDoc('out', ['type' => 'CV', 'unit' => 'MA', 'department' => 'VP', 'parent_id' => $d->id]);
        $this->assertTrue($reply->secret);
        $this->actingAs($this->admin);
        $folder = $this->createDoc('folder', ['years' => 1, 'location' => 'A1', 'dated' => '2020-01-01']);
        $this->assertSame('danger', $folder->urgency());
        $this->step($d, 'archive', ['folder_id' => $folder->id]);
        $this->get(route('folder.show', $folder))->assertOk()->assertSee('102/BC');
        $this->get('/')->assertOk();
    }

    public function test_reassignment_preserves_the_previous_recipient_and_deadline(): void
    {
        $this->actingAs($this->admin);
        $document = $this->createDoc('in', [
            'symbol' => '245/CCT-KK',
            'sender' => 'Chi cục Thuế',
            'dated' => today()->toDateString(),
            'reviewer' => $this->chief->id,
        ]);
        $this->actingAs($this->chief);
        $this->step($document, 'assign', [
            'owner' => $this->member->id,
            'due' => '2026-12-30',
            'note' => 'Xử lý và báo cáo kết quả',
        ]);
        $this->actingAs($this->member);
        $this->step($document, 'move', ['owner' => $this->admin->id, 'due' => '2027-01-02']);

        $this->actingAs($this->admin)->get(route('in.show', $document))
            ->assertOk()
            ->assertViewHas('waiting', ['person' => $this->admin->name, 'action' => 'Báo cáo kết quả'])
            ->assertSeeTextInOrder([
                'Luồng xử lý',
                "→ {$this->admin->name} · hạn 02/01/2027",
                "→ {$this->member->name} · hạn 30/12/2026",
                'Xử lý và báo cáo kết quả',
                'Vào sổ / soạn mới',
            ]);
    }

    public function test_issue_and_read()
    {
        $this->actingAs($this->member);
        $d = $this->createDoc('out', [
            'type' => 'CV', 'unit' => 'MA', 'department' => 'VP',
            'recipient' => 'Ủy ban nhân dân phường', 'field' => 'Hành chính',
            'priority' => 'Hỏa tốc', 'pages' => 5, 'due' => today()->addDays(5)->toDateString(),
        ]);
        $this->step($d, 'send', ['reviewer' => $this->chief->id]);
        $this->actingAs($this->chief)->get(route('out.show', $d))->assertOk()
            ->assertSeeText('Ủy ban nhân dân phường')
            ->assertSeeText('Hỏa tốc')
            ->assertSeeText('→ '.$this->chief->name)
            ->assertSee('data-open="approve"', false)
            ->assertSee('data-open="reject"', false)
            ->assertDontSee('data-open="assign"', false);
        $this->get(route('out.index', ['table' => 1, 'q' => 'nhân dân phường']))
            ->assertOk()->assertSeeText('Nơi nhận')->assertSeeText('Ủy ban nhân dân phường');
        $this->actingAs($this->member);
        $this->step($d, 'recall');
        $this->step($d, 'send', ['reviewer' => $this->chief->id]);
        $this->actingAs($this->chief);
        $this->step($d, 'reject');
        $this->actingAs($this->member);
        $this->step($d, 'edit', ['title' => 'Sửa', 'body' => 'OK']);
        $this->step($d, 'send', ['reviewer' => $this->chief->id]);
        $this->actingAs($this->chief);
        $this->step($d, 'approve');
        $this->actingAs($this->admin);
        $this->step($d, 'issue');
        $this->assertStringContainsString('001/CV-MA-VP', $d->code);
        $x = $this->createDoc('internal', ['people' => [$this->member->id]]);
        $this->actingAs($this->member)->get(route('internal.show', $x))->assertOk();
        $this->assertArrayHasKey($this->member->id, $x->fresh()->reads);
    }

    public function test_loan_and_pages()
    {
        $this->actingAs($this->admin);
        $f = $this->createDoc('folder', ['years' => 5, 'location' => 'Kho A', 'dated' => '2026-01-01']);
        $this->actingAs($this->member);
        $loan = $this->createDoc('loan', ['parent_id' => $f->id, 'due' => today()->addWeek()->toDateString()]);
        $this->post('/step/'.$loan->id.'/lend')->assertForbidden();
        $this->actingAs($this->admin);
        $this->step($loan, 'lend');
        $this->step($loan, 'return');
        foreach (['', 'van-ban-den', 'van-ban-di', 'van-ban-noi-bo', 'muon-tra-ho-so', 'ho-so-luu-tru', 'bieu-mau', 'report', 'users', 'settings', 'help', 'search', 'tasks', 'muon-tra-ho-so?table=1'] as $page) {
            $this->get('/'.$page)->assertOk();
        }
        foreach (['report', 'muon-tra-ho-so', 'van-ban-den', 'ho-so-luu-tru'] as $page) {
            $this->assertStringStartsWith('PK', $this->get('/'.$page.'?excel=1')->assertOk()->getContent());
        }
    }
}
