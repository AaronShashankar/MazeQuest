<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\QuestionRepository;
use App\Repositories\ReviewRepository;
use App\Support\ApiError;
use App\Support\Database;

// Spaced repetition, focused review sessions, and per-subject mastery.
//
// Leitner boxes: a wrong answer puts the question in box 1, due now (it can
// come back in the next maze). Each correct answer while it's being reviewed
// moves it up a box and pushes the due date out (1, 3, 7, 14, then 30 days);
// a correct answer after the 30-day wait retires it. A wrong answer at any point
// sends it back to box 1.
final class LearningService
{
    public function __construct(
        private ReviewRepository $reviews = new ReviewRepository(),
        private QuestionRepository $questions = new QuestionRepository(),
    ) {}

    // Returns true if the question was one being reviewed.
    public function recordAnswer(int $userId, int $questionId, bool $correct): bool
    {
        $row = $this->reviews->find($userId, $questionId);
        if (!$correct) {
            $this->reviews->restart($userId, $questionId);
            return $row !== null;
        }
        if ($row === null) return false;   // never missed: nothing to review

        $box = (int) $row['box'];
        $days = GameRules::reviewInterval($box);
        if ($days === null) {
            $this->reviews->remove($userId, $questionId);
        } else {
            $this->reviews->promote($userId, $questionId, $box + 1, $days);
        }
        return true;
    }

    public function summary(int $userId): array
    {
        $counts = $this->reviews->counts($userId);
        return [
            'reviews_due' => $counts['due'],
            'reviewing'   => $counts['learning'],
            'mastery'     => $this->questions->masteryFor($userId),
        ];
    }

    public function dueQuestions(int $userId): array
    {
        return $this->questions->dueReviewList($userId);
    }

    public function dueQuestion(int $userId, int $questionId): array
    {
        $q = $this->questions->findDueReview($userId, $questionId);
        if ($q === null) throw ApiError::notFound('That review is no longer due');
        return ['id' => $q['id'], 'subject' => $q['subject'], 'topic' => $q['topic'] ?? null,
            'prompt' => $q['prompt'], 'options' => $q['options']];
    }

    public function answerReview(int $userId, int $questionId, int $option): array
    {
        return Database::transaction(function () use ($userId, $questionId, $option) {
            // Lock the player's review row so two tabs can't advance one card twice.
            if ($this->reviews->find($userId, $questionId) === null) {
                throw ApiError::notFound('That review is no longer due');
            }
            $q = $this->questions->findDueReview($userId, $questionId);
            if ($q === null) throw ApiError::notFound('That review is no longer due');
            if (!array_key_exists($option, $q['options'])) throw ApiError::badRequest('INVALID_OPTION', 'Choose one of the answers');
            $correct = $option === (int) $q['answer_idx'];
            $this->questions->recordLearningAttempt($userId, $questionId, $correct);
            $this->recordAnswer($userId, $questionId, $correct);
            return ['correct' => $correct, 'correct_idx' => (int) $q['answer_idx'],
                'correct_answer' => $q['options'][(int) $q['answer_idx']], 'explanation' => $q['explanation'] ?? null];
        });
    }
}
