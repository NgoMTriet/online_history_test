<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

use PhpOffice\PhpSpreadsheet\IOFactory;

// LẤY USER_ID CỦA GIÁO VIÊN ĐANG ĐĂNG NHẬP
$userId = (int)($_SESSION['user_id'] ?? 0);

$message = '';

// Tham số chọn ở Bước 01 (Tạo/Chọn chủ đề để nhập câu hỏi)
$selected_grade = (int)($_POST['grade'] ?? $_GET['grade'] ?? 9);
if (!in_array($selected_grade, [6, 7, 8, 9], true)) {
    $selected_grade = 9;
}
$selected_subject_id = (int)($_POST['subject_id'] ?? $_GET['subject_id'] ?? 0);
$selected_topic_id   = (int)($_POST['topic_id'] ?? $_GET['topic_id'] ?? 0);

// Tham số bộ lọc ở Bước 03 (Ngân hàng câu hỏi)
$hasExplicitFilter = isset($_GET['filter_grade']) || isset($_POST['filter_grade']);
$filter_grade      = $hasExplicitFilter
    ? (int)($_POST['filter_grade'] ?? $_GET['filter_grade'] ?? 0)
    : ($selected_topic_id > 0 ? $selected_grade : 0);
if (!in_array($filter_grade, [0, 6, 7, 8, 9], true)) {
    $filter_grade = 0;
}

$filter_subject_id = $hasExplicitFilter
    ? (int)($_POST['filter_subject_id'] ?? $_GET['filter_subject_id'] ?? 0)
    : ($selected_topic_id > 0 ? $selected_subject_id : 0);

$filter_topic_id   = $hasExplicitFilter
    ? (int)($_POST['filter_topic_id'] ?? $_GET['filter_topic_id'] ?? 0)
    : $selected_topic_id;

function showMessage(string $type, string $text): string
{
    return '<div class="alert alert-' . $type . '">'
        . htmlspecialchars($text, ENT_QUOTES, 'UTF-8')
        . '</div>';
}

// Bỏ dấu tiếng Việt, không phụ thuộc iconv/locale của server
function vnToAscii(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    if (class_exists('Normalizer')) {
        $n = Normalizer::normalize($text, Normalizer::FORM_C);
        if ($n !== false) {
            $text = $n;
        }
    }
    static $map = null;
    if ($map === null) {
        $groups = [
            'a' => 'àáạảãâầấậẩẫăằắặẳẵ',
            'e' => 'èéẹẻẽêềếệểễ',
            'i' => 'ìíịỉĩ',
            'o' => 'òóọỏõôồốộổỗơờớợởỡ',
            'u' => 'ùúụủũưừứựửữ',
            'y' => 'ỳýỵỷỹ',
            'd' => 'đ',
        ];
        $map = [];
        foreach ($groups as $base => $chars) {
            foreach (mb_str_split($chars, 1, 'UTF-8') as $ch) {
                $map[$ch] = $base;
            }
        }
    }
    $text = strtr($text, $map);
    return preg_replace('/\p{M}/u', '', $text) ?? $text;
}

function isDifficultyWord(string $value): bool
{
    $clean = preg_replace('/[^a-z]+/', ' ', vnToAscii($value));
    return in_array($clean !== null ? trim($clean) : '', ['easy', 'medium', 'hard', 'de', 'trung binh', 'kho'], true);
}

function normalizeDifficulty(string $difficulty): string
{
    $difficultyRaw = trim($difficulty);
    if (class_exists('Normalizer')) {
        $difficultyRaw = Normalizer::normalize($difficultyRaw, Normalizer::FORM_C) ?: $difficultyRaw;
    }
    $difficultyAscii = trim(vnToAscii($difficultyRaw));

    $difficultyMap = [
        'easy' => 'EASY', 'de' => 'EASY',
        'medium' => 'MEDIUM', 'trung binh' => 'MEDIUM',
        'hard' => 'HARD', 'kho' => 'HARD',
    ];

    $mapped = $difficultyMap[$difficultyAscii] ?? '';
    if (!in_array($mapped, ['EASY', 'MEDIUM', 'HARD'], true)) {
        throw new Exception('Độ khó không hợp lệ: ' . $difficultyRaw);
    }
    return $mapped;
}

