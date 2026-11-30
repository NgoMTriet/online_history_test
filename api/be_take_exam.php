<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/exam_attempts.php';

/**
 * CẤU HÌNH XÁO TRỘN
 *   true  : mỗi lần tải lại trang (F5) câu hỏi và đáp án được xáo lại.
 *   false : thứ tự cố định theo từng lượt thi, F5 vẫn giữ nguyên thứ tự cũ.
 * Đáp án có is_fixed = 1 luôn nằm cuối cùng trong cả hai chế độ.
 */
$reshuffle_on_reload = true;

/**
 * true : đáp án có nội dung kiểu "Tất cả các ý trên đều đúng", "Không có đáp án nào đúng"
 *        luôn được ghim ở cuối, kể cả câu hỏi cũ chưa có is_fixed = 1 trong CSDL.
 * false: chỉ ghim đáp án có is_fixed = 1.
 */
$auto_pin_all_of_above = true;

/**
 * Lý do KHÔNG cho bắt đầu lượt làm mới:
 *   ''                  -> được làm
 *   'exam_closed'       -> đề đã đóng
 * Không giới hạn số lượt làm của mỗi học sinh.
 */
function exam_new_attempt_block_reason(PDO $conn, array $exam, int $user_id): string
{
    if (!empty($exam['end_time'])) {
        $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        if (new DateTime('now', $tz) >= new DateTime($exam['end_time'], $tz)) {
            return 'exam_closed';
        }
    }

    return '';
}

/**
 * Xáo trộn một mảng.
 *   $seed = null  -> ngẫu nhiên thật sự (random_int), mỗi lần gọi ra một thứ tự khác.
 *   $seed = số    -> cùng seed luôn ra cùng thứ tự.
 */
function exam_shuffle(array $items, ?int $seed = null): array
{
    $items = array_values($items);

    if ($seed !== null) {
        mt_srand($seed);
    }

    for ($i = count($items) - 1; $i > 0; $i--) {
        $j = $seed !== null ? mt_rand(0, $i) : random_int(0, $i);
        [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
    }

    if ($seed !== null) {
        mt_srand(); // trả bộ sinh số ngẫu nhiên về trạng thái bình thường
    }

    return $items;
}

/**
 * Đáp án dạng "Tất cả các ý trên đều đúng", "Không có đáp án nào đúng"...
 * (không bao gồm "Cả A và B" vì nội dung đó phụ thuộc chữ cái đáp án).
 */
function exam_looks_like_fixed(string $text): bool
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    if (class_exists('Normalizer')) {
        $n = Normalizer::normalize($text, Normalizer::FORM_C);
        if ($n !== false) { $text = $n; }
    }
    return (bool) preg_match(
        '/tất cả.*(trên|đều)|không có (đáp án|phương án|ý) nào|all of the above|none of the above/u',
        $text
    );
}

/**
 * Xáo trộn đáp án: đáp án thường được xáo, đáp án ghim (is_fixed = 1)
 * luôn nằm cuối theo thứ tự gốc (ví dụ "Tất cả các ý trên đều đúng").
 */
function exam_shuffle_answers(array $answers, ?int $seed = null, bool $autoDetect = false): array
{
    $movable = [];
    $fixed = [];

    foreach ($answers as $a) {
        $isFixed = !empty($a['is_fixed'])
            || ($autoDetect && exam_looks_like_fixed((string) ($a['content'] ?? '')));

        if ($isFixed) {
            $fixed[] = $a;
        } else {
            $movable[] = $a;
        }
    }

    $movable = exam_shuffle($movable, $seed);
    usort($fixed, static fn($x, $y) => (int) $x['answer_id'] <=> (int) $y['answer_id']);

    return array_merge($movable, $fixed);
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$exam_id = (int) ($_GET['exam_id'] ?? 0);

if ($exam_id <= 0) {
    header('Location: index.php');
    exit;
}

// 1. Lấy thông tin đề thi
$stmt = $conn->prepare('SELECT * FROM exam WHERE exam_id = :id');
$stmt->execute(['id' => $exam_id]);
$exam = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$exam) {
    die('Đề thi không tồn tại!');
}

// Các biến dành cho giao diện (take_exam.php chỉ việc hiển thị)
$gate_state = 'ready';
$formattedStartTime = '';
$safeTitle = htmlspecialchars((string) ($exam['title'] ?? 'Bài thi'), ENT_QUOTES, 'UTF-8');
$gate_end = !empty($exam['end_time']) ? date('H:i - d/m/Y', strtotime($exam['end_time'])) : '';
$password_error = '';

// 2. Kiểm tra thời gian mở đề
if (!empty($exam['start_time'])) {
    $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
    $now = new DateTime('now', $tz);
    $startTime = new DateTime($exam['start_time'], $tz);

    if ($now < $startTime) {
        $formattedStartTime = $startTime->format('H:i - d/m/Y');
        $gate_state = 'not_started';
        return;
    }
}

