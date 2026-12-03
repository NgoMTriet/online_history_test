<?php
require_once __DIR__ . '/../api/be_teacher_dashboard.php';
include __DIR__ . '/../includes/teacher_sidebar.php';

$examTypeBadges = [
    'REGULAR'   => ['text' => ' Đề luyện tập',      'bg' => '#dcfce7', 'color' => '#166534'],
    'MIDTERM_1' => ['text' => ' Đề thi • Giữa kì 1', 'bg' => '#dbeafe', 'color' => '#1e40af'],
    'FINAL_1'   => ['text' => ' Đề thi • Cuối kì 1', 'bg' => '#fee2e2', 'color' => '#991b1b'],
    'MIDTERM_2' => ['text' => ' Đề thi • Giữa kì 2', 'bg' => '#fef3c7', 'color' => '#92400e'],
    'FINAL_2'   => ['text' => ' Đề thi • Cuối kì 2', 'bg' => '#f3e8ff', 'color' => '#6b21a8'],
];

// Chuỗi query hiện tại để giữ bộ lọc khi bấm Sửa/Xóa
$currentFilterQuery = http_build_query(array_filter([
    'q'         => $filter_keyword,
    'grade'     => $filter_grade > 0 ? $filter_grade : '',
    'subject'   => $filter_subject,
    'exam_type' => $filter_type,
    'lock'      => $filter_lock,
], fn($v) => $v !== ''));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bảng điều khiển Giáo viên | EXAM365</title>
    <link rel="stylesheet" href="/../assets/css/UI_teacher.css">