function saveQuestion(
    PDO $conn,
    int $userId,
    int $topicId,
    string $question,
    array $options,
    string $correct,
    string $explanation,
    string $difficulty = 'EASY',
    int $isFixedFlag = 0
): void {
    $options = array_filter($options, fn($value) => trim((string)$value) !== '');
    $difficulty = normalizeDifficulty($difficulty);

    if ($userId <= 0) {
        throw new Exception('Phiên đăng nhập không hợp lệ.');
    }
    if ($question === '') {
        throw new Exception('Nội dung câu hỏi không được để trống.');
    }
    if (count($options) < 2) {
        throw new Exception('Mỗi câu hỏi cần ít nhất 2 đáp án.');
    }
    if (!isset($options[$correct])) {
        throw new Exception('Đáp án đúng chưa được nhập hoặc không khớp.');
    }

    $stmt = $conn->prepare("INSERT INTO questions (topic_id, user_id, content, difficulty, explanation) VALUES (:topic_id, :user_id, :content, :difficulty, :explanation)");
    $stmt->execute([
        'topic_id'    => $topicId,
        'user_id'     => $userId,
        'content'     => $question,
        'difficulty'  => $difficulty,
        'explanation' => $explanation,
    ]);

    $questionId = (int)$conn->lastInsertId();

    $stmtAnswer = $conn->prepare("INSERT INTO answers (question_id, option_code, content, is_correct, is_fixed) VALUES (:question_id, :option_code, :content, :is_correct, :is_fixed)");
    foreach ($options as $code => $content) {
        $isCorrect = ($code === $correct) ? 1 : 0;
        $isFixed   = ($isCorrect === 1 && $isFixedFlag === 1) ? 1 : 0;

        $stmtAnswer->execute([
            'question_id' => $questionId,
            'option_code' => $code,
            'content'     => trim((string)$content),
            'is_correct'  => $isCorrect,
            'is_fixed'    => $isFixed,
        ]);
    }
}

function updateQuestion(
    PDO $conn,
    int $userId,
    int $questionId,
    string $question,
    array $options,
    string $correct,
    string $explanation,
    string $difficulty,
    int $isFixedFlag = 0
): void {
    $options = array_filter($options, fn($value) => trim((string)$value) !== '');
    $difficulty = normalizeDifficulty($difficulty);

    if ($userId <= 0) {
        throw new Exception('Phiên đăng nhập không hợp lệ.');
    }
    if ($questionId <= 0) {
        throw new Exception('Câu hỏi không hợp lệ.');
    }
    if ($question === '') {
        throw new Exception('Nội dung câu hỏi không được để trống.');
    }
    if (count($options) < 2) {
        throw new Exception('Mỗi câu hỏi cần ít nhất 2 đáp án.');
    }
    if (!isset($options[$correct])) {
        throw new Exception('Đáp án đúng chưa được nhập hoặc không khớp.');
    }

    // Kiểm tra quyền sở hữu câu hỏi
    $check = $conn->prepare("SELECT question_id FROM questions WHERE question_id = :qid AND user_id = :uid LIMIT 1");
    $check->execute(['qid' => $questionId, 'uid' => $userId]);
    if (!$check->fetchColumn()) {
        throw new Exception('Bạn không có quyền chỉnh sửa câu hỏi này.');
    }

    $stmt = $conn->prepare("UPDATE questions SET content = :content, difficulty = :difficulty, explanation = :explanation WHERE question_id = :qid AND user_id = :uid");
    $stmt->execute([
        'content'     => $question,
        'difficulty'  => $difficulty,
        'explanation' => $explanation,
        'qid'         => $questionId,
        'uid'         => $userId,
    ]);

    // Cập nhật lại bộ 4 đáp án cùng trạng thái ghim is_fixed
    $delAns = $conn->prepare("DELETE FROM answers WHERE question_id = :qid");
    $delAns->execute(['qid' => $questionId]);

    $stmtAnswer = $conn->prepare("INSERT INTO answers (question_id, option_code, content, is_correct, is_fixed) VALUES (:question_id, :option_code, :content, :is_correct, :is_fixed)");
    foreach ($options as $code => $content) {
        $isCorrect = ($code === $correct) ? 1 : 0;
        $isFixed   = ($isCorrect === 1 && $isFixedFlag === 1) ? 1 : 0;

        $stmtAnswer->execute([
            'question_id' => $questionId,
            'option_code' => $code,
            'content'     => trim((string)$content),
            'is_correct'  => $isCorrect,
            'is_fixed'    => $isFixed,
        ]);
    }
}