// 3. Kiểm tra lượt thi đang làm dở
close_expired_attempts($conn);
$in_progress = find_in_progress_attempt($conn, $user_id, $exam_id);

// Chưa có lượt đang làm: kiểm tra đề đã đóng chưa
if (!$in_progress) {
    $block_reason = exam_new_attempt_block_reason($conn, $exam, $user_id);
    if ($block_reason !== '') {
        $gate_state = $block_reason;
        return;
    }
}

unset($_SESSION['exam_completed_' . $exam_id]);

// 4. Kiểm tra mật khẩu đề thi
$require_password = !empty($exam['exam_password']);

if ($require_password) {
    $session_pass_key = 'exam_auth_' . $exam_id;

    if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && isset($_POST['submit_exam_password'])
    ) {
        $input_password = trim($_POST['input_password'] ?? '');

        if ($input_password === $exam['exam_password']) {
            $_SESSION[$session_pass_key] = true;
        } else {
            $password_error = 'Mật khẩu bài thi không chính xác!';
        }
    }

    if (empty($_SESSION[$session_pass_key])) {
        $gate_state = 'password_required';
        return;
    }
}

// 5. Lấy danh sách câu hỏi
$stmt_q = $conn->prepare(
    'SELECT q.question_id, q.content
     FROM questions q
     JOIN exam_questions eq ON q.question_id = eq.question_id
     WHERE eq.exam_id = :exam_id
     ORDER BY q.question_id'
);
$stmt_q->execute(['exam_id' => $exam_id]);
$raw_questions = $stmt_q->fetchAll(PDO::FETCH_ASSOC);

if (empty($raw_questions)) {
    die('Đề thi này chưa có câu hỏi nào!');
}

// Tạo lượt làm bài ngay khi bắt đầu.
$duration_seconds = max(1, (int) ($exam['duration'] ?? 15) * 60);

if ($in_progress) {
    $attempt_id = (int) $in_progress['result_id'];
    $remaining_seconds = max(1, $duration_seconds - (int) $in_progress['elapsed']);
} else {
    // Khoá theo (học sinh, đề): mở 2 tab cùng lúc cũng chỉ tạo 1 lượt đang làm
    $lock_name = 'exam_attempt_' . $user_id . '_' . $exam_id;
    $got_lock  = (int) $conn->query('SELECT GET_LOCK(' . $conn->quote($lock_name) . ', 5)')->fetchColumn() === 1;

    try {
        // Kiểm tra lại bên trong khoá
        $in_progress = find_in_progress_attempt($conn, $user_id, $exam_id);

        if ($in_progress) {
            $attempt_id = (int) $in_progress['result_id'];
            $remaining_seconds = max(1, $duration_seconds - (int) $in_progress['elapsed']);
        } else {
            $block_reason = exam_new_attempt_block_reason($conn, $exam, $user_id);
            if ($block_reason !== '') {
                $gate_state = $block_reason;
            } else {
                $attempt_id = start_attempt($conn, $user_id, $exam_id, count($raw_questions));
                $remaining_seconds = $duration_seconds;
            }
        }
    } finally {
        if ($got_lock) {
            $conn->query('SELECT RELEASE_LOCK(' . $conn->quote($lock_name) . ')')->fetchColumn();
        }
    }

    if ($gate_state !== 'ready') {
        return;
    }
}

// 6. Xáo trộn câu hỏi
// $base_seed = null  -> xáo lại mỗi lần tải trang
// $base_seed = số    -> cố định theo mã lượt thi (F5 vẫn ra thứ tự cũ)
$base_seed = $reshuffle_on_reload ? null : ($attempt_id * 7919 + 13);
$raw_questions = exam_shuffle($raw_questions, $base_seed);

// 7. Lấy danh sách đáp án và xáo trộn (đáp án is_fixed luôn ở cuối)
$stmt_ans = $conn->prepare(
    'SELECT * FROM answers WHERE question_id = :q_id ORDER BY answer_id'
);

$questions_for_client = [];
$labels = ['A', 'B', 'C', 'D'];

foreach ($raw_questions as $q) {
    $stmt_ans->execute(['q_id' => $q['question_id']]);
    $answers = $stmt_ans->fetchAll(PDO::FETCH_ASSOC);

    $answer_seed = $base_seed === null ? null : $base_seed + ((int) $q['question_id'] * 31);
    $answers = exam_shuffle_answers($answers, $answer_seed, $auto_pin_all_of_above);

    $options = [];

    foreach ($answers as $idx => $a) {
        $options[] = [
            'id' => $a['answer_id'],
            'label' => $labels[$idx] ?? (string) ($idx + 1),
            'content' => $a['content']
        ];
    }

    $questions_for_client[] = [
        'id' => $q['question_id'],
        'question' => $q['content'],
        'options' => $options
    ];
}