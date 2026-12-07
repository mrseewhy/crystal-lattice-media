<?php
declare(strict_types=1);

return [
    'up' => static function (PDO $db): void {
        $update = $db->prepare(
            "UPDATE profiles SET content = REPLACE(content, ?, ?)
             WHERE id IN (SELECT content_id FROM original_paths WHERE kind = 'profiles' AND path = '/contact-us/')
               AND content LIKE ?"
        );
        $old = 'crystallaticemedia@gmail.com';
        $update->execute([$old, 'crystallatticemedia@gmail.com', '%' . $old . '%']);
    },
    'down' => static function (PDO $db): void {
        // Keep the owner-confirmed address when rolling back the application.
    },
];
