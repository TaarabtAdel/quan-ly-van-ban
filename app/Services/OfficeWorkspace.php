<?php

namespace App\Services;

use App\Http\Requests\RecordFilterRequest;
use App\Models\Record;
use App\Models\User;
use Illuminate\Support\Collection;

final class OfficeWorkspace
{
    public readonly Collection $users;

    public readonly Collection $records;

    public readonly Collection $tasks;

    public function __construct(private readonly User $user)
    {
        $this->users = User::orderBy('name')->get()->keyBy('id');
        $this->records = Record::latest('id')->get()
            ->filter(fn (Record $record) => $record->visible($user))->keyBy('id');
        $this->tasks = $this->records->filter(fn (Record $record) => $record->pending($user));
    }

    public function layout(string $page, string $part): array
    {
        $menu = ['home' => 'Tổng quan', 'tasks' => 'Việc của tôi', 'work' => 'Điều hành nhiệm vụ', 'missions' => 'Chỉ tiêu tháng', 'report' => 'Báo cáo'] + Record::TYPES;
        if ($this->user->role === 'Quản trị') {
            $menu['users'] = 'Danh mục';
        }
        $menu += ['settings' => 'Cài đặt', 'help' => 'Hướng dẫn', 'search' => 'Tìm kiếm'];

        if(config('committee.enabled') || $page==='monthly') {
            $menu=array_replace($menu,['home'=>'Điều hành','work'=>'Nhiệm vụ và chỉ tiêu','in'=>'Văn bản chỉ đạo','monthly'=>'Báo cáo tháng']);
            if(isset($menu['users'])) $menu['users']='Quản trị';
        }
        return [
            'page' => $page,
            'part' => $part,
            'menu' => $menu,
            'types' => Record::TYPES,
            'r' => request(),
            'u' => $this->user,
            'users' => $this->users,
            'all' => $this->records,
            'mine' => $this->tasks,
            'workspace' => $this,
        ];
    }

    public function listing(RecordFilterRequest $request, string $page): array
    {
        $base = match ($page) {
            'tasks' => $this->tasks,
            'search', 'home', 'report' => $this->records,
            default => $this->records->where('kind', $page),
        };
        $from = $request->from ?: ($page === 'report' ? today()->startOfYear()->toDateString() : '');
        $to = $request->to ?: ($page === 'report' ? today()->toDateString() : '');
        $query = mb_strtolower((string) $request->q);
        $list = $base->filter(function (Record $record) use ($request, $from, $to, $query) {
            $day = $record->registerDate()->toDateString();
            $person = $this->users[$record->owner ?: $record->author];
            $text = implode(' ', [
                $record->title, $record->code, $record->symbol,
                $record->details['sender'] ?? '', $record->details['recipient'] ?? '', $person->name,
            ]);

            return (! $from || $day >= $from)
                && (! $to || $day <= $to)
                && (! $request->status || $request->status === $record->status)
                && (! $request->dept || $request->dept === $person->department)
                && (! $request->person || $request->integer('person') === $person->id)
                && (! $request->urgency || $record->urgency() === $request->urgency)
                && ($query === '' || str_contains(mb_strtolower($text), $query));
        });

        return compact('base', 'from', 'to', 'list');
    }
}
