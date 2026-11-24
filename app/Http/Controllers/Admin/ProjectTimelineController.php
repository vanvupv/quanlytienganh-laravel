<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProjectTimeline;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProjectTimelineController extends Controller
{
    public function index(Request $request)
    {
        $query = ProjectTimeline::with('creator')
            ->orderByDesc('work_date')
            ->orderByDesc('sort_order')
            ->orderByDesc('id');

        $filters = [
            'q'      => trim((string) $request->input('q', '')),
            'date'   => $request->input('date', ''),
            'module' => $request->input('module', ''),
            'status' => $request->input('status', ''),
        ];

        if ($filters['q'] !== '') {
            $kw = $filters['q'];
            $query->where(function ($q) use ($kw) {
                $q->where('title', 'like', "%{$kw}%")
                  ->orWhere('summary', 'like', "%{$kw}%")
                  ->orWhere('details', 'like', "%{$kw}%");
            });
        }

        if ($filters['date'] !== '') {
            $query->whereDate('work_date', $filters['date']);
        }

        if ($filters['module'] !== '') {
            $query->where('module', $filters['module']);
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        $items = $query->get();

        // Nhóm theo ngày (work_date), trong mỗi ngày sắp xếp tăng dần theo sort_order / time_slot để đọc theo dòng thời gian
        $groupedTimelines = $items->groupBy(function ($item) {
            return $item->work_date->format('Y-m-d');
        })->map(function ($dayItems) {
            return $dayItems->sortBy([
                ['sort_order', 'asc'],
                ['time_slot', 'asc'],
                ['id', 'asc'],
            ])->values();
        });

        $todayStr = Carbon::today()->toDateString();

        $allQuery = ProjectTimeline::query();
        $stats = [
            'total'       => (clone $allQuery)->count(),
            'completed'   => (clone $allQuery)->where('status', 'completed')->count(),
            'in_progress' => (clone $allQuery)->where('status', 'in_progress')->count(),
            'today_count' => (clone $allQuery)->whereDate('work_date', $todayStr)->count(),
            'total_days'  => (clone $allQuery)->distinct('work_date')->count('work_date'),
        ];

        $availableDates = ProjectTimeline::selectRaw('DISTINCT DATE(work_date) as d')
            ->orderByDesc('d')
            ->pluck('d');

        $modules = ProjectTimeline::moduleOptions();
        $statuses = ProjectTimeline::statusOptions();

        return view('admin.timeline.index', compact(
            'groupedTimelines',
            'stats',
            'availableDates',
            'modules',
            'statuses',
            'filters',
            'todayStr'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateEntry($request);
        $validated['created_by'] = auth()->id();

        if (empty($validated['sort_order'])) {
            $maxOrder = ProjectTimeline::whereDate('work_date', $validated['work_date'])->max('sort_order');
            $validated['sort_order'] = ($maxOrder ?? 0) + 1;
        }

        ProjectTimeline::create($validated);

        return redirect()->route('admin.timeline.index')
            ->with('success', 'Đã thêm mốc công việc mới vào Timeline dự án!');
    }

    public function update(Request $request, $id)
    {
        $entry = ProjectTimeline::findOrFail($id);
        $validated = $this->validateEntry($request);

        $entry->update($validated);

        return redirect()->route('admin.timeline.index')
            ->with('success', 'Đã cập nhật mốc công việc trên Timeline dự án!');
    }

    public function destroy($id)
    {
        $entry = ProjectTimeline::findOrFail($id);
        $entry->delete();

        return redirect()->route('admin.timeline.index')
            ->with('success', 'Đã xóa mốc công việc khỏi Timeline dự án!');
    }

    private function validateEntry(Request $request): array
    {
        $moduleKeys = implode(',', array_keys(ProjectTimeline::moduleOptions()));
        $statusKeys = implode(',', array_keys(ProjectTimeline::statusOptions()));

        $data = $request->validate([
            'work_date'    => 'required|date',
            'time_slot'    => 'nullable|string|max:50',
            'module'       => "required|string|in:{$moduleKeys}",
            'title'        => 'required|string|max:255',
            'summary'      => 'nullable|string',
            'details_text' => 'nullable|string',
            'files_text'   => 'nullable|string',
            'status'       => "required|string|in:{$statusKeys}",
            'priority'     => 'required|string|in:high,normal,low',
            'sort_order'   => 'nullable|integer|min:0',
        ]);

        $details = collect(preg_split('/\r\n|\r|\n/', (string) ($data['details_text'] ?? '')))
            ->map(fn ($line) => trim(ltrim(trim($line), '-•* ')))
            ->filter()
            ->values()
            ->all();

        $files = collect(preg_split('/\r\n|\r|\n/', (string) ($data['files_text'] ?? '')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        return [
            'work_date'     => $data['work_date'],
            'time_slot'     => $data['time_slot'] ?? null,
            'module'        => $data['module'],
            'title'         => $data['title'],
            'summary'       => $data['summary'] ?? null,
            'details'       => $details,
            'files_changed' => $files,
            'status'        => $data['status'],
            'priority'      => $data['priority'],
            'sort_order'    => (int) ($data['sort_order'] ?? 0),
        ];
    }
}
