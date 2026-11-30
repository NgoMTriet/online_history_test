<?php
require_once __DIR__ . '/../api/be_teacher_view_result.php';
include __DIR__ . '/../includes/teacher_sidebar.php';

$backQuery = http_build_query(array_filter([
    'exam_id' => $selected_exam_id > 0 ? $selected_exam_id : null,
    'search'  => $search_keyword !== '' ? $search_keyword : null,
]));
$backUrl = 'teacher_view_result.php' . ($backQuery !== '' ? '?' . $backQuery : '');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kết quả làm bài thi của học sinh | EXAM365</title>
    <link rel="stylesheet" href="../assets/css/UI_teacher.css">
    <style>
        /* =====================================================================
           GIAO DIỆN TRANG KẾT QUẢ & CHI TIẾT BÀI LÀM (EDUTEACHER THEME)
           ===================================================================== */
        .vr-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            margin-bottom: 18px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
            transition: all 0.2s ease;
        }
        .vr-back-btn:hover {
            background: #f8fafc;
            border-color: #0d9488;
            color: #0f766e;
            transform: translateX(-2px);
        }

        /* Thẻ tổng quan đầu trang chi tiết */
        .vr-hero-card {
            background: linear-gradient(135deg, #ffffff 0%, #f0fdfa 100%);
            border: 1px solid #ccfbf1 !important;
            border-radius: 18px;
            padding: 24px 28px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 24px;
            box-shadow: 0 8px 24px rgba(13, 148, 136, 0.06);
        }
        .vr-grade-pill {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background: #ccfbf1;
            color: #0f766e;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.3px;
            margin-bottom: 8px;
        }
        .vr-exam-title {
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 14px;
            line-height: 1.35;
        }
        .vr-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .vr-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 13px;
            border-radius: 999px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #475569;
            font-size: 13px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }
        .vr-chip strong {
            color: #0f172a;
            font-weight: 700;
        }

        /* Vòng tròn điểm số (Conic Gradient) */
        .vr-score-ring {
            --p: 0;
            --ring-color: #16a34a;
            --ring-bg: #dcfce7;
            width: 112px;
            height: 112px;
            border-radius: 50%;
            background: conic-gradient(var(--ring-color) calc(var(--p) * 1%), var(--ring-bg) 0);
            display: grid;
            place-items: center;
            flex-shrink: 0;
            box-shadow: 0 8px 20px rgba(22, 163, 74, 0.16);
        }
        .vr-score-ring.is-fail {
            --ring-color: #e11d48;
            --ring-bg: #ffe4e6;
            box-shadow: 0 8px 20px rgba(225, 29, 72, 0.16);
        }
        .vr-score-inner {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .vr-score-inner strong {
            font-size: 26px;
            font-weight: 800;
            color: #16a34a;
            line-height: 1.1;
        }
        .vr-score-ring.is-fail .vr-score-inner strong {
            color: #e11d48;
        }
        .vr-score-inner span {
            font-size: 11.5px;
            font-weight: 700;
            color: #64748b;
            margin-top: 2px;
        }

        /* 3 thẻ thống kê Đúng / Sai / Chưa trả lời */
        .vr-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .vr-sum-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.03);
        }
        .vr-sum-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            font-size: 20px;
            font-weight: 800;
            flex-shrink: 0;
        }
        .vr-sum-box.correct .vr-sum-icon { background: #dcfce7; color: #16a34a; }
        .vr-sum-box.wrong .vr-sum-icon   { background: #fee2e2; color: #e11d48; }
        .vr-sum-box.blank .vr-sum-icon   { background: #fef3c7; color: #d97706; }

        .vr-sum-info strong {
            display: block;
            font-size: 24px;
            font-weight: 800;
            line-height: 1.1;
        }
        .vr-sum-box.correct .vr-sum-info strong { color: #16a34a; }
        .vr-sum-box.wrong .vr-sum-info strong   { color: #e11d48; }
        .vr-sum-box.blank .vr-sum-info strong   { color: #d97706; }
        .vr-sum-info span {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            margin-top: 3px;
        }

        /* Tiêu đề phần chi tiết */
        .vr-section-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .vr-section-bar h2 {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
        }

        /* Thẻ từng câu hỏi */
        .vr-q-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #cbd5e1;
            border-radius: 16px;
            padding: 20px 22px;
            margin-bottom: 16px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .vr-q-card:hover {
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
        }
        .vr-q-card.card-correct { border-left-color: #16a34a; }
        .vr-q-card.card-wrong   { border-left-color: #e11d48; }
        .vr-q-card.card-blank   { border-left-color: #f59e0b; }

        .vr-q-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
            margin-bottom: 14px;
        }
        .vr-q-title {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.55;
        }
        .vr-q-num {
            display: inline-block;
            padding: 2px 9px;
            margin-right: 8px;
            border-radius: 7px;
            background: #f0fdfa;
            color: #0d9488;
            font-weight: 800;
            font-size: 13.5px;
        }
        .vr-state {
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .vr-state.state-correct { background: #dcfce7; color: #166534; }
        .vr-state.state-wrong   { background: #fee2e2; color: #991b1b; }
        .vr-state.state-blank   { background: #fef3c7; color: #92400e; }

        /* Lưới 4 đáp án */
        .vr-options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .vr-opt {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 14px;
            border-radius: 11px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            color: #334155;
            font-size: 13.5px;
            line-height: 1.45;
        }
        .vr-opt-main {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .vr-opt-key {
            width: 24px;
            height: 24px;
            border-radius: 7px;
            background: #e2e8f0;
            color: #334155;
            font-size: 12px;
            font-weight: 800;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .vr-opt.is-correct {
            background: #f0fdf4;
            border-color: #4ade80;
            color: #14532d;
            font-weight: 600;
        }
        .vr-opt.is-correct .vr-opt-key {
            background: #16a34a;
            color: #ffffff;
        }
        .vr-opt.is-wrong {
            background: #fff1f2;
            border-color: #fb7185;
            color: #881337;
            font-weight: 600;
        }
        .vr-opt.is-wrong .vr-opt-key {
            background: #e11d48;
            color: #ffffff;
        }
        .vr-opt-tag {
            padding: 3px 9px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .vr-opt.is-correct .vr-opt-tag {
            background: #16a34a;
            color: #ffffff;
        }
        .vr-opt.is-wrong .vr-opt-tag {
            background: #e11d48;
            color: #ffffff;
        }

        /* Khung lời giải chi tiết */
        .vr-explanation {
            margin-top: 14px;
            padding: 12px 15px;
            border-radius: 11px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            font-size: 13.5px;
            line-height: 1.55;
        }

        /* Bảng danh sách kết quả */
        .vr-table {
            font-size: 13.5px !important;
        }
        .vr-table th.col-center,
        .vr-table td.col-center {
            text-align: center;
        }
        .vr-btn-detail {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 13px;
            border-radius: 8px;
            background: #f0fdfa;
            border: 1px solid #99f6e4;
            color: #0f766e;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.18s ease;
        }
        .vr-btn-detail:hover {
            background: #0d9488;
            border-color: #0d9488;
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(13, 148, 136, 0.22);
        }

        @media (max-width: 768px) {
            .vr-options,
            .vr-summary {
                grid-template-columns: 1fr;
            }
            .vr-hero-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
<div class="et-overlay" id="etOverlay" onclick="etToggleSidebar()"></div>
  <div class="et-workspace">
    <header class="et-topbar">
      <div class="et-topbar-left">
        <button type="button" class="et-mobile-toggle" onclick="etToggleSidebar()" aria-label="Mở menu">☰</button>
        <div><div class="et-crumb">TEACHER / GIÁO VIÊN</div><div class="et-top-title">Kết quả làm bài</div></div>
      </div>
      <div class="et-user"><span class="et-avatar">GV</span><span class="et-user-name"><?= h($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Giáo viên') ?></span></div>
    </header>
    <main class="et-content">
<div class="container">

<?php if ($attempt_detail): ?>
    <?php
        $detail_score = (float)$attempt_detail['score'];
        $detail_pass  = $detail_score >= 5;
        $ring_percent = (int)round(min(10, max(0, $detail_score)) * 10);
    ?>

    <a href="<?= h($backUrl) ?>" class="vr-back-btn">← Quay lại danh sách kết quả</a>

    <section class="vr-hero-card">
        <div>
            <span class="vr-grade-pill">KHỐI LỚP <?= (int)$attempt_detail['grade'] ?></span>
            <h1 class="vr-exam-title"><?= h($attempt_detail['exam_title']) ?></h1>
            <div class="vr-chips">
                <span class="vr-chip">👤 Học sinh: <strong><?= h($attempt_detail['student_name']) ?></strong></span>
                <span class="vr-chip">Lớp: <strong><?= h($attempt_detail['class_name']) ?></strong></span>
                <span class="vr-chip">Lần thi: <strong>Lượt <?= (int)$attempt_detail['attempt_no'] ?></strong></span>
                <span class="vr-chip">Ngày nộp: <strong><?= h(date('d/m/Y H:i', strtotime($attempt_detail['submitted_at']))) ?></strong></span>
                <span class="vr-chip">Thời gian làm: <strong><?= h($attempt_detail['completion_time']) ?></strong></span>
                <span class="vr-chip">
                    Rời bài:
                    <?php if ($attempt_detail['tab_switches'] > 0): ?>
                        <strong style="color: #e11d48;">⚠️ <?= (int)$attempt_detail['tab_switches'] ?> lần</strong>
                    <?php else: ?>
                        <strong>0 lần</strong>
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <div class="vr-score-ring <?= $detail_pass ? '' : 'is-fail' ?>" style="--p: <?= $ring_percent ?>;"
             role="img" aria-label="Điểm <?= h(fmt_score($detail_score)) ?> trên 10">
            <div class="vr-score-inner">
                <strong><?= h(fmt_score($detail_score)) ?></strong>
                <span>/ 10 điểm</span>
            </div>
        </div>
    </section>

    <section class="vr-summary" aria-label="Tổng kết bài làm">
        <div class="vr-sum-box correct">
            <div class="vr-sum-icon">✓</div>
            <div class="vr-sum-info">
                <strong><?= (int)$cnt_correct ?></strong>
                <span>Câu trả lời đúng</span>
            </div>
        </div>
        <div class="vr-sum-box wrong">
            <div class="vr-sum-icon">✕</div>
            <div class="vr-sum-info">
                <strong><?= (int)$cnt_wrong ?></strong>
                <span>Câu trả lời sai</span>
            </div>
        </div>
        <div class="vr-sum-box blank">
            <div class="vr-sum-icon">−</div>
            <div class="vr-sum-info">
                <strong><?= (int)$cnt_blank ?></strong>
                <span>Chưa trả lời</span>
            </div>
        </div>
    </section>

    <div class="vr-section-bar">
        <h2>Chi tiết bài làm (<?= count($attempt_detail['questions']) ?> câu hỏi)</h2>
    </div>

    <?php foreach ($attempt_detail['questions'] as $index => $q): ?>
        <?php
            if ($q['selected'] === '') {
                $card_class  = 'card-blank';
                $state_class = 'state-blank';
                $state_text  = 'Chưa trả lời';
            } elseif ($q['selected'] === $q['correct']) {
                $card_class  = 'card-correct';
                $state_class = 'state-correct';
                $state_text  = '✓ Đúng';
            } else {
                $card_class  = 'card-wrong';
                $state_class = 'state-wrong';
                $state_text  = '✕ Sai';
            }
        ?>
        <article class="vr-q-card <?= $card_class ?>">
            <div class="vr-q-top">
                <div class="vr-q-title">
                    <span class="vr-q-num">Câu <?= $index + 1 ?></span><?= nl2br(h($q['question'])) ?>
                </div>
                <span class="vr-state <?= $state_class ?>"><?= $state_text ?></span>
            </div>

            <div class="vr-options">
                <?php foreach ($q['options'] as $key => $value): ?>
                    <?php
                        $is_correct_option  = ((string)$key === (string)$q['correct']);
                        $is_selected_option = ($q['selected'] !== '' && (string)$key === (string)$q['selected']);
                        $option_class = '';
                        $tag = '';

                        if ($is_correct_option) {
                            $option_class = 'is-correct';
                            $tag = $is_selected_option ? 'Học sinh chọn · Đáp án đúng' : 'Đáp án đúng';
                        } elseif ($is_selected_option) {
                            $option_class = 'is-wrong';
                            $tag = 'Học sinh chọn';
                        }
                    ?>
                    <div class="vr-opt <?= $option_class ?>">
                        <div class="vr-opt-main">
                            <span class="vr-opt-key"><?= h($key) ?></span>
                            <span><?= h($value) ?></span>
                        </div>
                        <?php if ($tag !== ''): ?>
                            <span class="vr-opt-tag"><?= h($tag) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($q['explanation'])): ?>
                <div class="vr-explanation">
                    <strong>💡 Lời giải chi tiết:</strong> <?= nl2br(h($q['explanation'])) ?>
                </div>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>

<?php else: ?>

    <header class="page-header">
        <div class="page-title">
            <div class="title-icon">📊</div>
            <h2>Kết quả làm bài thi của học sinh</h2>
        </div>
    </header>

    <div class="card">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="exam_id">Lọc theo Đề thi của tôi</label>
                <select name="exam_id" id="exam_id">
                    <option value="0">-- Tất cả đề thi của tôi --</option>
                    <?php foreach ($exam_list as $e): ?>
                        <option value="<?= (int)$e['exam_id'] ?>" <?= $selected_exam_id === (int)$e['exam_id'] ? 'selected' : '' ?>>
                            Lớp <?= h($e['grade']) ?> - <?= h($e['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="search">Tìm kiếm Học sinh / Lớp</label>
                <input type="text" name="search" id="search" placeholder="Nhập tên học sinh hoặc tên lớp..." value="<?= h($search_keyword) ?>">
            </div>

            <div>
                <button type="submit" class="btn btn-primary">🔍 Lọc danh sách</button>
                <a href="teacher_view_result.php" class="btn btn-warning">Đặt lại</a>
            </div>
        </form>
    </div>

    <div class="card" style="padding: 0; overflow: hidden;">
        <div class="table-responsive">
            <table class="vr-table">
                <thead>
                    <tr>
                        <th class="col-center" style="width: 55px;">STT</th>
                        <th>Họ và Tên</th>
                        <th class="col-center">Lớp</th>
                        <th>Đề thi</th>
                        <th class="col-center">Lượt</th>
                        <th class="col-center">Ngày sinh</th>
                        <th class="col-center">Điểm số</th>
                        <th class="col-center">Rời bài</th>
                        <th class="col-center">Ngày nộp bài</th>
                        <th class="col-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($results)): ?>
                        <?php foreach ($results as $index => $row): ?>
                            <?php 
                                $dob = !empty($row['dob']) ? date('d/m/Y', strtotime($row['dob'])) : 'Chưa cập nhật';
                                $submitted_at = date('H:i - d/m/Y', strtotime($row['created_at']));
                                $score = (float)$row['score'];
                                $score_class = $score >= 5.0 ? 'score-high' : 'score-low';

                                $detailUrl = '?' . http_build_query(array_filter([
                                    'attempt_id' => (int)$row['result_id'],
                                    'exam_id'    => $selected_exam_id > 0 ? $selected_exam_id : null,
                                    'search'     => $search_keyword !== '' ? $search_keyword : null,
                                ]));
                            ?>
                            <tr>
                                <td class="col-center"><?= $index + 1 ?></td>
                                <td><strong><?= h($row['full_name']) ?></strong></td>
                                <td class="col-center"><span class="badge badge-class"><?= h($row['class_name'] ?? 'N/A') ?></span></td>
                                <td>Lớp <?= h($row['grade']) ?> - <?= h($row['exam_title']) ?></td>
                                <td class="col-center">
                                    <strong>Lượt <?= (int)($row['attempt_no'] ?? 1) ?></strong>
                                </td>
                                <td class="col-center"><?= h($dob) ?></td>
                                <td class="col-center"><span class="score-box <?= $score_class ?>"><?= h(fmt_score($score)) ?></span></td>
                                <td class="col-center">
                                    <?php if ((int)$row['tab_switches'] > 0): ?>
                                        <span style="color:#b3261e;font-weight:600;">⚠️ <?= (int)$row['tab_switches'] ?> lần</span>
                                    <?php else: ?>
                                        <span style="color: var(--muted);">0</span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-center"><small style="color: var(--muted);"><?= h($submitted_at) ?></small></td>
                                <td class="col-center">
                                    <a href="<?= h($detailUrl) ?>" class="vr-btn-detail">Xem chi tiết</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10">
                                <div class="empty-state">
                                    <span>📭</span>
                                    <p>Chưa có lượt làm bài nào cho các đề thi của bạn.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php endif; ?>

</div>
    </main>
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