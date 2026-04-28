<?php
header('Content-Type: text/html; charset=UTF-8');

$host = 'localhost';
$dbname = 'u82564';
$username = 'u82564';
$password = '1341640';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}

$allowedLanguages = ['Pascal', 'C', 'C++', 'JavaScript', 'PHP', 'Python', 'Java', 'Haskell', 'Clojure', 'Prolog', 'Scala', 'Go'];

// функции валидации
function validateFio($fio) {
    if (empty($fio)) {
        return 'ФИО обязательно для заполнения';
    }
    if (strlen($fio) > 150) {
        return 'ФИО не должно превышать 150 символов';
    }
    if (!preg_match('/^[a-zA-Zа-яА-ЯёЁ\s\-]+$/u', $fio)) {
        preg_match_all('/[^a-zA-Zа-яА-ЯёЁ\s\-]/u', $fio, $matches);
        $invalidChars = array_unique($matches[0]);
        return 'ФИО содержит недопустимые символы: ' . implode(', ', $invalidChars);
    }
    return null;
}

function validatePhone($phone) {
    if (empty($phone)) {
        return 'Телефон обязателен для заполнения';
    }
    if (!preg_match('/^(\+7|8)[0-9]{10}$/', $phone)) {
        return 'Телефон должен быть в формате +7XXXXXXXXXX или 8XXXXXXXXXX (11 цифр)';
    }
    return null;
}

function validateEmail($email) {
    if (empty($email)) {
        return 'E-mail обязателен для заполнения';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Введите корректный email адрес';
    }
    return null;
}

function validateBirthDate($birth_date) {
    if (empty($birth_date)) {
        return 'Дата рождения обязательна для заполнения';
    }
    $date = DateTime::createFromFormat('Y-m-d', $birth_date);
    $today = new DateTime();
    $minDate = new DateTime('-150 years');
    if (!$date || $date > $today || $date < $minDate) {
        return 'Введите корректную дату рождения';
    }
    return null;
}

function validateGender($gender) {
    $allowed = ['male', 'female'];
    if (empty($gender)) {
        return 'Укажите пол';
    }
    if (!in_array($gender, $allowed)) {
        return 'Выбран недопустимый пол';
    }
    return null;
}

function validateLanguages($languages, $allowedLanguages) {
    if (empty($languages)) {
        return 'Выберите хотя бы один язык программирования';
    }
    foreach ($languages as $lang) {
        if (!in_array($lang, $allowedLanguages)) {
            return 'Выбран недопустимый язык программирования: ' . htmlspecialchars($lang);
        }
    }
    return null;
}

function validateBiography($bio) {
    if (!empty($bio) && strlen($bio) > 1000) {
        return 'Биография не должна превышать 1000 символов';
    }
    return null;
}

function validateContract($contract) {
    if ($contract != '1') {
        return 'Необходимо подтвердить ознакомление с контрактом';
    }
    return null;
}

function getFieldName($field) {
    $names = [
        'fio' => 'ФИО',
        'phone' => 'Телефон',
        'email' => 'E-mail',
        'birth_date' => 'Дата рождения',
        'gender' => 'Пол',
        'languages' => 'Языки программирования',
        'biography' => 'Биография',
        'contract_agreed' => 'Согласие с контрактом'
    ];
    return $names[$field] ?? $field;
}

//ОБРАБОТКА GET-ЗАПРОСА (показ формы)
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $messages = [];
    $errors = [];
    $values = [];
    
    // Проверяем куку успешного сохранения
    if (!empty($_COOKIE['save'])) {
        setcookie('save', '', 100000);
        $messages[] = '<div class="success-message">✅ Спасибо, данные успешно сохранены!</div>';
    }
    
    $fields = ['fio', 'phone', 'email', 'birth_date', 'gender', 'languages', 'biography', 'contract_agreed'];
    
    foreach ($fields as $field) {
        $errors[$field] = !empty($_COOKIE[$field . '_error']);
        if ($errors[$field] && !empty($_COOKIE[$field . '_error_msg'])) {
            $messages[] = '<div class="error-message">❌ Ошибка в поле "' . getFieldName($field) . '": ' . htmlspecialchars($_COOKIE[$field . '_error_msg']) . '</div>';
            setcookie($field . '_error', '', 100000);
            setcookie($field . '_error_msg', '', 100000);
        }
        if ($field == 'languages') {
            $values[$field] = empty($_COOKIE[$field . '_value']) ? [] : explode(',', $_COOKIE[$field . '_value']);
        } else {
            $values[$field] = empty($_COOKIE[$field . '_value']) ? '' : $_COOKIE[$field . '_value'];
        }
    }
    
    // Включаем форму
    include('form.php');
    exit();
}