// ---------- Môn học ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_subject') {
    $newSubjectName = trim($_POST['new_subject_name'] ?? '');

    if ($newSubjectName === '') {
        $message = showMessage('danger', 'Vui lòng nhập tên môn học.');
    } else {
        try {
            $stmt = $conn->prepare("SELECT subject_id FROM subjects WHERE subject_name = :name AND grade = :grade LIMIT 1");
            $stmt->execute(['name' => $newSubjectName, 'grade' => $selected_grade]);
            $existingSubjectId = $stmt->fetchColumn();

            if ($existingSubjectId) {
                $selected_subject_id = (int)$existingSubjectId;
                $message = showMessage('warning', 'Môn học đã tồn tại. Hệ thống đã chọn môn đó.');
            } else {
                $stmt = $conn->prepare("INSERT INTO subjects (subject_name, grade) VALUES (:name, :grade)");
                $stmt->execute(['name' => $newSubjectName, 'grade' => $selected_grade]);
                $selected_subject_id = (int)$conn->lastInsertId();
                $selected_topic_id = 0;
                $message = showMessage('success', 'Tạo môn học mới thành công!');
            }
        } catch (PDOException $e) {
            $message = showMessage('danger', 'Không thể tạo môn học. Vui lòng kiểm tra lại dữ liệu.');
        }
    }
}

$stmt = $conn->prepare("SELECT subject_id, subject_name FROM subjects WHERE grade = :grade ORDER BY subject_name ASC");
$stmt->execute(['grade' => $selected_grade]);
$subjects_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

$subject_ids = array_map('intval', array_column($subjects_list, 'subject_id'));
if (!in_array($selected_subject_id, $subject_ids, true)) {
    $selected_subject_id = $subject_ids[0] ?? 0;
}

$current_subject_name = '';
foreach ($subjects_list as $subjectRow) {
    if ((int)$subjectRow['subject_id'] === $selected_subject_id) {
        $current_subject_name = $subjectRow['subject_name'];
        break;
    }
}

// ---------- Chủ đề (TOPICS) - TÁCH RIÊNG THEO USER_ID ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_topic') {
    $newTopicName = trim($_POST['new_topic_name'] ?? '');

    if ($newTopicName === '') {
        $message = showMessage('danger', 'Vui lòng nhập tên chủ đề.');
    } elseif ($selected_subject_id <= 0) {
        $message = showMessage('danger', 'Vui lòng chọn hoặc tạo môn học trước khi tạo chủ đề.');
    } else {
        try {
            $stmt = $conn->prepare("SELECT topic_id FROM topics WHERE topic_name = :name AND grade = :grade AND subject_id = :subject_id AND user_id = :user_id LIMIT 1");
            $stmt->execute(['name' => $newTopicName, 'grade' => $selected_grade, 'subject_id' => $selected_subject_id, 'user_id' => $userId]);
            $existingId = $stmt->fetchColumn();

            if ($existingId) {
                $selected_topic_id = (int)$existingId;
                $message = showMessage('warning', 'Chủ đề đã tồn tại. Hệ thống đã chọn chủ đề đó.');
            } else {
                $stmt = $conn->prepare("INSERT INTO topics (topic_name, grade, subject_id, user_id) VALUES (:name, :grade, :subject_id, :user_id)");
                $stmt->execute(['name' => $newTopicName, 'grade' => $selected_grade, 'subject_id' => $selected_subject_id, 'user_id' => $userId]);
                $selected_topic_id = (int)$conn->lastInsertId();
                $message = showMessage('success', 'Tạo chủ đề mới thành công!');
            }
            $filter_grade      = $selected_grade;
            $filter_subject_id = $selected_subject_id;
            $filter_topic_id   = $selected_topic_id;
        } catch (PDOException $e) {
            $message = showMessage('danger', 'Không thể tạo chủ đề. Vui lòng kiểm tra lại dữ liệu.');
        }
    }
}

