<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectTimeline extends Model
{
    use HasFactory;

    protected $table = 'project_timelines';

    protected $fillable = [
        'work_date',
        'time_slot',
        'module',
        'title',
        'summary',
        'details',
        'files_changed',
        'status',
        'priority',
        'created_by',
        'sort_order',
    ];

    protected $casts = [
        'work_date' => 'date',
        'details' => 'array',
        'files_changed' => 'array',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function moduleOptions(): array
    {
        return [
            'vocabulary' => ['label' => 'Từ Vựng', 'icon' => '🌳', 'color' => '#059669', 'bg' => '#ecfdf5'],
            'grammar'    => ['label' => 'Ngữ Pháp', 'icon' => '⏱️', 'color' => '#2563eb', 'bg' => '#eff6ff'],
            'listening'  => ['label' => 'Luyện Nghe', 'icon' => '🎧', 'color' => '#7c3aed', 'bg' => '#f5f3ff'],
            'reading'    => ['label' => 'Đọc Hiểu / Lọc File', 'icon' => '🔎', 'color' => '#0891b2', 'bg' => '#ecfeff'],
            'assessment' => ['label' => 'Đề Thi', 'icon' => '📝', 'color' => '#d97706', 'bg' => '#fffbeb'],
            'document'   => ['label' => 'Tài Liệu', 'icon' => '📚', 'color' => '#4f46e5', 'bg' => '#eef2ff'],
            'ui_ux'      => ['label' => 'Giao Diện (UI/UX)', 'icon' => '🎨', 'color' => '#db2777', 'bg' => '#fdf2f8'],
            'docs'       => ['label' => 'Tài Liệu Đặc Tả', 'icon' => '📄', 'color' => '#475569', 'bg' => '#f1f5f9'],
            'system'     => ['label' => 'Hệ Thống / Admin', 'icon' => '⚙️', 'color' => '#0f172a', 'bg' => '#e2e8f0'],
            'general'    => ['label' => 'Chung', 'icon' => '📌', 'color' => '#64748b', 'bg' => '#f8fafc'],
        ];
    }

    public static function statusOptions(): array
    {
        return [
            'completed'   => ['label' => 'Hoàn thành', 'icon' => '✅', 'color' => '#059669', 'bg' => '#ecfdf5'],
            'in_progress' => ['label' => 'Đang thực hiện', 'icon' => '🚧', 'color' => '#d97706', 'bg' => '#fffbeb'],
            'planned'     => ['label' => 'Kế hoạch', 'icon' => '🗓️', 'color' => '#2563eb', 'bg' => '#eff6ff'],
        ];
    }
}
