<?php
declare(strict_types=1);
// Prints a password hash for MAPTOTABLE_ADMIN_PASSWORD_HASH. The password itself is never stored.
// Usage: php tools/admin-password.php   (type the password, it is not shown)
fwrite(STDERR, '운영자 비밀번호: ');
if (DIRECTORY_SEPARATOR === '/') shell_exec('stty -echo');
$password = rtrim((string)fgets(STDIN), "\r\n");
if (DIRECTORY_SEPARATOR === '/') shell_exec('stty echo');
fwrite(STDERR, "\n");
if (mb_strlen($password) < 10) { fwrite(STDERR, "10자 이상으로 정해 주세요.\n"); exit(1); }
echo 'MAPTOTABLE_ADMIN_PASSWORD_HASH=' . password_hash($password, PASSWORD_DEFAULT) . "\n";
