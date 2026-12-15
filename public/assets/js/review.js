'use strict';

const $ = (id) => document.getElementById(id);
let due = [];
let queue = [];
let missed = [];
let originalCount = 0;
let answered = 0;
let right = 0;
let retryRound = false;
let current = null;

function refreshFilters() {
  const subject = $('reviewSubject').value;
  const matches = due.filter((q) => !subject || q.subject === subject);
  const topics = [...new Set(matches.map((q) => q.topic).filter(Boolean))].sort((a, b) => a.localeCompare(b));
  const prior = $('reviewTopic').value;
  $('reviewTopic').innerHTML = '<option value="">All topics</option>' + topics.map((t) => `<option>${App.escape(t)}</option>`).join('');
  if (topics.includes(prior)) $('reviewTopic').value = prior;
  updateCount();
}

function selectedDue() {
  const subject = $('reviewSubject').value;
  const topic = $('reviewTopic').value;
  return due.filter((q) => (!subject || q.subject === subject) && (!topic || q.topic === topic));
}

function updateCount() {
  const count = selectedDue().length;
  $('reviewCount').textContent = count ? `${count} ${count === 1 ? 'question' : 'questions'} ready to review` : 'No due questions in this selection.';
  $('startReview').disabled = count === 0;
}

async function load() {
  try {
    const data = await App.api('/api/learning/reviews');
    due = data.questions;
    const subjects = [...new Set(due.map((q) => q.subject))].sort((a, b) => a.localeCompare(b));
    $('reviewSubject').innerHTML = '<option value="">All subjects</option>' + subjects.map((s) => `<option>${App.escape(s)}</option>`).join('');
    refreshFilters();
    if (!due.length) {
      $('reviewCount').textContent = 'You’re all caught up. Missed questions will appear here after a game.';
    }
  } catch (e) {
    $('reviewCount').textContent = 'Could not load reviews. Please refresh and try again.';
  }
}

async function startReview(ids = null) {
  queue = ids || selectedDue().map((q) => q.id);
  if (!queue.length) return;
  originalCount = queue.length;
  missed = [];
  answered = 0;
  right = 0;
  retryRound = false;
  $('reviewSetup').hidden = true;
  $('reviewDone').hidden = true;
  $('reviewQuestion').hidden = false;
  await showNext();
}

async function showNext() {
  if (!queue.length) {
    if (!retryRound && missed.length) {
      retryRound = true;
      queue = [...missed];
      missed = [];
      await showNext();
      return;
    }
    finish();
    return;
  }
  const id = queue.shift();
  try {
    const { question } = await App.api('/api/learning/question', { body: { id } });
    current = question;
    $('reviewMeta').innerHTML = `<span class="chip chip-accent">${App.escape(question.subject)}</span>${question.topic ? `<span class="chip">${App.escape(question.topic)}</span>` : ''}`;
    $('reviewPrompt').textContent = question.prompt;
    $('reviewProgress').textContent = retryRound ? 'Retrying missed questions' : `${answered + 1} of ${originalCount} selected`;
    $('reviewOptions').innerHTML = '';
    $('reviewFeedback').hidden = true;
    $('reviewContinue').hidden = true;
    $('reviewNudge').textContent = 'Try to recall the answer before choosing.';
    $('teachBack').value = '';
    question.options.forEach((text, idx) => {
      const button = document.createElement('button');
      button.className = 'answer';
      button.innerHTML = `<span class="kbd">${idx + 1}</span><span></span>`;
      button.lastChild.textContent = text;
      button.addEventListener('click', () => submit(button, idx));
      $('reviewOptions').appendChild(button);
    });
    $('reviewOptions').querySelector('button')?.focus();
  } catch (e) {
    // A question may have become not-due in another tab. Continue the session.
    showNext();
  }
}

async function submit(button, option) {
  if (button.disabled || !current) return;
  const buttons = [...$('reviewOptions').querySelectorAll('button')];
  buttons.forEach((b) => { b.disabled = true; });
  try {
    const result = await App.api('/api/learning/answer', { body: { id: current.id, option } });
    answered++;
    if (result.correct) right++;
    else missed.push(current.id);
    buttons.forEach((b, idx) => {
      if (idx === result.correct_idx) b.classList.add('is-correct');
      else if (idx === option) b.classList.add('is-wrong');
    });
    $('reviewFeedback').hidden = false;
    $('reviewFeedback').className = 'feedback ' + (result.correct ? 'is-correct' : 'is-wrong');
    $('reviewFeedbackTitle').textContent = result.correct ? 'Correct. This question moves further apart in your review schedule.' : `Not quite. The answer is: ${result.correct_answer}`;
    $('reviewExplanation').textContent = result.explanation || 'Take a moment to connect the answer with what you already know.';
    $('reviewContinue').hidden = false;
    $('reviewContinue').focus();
    $('reviewNudge').textContent = 'Before continuing, say the key idea in your own words.';
    $('reviewContinue').textContent = queue.length || (!retryRound && missed.length) ? 'Continue' : 'Finish review';
  } catch (e) {
    buttons.forEach((b) => { b.disabled = false; });
    App.toast(e.message || 'Could not save your answer.', 'danger');
  }
}

function finish() {
  $('reviewQuestion').hidden = true;
  $('reviewDone').hidden = false;
  $('reviewDoneSummary').textContent = `${right} correct out of ${answered} answers. ${missed.length ? `${missed.length} ${missed.length === 1 ? 'question is' : 'questions are'} still due; try to explain the idea before the next attempt.` : 'You’re caught up on this set.'}`;
  $('retryMissed').hidden = missed.length === 0;
}

$('reviewSubject').addEventListener('change', refreshFilters);
$('reviewTopic').addEventListener('change', updateCount);
$('startReview').addEventListener('click', () => startReview());
$('reviewContinue').addEventListener('click', showNext);
$('retryMissed').addEventListener('click', () => startReview([...missed]));
load();
