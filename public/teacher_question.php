<?php
require_once __DIR__ . '/../api/be_teacher_question.php';
include __DIR__ . '/../includes/teacher_sidebar.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý ngân hàng câu hỏi | EXAM365</title>
    <link rel="stylesheet" href="../assets/css/UI_teacher.css">
    <script>
        function onGradeChange(select) {
            window.location.href = '?grade=' + encodeURIComponent(select.value);
        }
        function onSubjectChange(select) {
            const grade = document.getElementById('grade_select').value;
            window.location.href = '?grade=' + encodeURIComponent(grade)
                + '&subject_id=' + encodeURIComponent(select.value);
        }
        function onTopicSelect(select) {
            const grade = document.getElementById('grade_select').value;
            const subject = document.getElementById('subject_select').value;
            window.location.href = '?grade=' + encodeURIComponent(grade)
                + '&subject_id=' + encodeURIComponent(subject)
                + '&topic_id=' + encodeURIComponent(select.value);
        }
        function onFilterChange(level) {
            const form = document.getElementById('qbFilterForm');
            if (level === 'grade') {
                document.getElementById('filter_subject_id').value = '0';
                document.getElementById('filter_topic_id').value = '0';
            } else if (level === 'subject') {
                document.getElementById('filter_topic_id').value = '0';
            }
            form.submit();
        }
    </script>
</head>
<body>
<div class="et-overlay" id="etOverlay" onclick="etToggleSidebar()"></div>
  <div class="et-workspace">
    <header class="et-topbar">
      <div class="et-topbar-left">
        <button type="button" class="et-mobile-toggle" onclick="etToggleSidebar()" aria-label="Mở menu">☰</button>
        <div><div class="et-crumb">TEACHER / GIÁO VIÊN</div><div class="et-top-title">Ngân hàng câu hỏi</div></div>
      </div>
      <div class="et-user"><span class="et-avatar">GV</span><span class="et-user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Giáo viên', ENT_QUOTES, 'UTF-8') ?></span></div>
    </header>
    <main class="et-content">
