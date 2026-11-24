<?php

namespace Database\Seeders;

use App\Models\ProjectTimeline;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectTimelineSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('role', 'admin')->value('id');

        $todayItems = [
            [
                'work_date' => '2026-11-22',
                'time_slot' => '12:20',
                'module' => 'vocabulary',
                'title' => 'Xây dựng Kho âm thanh phát âm đa giọng (Multi-Accent Audio Library)',
                'summary' => 'Cho phép lưu trữ và luyện nghe nhiều bản âm thanh khác nhau (US, UK, AU, IN, SG, nam/nữ, giọng đối tác...) cho từng từ vựng ngay tại Popup trên Header trang Chi tiết từ vựng.',
                'details' => [
                    'Tạo bảng vocab_audios (quan hệ 1 từ vựng — nhiều âm thanh) và Model VocabAudio.',
                    'Xây dựng Popup Kho âm thanh 2 tab (Đã lưu / Thêm âm thanh) kèm badge đếm số bản lưu cạnh nút Phát âm.',
                    'Hỗ trợ 3 nguồn âm thanh: tải file (.mp3/.wav/.m4a/.ogg/.webm/.aac tối đa 15MB), ghi âm trực tiếp bằng micro trên trình duyệt và dán link URL.',
                    'Tích hợp tính năng nghe từng giọng, nghe nối tiếp tự động (nghỉ 0.6s), chỉnh tốc độ 0.75x / 1.0x / 1.25x, đặt giọng Mặc định, Sửa và Xóa đồng bộ tệp vật lý.',
                    'Cập nhật nút Phát âm nhanh ưu tiên phát bản Mặc định → Free Dictionary API → fallback Web Speech API.',
                ],
                'files_changed' => [
                    'database/migrations/2026_11_22_000000_create_vocab_audios_table.php',
                    'app/Models/Vocabulary/VocabAudio.php',
                    'app/Http/Controllers/VocabularyController.php',
                    'resources/views/vocabularies/show.blade.php',
                ],
                'status' => 'completed',
                'priority' => 'high',
                'sort_order' => 1,
            ],
            [
                'work_date' => '2026-11-22',
                'time_slot' => '13:05',
                'module' => 'vocabulary',
                'title' => 'Nội dung toàn bộ bài học, Chèn Media (Ảnh/GIF/Video) & Lịch sử phiên bản',
                'summary' => 'Xây dựng hệ thống soạn thảo bài học chuẩn của Admin và cho phép người dùng cá nhân hóa toàn bộ bài học có lưu lịch sử phiên bản không ghi đè.',
                'details' => [
                    'Thêm cột lesson_content vào vocab_words (Bản gốc Admin) và tạo bảng vocab_lesson_versions + Model VocabLessonVersion.',
                    'Phân vai rõ ràng: Admin có nút Lưu làm Bản gốc Admin; học viên tự do chỉnh sửa bài học cá nhân lưu thành các phiên bản v1, v2, v3... không ảnh hưởng bản gốc.',
                    'Tích hợp thanh công cụ Rich Text (B, I, U, H3, H4, danh sách, trích dẫn, Highlight, xóa định dạng).',
                    'Bổ sung chèn trực tiếp Hình ảnh / ảnh động GIF (upload hoặc URL) và Video (upload hoặc nhúng YouTube/Shorts) vào nội dung bài học.',
                    'Xây dựng Popup Lịch sử phiên bản: xem trước từng bản, khôi phục an toàn (tạo phiên bản mới) và nút Về bản gốc Admin.',
                ],
                'files_changed' => [
                    'database/migrations/2026_11_22_010000_add_lesson_content_to_vocab_words_table.php',
                    'database/migrations/2026_11_22_020000_create_vocab_lesson_versions_table.php',
                    'app/Models/Vocabulary/VocabLessonVersion.php',
                    'app/Http/Controllers/VocabularyController.php',
                    'resources/views/vocabularies/show.blade.php',
                ],
                'status' => 'completed',
                'priority' => 'high',
                'sort_order' => 2,
            ],
            [
                'work_date' => '2026-11-22',
                'time_slot' => '13:55',
                'module' => 'vocabulary',
                'title' => 'Nghĩa chính mặc định (Primary Meaning) & Cải tiến bố cục trang Chi tiết từ vựng',
                'summary' => 'Làm nổi bật 1 nghĩa chính mặc định ngay vùng giữa Header, hỗ trợ đổi nghĩa chính nhanh và tối ưu bố cục trang với Sidebar phải cố định cùng Cây tiến trình Kanban ngang.',
                'details' => [
                    'Thêm cột is_primary vào bảng vocab_properties và cập nhật Model VocabProperty.',
                    'Hiển thị nổi bật Nghĩa chính mặc định (badge ★ Nghĩa chính, loại từ POS, nghĩa tiếng Việt, ví dụ ngắn) ngay vùng giữa Header.',
                    'Thêm nút Đổi nghĩa chính mở popup chọn nhanh bất kỳ nét nghĩa nào khác (POST /vocabulary/{wordId}/properties/{propertyId}/primary).',
                    'Tối ưu bố cục trang show.blade.php: Sidebar phải cố định (position-sticky) song song với Bài học và Cây tiến trình hàng ngang cuộn mượt (hỗ trợ ≥ 4 giai đoạn, 6 màu viền tuần hoàn).',
                ],
                'files_changed' => [
                    'database/migrations/2026_11_22_030000_add_is_primary_to_vocab_properties_table.php',
                    'app/Models/Vocabulary/VocabProperty.php',
                    'resources/views/vocabularies/show.blade.php',
                    'resources/views/vocabularies/vocabulary.blade.php',
                ],
                'status' => 'completed',
                'priority' => 'normal',
                'sort_order' => 3,
            ],
            [
                'work_date' => '2026-11-22',
                'time_slot' => '18:55',
                'module' => 'vocabulary',
                'title' => 'Phân loại Độ thông dụng của từ (4 mức chuẩn) & Đồng bộ Danh sách / Excel',
                'summary' => 'Giúp người học phân biệt từ cốt lõi cần học sâu và từ hiếm gặp chỉ cần nhận biết, đồng bộ từ trang chi tiết đến bộ lọc danh sách và Nhập/Xuất Excel.',
                'details' => [
                    'Thêm cột frequency_level vào bảng vocab_words với 4 mức chuẩn: Rất thông dụng (Top 1k–3k), Thông dụng (Top 3k–5k), Chuyên ngành / TB và Ít gặp / Chỉ cần biết.',
                    'Hiển thị badge độ thông dụng trên Header trang Chi tiết từ vựng kèm popup đổi mức nhanh (POST /vocabulary/{id}/frequency).',
                    'Hiển thị biểu tượng độ thông dụng cạnh từng từ trong cột Word và bổ sung bộ lọc Độ thông dụng ở trang Danh sách từ vựng (voca.blade.php).',
                    'Cập nhật tính năng Nhập / Xuất Excel hỗ trợ cột Độ thông dụng.',
                ],
                'files_changed' => [
                    'database/migrations/2026_11_22_040000_add_frequency_level_to_vocab_words_table.php',
                    'app/Models/Vocabulary/VocabWord.php',
                    'resources/views/vocabularies/voca.blade.php',
                    'resources/views/vocabularies/show.blade.php',
                ],
                'status' => 'completed',
                'priority' => 'normal',
                'sort_order' => 4,
            ],
            [
                'work_date' => '2026-11-22',
                'time_slot' => '19:17',
                'module' => 'vocabulary',
                'title' => 'Thời gian học dự kiến & Bộ bấm giờ học thực tế (tách biệt với Thời gian ôn tập)',
                'summary' => 'Tách bạch hoàn toàn Thời gian học từ mới (study_time_minutes) với Thời gian ôn tập (review_time_minutes), có ước tính tự động và bộ bấm giờ trực tiếp.',
                'details' => [
                    'Thêm cột estimated_study_minutes vào bảng vocab_words, tự động ước tính theo độ dài từ + 2 phút cho mỗi nét nghĩa mở rộng.',
                    'Hiển thị pill Dự kiến học ở Header và Sidebar phải, cho phép chỉnh sửa thủ công hoặc đặt lại mức tự động (POST /vocabulary/{id}/study-time/estimate).',
                    'Xây dựng bộ bấm giờ phiên học trong Sidebar phải (Bắt đầu / Tạm dừng / Đặt lại / Lưu) kèm thanh tiến độ Đã học / Dự kiến.',
                    'Lưu thời gian phiên học (POST /vocabulary/{id}/study-time/log) chỉ cộng vào Thời gian học và đồng bộ thống kê theo tháng ở trang Từ vựng của tôi.',
                ],
                'files_changed' => [
                    'database/migrations/2026_11_22_050000_add_estimated_study_minutes_to_vocab_words_table.php',
                    'routes/web.php',
                    'app/Http/Controllers/VocabularyController.php',
                    'resources/views/vocabularies/show.blade.php',
                ],
                'status' => 'completed',
                'priority' => 'high',
                'sort_order' => 5,
            ],
            [
                'work_date' => '2026-11-22',
                'time_slot' => '19:45',
                'module' => 'vocabulary',
                'title' => 'Quy trình học 1 từ vựng mới (5 bước chủ động) & Lịch sử các phiên học',
                'summary' => 'Xây dựng quy trình học chủ động 5 bước đồng bộ 2 chế độ giao diện (Popup tương tác + Checklist Sidebar) và lưu trữ chi tiết từng phiên học.',
                'details' => [
                    'Tạo bảng vocab_study_sessions và bổ sung các cột chi tiết kết quả từng bước cùng Model VocabStudySession.',
                    'Thiết kế 5 bước học chủ động: (1) Nghe & nhại phát âm → (2) Nắm nghĩa & hình ảnh → (3) Luyện gõ chính tả → (4) Tự đặt câu ví dụ (có tùy chọn tự lưu thành phiên bản mới trong bài học) → (5) Gợi nhớ nhanh & Lưu.',
                    'Đồng bộ 2 chiều giữa Popup Học theo hướng dẫn (5 bước) — hỗ trợ công tắc Học nhanh (2 bước) cho từ ít gặp — và Checklist 5 bước ngay trên Sidebar phải.',
                    'Tách Sidebar phải thành 2 tab Lịch sử học và Lịch sử ôn, cho phép bấm vào từng phiên học để mở Popup xem kết quả chi tiết đủ 5 bước.',
                ],
                'files_changed' => [
                    'database/migrations/2026_11_22_060000_create_vocab_study_sessions_table.php',
                    'database/migrations/2026_11_22_063000_add_details_to_vocab_study_sessions_table.php',
                    'app/Models/Vocabulary/VocabStudySession.php',
                    'resources/views/vocabularies/show.blade.php',
                ],
                'status' => 'completed',
                'priority' => 'high',
                'sort_order' => 6,
            ],
            [
                'work_date' => '2026-11-22',
                'time_slot' => '20:18',
                'module' => 'vocabulary',
                'title' => 'Nâng cấp Quy trình Ôn tập từ mới (4 cấp độ từ cơ bản đến cao cấp)',
                'summary' => 'Mở rộng màn hình ôn tập (/vocabulary/{id}/review) với 4 chế độ ôn luyện chủ động (Active Recall) và màn hình xem chi tiết bài ôn.',
                'details' => [
                    'Cấp 1 (modular): Ôn theo từng phần tùy chọn (Chính tả, Nghĩa, Ví dụ ngữ cảnh, Nghe đa giọng ẩn chữ), tự chia lại thang điểm 100 công bằng.',
                    'Cấp 2 (outline_form): Điền theo Mục lục cố định & Form mẫu sẵn bám sát cấu trúc bài học.',
                    'Cấp 3 cao cấp (blank_sheet): Ẩn hoàn toàn bài học để tự chép lại từ trí nhớ, đối chiếu 2 cột song song với tài liệu hiện có và tự tính % độ khớp từ khóa quan trọng.',
                    'Chế độ bổ sung (flashcard): Lật thẻ nhanh 30 giây, tự đánh giá 3 mức (Quên 0đ / Hơi nhớ 60đ / Nhớ rõ 100đ) và lưu điểm vào Lịch sử ôn.',
                    'Cập nhật trang xem chi tiết lượt ôn (review-detail.blade.php) hiển thị đầy đủ kết quả theo từng chế độ.',
                ],
                'files_changed' => [
                    'app/Http/Controllers/VocabularyController.php',
                    'resources/views/vocabularies/review.blade.php',
                    'resources/views/vocabularies/review-detail.blade.php',
                ],
                'status' => 'completed',
                'priority' => 'high',
                'sort_order' => 7,
            ],
            [
                'work_date' => '2026-11-22',
                'time_slot' => '20:19',
                'module' => 'docs',
                'title' => 'Hoàn thiện Tài liệu đặc tả chức năng Chi tiết Từ vựng (9 Sections)',
                'summary' => 'Cập nhật đầy đủ tài liệu đặc tả cho toàn bộ 9 phân mục chức năng mới xây dựng trong ngày 22/11/2026.',
                'details' => [
                    'Ghi nhận chi tiết 9 phần từ Điều hướng & Header, Kho âm thanh đa giọng, Nội dung bài học & Phiên bản, Cây tiến trình Kanban, Sidebar Thống kê, Độ thông dụng, Thời gian học, Quy trình học 5 bước đến Quy trình ôn tập 4 cấp độ.',
                ],
                'files_changed' => [
                    'docs-quanlytienganh/tailieu-tienganh/2. Tài liệu chức năng CHI TIẾT TỪ VỰNG -- 22112026.md',
                ],
                'status' => 'completed',
                'priority' => 'normal',
                'sort_order' => 8,
            ],
            [
                'work_date' => '2026-11-22',
                'time_slot' => '20:25',
                'module' => 'system',
                'title' => 'Xây dựng phân hệ Timeline Dự Án (Chỉ tài khoản Admin truy cập)',
                'summary' => 'Tạo trang quản lý nhật ký & mốc tiến độ phát triển dự án theo ngày, bảo vệ bằng quyền Admin và lưu trữ toàn bộ công việc hoàn thành ngày 22/11/2026.',
                'details' => [
                    'Tạo bảng project_timelines, Model ProjectTimeline và Controller ProjectTimelineController.',
                    'Bảo vệ toàn bộ route /admin/project-timeline với middleware auth + admin; chỉ hiển thị menu Timeline Dự Án cho tài khoản có role = admin.',
                    'Thiết kế giao diện Timeline dọc nhóm theo ngày, có bộ lọc (từ khóa, ngày, phân hệ, trạng thái), thống kê KPI và chức năng Thêm / Sửa / Xóa mốc công việc.',
                    'Nạp sẵn toàn bộ danh sách công việc đã hoàn thành trong ngày 22/11/2026 vào cơ sở dữ liệu.',
                ],
                'files_changed' => [
                    'database/migrations/2026_11_22_070000_create_project_timelines_table.php',
                    'app/Models/ProjectTimeline.php',
                    'app/Http/Controllers/Admin/ProjectTimelineController.php',
                    'database/seeders/ProjectTimelineSeeder.php',
                    'resources/views/admin/timeline/index.blade.php',
                    'resources/views/layouts/sidebar.blade.php',
                    'routes/web.php',
                ],
                'status' => 'completed',
                'priority' => 'high',
                'sort_order' => 9,
            ],
        ];

        foreach ($todayItems as $item) {
            ProjectTimeline::updateOrCreate(
                [
                    'work_date' => $item['work_date'],
                    'title' => $item['title'],
                ],
                array_merge($item, ['created_by' => $adminId])
            );
        }
    }
}