$current_topic = null;
if ($selected_topic_id > 0) {
    $stmt = $conn->prepare("SELECT topic_id, topic_name, grade FROM topics WHERE topic_id = :topic_id AND grade = :grade AND subject_id = :subject_id AND user_id = :user_id LIMIT 1");
    $stmt->execute(['topic_id' => $selected_topic_id, 'grade' => $selected_grade, 'subject_id' => $selected_subject_id, 'user_id' => $userId]);
    $current_topic = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$current_topic) {
        $selected_topic_id = 0;
    }
}

// ---------- Thêm câu hỏi thủ công ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_manual') {
    if (!$current_topic) {
        $message = showMessage('danger', 'Vui lòng chọn một chủ đề hợp lệ trước khi thêm câu hỏi.');
    } else {
        $question = trim($_POST['question'] ?? '');
        $options = [
            'A' => trim($_POST['option_a'] ?? ''),
            'B' => trim($_POST['option_b'] ?? ''),
            'C' => trim($_POST['option_c'] ?? ''),
            'D' => trim($_POST['option_d'] ?? ''),
        ];
        $correct     = strtoupper(trim($_POST['correct_option'] ?? 'A'));
        $isFixedFlag = ((int)($_POST['is_fixed'] ?? 0) === 1) ? 1 : 0;
        $explanation = trim($_POST['explanation'] ?? '');
        $difficulty  = strtoupper(trim($_POST['difficulty'] ?? 'EASY'));

        try {
            $conn->beginTransaction();
            saveQuestion($conn, $userId, $selected_topic_id, $question, $options, $correct, $explanation, $difficulty, $isFixedFlag);
            $conn->commit();
            $message = showMessage('success', 'Thêm câu hỏi thủ công thành công!');

            $filter_grade      = $selected_grade;
            $filter_subject_id = $selected_subject_id;
            $filter_topic_id   = $selected_topic_id;
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $message = showMessage('danger', $e instanceof Exception ? $e->getMessage() : 'Có lỗi xảy ra khi lưu câu hỏi.');
        }
    }
}

