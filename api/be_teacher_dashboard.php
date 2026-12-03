<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');

$user_role = strtoupper($_SESSION['role'] ?? '');
if (!isset($_SESSION['user_id']) || ($user_role !== 'TEACHER' && $user_role !== 'ADMIN')) {
    header('Location: login.php');
    exit;
}

$teacher_id = (int)($_SESSION['user_id'] ?? 0);
$teacher_name = trim((string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Giáo viên'));
if ($teacher_name === '') {
    $teacher_name = 'Giáo viên';
}

// 1. XỬ LÝ XÓA ĐỀ THI
if (isset($_GET['action']) && $_GET['action'] === 'delete' && !empty($_GET['exam_id'])) {
    $delete_id = (int)$_GET['exam_id'];

    try {
        $stmt_check = $conn->prepare("SELECT exam_id FROM exam WHERE exam_id = :exam_id AND user_id = :user_id");
        $stmt_check->execute(['exam_id' => $delete_id, 'user_id' => $teacher_id]);

        if ($stmt_check->fetch()) {
            $conn->beginTransaction();

            $stmt_del_eq = $conn->prepare("DELETE FROM exam_questions WHERE exam_id = :exam_id");
            $stmt_del_eq->execute(['exam_id' => $delete_id]);

            $stmt_del_results = $conn->prepare("DELETE FROM exam_results WHERE exam_id = :exam_id");
            $stmt_del_results->execute(['exam_id' => $delete_id]);

            $stmt_del_exam = $conn->prepare("DELETE FROM exam WHERE exam_id = :exam_id AND user_id = :user_id");
            $stmt_del_exam->execute(['exam_id' => $delete_id, 'user_id' => $teacher_id]);

            $conn->commit();

            $_SESSION['flash_message'] = "Đã xóa thành công đề thi và toàn bộ dữ liệu liên quan!";
            $_SESSION['flash_type'] = "success";
        } else {
            $_SESSION['flash_message'] = "Bạn không có quyền xóa đề thi này!";
            $_SESSION['flash_type'] = "error";
        }
    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $_SESSION['flash_message'] = "Lỗi khi xóa đề thi: " . $e->getMessage();
        $_SESSION['flash_type'] = "error";
    }

    // Giữ lại các tham số bộ lọc hiện tại sau khi xóa
    $queryParams = $_GET;
    unset($queryParams['action'], $queryParams['exam_id']);
    $redirectUrl = strtok($_SERVER["REQUEST_URI"], '?');
    if (!empty($queryParams)) {
        $redirectUrl .= '?' . http_build_query($queryParams);
    }
    header("Location: " . $redirectUrl . "#examListSection");
    exit;
}

// 2. XỬ LÝ SỬA THÔNG TIN ĐỀ THI (KHÔNG CHO SỬA CÂU HỎI TRONG ĐỀ)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_exam') {
    $exam_id = (int)($_POST['exam_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $exam_type = trim($_POST['exam_type'] ?? 'REGULAR');
    $duration = (int)($_POST['duration'] ?? 15);
    $examPassword = trim($_POST['exam_password'] ?? '');

    $allowedExamTypes = ['REGULAR', 'MIDTERM_1', 'FINAL_1', 'MIDTERM_2', 'FINAL_2'];
    if (!in_array($exam_type, $allowedExamTypes, true)) {
        $exam_type = 'REGULAR';
    }

    $startTimeRaw = trim($_POST['start_time'] ?? '');
    $startTime = !empty($startTimeRaw) ? date('Y-m-d H:i:s', strtotime($startTimeRaw)) : null;

    $endTimeRaw = trim($_POST['end_time'] ?? '');
    $endTime = !empty($endTimeRaw) ? date('Y-m-d H:i:s', strtotime($endTimeRaw)) : null;

    if ($exam_id <= 0 || $title === '' || $duration <= 0) {
        $_SESSION['flash_message'] = "Dữ liệu không hợp lệ!";
        $_SESSION['flash_type'] = "error";
    } elseif ($startTime !== null && $endTime !== null && strtotime($endTime) <= strtotime($startTime)) {
        $_SESSION['flash_message'] = "⚠️ Thời gian đóng đề thi phải sau thời gian mở đề thi!";
        $_SESSION['flash_type'] = "error";
    } else {
        try {
            $stmtExamInfo = $conn->prepare("
                SELECT exam_id
                FROM exam
                WHERE exam_id = :exam_id AND user_id = :user_id
                LIMIT 1
            ");
            $stmtExamInfo->execute(['exam_id' => $exam_id, 'user_id' => $teacher_id]);

            if (!$stmtExamInfo->fetch(PDO::FETCH_ASSOC)) {
                throw new Exception("Bạn không có quyền sửa đề thi này!");
            }

            $stmt_update = $conn->prepare("
                UPDATE exam
                SET title = :title,
                    exam_type = :exam_type,
                    duration = :duration,
                    start_time = :start_time,
                    end_time = :end_time,
                    exam_password = :exam_password
                WHERE exam_id = :exam_id AND user_id = :user_id
            ");

            $stmt_update->execute([
                'title' => $title,
                'exam_type' => $exam_type,
                'duration' => $duration,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'exam_password' => $examPassword !== '' ? $examPassword : null,
                'exam_id' => $exam_id,
                'user_id' => $teacher_id
            ]);

            $_SESSION['flash_message'] = "Cập nhật thông tin đề thi thành công!";
            $_SESSION['flash_type'] = "success";
        } catch (Throwable $e) {
            $_SESSION['flash_message'] = "Lỗi khi cập nhật đề thi: " . $e->getMessage();
            $_SESSION['flash_type'] = "error";
        }
    }

    $redirectUrl = strtok($_SERVER["REQUEST_URI"], '?');
    if (!empty($_GET)) {
        $redirectUrl .= '?' . http_build_query($_GET);
    }
    header("Location: " . $redirectUrl . "#examListSection");
    exit;
}

$flash_message = $_SESSION['flash_message'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

// 3. THỐNG KÊ RIÊNG THEO TỪNG GIÁO VIÊN
$stmt = $conn->prepare("SELECT COUNT(*) FROM exam WHERE user_id = :user_id");
$stmt->execute(['user_id' => $teacher_id]);
$total_exams = (int)$stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM questions WHERE user_id = :user_id");
$stmt->execute(['user_id' => $teacher_id]);
$total_questions = (int)$stmt->fetchColumn();

$stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM exam_results er 
    JOIN exam e ON er.exam_id = e.exam_id 
    WHERE e.user_id = :user_id
");
$stmt->execute(['user_id' => $teacher_id]);
$total_submissions = (int)$stmt->fetchColumn();

$stmt = $conn->prepare("
    SELECT AVG(er.score) 
    FROM exam_results er 
    JOIN exam e ON er.exam_id = e.exam_id 
    WHERE e.user_id = :user_id
");
$stmt->execute(['user_id' => $teacher_id]);
$avg_score = round((float)$stmt->fetchColumn(), 1);

// 4. THAM SỐ BỘ LỌC DANH SÁCH ĐỀ THI
$filter_keyword = trim((string)($_GET['q'] ?? ''));
$filter_grade   = (int)($_GET['grade'] ?? 0);
if (!in_array($filter_grade, [0, 6, 7, 8, 9], true)) {
    $filter_grade = 0;
}
$filter_subject = trim((string)($_GET['subject'] ?? ''));
$filter_type    = trim((string)($_GET['exam_type'] ?? ''));
$allowedTypes   = ['', 'REGULAR', 'MIDTERM_1', 'FINAL_1', 'MIDTERM_2', 'FINAL_2'];
if (!in_array($filter_type, $allowedTypes, true)) {
    $filter_type = '';
}
$filter_lock    = trim((string)($_GET['lock'] ?? '')); // '', 'locked', 'public'

// Lấy danh sách môn học có trong đề thi của giáo viên để đổ vào dropdown lọc
$stmtSubjList = $conn->prepare("
    SELECT DISTINCT s.subject_name
    FROM exam e
    JOIN subjects s ON e.subject_id = s.subject_id
    WHERE e.user_id = :user_id AND s.subject_name IS NOT NULL AND s.subject_name <> ''
    ORDER BY s.subject_name ASC
");
$stmtSubjList->execute(['user_id' => $teacher_id]);
$available_subjects = $stmtSubjList->fetchAll(PDO::FETCH_COLUMN);

// 5. TRUY VẤN DANH SÁCH ĐỀ THI CỦA GIÁO VIÊN KÈM ĐIỀU KIỆN LỌC
$sqlExams = "
    SELECT 
        e.*, 
        s.subject_name,
        COUNT(DISTINCT er.result_id) AS total_attempts,
        COUNT(DISTINCT t.topic_id) AS topic_count,
        GROUP_CONCAT(DISTINCT t.topic_name ORDER BY t.topic_name ASC SEPARATOR ', ') AS topic_names
    FROM exam e
    LEFT JOIN subjects s ON e.subject_id = s.subject_id
    LEFT JOIN exam_results er ON e.exam_id = er.exam_id
    LEFT JOIN exam_questions eq ON e.exam_id = eq.exam_id
    LEFT JOIN questions q ON eq.question_id = q.question_id
    LEFT JOIN topics t ON q.topic_id = t.topic_id
    WHERE e.user_id = :user_id
";
$examParams = ['user_id' => $teacher_id];

if ($filter_keyword !== '') {
    $sqlExams .= " AND (e.title LIKE :kw OR t.topic_name LIKE :kw)";
    $examParams['kw'] = '%' . $filter_keyword . '%';
}
if ($filter_grade > 0) {
    $sqlExams .= " AND e.grade = :grade";
    $examParams['grade'] = $filter_grade;
}
if ($filter_subject !== '') {
    $sqlExams .= " AND s.subject_name = :subject_name";
    $examParams['subject_name'] = $filter_subject;
}
if ($filter_type !== '') {
    $sqlExams .= " AND e.exam_type = :exam_type";
    $examParams['exam_type'] = $filter_type;
}
if ($filter_lock === 'locked') {
    $sqlExams .= " AND e.exam_password IS NOT NULL AND e.exam_password <> ''";
} elseif ($filter_lock === 'public') {
    $sqlExams .= " AND (e.exam_password IS NULL OR e.exam_password = '')";
}

$sqlExams .= "
    GROUP BY e.exam_id, s.subject_name
    ORDER BY e.exam_id DESC
";

$stmt_exams = $conn->prepare($sqlExams);
$stmt_exams->execute($examParams);
$recent_exams = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);