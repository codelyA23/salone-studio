<?php
require __DIR__ . '/../app/bootstrap.php';
require_user();
$photo = query(
    'SELECT i.image FROM member_photos i LEFT JOIN member_profiles p ON p.user_id = i.user_id
     WHERE i.user_id = ? AND COALESCE(p.is_suspended, 0) = 0',
    [positive_id(get_value('id'))]
)->fetch();
if (!$photo) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/png');
header('Content-Length: ' . strlen($photo['image']));
echo $photo['image'];
