<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Mail,Storage};
use Illuminate\Http\UploadedFile;
use App\Models\{User,Record};
class ExampleTest extends TestCase {
 use RefreshDatabase;
 protected $admin,$member,$chief;
 protected function setUp():void{
 parent::setUp();
 Mail::fake();
 Storage::fake('local');
 config(['services.drive.folder'=>null]);
 $this->admin=User::factory()->create(['role'=>'Quản trị']);
 $this->member=User::factory()->create();
 $this->chief=User::factory()->create(['role'=>'Lãnh đạo']);
 }
 function createDoc($kind,$fields=[]){
 $this->post('/create/'.$kind,$fields+['title'=>'Lịch làm việc'])->assertSessionHasNoErrors()->assertRedirect();
 return Record::latest('id')->firstOrFail();
 }
 function step($d,$action,$fields=[]){
 $this->post("/step/$d->id/$action",$fields+['note'=>'Đã kiểm tra'])->assertSessionHasNoErrors()->assertRedirect();
 $d->refresh();
 }
 function test_incoming(){
 $this->get('/')->assertRedirect('/login');
 $this->actingAs($this->admin);
 $fields=['symbol'=>'102/BC','sender'=>'UBND','dated'=>'2026-01-01','reviewer'=>$this->chief->id,'secret'=>1,'files'=>[UploadedFile::fake()->create('x.pdf',5,'application/pdf')]];
 $d=$this->createDoc('in',$fields);
 $this->assertStringStartsWith('001/',$d->code);
 $this->post('/create/in',$fields+['title'=>'Trùng'])->assertSessionHasErrors('symbol');
 $this->actingAs($this->member)->get('/in?id='.$d->id)->assertNotFound();
 $this->get("/file/$d->id/0")->assertForbidden();
 $this->post("/step/$d->id/assign")->assertForbidden();
 $this->actingAs($this->chief)->get("/in?id=$d->id")->assertOk()->assertSee('Bút phê');
 $this->step($d,'assign',['owner'=>$this->member->id,'due'=>today()->toDateString()]);
 $this->actingAs($this->member)->get('/tasks')->assertOk()->assertSee('102/BC');
 $this->get("/file/$d->id/0")->assertOk();
 $this->step($d,'submit');
 $this->actingAs($this->chief);$this->step($d,'redo');
 $this->actingAs($this->member);$this->step($d,'submit');
 $this->actingAs($this->chief);$this->step($d,'finish');
 $this->assertDatabaseCount('steps',6);
 $this->actingAs($this->admin);
 $folder=$this->createDoc('folder',['years'=>1,'location'=>'A1','dated'=>'2020-01-01']);
 $this->assertSame('danger',$folder->urgency());
 $this->step($d,'archive',['folder_id'=>$folder->id]);
 $this->get("/folder?id=$folder->id")->assertOk()->assertSee('102/BC');
 $this->get('/')->assertOk();
 }
 function test_issue_and_read(){
 $this->actingAs($this->member);
 $d=$this->createDoc('out',['type'=>'CV','unit'=>'MA','department'=>'VP']);
 $this->step($d,'send',['reviewer'=>$this->chief->id]);
 $this->step($d,'recall');
 $this->step($d,'send',['reviewer'=>$this->chief->id]);
 $this->actingAs($this->chief);$this->step($d,'reject');
 $this->actingAs($this->member);$this->step($d,'edit',['title'=>'Sửa','body'=>'OK']);
 $this->step($d,'send',['reviewer'=>$this->chief->id]);
 $this->actingAs($this->chief);$this->step($d,'approve');
 $this->actingAs($this->admin);$this->step($d,'issue');
 $this->assertStringContainsString('001/CV-MA-VP',$d->code);
 $x=$this->createDoc('internal',['people'=>[$this->member->id]]);
 $this->actingAs($this->member)->get('/internal?id='.$x->id)->assertOk();
 $this->assertArrayHasKey($this->member->id,$x->fresh()->reads);
 }
 function test_loan_and_pages(){
 $this->actingAs($this->admin);
 $f=$this->createDoc('folder',['years'=>5,'location'=>'Kho A','dated'=>'2026-01-01']);
 $this->actingAs($this->member);
 $loan=$this->createDoc('loan',['parent_id'=>$f->id,'due'=>today()->addWeek()->toDateString()]);
 $this->post('/step/'.$loan->id.'/lend')->assertForbidden();
 $this->actingAs($this->admin);
 $this->step($loan,'lend');$this->step($loan,'return');
 foreach(['','in','out','internal','loan','folder','form','report','users','settings','help','search','tasks','loan?table=1'] as $page)$this->get('/'.$page)->assertOk();
 foreach(['report','loan','in','folder'] as $page)$this->assertStringStartsWith('PK',$this->get('/'.$page.'?excel=1')->assertOk()->getContent());
 }
}