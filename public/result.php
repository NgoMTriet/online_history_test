<?php
require_once __DIR__ . '/../api/be_result.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kết quả bài thi - <?= h($result['exam_title']) ?></title>
<link rel="stylesheet" href="/../assets/css/result.css">
</head>
<body>
<div class="wrap">
  <section class="panel summary">
    <h1>Kết quả bài thi</h1>
    <p><strong><?= h($result['exam_title']) ?></strong></p>
    <p>Lượt làm bài: <strong>Lượt <?= (int)$attempt_no ?></strong></p>
    <div class="score"><?= number_format($score, 2) ?>/10</div>
    <p class="<?= $score >= 5 ? 'passed' : 'failed' ?>"><strong><?= $score >= 5 ? 'ĐẠT' : 'CHƯA ĐẠT' ?></strong></p>
    <div class="stats">
      <div class="stat">Số câu đúng<strong><?= $correct_count ?>/<?= $total_questions ?></strong></div>
      <div class="stat">Số câu sai<strong><?= $wrong_count ?></strong></div>
      <div class="stat">Số câu chưa chọn<strong><?= $unanswered_count ?></strong></div>
      <div class="stat">Thời gian làm bài<strong><?= sprintf('%02d:%02d', $minutes, $seconds) ?></strong></div>
    </div>
    <div class="actions">
      <a class="btn home" href="index.php">Về trang chủ</a>
      <a class="btn history" href="history.php">Lịch sử làm bài</a>
      <?php if ($can_retry): ?>
        <a class="btn history" href="intro_exam.php?exam_id=<?= (int)$exam_id ?>">Làm lại</a>
      <?php endif; ?>
    </div>
  </section>

  <!-- PHẦN 1: CÁC CÂU ĐÃ CHỌN -->
  <section class="panel">
    <div class="section-header">
      <h2>1. Câu đã chọn</h2>
      <span class="badge-count badge-answered"><?= $answered_count ?>/<?= $total_questions ?> câu</span>
    </div>

    <?php if (empty($answered_details)): ?>
      <p class="empty-note">Bạn chưa chọn đáp án cho câu hỏi nào.</p>
    <?php else: ?>
      <?php foreach ($answered_details as $detail): ?>
        <article class="question">
          <h3>
            Câu <?= (int)$detail['number'] ?>: <?= h($detail['question']) ?>
            <?php if ($detail['is_correct']): ?>
              <span class="status-pill correct">Đúng</span>
            <?php else: ?>
              <span class="status-pill wrong">Sai</span>
            <?php endif; ?>
          </h3>

          <?php foreach ($detail['answers'] as $answer):
            $chosen = ($detail['selected'] !== null && $detail['selected'] === $answer['id']);
            $cls = $answer['correct'] ? 'correct' : ($chosen ? 'chosen-wrong' : '');
          ?>
            <div class="answer <?= $cls ?>">
              <?= h($answer['content']) ?>
              <?php if ($answer['correct']): ?><span class="tag">— Đáp án đúng</span><?php endif; ?>
              <?php if ($chosen): ?><span class="tag">— Bạn đã chọn</span><?php endif; ?>
            </div>
          <?php endforeach; ?>

          <?php if (!empty($detail['explanation'])): ?>
            <div class="explanation"><strong>Giải thích:</strong> <?= nl2br(h($detail['explanation'])) ?></div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <!-- PHẦN 2: CÁC CÂU CHƯA CHỌN -->
  <section class="panel">
    <div class="section-header">
      <h2>2. Câu chưa chọn</h2>
      <span class="badge-count badge-unanswered"><?= $unanswered_count ?>/<?= $total_questions ?> câu</span>
    </div>

    <?php if (empty($unanswered_details)): ?>
      <p class="empty-note">Bạn đã trả lời tất cả câu hỏi trong đề thi.</p>
    <?php else: ?>
      <?php foreach ($unanswered_details as $detail): ?>
        <article class="question">
          <h3>
            Câu <?= (int)$detail['number'] ?>: <?= h($detail['question']) ?>
            <span class="status-pill skipped">Chưa chọn đáp án</span>
          </h3>

          <?php foreach ($detail['answers'] as $answer):
            $cls = $answer['correct'] ? 'correct' : '';
          ?>
            <div class="answer <?= $cls ?>">
              <?= h($answer['content']) ?>
              <?php if ($answer['correct']): ?><span class="tag">— Đáp án đúng</span><?php endif; ?>
            </div>
          <?php endforeach; ?>

          <?php if (!empty($detail['explanation'])): ?>
            <div class="explanation"><strong>Giải thích:</strong> <?= nl2br(h($detail['explanation'])) ?></div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</div>
</body>
</html>