// ---------- Import Excel ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_excel') {
    if (!$current_topic || !isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
        $message = showMessage('danger', 'Vui lòng chọn chủ đề và tải lên file Excel hợp lệ.');
    } elseif (!class_exists(IOFactory::class)) {
        $message = showMessage('danger', 'Chưa tìm thấy PhpSpreadsheet. Vui lòng cài thư viện trước khi import.');
    } else {
        $file = $_FILES['excel_file'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($extension, ['xlsx', 'xls', 'csv'], true)) {
            $message = showMessage('danger', 'Chỉ chấp nhận file .xlsx, .xls hoặc .csv.');
        } else {
            try {
                $spreadsheet = IOFactory::load($file['tmp_name']);
                $worksheet   = $spreadsheet->getActiveSheet();
                $rows        = $worksheet->toArray();

                $header = array_map(static function ($value): string {
                    return preg_replace('/[^a-z0-9]+/', '', vnToAscii((string)$value));
                }, $rows[0] ?? []);

                $findColumn = static function (array $aliases) use ($header): ?int {
                    foreach ($header as $columnIndex => $label) {
                        if (in_array($label, $aliases, true)) {
                            return (int)$columnIndex;
                        }
                    }
                    return null;
                };

                $questionCol    = $findColumn(['noidungcauhoi', 'cauhoi', 'question', 'content']) ?? 0;
                $optionACol     = $findColumn(['dapana', 'optiona', 'answera']) ?? 1;
                $optionBCol     = $findColumn(['dapanb', 'optionb', 'answerb']) ?? 2;
                $optionCCol     = $findColumn(['dapanc', 'optionc', 'answerc']) ?? 3;
                $optionDCol     = $findColumn(['dapand', 'optiond', 'answerd']) ?? 4;
                $correctCol     = $findColumn(['dapandungabcd', 'dapandung', 'correctanswer', 'correctoption']) ?? 5;
                $difficultyCol  = $findColumn(['dokho', 'dokhocauhoi', 'difficulty', 'mucdo', 'mucdokho', 'mucdocauhoi', 'level']) ?? 6;
                $explanationCol = $findColumn(['loigiaichitiet', 'loigiai', 'explanation']) ?? 7;
                $topicIdCol     = $findColumn(['chudeid', 'topicid', 'idchude', 'topic']);

                $count  = 0;
                $errors = [];
                $conn->beginTransaction();

                foreach ($rows as $index => $row) {
                    if ($index === 0) {
                        continue;
                    }

                    $question = trim((string)($row[$questionCol] ?? ''));
                    $options = [
                        'A' => trim((string)($row[$optionACol] ?? '')),
                        'B' => trim((string)($row[$optionBCol] ?? '')),
                        'C' => trim((string)($row[$optionCCol] ?? '')),
                        'D' => trim((string)($row[$optionDCol] ?? '')),
                    ];
                    $correct     = strtoupper(trim((string)($row[$correctCol] ?? '')));
                    $explanation = trim((string)($row[$explanationCol] ?? ''));
                    $difficulty  = trim((string)($row[$difficultyCol] ?? ''));

                    if (preg_match('/^[A-D]$/i', $difficulty) && isDifficultyWord($correct)) {
                        [$correct, $difficulty] = [strtoupper($difficulty), $correct];
                    }

                    $chosenAscii = vnToAscii($options[$correct] ?? '');
                    $autoFixed   = (str_contains($chosenAscii, 'tat ca') && str_contains($chosenAscii, 'dung')) ? 1 : 0;

                    $rowTopicId    = $topicIdCol !== null ? (int)($row[$topicIdCol] ?? 0) : 0;
                    $importTopicId = $rowTopicId > 0 ? $rowTopicId : $selected_topic_id;

                    if ($question === '' && count(array_filter($options)) === 0) {
                        continue;
                    }

                    try {
                        if ($importTopicId <= 0) {
                            throw new Exception('Chưa chọn chủ đề hợp lệ.');
                        }
                        $checkTopic = $conn->prepare('SELECT topic_id FROM topics WHERE topic_id = :id AND user_id = :user_id LIMIT 1');
                        $checkTopic->execute(['id' => $importTopicId, 'user_id' => $userId]);
                        if (!$checkTopic->fetchColumn()) {
                            throw new Exception('Chủ đề ID ' . $importTopicId . ' không tồn tại hoặc không thuộc quyền quản lý của bạn.');
                        }

                        saveQuestion($conn, $userId, $importTopicId, $question, $options, $correct, $explanation, $difficulty, $autoFixed);
                        $count++;
                    } catch (Throwable $e) {
                        $errors[] = 'Dòng ' . ($index + 1) . ': ' . $e->getMessage();
                    }
                }

                if ($count === 0 || !empty($errors)) {
                    $conn->rollBack();
                    $message = showMessage('danger', 'Import thất bại: ' . implode(' | ', array_slice($errors, 0, 5)));
                } else {
                    $conn->commit();
                    $message = showMessage('success', "Import thành công {$count} câu hỏi!");

                    $filter_grade      = $selected_grade;
                    $filter_subject_id = $selected_subject_id;
                    $filter_topic_id   = $selected_topic_id;
                }

                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            } catch (Throwable $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $message = showMessage('danger', 'Không thể xử lý file Excel: ' . $e->getMessage());
            }
        }
    }
}

