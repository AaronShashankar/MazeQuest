<?php
// Focused review sessions, topic tags, and evidence of durable mastery.

return function (PDO $db, Migrator $m): void {
    $opts = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    $m->addColumn('questions', 'topic', 'VARCHAR(100) NULL AFTER subject');
    $db->exec("CREATE TABLE IF NOT EXISTS learning_attempts (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        question_id INT NOT NULL,
        correct TINYINT(1) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_learning_attempts (user_id, question_id, created_at),
        CONSTRAINT fk_learning_attempt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_learning_attempt_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
    ) $opts");
};