</head>
<body>
<div class="et-overlay" id="etOverlay" onclick="etToggleSidebar()"></div>
  <div class="et-workspace">
    <header class="et-topbar">
      <div class="et-topbar-left">
        <button type="button" class="et-mobile-toggle" onclick="etToggleSidebar()" aria-label="Mở menu">☰</button>
        <div><div class="et-crumb">TEACHER / GIÁO VIÊN</div><div class="et-top-title">Tổng quan</div></div>
      </div>
      <div class="et-user"><span class="et-avatar">GV</span><span class="et-user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Giáo viên', ENT_QUOTES, 'UTF-8') ?></span></div>
    </header>
    <main class="et-content">
    <div class="container">
        <?php if (!empty($flash_message)): ?>
            <div class="alert alert-<?= $flash_type === 'success' ? 'success' : 'error' ?>">
                <?= $flash_type === 'success' ? '✅' : '⚠️' ?> <?= htmlspecialchars($flash_message) ?>
            </div>
        <?php endif; ?>

        <header class="welcome-header">
            <h2>Xin chào, Thầy/Cô <?= htmlspecialchars($teacher_name) ?></h2>
            <p>Bảng điều khiển quản lý đề thi, ngân hàng câu hỏi và xem kết quả học sinh.</p>
        </header>

        <div class="action-grid">
            <a href="teacher_exam.php" class="action-card">
                <div class="action-icon bg-blue">📝</div>
                <div class="action-info">
                    <h3>Tạo Đề Thi Mới</h3>
                    <p>Tạo thủ công hoặc bốc ngẫu nhiên câu hỏi theo cấu trúc</p>
                </div>
            </a>
            <a href="teacher_question.php" class="action-card">
                <div class="action-icon bg-amber">📚</div>
                <div class="action-info">
                    <h3>Ngân Hàng Câu Hỏi</h3>
                    <p>Thêm mới, chỉnh sửa và quản lý câu hỏi các khối</p>
                </div>
            </a>
            <a href="teacher_view_result.php" class="action-card">
                <div class="action-icon bg-green">📊</div>
                <div class="action-info">
                    <h3>Kết Quả Làm Bài</h3>
                    <p>Xem danh sách điểm số, lớp, ngày sinh và thời gian nộp bài</p>
                </div>
            </a>
            <a href="profile.php" class="action-card">
                <div class="action-icon bg-purple">⚙️</div>
                <div class="action-info">
                    <h3>Hồ Sơ Cá Nhân</h3>
                    <p>Cập nhật thông tin tài khoản và đổi mật khẩu</p>
                </div>
            </a>
        </div>

        <div class="card-table chart-card">
            <div class="table-header">
                <div>
                    <h2>📊 Thống kê tổng quan hệ thống</h2>
                    <p style="color:#64748b;font-size:15px;margin-top:5px">Tổng hợp tình hình đề thi, câu hỏi và kết quả học tập</p>
                </div>
            </div>
            <div style="position:relative;width:100%;height:380px">
                <canvas id="overviewChart"></canvas>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Tổng số đề thi</div>
                <div class="stat-value"><?= $total_exams ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Ngân hàng câu hỏi</div>
                <div class="stat-value"><?= $total_questions ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Lượt bài đã nộp</div>
                <div class="stat-value"><?= $total_submissions ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Điểm trung bình</div>
                <div class="stat-value"><?= $avg_score ?> <small style="font-size: 20px;">/10</small></div>
            </div>
        </div>

        <div class="card-table" id="examListSection">
            <div class="table-header">
                <h2>📋 Danh sách đề thi đã tạo (<?= count($recent_exams) ?> đề)</h2>
                <a href="teacher_exam.php" class="btn-link">+ Tạo đề mới</a>
            </div>

            <!-- BỘ LỌC DANH SÁCH ĐỀ THI -->
            <form method="GET" action="#examListSection" class="exam-filter-bar" id="examFilterForm">
                <div class="exam-filter-grid">
                    <div class="exam-filter-item">
                        <label for="filter_q">Tìm kiếm tên đề / chủ đề</label>
                        <input type="text" id="filter_q" name="q" value="<?= htmlspecialchars($filter_keyword, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nhập từ khóa tên đề...">
                    </div>

                    <div class="exam-filter-item">
                        <label for="filter_grade">Khối lớp</label>
                        <select id="filter_grade" name="grade" onchange="this.form.submit()">
                            <option value="0" <?= $filter_grade === 0 ? 'selected' : '' ?>>Tất cả khối</option>
                            <?php for ($g = 6; $g <= 9; $g++): ?>
                                <option value="<?= $g ?>" <?= $filter_grade === $g ? 'selected' : '' ?>>Khối <?= $g ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="exam-filter-item">
                        <label for="filter_subject">Môn học</label>
                        <select id="filter_subject" name="subject" onchange="this.form.submit()">
                            <option value="">Tất cả môn</option>
                            <?php foreach ($available_subjects as $subjName): ?>
                                <option value="<?= htmlspecialchars($subjName, ENT_QUOTES, 'UTF-8') ?>" <?= $filter_subject === $subjName ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($subjName, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="exam-filter-item">
                        <label for="filter_type">Kỳ thi / Loại đề</label>
                        <select id="filter_type" name="exam_type" onchange="this.form.submit()">
                            <option value="">Tất cả loại đề</option>
                            <option value="REGULAR" <?= $filter_type === 'REGULAR' ? 'selected' : '' ?>>Đề luyện tập</option>
                            <option value="MIDTERM_1" <?= $filter_type === 'MIDTERM_1' ? 'selected' : '' ?>>Giữa kì 1</option>
                            <option value="FINAL_1" <?= $filter_type === 'FINAL_1' ? 'selected' : '' ?>>Cuối kì 1</option>
                            <option value="MIDTERM_2" <?= $filter_type === 'MIDTERM_2' ? 'selected' : '' ?>>Giữa kì 2</option>
                            <option value="FINAL_2" <?= $filter_type === 'FINAL_2' ? 'selected' : '' ?>>Cuối kì 2</option>
                        </select>
                    </div>

                    <div class="exam-filter-item">
                        <label for="filter_lock">Bảo vệ</label>
                        <select id="filter_lock" name="lock" onchange="this.form.submit()">
                            <option value="">Tất cả</option>
                            <option value="public" <?= $filter_lock === 'public' ? 'selected' : '' ?>>Công khai</option>
                            <option value="locked" <?= $filter_lock === 'locked' ? 'selected' : '' ?>>Có mật khẩu</option>
                        </select>
                    </div>

                    <div class="exam-filter-actions">
                        <button type="submit" class="btn-filter-submit">🔍 Lọc</button>
                        <a href="<?= htmlspecialchars(strtok($_SERVER["REQUEST_URI"], '?'), ENT_QUOTES, 'UTF-8') ?>#examListSection" class="btn-filter-reset">🔄 Đặt lại</a>
                    </div>
                </div>
            </form>

            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 60px; text-align: center;">STT</th>
                            <th>Tên Đề Thi</th>
                            <th>Khối Lớp</th>
                            <th>Thời Gian</th>
                            <th>Khung Giờ Thi</th>
                            <th>Bảo Vệ</th>
                            <th>Lượt Làm</th>
                            <th>Hành Động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recent_exams)): ?>
                            <?php foreach ($recent_exams as $index => $exam): ?>
                                <?php
                                    $stt = $index + 1;
                                    $typeKey = $exam['exam_type'] ?? 'REGULAR';
                                    $badgeInfo = $examTypeBadges[$typeKey] ?? $examTypeBadges['REGULAR'];
                                    $topicCount = (int)($exam['topic_count'] ?? 0);
                                    $rawTopicNames = trim((string)($exam['topic_names'] ?? ''));
                                    $deleteHref = '?action=delete&exam_id=' . (int)$exam['exam_id']
                                        . ($currentFilterQuery !== '' ? '&' . $currentFilterQuery : '');
                                ?>
                                <tr>
                                    <td style="text-align: center;"><strong><?= $stt ?></strong></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                            <strong><?= htmlspecialchars($exam['title']) ?></strong>
                                            <span style="
                                                background-color: <?= $badgeInfo['bg'] ?>;
                                                color: <?= $badgeInfo['color'] ?>;
                                                padding: 3px 10px;
                                                border-radius: 999px;
                                                font-size: 12px;
                                                font-weight: 600;
                                                white-space: nowrap;
                                            ">
                                                <?= $badgeInfo['text'] ?>
                                            </span>
                                        </div>
                                        <?php if ($topicCount > 0 && $rawTopicNames !== ''): ?>
                                            <div style="font-size: 13px; color: #64748b; margin-top: 5px; font-weight: normal;">
                                                📖 Chủ đề:
                                                <?php if ($topicCount >= 2): ?>
                                                    <span class="topic-summary-badge" title="<?= htmlspecialchars($rawTopicNames, ENT_QUOTES, 'UTF-8') ?>">
                                                        Chủ đề tổng hợp (<?= $topicCount ?> chủ đề)
                                                    </span>
                                                <?php else: ?>
                                                    <span><?= htmlspecialchars($rawTopicNames, ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge-grade">
                                            <?= !empty($exam['subject_name']) ? htmlspecialchars($exam['subject_name']) . ' - ' : '' ?>Khối <?= $exam['grade'] ?>
                                        </span>
                                    </td>
                                    <td>⏱️ <?= $exam['duration'] ?> phút</td>
                                    <td style="font-size: 14px; color: var(--muted);">
                                        📅 Mở: <?= !empty($exam['start_time']) ? date('d/m/Y H:i', strtotime($exam['start_time'])) : 'Ngay lập tức' ?><br>
                                        🛑 Đóng: <?= !empty($exam['end_time']) ? date('d/m/Y H:i', strtotime($exam['end_time'])) : 'Không giới hạn' ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($exam['exam_password'])): ?>
                                            <span class="badge-lock">🔒 Mật khẩu</span>
                                        <?php else: ?>
                                            <span style="color: var(--muted);">Công khai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= $exam['total_attempts'] ?></strong> lượt</td>
                                    <td style="white-space: nowrap;">
                                        <a href="teacher_view_result.php?exam_id=<?= $exam['exam_id'] ?>" class="btn-link">📊 Kết quả</a>
                                        <button type="button" class="btn-edit" onclick='openEditModal(<?= json_encode($exam, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, <?= $stt ?>)'>✏️ Sửa</button>
                                        <a href="<?= htmlspecialchars($deleteHref, ENT_QUOTES, 'UTF-8') ?>" class="btn-delete" onclick="return confirm('⚠️ Bạn có chắc chắn muốn xóa đề thi số <?= $stt ?>: «<?= htmlspecialchars(addslashes($exam['title'])) ?>»?');">🗑️ Xóa</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: var(--muted); padding: 30px;">
                                    Không tìm thấy đề thi nào phù hợp với bộ lọc hiện tại.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT (CHỈ SỬA THÔNG TIN CHUNG CỦA ĐỀ THI, KHÔNG SỬA CÂU HỎI) -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-card">
            <div class="modal-header">
                <h3>✏️ Chỉnh sửa Đề thi <span id="modalExamStt"></span></h3>
                <button type="button" class="modal-close" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST" action="<?= $currentFilterQuery !== '' ? '?' . htmlspecialchars($currentFilterQuery, ENT_QUOTES, 'UTF-8') : '' ?>#examListSection" id="editForm">
                <input type="hidden" name="action" value="edit_exam">
                <input type="hidden" name="exam_id" id="edit_exam_id">

                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_title">Tên đề thi</label>
                        <input type="text" id="edit_title" name="title" required>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="edit_duration">Thời gian làm bài (phút)</label>
                            <input type="number" id="edit_duration" name="duration" min="1" max="300" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_exam_type">Kỳ thi / Loại đề</label>
                            <select id="edit_exam_type" name="exam_type">
                                <option value="REGULAR">📝 Đề luyện tập / Thường xuyên</option>
                                <option value="MIDTERM_1">🏆 Đề thi • Giữa kì 1</option>
                                <option value="FINAL_1">🏆 Đề thi • Cuối kì 1</option>
                                <option value="MIDTERM_2">🏆 Đề thi • Giữa kì 2</option>
                                <option value="FINAL_2">🏆 Đề thi • Cuối kì 2</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="edit_start_time">📅 Thời gian mở đề</label>
                            <input type="datetime-local" id="edit_start_time" name="start_time">
                        </div>
                        <div class="form-group">
                            <label for="edit_end_time">🛑 Thời gian đóng đề</label>
                            <input type="datetime-local" id="edit_end_time" name="end_time">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_password">🔑 Mật khẩu bài thi</label>
                        <input type="text" id="edit_password" name="exam_password" placeholder="Để trống nếu không đặt mật khẩu">
                    </div>

                    <div style="padding: 10px 14px; border-radius: 10px; background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; font-size: 13px;">
                        🔒 Danh sách câu hỏi trong đề (<strong id="editTotalQuestionsInfo">0</strong> câu) được khóa chỉnh sửa để đảm bảo tính nhất quán dữ liệu bài làm.
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeEditModal()">Hủy</button>
                    <button type="submit" class="btn-primary">Cập nhật thay đổi</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    const ctx = document.getElementById('overviewChart');
    new Chart(ctx, {
        data: {
            labels: ['Tổng số đề thi', 'Ngân hàng câu hỏi', 'Lượt bài đã nộp', 'Điểm trung bình'],
            datasets: [
                {
                    type: 'bar',
                    label: 'Số lượng',
                    data: [<?= $total_exams ?>, <?= $total_questions ?>, <?= $total_submissions ?>, null],
                    backgroundColor: ['#4f46e5', '#0d9488', '#f59e0b', 'transparent'],
                    borderRadius: 9,
                    yAxisID: 'y',
                    barThickness: 48
                },
                {
                    type: 'line',
                    label: 'Điểm trung bình (/10)',
                    data: [null, null, null, <?= $avg_score ?>],
                    borderColor: '#e11d48',
                    backgroundColor: '#e11d48',
                    pointRadius: 7,
                    pointHoverRadius: 10,
                    borderWidth: 3,
                    showLine: false,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 22 } } },
            scales: {
                y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Số lượng' }, ticks: { precision: 0 } },
                y1: { beginAtZero: true, min: 0, max: 10, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Điểm trung bình (/10)' } }
            }
        }
    });

    const editModal = document.getElementById('editModal');

    function openEditModal(exam, stt) {
        document.getElementById('modalExamStt').textContent = 'số ' + stt;
        document.getElementById('edit_exam_id').value = exam.exam_id;
        document.getElementById('edit_title').value = exam.title;
        document.getElementById('edit_duration').value = exam.duration;
        document.getElementById('edit_exam_type').value = exam.exam_type || 'REGULAR';
        document.getElementById('edit_password').value = exam.exam_password || '';
        document.getElementById('edit_start_time').value = exam.start_time ? formatDateTimeLocal(exam.start_time) : '';
        document.getElementById('edit_end_time').value = exam.end_time ? formatDateTimeLocal(exam.end_time) : '';
        document.getElementById('editTotalQuestionsInfo').textContent = exam.total_questions || 0;

        editModal.classList.add('active');
    }

    function closeEditModal() { editModal.classList.remove('active'); }
    function formatDateTimeLocal(dateTimeStr) {
        if (!dateTimeStr) return '';
        const dt = new Date(dateTimeStr);
        const year = dt.getFullYear();
        const month = String(dt.getMonth() + 1).padStart(2, '0');
        const day = String(dt.getDate()).padStart(2, '0');
        const hours = String(dt.getHours()).padStart(2, '0');
        const minutes = String(dt.getMinutes()).padStart(2, '0');
        return `${year}-${month}-${day}T${hours}:${minutes}`;
    }

    editModal.addEventListener('click', function(e) { if (e.target === editModal) closeEditModal(); });
    document.getElementById('editForm').addEventListener('submit', function(e) {
        const startVal = document.getElementById('edit_start_time').value;
        const endVal = document.getElementById('edit_end_time').value;
        if (startVal && endVal && new Date(endVal) <= new Date(startVal)) {
            e.preventDefault();
            alert('⚠️ Thời gian đóng đề thi phải sau thời gian mở đề thi!');
        }
    });
    </script>
    </main>
  </div>
</div>
<script>
function etToggleSidebar() {
  const sidebar = document.getElementById('etSidebar');
  const overlay = document.getElementById('etOverlay');
  if (sidebar) sidebar.classList.toggle('open');
  if (overlay) overlay.classList.toggle('show');
}
</script>
</body>
</html>