// ---------- Sửa câu hỏi trong chủ đề ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_question') {
    $editQuestionId = (int)($_POST['question_id'] ?? 0);
    $question       = trim($_POST['question'] ?? '');
    $options = [
        'A' => trim($_POST['option_a'] ?? ''),
        'B' => trim($_POST['option_b'] ?? ''),
        'C' => trim($_POST['option_c'] ?? ''),
        'D' => trim($_POST['option_d'] ?? ''),
    ];
    $correct     = strtoupper(trim($_POST['correct_option'] ?? 'A'));
    $isFixedFlag = ((int)($_POST['is_fixed'] ?? 0) === 1) ? 1 : 0;
    $explanation = trim($_POST['explanation'] ?? '');
    $difficulty  = strtoupper(trim($_POST['difficulty'] ?? 'EASY'));

    try {
        $conn->beginTransaction();
        updateQuestion($conn, $userId, $editQuestionId, $question, $options, $correct, $explanation, $difficulty, $isFixedFlag);
        $conn->commit();
        $message = showMessage('success', 'Cập nhật câu hỏi #' . $editQuestionId . ' thành công!');
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $message = showMessage('danger', $e instanceof Exception ? $e->getMessage() : 'Không thể cập nhật câu hỏi.');
    }
}

// ---------- Xóa câu hỏi trong chủ đề ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_question') {
    $deleteQuestionId = (int)($_POST['question_id'] ?? 0);

    try {
        if ($userId <= 0 || $deleteQuestionId <= 0) {
            throw new Exception('Dữ liệu xóa không hợp lệ.');
        }

        $check = $conn->prepare("SELECT question_id FROM questions WHERE question_id = :qid AND user_id = :uid LIMIT 1");
        $check->execute(['qid' => $deleteQuestionId, 'uid' => $userId]);
        if (!$check->fetchColumn()) {
            throw new Exception('Câu hỏi không tồn tại hoặc bạn không có quyền xóa.');
        }

        $conn->beginTransaction();
        $delAns = $conn->prepare("DELETE FROM answers WHERE question_id = :qid");
        $delAns->execute(['qid' => $deleteQuestionId]);

        $delQ = $conn->prepare("DELETE FROM questions WHERE question_id = :qid AND user_id = :uid");
        $delQ->execute(['qid' => $deleteQuestionId, 'uid' => $userId]);
        $conn->commit();

        $message = showMessage('success', 'Đã xóa câu hỏi #' . $deleteQuestionId . ' thành công!');
    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $message = showMessage('danger', 'Không thể xóa câu hỏi này (có thể câu hỏi đã được sử dụng trong đề thi).');
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $message = showMessage('danger', $e->getMessage());
    }
}

// ---------- Danh sách chủ đề cho Bước 01 ----------
$stmt = $conn->prepare("SELECT topic_id, topic_name FROM topics WHERE grade = :grade AND subject_id = :subject_id AND user_id = :user_id ORDER BY topic_id DESC");
$stmt->execute(['grade' => $selected_grade, 'subject_id' => $selected_subject_id, 'user_id' => $userId]);
$topics_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---------- Dữ liệu Dropdown cho Bộ lọc Bước 03 ----------
if ($filter_grade > 0) {
    $stmtFilterSubj = $conn->prepare("SELECT subject_id, subject_name, grade FROM subjects WHERE grade = :grade ORDER BY subject_name ASC");
    $stmtFilterSubj->execute(['grade' => $filter_grade]);
} else {
    $stmtFilterSubj = $conn->query("SELECT subject_id, subject_name, grade FROM subjects ORDER BY grade ASC, subject_name ASC");
}
$filter_subjects_list = $stmtFilterSubj->fetchAll(PDO::FETCH_ASSOC);

$validFilterSubjectIds = array_map('intval', array_column($filter_subjects_list, 'subject_id'));
if ($filter_subject_id > 0 && !in_array($filter_subject_id, $validFilterSubjectIds, true)) {
    $filter_subject_id = 0;
}

