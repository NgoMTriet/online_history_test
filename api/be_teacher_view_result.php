<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$teacher_id = (int)$_SESSION['user_id'];

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Hiển thị điểm gọn: 7.50 -> 7.5, 8.00 -> 8 (giống be_history.php)
function fmt_score($score): string
{
    return rtrim(rtrim(number_format((float)$score, 2, '.', ''), '0'), '.');
}

// 1. Chỉ lấy danh sách đề thi do chính giáo viên đang đăng nhập tạo
$stmt_exams = $conn->prepare("
    SELECT exam_id, title, grade
    FROM exam
    WHERE user_id = :teacher_id
    ORDER BY exam_id DESC
");
$stmt_exams->execute(['teacher_id' => $teacher_id]);
$exam_list = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);

$selected_exam_id  = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;
$search_keyword    = isset($_GET['search']) ? trim($_GET['search']) : '';
$detail_attempt_id = isset($_GET['attempt_id']) ? (int)$_GET['attempt_id'] : null;

// Ngăn giáo viên xem kết quả đề của người khác bằng cách sửa tham số ?exam_id= trên URL
$owned_exam_ids = array_map(fn($e) => (int)$e['exam_id'], $exam_list);
if ($selected_exam_id > 0 && !in_array($selected_exam_id, $owned_exam_ids, true)) {
    $selected_exam_id = 0;
}

// 2. Chi tiết lượt thi khi giáo viên bấm "Xem chi tiết" (logic giống hệt be_history.php)
$attempt_detail = null;
$cnt_correct = 0;
$cnt_wrong   = 0;
$cnt_blank   = 0;

if ($detail_attempt_id) {
    $stmt_info = $conn->prepare("
        SELECT r.result_id AS attempt_id, r.user_id AS student_id,
               e.title AS exam_title, e.grade, r.score,
               COALESCE(r.submitted_at, r.created_at) AS submitted_at,
               r.tab_switches,
               CONCAT(FLOOR(r.completion_time / 60), ' phút ', MOD(r.completion_time, 60), ' giây') AS completion_time,
               COALESCE(NULLIF(u.full_name, ''), CONCAT('Học viên #', r.user_id)) AS student_name,
               u.class_name,
               (SELECT COUNT(*) FROM exam_results r2
                WHERE r2.user_id = r.user_id AND r2.exam_id = r.exam_id
                  AND r2.result_id <= r.result_id) AS attempt_no
        FROM exam_results r
        JOIN exam e ON r.exam_id = e.exam_id
        LEFT JOIN users u ON u.user_id = r.user_id
        WHERE r.result_id = :r_id
          AND r.status <> 'IN_PROGRESS'
          AND e.user_id = :teacher_id
        LIMIT 1
    ");
    $stmt_info->execute([
        'r_id'       => $detail_attempt_id,
        'teacher_id' => $teacher_id,
    ]);
    $info = $stmt_info->fetch(PDO::FETCH_ASSOC);

    if ($info) {
        $stmt_qs = $conn->prepare("
            SELECT q.question_id, q.content AS question, q.explanation, sa.selected_answer_id
            FROM student_answers sa
            JOIN questions q ON sa.question_id = q.question_id
            WHERE sa.result_id = :r_id
        ");
        $stmt_qs->execute(['r_id' => $detail_attempt_id]);
        $raw_qs = $stmt_qs->fetchAll(PDO::FETCH_ASSOC);

        $questions = [];
        $stmt_ans = $conn->prepare("SELECT answer_id, content, is_correct FROM answers WHERE question_id = :q_id ORDER BY answer_id");

        foreach ($raw_qs as $rq) {
            $stmt_ans->execute(['q_id' => $rq['question_id']]);
            $ans_list = $stmt_ans->fetchAll(PDO::FETCH_ASSOC);

            $options      = [];
            $correct_key  = '';
            $selected_key = '';
            $labels       = ['A', 'B', 'C', 'D'];

            foreach ($ans_list as $idx => $a) {
                $key = $labels[$idx] ?? $a['answer_id'];
                $options[$key] = $a['content'];
                if ($a['is_correct']) {
                    $correct_key = $key;
                }
                if ($rq['selected_answer_id'] !== null && (int)$a['answer_id'] === (int)$rq['selected_answer_id']) {
                    $selected_key = $key;
                }
            }

            $questions[] = [
                'id'          => $rq['question_id'],
                'question'    => $rq['question'],
                'options'     => $options,
                'selected'    => $selected_key,
                'correct'     => $correct_key,
                'explanation' => $rq['explanation'],
            ];
        }

        $attempt_detail = [
            'attempt_id'      => $info['attempt_id'],
            'student_id'      => $info['student_id'],
            'student_name'    => $info['student_name'],
            'class_name'      => $info['class_name'] ?? 'N/A',
            'grade'           => $info['grade'],
            'attempt_no'      => $info['attempt_no'],
            'tab_switches'    => (int)$info['tab_switches'],
            'exam_title'      => $info['exam_title'],
            'score'           => $info['score'],
            'submitted_at'    => $info['submitted_at'],
            'completion_time' => $info['completion_time'],
            'questions'       => $questions,
        ];

        // Đếm số câu đúng / sai / chưa chọn
        foreach ($questions as $q) {
            if ($q['selected'] === '') {
                $cnt_blank++;
            } elseif ($q['selected'] === $q['correct']) {
                $cnt_correct++;
            } else {
                $cnt_wrong++;
            }
        }
    }
}

// 3. Chỉ lấy danh sách kết quả làm bài thuộc các đề thi do giáo viên này tạo
$sql = "
    SELECT 
        er.result_id,
        er.user_id,
        er.exam_id,
        er.score,
        er.correct_answers_count AS correct_answers,
        er.tab_switches,
        er.total_questions,
        er.completion_time,
        COALESCE(er.submitted_at, er.created_at) AS created_at,
        u.full_name,
        u.class_name,
        u.dob,
        e.title AS exam_title,
        e.grade,
        (SELECT COUNT(*) FROM exam_results r2
         WHERE r2.user_id = er.user_id AND r2.exam_id = er.exam_id
           AND r2.result_id <= er.result_id) AS attempt_no
    FROM exam_results er
    JOIN users u ON er.user_id = u.user_id
    JOIN exam e ON er.exam_id = e.exam_id
    WHERE e.user_id = :teacher_id
      AND er.status <> 'IN_PROGRESS'
";

$params = [
    'teacher_id' => $teacher_id,
];

if ($selected_exam_id > 0) {
    $sql .= " AND er.exam_id = :exam_id";
    $params['exam_id'] = $selected_exam_id;
}

if ($search_keyword !== '') {
    $sql .= " AND (u.full_name LIKE :search OR u.class_name LIKE :search)";
    $params['search'] = '%' . $search_keyword . '%';
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);