<?php
    require_once "../private_html/container.php";
    $container = new container();

    header('Content-Type: application/json; charset=UTF-8');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST')
    {
        http_response_code(405);
        echo json_encode(['ok' => false]);
        exit;
    }

    // Honeypot: bots fill every field. Pretend success.
    if (!empty($_POST['website']))
    {
        echo json_encode(['ok' => true]);
        exit;
    }

    $email = trim((string)($_POST['email'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '' || mb_strlen($message) > 5000)
    {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'invalid']);
        exit;
    }

    $sent = $container->functions()->sendFormEmail([
        "email" => $email,
        "phone" => mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 40),
        "msg" => $message,
        "type" => (int)($_POST['type'] ?? 1),
    ]);

    http_response_code($sent ? 200 : 502);
    echo json_encode(['ok' => $sent]);
?>