$topicFilterSql = "SELECT t.topic_id, t.topic_name, t.grade, s.subject_name
                   FROM topics t
                   LEFT JOIN subjects s ON t.subject_id = s.subject_id
                   WHERE t.user_id = :user_id";
$topicFilterParams = ['user_id' => $userId];
if ($filter_grade > 0) {
    $topicFilterSql .= " AND t.grade = :grade";
    $topicFilterParams['grade'] = $filter_grade;
}
if ($filter_subject_id > 0) {
    $topicFilterSql .= " AND t.subject_id = :subject_id";
    $topicFilterParams['subject_id'] = $filter_subject_id;
}
$topicFilterSql .= " ORDER BY t.grade ASC, t.topic_id DESC";
$stmtFilterTopics = $conn->prepare($topicFilterSql);
$stmtFilterTopics->execute($topicFilterParams);
$filter_topics_list = $stmtFilterTopics->fetchAll(PDO::FETCH_ASSOC);

$validFilterTopicIds = array_map('intval', array_column($filter_topics_list, 'topic_id'));
if ($filter_topic_id > 0 && !in_array($filter_topic_id, $validFilterTopicIds, true)) {
    $filter_topic_id = 0;
}

// ---------- Truy vấn danh sách câu hỏi theo Bộ lọc + Kèm 4 đáp án, Đáp án đúng & is_fixed ----------
$qSql = "SELECT q.question_id, q.topic_id, q.content, q.difficulty, q.explanation,
                t.grade, t.topic_name, t.subject_id, s.subject_name
         FROM questions q
         JOIN topics t ON q.topic_id = t.topic_id
         LEFT JOIN subjects s ON t.subject_id = s.subject_id
         WHERE q.user_id = :user_id";
$qParams = ['user_id' => $userId];

if ($filter_grade > 0) {
    $qSql .= " AND t.grade = :grade";
    $qParams['grade'] = $filter_grade;
}
if ($filter_subject_id > 0) {
    $qSql .= " AND t.subject_id = :subject_id";
    $qParams['subject_id'] = $filter_subject_id;
}
if ($filter_topic_id > 0) {
    $qSql .= " AND q.topic_id = :topic_id";
    $qParams['topic_id'] = $filter_topic_id;
}

$qSql .= " ORDER BY q.question_id DESC LIMIT 200";
$stmt = $conn->prepare($qSql);
$stmt->execute($qParams);
$questions_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($questions_list)) {
    $qIds = array_map('intval', array_column($questions_list, 'question_id'));
    $placeholders = implode(',', array_fill(0, count($qIds), '?'));
    $stmtAns = $conn->prepare("SELECT question_id, option_code, content, is_correct, is_fixed
                               FROM answers
                               WHERE question_id IN ($placeholders)
                               ORDER BY FIELD(option_code, 'A', 'B', 'C', 'D')");
    $stmtAns->execute($qIds);
    $allAnswers = $stmtAns->fetchAll(PDO::FETCH_ASSOC);

    $answersByQuestion = [];
    foreach ($allAnswers as $ans) {
        $qid = (int)$ans['question_id'];
        $code = strtoupper($ans['option_code']);
        $answersByQuestion[$qid]['options'][$code] = $ans['content'];
        if ((int)$ans['is_correct'] === 1) {
            $answersByQuestion[$qid]['correct'] = $code;
        }
        if ((int)$ans['is_fixed'] === 1) {
            $answersByQuestion[$qid]['fixed'] = $code;
        }
    }

    foreach ($questions_list as &$qRow) {
        $qid = (int)$qRow['question_id'];
        $qRow['options'] = [
            'A' => $answersByQuestion[$qid]['options']['A'] ?? '',
            'B' => $answersByQuestion[$qid]['options']['B'] ?? '',
            'C' => $answersByQuestion[$qid]['options']['C'] ?? '',
            'D' => $answersByQuestion[$qid]['options']['D'] ?? '',
        ];
        $qRow['correct_option'] = $answersByQuestion[$qid]['correct'] ?? 'A';
        $qRow['fixed_option']   = $answersByQuestion[$qid]['fixed'] ?? '';
    }
    unset($qRow);
}