<div class="container">
    <header class="page-header">
        <div class="page-title">
            <div class="title-icon">📚</div>
            <div>
                <h1>Ngân hàng câu hỏi</h1>
            </div>
        </div>
    </header>

    <?= $message ?>

    <section class="card">
        <div class="card-heading">
            <div class="step-number">01</div>
            <div>
                <h2>Chọn hoặc tạo chủ đề</h2>
                <p class="section-description">Chọn khối lớp, môn học và chủ đề trước khi nhập câu hỏi vào ngân hàng.</p>
            </div>
        </div>

        <div class="grid-2">
            <div>
                <div class="form-group">
                    <label for="grade_select">Khối lớp</label>
                    <select id="grade_select" onchange="onGradeChange(this)">
                        <?php for ($grade = 6; $grade <= 9; $grade++): ?>
                            <option value="<?= $grade ?>" <?= $selected_grade === $grade ? 'selected' : '' ?>>Lớp <?= $grade ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="subject_select">Môn học</label>
                    <select id="subject_select" onchange="onSubjectChange(this)">
                        <?php foreach ($subjects_list as $subj): ?>
                            <option value="<?= (int)$subj['subject_id'] ?>" <?= $selected_subject_id === (int)$subj['subject_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($subj['subject_name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="topic_select">Chủ đề hiện có</label>
                    <select id="topic_select" onchange="onTopicSelect(this)">
                        <option value="0">-- Chọn chủ đề --</option>
                        <?php foreach ($topics_list as $topic): ?>
                            <option value="<?= (int)$topic['topic_id'] ?>" <?= $selected_topic_id === (int)$topic['topic_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($topic['topic_name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="topic-create">
                <form method="POST">
                    <input type="hidden" name="action" value="create_topic">
                    <input type="hidden" name="grade" value="<?= $selected_grade ?>">
                    <input type="hidden" name="subject_id" value="<?= $selected_subject_id ?>">
                    <?php if ($selected_topic_id > 0): ?>
                        <input type="hidden" name="topic_id" value="<?= $selected_topic_id ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="new_topic_name">Tạo chủ đề cho lớp <?= $selected_grade ?></label>
                        <input type="text" id="new_topic_name" name="new_topic_name" placeholder="Ví dụ: Việt Nam từ 1930 đến 1945" maxlength="255" required>
                    </div>
                    <button type="submit" class="btn btn-warning">＋ Tạo chủ đề mới</button>
                </form>
            </div>
        </div>
    </section>

    <?php if ($current_topic): ?>
        <div class="alert alert-info">
            <div>Đang làm việc với chủ đề <strong><?= htmlspecialchars($current_topic['topic_name'], ENT_QUOTES, 'UTF-8') ?></strong> — Môn <?= htmlspecialchars($current_subject_name, ENT_QUOTES, 'UTF-8') ?> — Lớp <?= (int)$current_topic['grade'] ?></div>
        </div>

        <section class="card">
            <div class="card-heading">
                <div class="step-number">02A</div>
                <div>
                    <h2>Import câu hỏi từ Excel</h2>
                    <p class="section-description">Thêm nhiều câu hỏi cùng lúc vào chủ đề đang chọn.</p>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="import_excel">
                <input type="hidden" name="grade" value="<?= $selected_grade ?>">
                <input type="hidden" name="subject_id" value="<?= $selected_subject_id ?>">
                <input type="hidden" name="topic_id" value="<?= $selected_topic_id ?>">

                <div class="form-group">
                    <label for="excel_file">Chọn file Excel</label>
                    <input type="file" id="excel_file" name="excel_file" accept=".xlsx,.xls,.csv" required>
                </div>

                <div class="file-hint">
                    <strong>Cấu trúc file Excel:</strong><br><br>
                    <span class="option-label">Cột A</span> Nội dung câu hỏi<br>
                    <span class="option-label">Cột B–E</span> Đáp án A, B, C, D<br>
                    <span class="option-label">Cột F</span> Đáp án đúng: A, B, C hoặc D<br>
                    <span class="option-label">Cột G</span> Độ khó: EASY, MEDIUM hoặc HARD<br>
                    <span class="option-label">Cột H</span> Lời giải chi tiết
                </div>

                <div class="form-footer">
                    <button type="submit" class="btn btn-success">Import câu hỏi</button>
                </div>
            </form>
        </section>

        <section class="card" id="manualQuestionCard">
            <div class="card-heading">
                <div class="step-number">02B</div>
                <div>
                    <h2>Thêm câu hỏi thủ công</h2>
                    <p class="section-description">Nhập từng câu hỏi, lựa chọn đáp án đúng và lời giải vào chủ đề <strong><?= htmlspecialchars($current_topic['topic_name'], ENT_QUOTES, 'UTF-8') ?></strong>.</p>
                </div>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="add_manual">
                <input type="hidden" name="grade" value="<?= $selected_grade ?>">
                <input type="hidden" name="subject_id" value="<?= $selected_subject_id ?>">
                <input type="hidden" name="topic_id" value="<?= $selected_topic_id ?>">

                <div class="form-group">
                    <label for="question">Nội dung câu hỏi</label>
                    <textarea id="question" name="question" rows="3" placeholder="Nhập nội dung câu hỏi..." required></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="option_a">Đáp án A</label>
                        <input type="text" id="option_a" name="option_a" placeholder="Nhập đáp án A" required>
                    </div>
                    <div class="form-group">
                        <label for="option_b">Đáp án B</label>
                        <input type="text" id="option_b" name="option_b" placeholder="Nhập đáp án B" required>
                    </div>
                    <div class="form-group">
                        <label for="option_c">Đáp án C</label>
                        <input type="text" id="option_c" name="option_c" placeholder="Nhập đáp án C">
                    </div>
                    <div class="form-group">
                        <label for="option_d">Đáp án D</label>
                        <input type="text" id="option_d" name="option_d" placeholder="Nhập đáp án D">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="correct_option">Đáp án đúng</label>
                        <select id="correct_option" name="correct_option" required onchange="onCorrectSelectChange('manual')">
                            <option value="A">Đáp án A</option>
                            <option value="B">Đáp án B</option>
                            <option value="C">Đáp án C</option>
                            <option value="D">Đáp án D</option>
                        </select>

                        <!-- Ô TICK GHIM DƯỚI Ô ĐÁP ÁN ĐÚNG -->
                        <label class="fix-option-checkbox" for="is_fixed_correct">
                            <input type="checkbox" id="is_fixed_correct" name="is_fixed" value="1" onchange="onFixCheckboxToggle('manual')">
                            <span>📌 Ghim đáp án đúng (Tất cả ý trên đều đúng)</span>
                        </label>
                        <small class="fix-option-hint" id="manual_fix_hint">
                            Tick chọn để cố định vị trí đáp án này (không bị đảo khi trộn đề).
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="difficulty">Độ khó câu hỏi</label>
                        <select id="difficulty" name="difficulty" required>
                            <option value="EASY">EASY - Dễ</option>
                            <option value="MEDIUM">MEDIUM - Trung bình</option>
                            <option value="HARD">HARD - Khó</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="explanation">Lời giải chi tiết</label>
                    <textarea id="explanation" name="explanation" rows="3" placeholder="Giải thích vì sao đáp án được chọn là đúng..."></textarea>
                </div>

                <div class="form-footer">
                    <button type="submit" class="btn btn-success">Lưu câu hỏi</button>
                </div>
            </form>
        </section>
    <?php else: ?>
        <div class="alert alert-warning">⚠️ Hãy chọn hoặc tạo chủ đề ở Bước 1 trước khi import hoặc thêm câu hỏi mới.</div>
    <?php endif; ?>

    <!-- BƯỚC 03: NGÂN HÀNG CÂU HỎI (LỌC LỚP / MÔN / CHỦ ĐỀ + XEM 4 ĐÁP ÁN + SỬA / XÓA) -->
    <section class="card" id="questionBankSection">
        <div class="card-heading" style="justify-content: space-between; align-items: center; flex-wrap: wrap;">
            <div style="display: flex; align-items: flex-start; gap: 13px;">
                <div class="step-number">03</div>
                <div>
                    <h2>Danh sách ngân hàng câu hỏi (<?= count($questions_list) ?> câu)</h2>
                    <p class="section-description">Lọc theo lớp, môn, chủ đề và xem đầy đủ 4 đáp án, đáp án đúng, sửa hoặc xóa câu hỏi.</p>
                </div>
            </div>
            <?php if ($current_topic): ?>
                <a href="#manualQuestionCard" class="btn btn-primary">＋ Thêm câu hỏi vào chủ đề này</a>
            <?php endif; ?>
        </div>

        <!-- Bộ lọc Lớp - Môn - Chủ đề -->
        <div class="filter-bar">
            <form method="GET" action="#questionBankSection" id="qbFilterForm" class="filter-form">
                <input type="hidden" name="grade" value="<?= $selected_grade ?>">
                <input type="hidden" name="subject_id" value="<?= $selected_subject_id ?>">
                <input type="hidden" name="topic_id" value="<?= $selected_topic_id ?>">

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_grade">Lọc theo khối lớp</label>
                    <select id="filter_grade" name="filter_grade" onchange="onFilterChange('grade')">
                        <option value="0" <?= $filter_grade === 0 ? 'selected' : '' ?>>-- Tất cả khối lớp --</option>
                        <?php for ($g = 6; $g <= 9; $g++): ?>
                            <option value="<?= $g ?>" <?= $filter_grade === $g ? 'selected' : '' ?>>Lớp <?= $g ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_subject_id">Lọc theo môn học</label>
                    <select id="filter_subject_id" name="filter_subject_id" onchange="onFilterChange('subject')">
                        <option value="0" <?= $filter_subject_id === 0 ? 'selected' : '' ?>>-- Tất cả môn học --</option>
                        <?php foreach ($filter_subjects_list as $fSubj): ?>
                            <option value="<?= (int)$fSubj['subject_id'] ?>" <?= $filter_subject_id === (int)$fSubj['subject_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($fSubj['subject_name'], ENT_QUOTES, 'UTF-8') ?><?= $filter_grade === 0 ? ' (Lớp ' . (int)$fSubj['grade'] . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_topic_id">Lọc theo chủ đề</label>
                    <select id="filter_topic_id" name="filter_topic_id" onchange="onFilterChange('topic')">
                        <option value="0" <?= $filter_topic_id === 0 ? 'selected' : '' ?>>-- Tất cả chủ đề --</option>
                        <?php foreach ($filter_topics_list as $fTopic): ?>
                            <option value="<?= (int)$fTopic['topic_id'] ?>" <?= $filter_topic_id === (int)$fTopic['topic_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($fTopic['topic_name'], ENT_QUOTES, 'UTF-8') ?><?= $filter_grade === 0 ? ' (Lớp ' . (int)$fTopic['grade'] . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: flex; gap: 8px;">
                    <a href="?grade=<?= $selected_grade ?>&subject_id=<?= $selected_subject_id ?>&topic_id=<?= $selected_topic_id ?>&filter_grade=0&filter_subject_id=0&filter_topic_id=0#questionBankSection" class="btn btn-secondary">🔄 Tất cả</a>
                </div>
            </form>
        </div>

        <?php if (!empty($questions_list)): ?>
            <div class="table-wrapper">
                <table class="qb-table">
                    <thead>
                        <tr>
                            <th class="col-center" style="width: 60px;">STT</th>
                            <th class="col-center">Phân loại</th>
                            <th>Nội dung câu hỏi &amp; 4 đáp án</th>
                            <th class="col-center">Độ khó</th>
                            <th class="col-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($questions_list as $index => $q):
                            $stt = $index + 1;
                            $diff = strtoupper($q['difficulty'] ?? 'EASY');
                            $diffClass = $diff === 'HARD' ? 'badge-hard' : ($diff === 'MEDIUM' ? 'badge-medium' : 'badge-easy');
                            $diffLabel = $diff === 'HARD' ? 'Khó' : ($diff === 'MEDIUM' ? 'Trung bình' : 'Dễ');
                            $correctCode = $q['correct_option'] ?? 'A';
                            $fixedCode   = $q['fixed_option'] ?? '';
                        ?>
                            <tr>
                                <td class="col-center"><strong><?= $stt ?></strong></td>
                                <td class="col-center" style="min-width: 170px;">
                                    <div style="margin-bottom: 6px; display: flex; justify-content: center; gap: 4px; flex-wrap: wrap;">
                                        <span class="badge">Lớp <?= (int)$q['grade'] ?></span>
                                        <?php if (!empty($q['subject_name'])): ?>
                                            <span class="badge-class"><?= htmlspecialchars($q['subject_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge-topic" style="white-space: normal; display: inline-block;"><?= htmlspecialchars($q['topic_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td class="question-content" style="max-width: none; width: 100%;">
                                    <div style="font-weight: 700; color: #0f172a; font-size: 14px;">
                                        <?= nl2br(htmlspecialchars($q['content'], ENT_QUOTES, 'UTF-8')) ?>
                                    </div>

                                    <!-- Hiển thị 4 đáp án và đánh dấu đáp án đúng + ghim is_fixed -->
                                    <div class="qb-options-grid">
                                        <?php foreach (['A', 'B', 'C', 'D'] as $optCode):
                                            $optText = $q['options'][$optCode] ?? '';
                                            $isRight = ($optCode === $correctCode);
                                            $isFixed = ($optCode === $fixedCode);
                                        ?>
                                            <div class="qb-opt <?= $isRight ? 'is-correct' : '' ?> <?= $isFixed ? 'is-fixed' : '' ?>">
                                                <span class="qb-opt-code"><?= $optCode ?>.</span>
                                                <?= $optText !== '' ? htmlspecialchars($optText, ENT_QUOTES, 'UTF-8') : '<em style="color:#94a3b8;">(Trống)</em>' ?>
                                                <?php if ($isRight): ?>
                                                    <span class="qb-correct-tag">✓</span>
                                                <?php endif; ?>
                                                <?php if ($isFixed): ?>
                                                    <span class="qb-fixed-tag">📌</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php if (trim((string)($q['explanation'] ?? '')) !== ''): ?>
                                        <div class="qb-explanation">
                                            <strong>Lời giải :</strong> <?= nl2br(htmlspecialchars($q['explanation'], ENT_QUOTES, 'UTF-8')) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="qb-diff-col">
                                    <span class="q-badge <?= $diffClass ?>"><?= $diff ?> (<?= $diffLabel ?>)</span>
                                </td>
                                <td class="col-center">
                                    <div class="qb-actions">
                                        <button
                                            type="button"
                                            class="btn-edit"
                                            data-id="<?= (int)$q['question_id'] ?>"
                                            data-stt="<?= $stt ?>"
                                            data-content="<?= htmlspecialchars($q['content'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-a="<?= htmlspecialchars($q['options']['A'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-b="<?= htmlspecialchars($q['options']['B'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-c="<?= htmlspecialchars($q['options']['C'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-d="<?= htmlspecialchars($q['options']['D'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-correct="<?= htmlspecialchars($correctCode, ENT_QUOTES, 'UTF-8') ?>"
                                            data-fixed="<?= htmlspecialchars($fixedCode, ENT_QUOTES, 'UTF-8') ?>"
                                            data-difficulty="<?= htmlspecialchars($diff, ENT_QUOTES, 'UTF-8') ?>"
                                            data-explanation="<?= htmlspecialchars($q['explanation'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            onclick="openEditQuestionModal(this)">
                                            ✏️ Sửa
                                        </button>

                                        <form method="POST" action="#questionBankSection" onsubmit="return confirm('Bạn có chắc chắn muốn xóa câu hỏi số <?= $stt ?> không?');">
                                            <input type="hidden" name="action" value="delete_question">
                                            <input type="hidden" name="question_id" value="<?= (int)$q['question_id'] ?>">
                                            <input type="hidden" name="grade" value="<?= $selected_grade ?>">
                                            <input type="hidden" name="subject_id" value="<?= $selected_subject_id ?>">
                                            <input type="hidden" name="topic_id" value="<?= $selected_topic_id ?>">
                                            <input type="hidden" name="filter_grade" value="<?= $filter_grade ?>">
                                            <input type="hidden" name="filter_subject_id" value="<?= $filter_subject_id ?>">
                                            <input type="hidden" name="filter_topic_id" value="<?= $filter_topic_id ?>">
                                            <button type="submit" class="btn-delete" style="width: 100%; cursor: pointer;">🗑️ Xóa</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <span>📭</span>
                Không tìm thấy câu hỏi nào phù hợp với bộ lọc hiện tại.
            </div>
        <?php endif; ?>
    </section>
</div>
    </main>
  </div>

<!-- MODAL CHỈNH SỬA CÂU HỎI -->
<div class="modal-overlay" id="editQuestionModal" onclick="if(event.target === this) closeEditQuestionModal()">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <h3 id="editModalTitle">Chỉnh sửa câu hỏi</h3>
            <button type="button" class="modal-close" onclick="closeEditQuestionModal()">&times;</button>
        </div>
        <form method="POST" action="#questionBankSection">
            <input type="hidden" name="action" value="edit_question">
            <input type="hidden" name="question_id" id="edit_question_id">
            <input type="hidden" name="grade" value="<?= $selected_grade ?>">
            <input type="hidden" name="subject_id" value="<?= $selected_subject_id ?>">
            <input type="hidden" name="topic_id" value="<?= $selected_topic_id ?>">
            <input type="hidden" name="filter_grade" value="<?= $filter_grade ?>">
            <input type="hidden" name="filter_subject_id" value="<?= $filter_subject_id ?>">
            <input type="hidden" name="filter_topic_id" value="<?= $filter_topic_id ?>">

            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_question">Nội dung câu hỏi</label>
                    <textarea id="edit_question" name="question" rows="3" required></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="edit_option_a">Đáp án A</label>
                        <input type="text" id="edit_option_a" name="option_a" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_option_b">Đáp án B</label>
                        <input type="text" id="edit_option_b" name="option_b" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_option_c">Đáp án C</label>
                        <input type="text" id="edit_option_c" name="option_c">
                    </div>
                    <div class="form-group">
                        <label for="edit_option_d">Đáp án D</label>
                        <input type="text" id="edit_option_d" name="option_d">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="edit_correct_option">Đáp án đúng</label>
                        <select id="edit_correct_option" name="correct_option" required onchange="onCorrectSelectChange('edit')">
                            <option value="A">Đáp án A</option>
                            <option value="B">Đáp án B</option>
                            <option value="C">Đáp án C</option>
                            <option value="D">Đáp án D</option>
                        </select>

                        <!-- Ô TICK GHIM TRONG MODAL SỬA -->
                        <label class="fix-option-checkbox" for="edit_is_fixed">
                            <input type="checkbox" id="edit_is_fixed" name="is_fixed" value="1" onchange="onFixCheckboxToggle('edit')">
                            <span>📌Ghim đáp án đúng</span>
                        </label>
                        <small class="fix-option-hint" id="edit_fix_hint">
                            Tick chọn để cố định vị trí đáp án này (không bị đảo khi trộn đề).
                        </small>
                    </div>
                    <div class="form-group">
                        <label for="edit_difficulty">Độ khó</label>
                        <select id="edit_difficulty" name="difficulty" required>
                            <option value="EASY">EASY - Dễ</option>
                            <option value="MEDIUM">MEDIUM - Trung bình</option>
                            <option value="HARD">HARD - Khó</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="edit_explanation">Lời giải chi tiết</label>
                    <textarea id="edit_explanation" name="explanation" rows="3"></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-close" onclick="closeEditQuestionModal()">Hủy</button>
                <button type="submit" class="btn btn-success">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>

<script>
function etToggleSidebar() {
  const sidebar = document.getElementById('etSidebar');
  const overlay = document.getElementById('etOverlay');
  if (sidebar) sidebar.classList.toggle('open');
  if (overlay) overlay.classList.toggle('show');
}

function getFixElements(prefix) {
  if (prefix === 'edit') {
    return {
      select: document.getElementById('edit_correct_option'),
      checkbox: document.getElementById('edit_is_fixed'),
      hint: document.getElementById('edit_fix_hint'),
      optD: document.getElementById('edit_option_d'),
      optA: document.getElementById('edit_option_a'),
      optB: document.getElementById('edit_option_b'),
      optC: document.getElementById('edit_option_c')
    };
  }
  return {
    select: document.getElementById('correct_option'),
    checkbox: document.getElementById('is_fixed_correct'),
    hint: document.getElementById('manual_fix_hint'),
    optD: document.getElementById('option_d'),
    optA: document.getElementById('option_a'),
    optB: document.getElementById('option_b'),
    optC: document.getElementById('option_c')
  };
}

function onFixCheckboxToggle(prefix) {
  const el = getFixElements(prefix);
  if (!el.checkbox || !el.select) return;

  if (el.checkbox.checked) {
    if (el.optD && el.optD.value.trim() === '') {
      el.optD.value = 'Tất cả các ý trên đều đúng';
      el.select.value = 'D';
    }
    if (el.hint) {
      el.hint.textContent = '📌 Đã ghim cố định Đáp án ' + el.select.value + ' (is_fixed = 1).';
    }
  } else {
    if (el.hint) {
      el.hint.textContent = 'Tick chọn để cố định vị trí đáp án này (không bị đảo khi trộn đề).';
    }
  }
}

function onCorrectSelectChange(prefix) {
  const el = getFixElements(prefix);
  if (!el.checkbox || !el.select) return;

  const mapOpt = { A: el.optA, B: el.optB, C: el.optC, D: el.optD };
  const chosenInput = mapOpt[el.select.value];
  const txt = chosenInput ? chosenInput.value.toLowerCase() : '';

  if (txt.includes('tất cả') && txt.includes('đúng')) {
    el.checkbox.checked = true;
  }

  if (el.checkbox.checked && el.hint) {
    el.hint.textContent = '📌 Đã ghim cố định Đáp án ' + el.select.value + ' (is_fixed = 1).';
  }
}

function openEditQuestionModal(btn) {
  const d = btn.dataset;
  document.getElementById('editModalTitle').textContent = '✏️ Chỉnh sửa câu hỏi số ' + d.stt;
  document.getElementById('edit_question_id').value = d.id;
  document.getElementById('edit_question').value = d.content || '';
  document.getElementById('edit_option_a').value = d.a || '';
  document.getElementById('edit_option_b').value = d.b || '';
  document.getElementById('edit_option_c').value = d.c || '';
  document.getElementById('edit_option_d').value = d.d || '';
  document.getElementById('edit_correct_option').value = d.correct || 'A';

  const editFixCb = document.getElementById('edit_is_fixed');
  const editFixHint = document.getElementById('edit_fix_hint');
  const isFixed = (d.fixed !== undefined && d.fixed !== '');
  editFixCb.checked = isFixed;
  editFixHint.textContent = isFixed
    ? ('📌 Đã ghim cố định Đáp án ' + (d.fixed || d.correct || 'D') + ' (is_fixed = 1).')
    : 'Tick chọn để cố định vị trí đáp án này (không bị đảo khi trộn đề).';

  document.getElementById('edit_difficulty').value = d.difficulty || 'EASY';
  document.getElementById('edit_explanation').value = d.explanation || '';

  document.getElementById('editQuestionModal').classList.add('active');
}

function closeEditQuestionModal() {
  document.getElementById('editQuestionModal').classList.remove('active');
}
</script>
</body>
</html>