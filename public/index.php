<?php
session_start();

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';

$allowedPages = ['login', 'register', 'dashboard', 'chat', 'logout'];
$page = $_GET['page'] ?? 'dashboard';
if (!in_array($page, $allowedPages, true)) {
    $page = 'dashboard';
}

if ($page === 'logout') {
    session_destroy();
    redirect('?page=login');
}

$errors = [];
$success = '';
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'register') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (strlen($username) < 3) {
            $errors[] = 'Kullanıcı adı en az 3 karakter olmalı.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Şifre en az 6 karakter olmalı.';
        }

        if (!$errors) {
            $stmt = db()->prepare('SELECT id FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = 'Bu kullanıcı adı zaten alınmış.';
            }
        }

        if (!$errors) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = db()->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
            $stmt->execute([$username, $hash]);
            $success = 'Kayıt başarılı. Giriş yapabilirsiniz.';
            $page = 'login';
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $found = $stmt->fetch();

        if (!$found || !password_verify($password, $found['password_hash'])) {
            $errors[] = 'Kullanıcı adı veya şifre hatalı.';
            $page = 'login';
        } else {
            $_SESSION['user_id'] = $found['id'];
            redirect('?page=dashboard');
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'add_friend') {
        requireAuth();
        $targetId = (int)($_POST['target_id'] ?? 0);
        if ($targetId > 0 && $user && $targetId !== (int)$user['id']) {
            $stmt = db()->prepare('INSERT IGNORE INTO friendships (user_id, friend_id) VALUES (?, ?)');
            $stmt->execute([$user['id'], $targetId]);
            $stmt = db()->prepare('INSERT IGNORE INTO friendships (user_id, friend_id) VALUES (?, ?)');
            $stmt->execute([$targetId, $user['id']]);
            $success = 'Arkadaş eklendi.';
        }
        $page = 'dashboard';
    }

    if (isset($_POST['action']) && $_POST['action'] === 'create_group') {
        requireAuth();
        $groupName = trim($_POST['group_name'] ?? '');
        if (strlen($groupName) < 3) {
            $errors[] = 'Grup adı en az 3 karakter olmalı.';
        } else {
            $stmt = db()->prepare('INSERT INTO groups_chat (name, owner_id) VALUES (?, ?)');
            $stmt->execute([$groupName, $user['id']]);
            $groupId = (int)db()->lastInsertId();
            $stmt = db()->prepare('INSERT INTO group_members (group_id, user_id) VALUES (?, ?)');
            $stmt->execute([$groupId, $user['id']]);
            $success = 'Grup oluşturuldu.';
        }
        $page = 'dashboard';
    }

    if (isset($_POST['action']) && $_POST['action'] === 'send_message') {
        requireAuth();
        $conversationType = $_POST['conversation_type'] ?? 'dm';
        $conversationId = (int)($_POST['conversation_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');

        $filePath = null;
        $originalName = null;
        $fileType = null;

        if (!empty($_FILES['attachment']['name'])) {
            $allowedTypes = [
                'image/jpeg', 'image/png', 'image/gif', 'application/pdf',
                'application/zip', 'text/plain', 'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ];
            $config = config();
            if ($_FILES['attachment']['size'] > $config['app']['max_upload_size']) {
                $errors[] = 'Dosya boyutu çok büyük.';
            } elseif (!in_array($_FILES['attachment']['type'], $allowedTypes, true)) {
                $errors[] = 'Desteklenmeyen dosya türü.';
            } else {
                if (!is_dir($config['app']['upload_dir'])) {
                    mkdir($config['app']['upload_dir'], 0777, true);
                }
                $ext = pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION);
                $safeName = uniqid('upl_', true) . ($ext ? '.' . $ext : '');
                $destination = $config['app']['upload_dir'] . '/' . $safeName;
                if (move_uploaded_file($_FILES['attachment']['tmp_name'], $destination)) {
                    $filePath = 'uploads/' . $safeName;
                    $originalName = $_FILES['attachment']['name'];
                    $fileType = $_FILES['attachment']['type'];
                } else {
                    $errors[] = 'Dosya yükleme sırasında hata oluştu.';
                }
            }
        }

        if (!$errors && ($message !== '' || $filePath !== null)) {
            $stmt = db()->prepare('INSERT INTO messages (sender_id, conversation_type, conversation_id, message_text, file_path, original_name, file_type) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$user['id'], $conversationType, $conversationId, $message, $filePath, $originalName, $fileType]);
        }

        redirect('?page=chat&type=' . urlencode($conversationType) . '&id=' . $conversationId);
    }
}

if ($page === 'dashboard' || $page === 'chat') {
    requireAuth();
    $user = currentUser();
}

include __DIR__ . '/template.php';
