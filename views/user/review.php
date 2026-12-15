<?php
$title = 'Review questions';
$active = 'dashboard';
require __DIR__ . '/../layouts/app-start.php';
?>
<div class="page-head">
  <div><h1>Review questions</h1><p>A quiet practice session. Take your time and explain the idea to yourself.</p></div>
  <a class="btn btn-ghost" href="<?= url('dashboard') ?>">Back to dashboard</a>
</div>

<div class="card" id="reviewSetup">
  <div class="card-title">Choose what to practice</div>
  <p class="card-sub">Due questions return here until you recall them. Correct answers are scheduled further apart.</p>
  <div class="form-row mt-16">
    <div class="field"><label for="reviewSubject">Subject</label><select class="input" id="reviewSubject"><option value="">All subjects</option></select></div>
    <div class="field"><label for="reviewTopic">Topic</label><select class="input" id="reviewTopic"><option value="">All topics</option></select></div>
  </div>
  <div class="row-between mt-16"><span class="muted" id="reviewCount">Loading due questions…</span><button class="btn btn-primary" id="startReview" disabled>Start review</button></div>
</div>

<div class="card" id="reviewQuestion" hidden>
  <div class="row-between"><div class="row" id="reviewMeta"></div><span class="chip" id="reviewProgress"></span></div>
  <h2 class="question-text mt-16" id="reviewPrompt"></h2>
  <div class="answers" id="reviewOptions"></div>
  <div class="feedback mt-16" id="reviewFeedback" hidden aria-live="polite">
    <div class="feedback-title" id="reviewFeedbackTitle"></div><p id="reviewExplanation"></p>
    <div class="field mt-16"><label for="teachBack">Put the idea in your own words <span class="form-hint">(optional)</span></label><textarea class="input" id="teachBack" rows="2" maxlength="500" placeholder="What makes this answer correct?"></textarea></div>
  </div>
  <div class="row-between mt-16"><span class="muted" id="reviewNudge">Try to recall the answer before choosing.</span><button class="btn btn-primary" id="reviewContinue" hidden>Continue</button></div>
</div>

<div class="card" id="reviewDone" hidden>
  <div class="card-title" id="reviewDoneTitle">Review complete</div><p class="card-sub" id="reviewDoneSummary"></p>
  <div class="row mt-16"><button class="btn btn-secondary" id="retryMissed" hidden>Practice missed questions again</button><a class="btn btn-primary" href="<?= url('dashboard') ?>">Back to dashboard</a></div>
</div>
<?= page_script('review') ?>
<?php require __DIR__ . '/../layouts/app-end.php'; ?>