//ОБРАБОТКА POST-ЗАПРОСА (валидация и сохранение)
else {
    $hasErrors = false;
    
    $fio = trim($_POST['fio'] ?? '');
    $fio_error = validateFio($fio);
    if ($fio_error) {
        setcookie('fio_error', '1', time() + 24 * 60 * 60);
        setcookie('fio_error_msg', $fio_error, time() + 24 * 60 * 60);
        $hasErrors = true;
    }
    setcookie('fio_value', $fio, time() + 365 * 24 * 60 * 60);
    
    $phone = trim($_POST['phone'] ?? '');
    $phone_error = validatePhone($phone);
    if ($phone_error) {
        setcookie('phone_error', '1', time() + 24 * 60 * 60);
        setcookie('phone_error_msg', $phone_error, time() + 24 * 60 * 60);
        $hasErrors = true;
    }
    setcookie('phone_value', $phone, time() + 365 * 24 * 60 * 60);
    
    $email = trim($_POST['email'] ?? '');
    $email_error = validateEmail($email);
    if ($email_error) {
        setcookie('email_error', '1', time() + 24 * 60 * 60);
        setcookie('email_error_msg', $email_error, time() + 24 * 60 * 60);
        $hasErrors = true;
    }
    setcookie('email_value', $email, time() + 365 * 24 * 60 * 60);
    
    $birth_date = $_POST['birth_date'] ?? '';
    $birth_date_error = validateBirthDate($birth_date);
    if ($birth_date_error) {
        setcookie('birth_date_error', '1', time() + 24 * 60 * 60);
        setcookie('birth_date_error_msg', $birth_date_error, time() + 24 * 60 * 60);
        $hasErrors = true;
    }
    setcookie('birth_date_value', $birth_date, time() + 365 * 24 * 60 * 60);
    
    $gender = $_POST['gender'] ?? '';
    $gender_error = validateGender($gender);
    if ($gender_error) {
        setcookie('gender_error', '1', time() + 24 * 60 * 60);
        setcookie('gender_error_msg', $gender_error, time() + 24 * 60 * 60);
        $hasErrors = true;
    }
    setcookie('gender_value', $gender, time() + 365 * 24 * 60 * 60);
    
    $languages = $_POST['languages'] ?? [];
    $languages_error = validateLanguages($languages, $allowedLanguages);
    if ($languages_error) {
        setcookie('languages_error', '1', time() + 24 * 60 * 60);
        setcookie('languages_error_msg', $languages_error, time() + 24 * 60 * 60);
        $hasErrors = true;
    }
    setcookie('languages_value', implode(',', $languages), time() + 365 * 24 * 60 * 60);
    
    $biography = trim($_POST['biography'] ?? '');
    $biography_error = validateBiography($biography);
    if ($biography_error) {
        setcookie('biography_error', '1', time() + 24 * 60 * 60);
        setcookie('biography_error_msg', $biography_error, time() + 24 * 60 * 60);
        $hasErrors = true;
    }
    setcookie('biography_value', $biography, time() + 365 * 24 * 60 * 60);
    
    $contract_agreed = isset($_POST['contract_agreed']) ? '1' : '';
    $contract_error = validateContract($contract_agreed);
    if ($contract_error) {
        setcookie('contract_agreed_error', '1', time() + 24 * 60 * 60);
        setcookie('contract_agreed_error_msg', $contract_error, time() + 24 * 60 * 60);
        $hasErrors = true;
    }
    setcookie('contract_agreed_value', $contract_agreed, time() + 365 * 24 * 60 * 60);
    
    if ($hasErrors) {
        header('Location: index.php');
        exit();
    }
    
    // Удаляем куки с ошибками
    $error_fields = ['fio', 'phone', 'email', 'birth_date', 'gender', 'languages', 'biography', 'contract_agreed'];
    foreach ($error_fields as $field) {
        setcookie($field . '_error', '', 100000);
        setcookie($field . '_error_msg', '', 100000);
    }
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("
            INSERT INTO applications (fio, phone, email, birth_date, gender, biography, contract_agreed) 
            VALUES (:fio, :phone, :email, :birth_date, :gender, :biography, :contract_agreed)
        ");
        $stmt->execute([
            ':fio' => $fio,
            ':phone' => $phone,
            ':email' => $email,
            ':birth_date' => $birth_date,
            ':gender' => $gender,
            ':biography' => $biography,
            ':contract_agreed' => $contract_agreed == '1' ? 1 : 0
        ]);
        
        $applicationId = $pdo->lastInsertId();
        
        $langIdStmt = $pdo->prepare("SELECT id FROM programming_languages WHERE name = :name");
        $insertLangStmt = $pdo->prepare("INSERT INTO application_languages (application_id, language_id) VALUES (:app_id, :lang_id)");
        
        foreach ($languages as $langName) {
            $langIdStmt->execute([':name' => $langName]);
            $langId = $langIdStmt->fetchColumn();
            if ($langId) {
                $insertLangStmt->execute([
                    ':app_id' => $applicationId,
                    ':lang_id' => $langId
                ]);
            }
        }
        
        $pdo->commit();
        
        // Кука об успешном сохранении
        setcookie('save', '1', time() + 24 * 60 * 60);
        
    } catch (PDOException $e) {
        if (isset($pdo)) {
            $pdo->rollBack();
        }
        setcookie('save_error', '1', time() + 24 * 60 * 60);
    }
    
    header('Location: index.php');
    exit();
}
?>