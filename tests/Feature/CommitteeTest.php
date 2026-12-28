<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CommitteeReport;
use App\Services\MissionBoard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommitteeTest extends TestCase
{
    use RefreshDatabase;

    public function test_committee_reporting_cycle(): void
    {
        $this->withoutExceptionHandling([\Symfony\Component\HttpKernel\Exception\HttpException::class, \Illuminate\Validation\ValidationException::class]);
        $admin = User::factory()->create(['role' => 'Quản trị']);
        $chief = User::factory()->create(['role' => 'Lãnh đạo']);
        $this->actingAs($admin);
        $this->get('/')->assertOk()->assertSee('Việc đang chờ tôi')->assertDontSee('Mượn trả hồ sơ');
        $this->post(route('in.store'), ['secret' => 1, 'title' => 'Mật', 'dated' => '2026-12-01', 'sender' => 'Xã', 'symbol' => '123', 'reviewer' => $chief->id])->assertSessionHasErrors('secret');
        $this->assertDatabaseCount('records', 0);
        $this->get('/users')->assertOk()->assertSee('Cấu hình mẫu');
        $this->post(route('committee.configure'), ['name' => 'Ban Chỉ đạo thử', 'start' => 24, 'end' => 25, 'due' => 26, 'lead' => 2])->assertSessionHasNoErrors();
        $month = '2026-12';
        $url = '/bao-cao-thang?month='.$month;
        $this->get($url)->assertOk()->assertSee('Bảng 7.3')->assertSee('24/11/2026');
        $post = fn ($op, $version, $fields = [], $reason = '') => $this->post('/bao-cao-thang', ['month' => $month] + compact('op', 'version', 'fields', 'reason'));
        $post('submit', 0, ['s0' => 'Thử'])->assertSessionHasErrors('fields');
        $this->get($url.'&export=docx')->assertForbidden();
        $this->assertCount(19, CommitteeReport::tables());
        $fields = array_fill_keys(array_merge(array_keys(CommitteeReport::tables()), array_map(fn ($i) => 's'.$i, range(0, 7))), 'Không phát sinh');
        $fields['5_1'] = 'Chi|10|20|9';
        $post('submit', 0, $fields)->assertSessionHasErrors('fields');
        $fields['5_1'] = 'Chi|10|8|5';
        $post('save', 0, $fields)->assertSessionHasNoErrors();
        $post('submit', 1, $fields)->assertSessionHasNoErrors();
        $post('approve', 2)->assertForbidden();
        $this->actingAs($chief);
        $post('return', 2)->assertSessionHasErrors('reason');
        $post('return', 2, [], 'Bổ sung')->assertSessionHasNoErrors();
        $this->actingAs($admin);
        $post('submit', 3, $fields)->assertSessionHasNoErrors();
        $this->get('/bao-cao?year=2026&quarter=4')->assertOk()->assertSee('Chờ duyệt')->assertViewHas('reports', fn ($list) => $list->count() === 1);
        $this->actingAs(User::factory()->create(['role' => 'Nhân viên']))->get('/bao-cao?year=2026&quarter=4')
            ->assertOk()->assertViewHas('reports', fn ($list) => $list->isEmpty());
        $this->actingAs($chief);
        $post('approve', 4)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('report_months', ['month' => $month, 'closed' => 1]);
        $this->get($url)->assertOk()->assertSee('Đã duyệt và khóa');
        $this->get('/bao-cao?year=2026&quarter=4')->assertOk()->assertSee('Tải bản Word đã duyệt');
        foreach (['docx', 'xlsx'] as $type) {
            $this->assertStringStartsWith('PK', $this->get($url.'&export='.$type)->assertOk()->getContent());
        }
        $post('reopen', 5, [], 'Chỉnh số liệu')->assertSessionHasNoErrors();
        $this->get($url.'&revision=5')->assertOk()->assertSee('Phiên bản đã lưu');
    }

    public function test_dispatch_groups_filters_and_calendar(): void
    {
        $chief = User::factory()->create(['role' => 'Lãnh đạo']);
        $staff = User::factory()->create(['role' => 'Nhân viên']);
        foreach (['urgent' => 1, 'late' => -2, 'review' => -1, 'active' => 8, 'done' => -3, 'unassigned' => null] as $state => $days) {
            DB::table('missions')->insert([
                'title' => 'Task '.$state, 'unit' => 'Unit A', 'reviewer' => $chief->id,
                'owner' => $days === null ? null : $staff->id,
                'due' => $days === null ? null : today()->addDays($days),
                'stage' => in_array($state, ['review', 'done']) ? $state : 'active',
                'completed_at' => $state === 'done' ? now() : null,
            ]);
        }
        $this->actingAs($chief)->get('/')->assertOk()->assertSee('Ghi ý kiến chỉ đạo')
            ->assertViewHas('counts', fn ($counts) => $counts->count() === 6 && $counts->sum() === 6)
            ->assertViewHas('tasks', fn ($tasks) => $tasks->lastPage() === 2);
        $this->get('/?status=urgent&dept=Unit+A&q=Task&calendar=2027-02')->assertOk()
            ->assertSee('Tháng 02/2027')->assertSee('Task urgent')->assertDontSee('Task late')
            ->assertViewHas('tasks', fn ($tasks) => $tasks->total() === 1);
        $this->get('/home')->assertOk()->assertSee('Việc đang chờ tôi');
    }

    public function test_report_overview_matches_period_unit_and_confirmed_data(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-27'));
        $this->actingAs(User::factory()->create(['role' => 'Lãnh đạo']));
        foreach ([['A', '2026-10-01'], ['A', '2026-11-03'], ['A', '2025-11-01'], ['B', '2026-11-13'], ['A', '2026-06-01']] as $i => [$unit,$date]) {
            DB::table('missions')->insert(['title' => 'Việc '.$i, 'unit' => $unit, 'due' => $date, 'stage' => 'done', 'completed_at' => $date.' 08:00:00']);
        }
        DB::table('indicators')->insert(['name' => 'Hồ sơ số hóa', 'mission_id' => 1, 'source' => 'Sổ', 'measure' => 'Hồ sơ', 'start' => '2026-10', 'frequency' => 'month']);
        foreach (['2026-10' => 'approved', '2026-11' => 'pending'] as $period => $state) {
            DB::table('indicator_results')->insert(['indicator_id' => 1, 'month' => $period, 'state' => $state, 'history' => '[]', 'data' => json_encode(['quality' => 'confirmed', 'amount' => $state === 'pending' ? 1 : 10, 'total' => 10])]);
        }
        $url = '/bao-cao?year=2026&quarter=4&unit=A';
        $this->get($url)->assertOk()->assertSee('Hồ sơ số hóa')
            ->assertViewHas('numbers', [2, 1, 2, 1, 0])->assertViewHas('series', [10 => 1, 11 => 1, 12 => 0])
            ->assertViewHas('changes', fn ($items) => $items[0] == 100);
        $this->get('/bao-cao?year=2026&quarter=4&unit=B')->assertOk()->assertDontSee('Hồ sơ số hóa')->assertViewHas('numbers', [1, 1, 1, 0, 0]);
        $this->assertStringStartsWith('PK', $this->get($url.'&export=xlsx')->assertOk()->getContent());
    }

    public function test_proof_delay_directives_and_frequency(): void
    {
        $admin = User::factory()->create(['role' => 'Quản trị']);
        $staff = User::factory()->create(['role' => 'Nhân viên']);
        DB::table('missions')->insert(['title' => 'Rà soát', 'unit' => 'Xã', 'reviewer' => $admin->id, 'owner' => $staff->id, 'due' => today()->subDay()]);
        foreach (['month', 'quarter', 'year'] as $freq) {
            DB::table('indicators')->insert(['mission_id' => 1, 'frequency' => $freq, 'start' => '2026-01', 'name' => $freq, 'source' => 'Sổ', 'measure' => 'Hộ']);
        }
        foreach (['2026-02' => 1, '2026-03' => 2, '2026-12' => 3] as $month => $count) {
            $this->assertSame($count, MissionBoard::indicators($month)->count());
        }
        $this->actingAs($admin)->post('/work/1', ['action' => 'direct', 'version' => 0, 'note' => 'Khẩn'])->assertSessionHasNoErrors();
        $this->actingAs($staff)->post('/work/1', ['action' => 'ack', 'version' => 1])->assertSessionHasNoErrors();
        $send = ['version' => 2, 'action' => 'send', 'note' => 'Báo cáo'];
        $this->post('/work/1', $send)->assertSessionHasErrors('delay');
        $this->post('/work/1', $send + ['delay' => 'Chờ số'])->assertSessionHasErrors('proof');
        $this->get('/')->assertOk()->assertSee('Khẩn');
    }

    public function test_task_register_uses_approved_ratios_and_exports_filtered_rows(): void
    {
        $admin = User::factory()->create(['role' => 'Quản trị']);
        $staff = User::factory()->create(['role' => 'Nhân viên']);
        DB::table('missions')->insert(['title' => 'Kiểm kê dữ liệu', 'unit' => 'Xã', 'reviewer' => $admin->id, 'owner' => $staff->id, 'due' => '2026-12-31']);
        DB::table('indicators')->insert(['mission_id' => 1, 'frequency' => 'month', 'start' => '2026-01', 'name' => 'Số hồ sơ', 'source' => 'Sổ', 'measure' => 'Hồ sơ']);
        foreach ([1 => 'approved', 2 => 'pending', 3 => 'approved'] as $m => $state) {
            DB::table('indicator_results')->insert(['indicator_id' => 1, 'month' => "2026-0$m", 'state' => $state, 'history' => '[]', 'data' => json_encode(['total' => 10, 'amount' => $m, 'quality' => 'confirmed'])]);
        }
        $this->actingAs($admin)->get('/work?year=2026')->assertOk()->assertSee('Số hồ sơ')->assertSee('3 / 10 (30%)')
            ->assertViewHas('trend', fn ($values) => $values === [1 => 10.0, 3 => 30.0]);
        $url = '/work?year=2026&tab=metrics&dept=X%C3%A3&q=CT-1';
        $this->get($url)->assertOk()->assertViewHas('rows', fn ($list) => $list->count() === 1 && $list->first()['metric']);
        $this->assertStringStartsWith('PK', $this->get($url.'&excel=1')->assertOk()->getContent());
    }
}
