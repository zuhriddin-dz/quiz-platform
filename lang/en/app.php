<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| R14.1 — the interface, in English
|--------------------------------------------------------------------------
|
| This file is the SOURCE. `ru` and `uz` mirror its keys exactly; a key that
| exists here and nowhere else falls back to English rather than rendering
| blank, which is Laravel's own behaviour and the right one.
|
| Keys are grouped by where the text appears, not by what it says, so adding
| a line to a screen means opening one section rather than searching.
|
| `:placeholders` are Laravel's. They survive translation because the
| translator moves them rather than rewriting them, which is exactly what a
| sentence with different word order in Russian needs.
|
| NOT translated, deliberately: /privacy and /terms. They are legal
| documents, and three versions of a privacy policy are three things that can
| disagree about what the app does with someone's data. English only until a
| translation can be reviewed by someone who would stand behind it.
|
*/

return [

    'nav' => [
        'home' => 'Quiz',
        'home_aria' => 'Quiz — home',
        'loading' => 'Loading',
        'search' => 'Search quizzes',
        'studio' => 'Creator Studio',
        'my_plays' => 'My plays',
        'sign_in' => 'Sign in',
        'sign_in_google' => 'Sign in with Google',
        'sign_out' => 'Sign out',
        'account_menu' => 'Account menu for :name',
        'language' => 'Language',
        'privacy' => 'Privacy',
        'terms' => 'Terms',
    ],

    'explore' => [
        'page_title' => 'Explore',
        'hero_title' => 'Words, against the clock.',
        'hero_lead' => 'A few seconds a question. Answer fast to score more — every quiz is one short run.',
        'hero_sub' => 'Nothing to sign up for — pick a quiz and see how far you get.',
        'play_named' => 'Play',
        'make_your_own' => 'Make your own',
        'sign_in_to_make' => 'Sign in to make your own',
        'count_to_play' => ':count quiz to play|:count quizzes to play',
        'all_quizzes' => 'All quizzes',
        'results_for' => 'Results for “:term”',
        'total' => ':count quiz.|:count quizzes.',
        'sort' => 'Sort',
        'sort_popular' => 'Popular',
        'sort_played' => 'Most played',
        'sort_newest' => 'Newest',
        'empty_filtered_title' => 'Nothing matches that search',
        'empty_filtered_body' => 'Try a different word.',
        'clear_search' => 'Clear search',
        'empty_title' => 'No published quizzes yet',
        'empty_body' => 'A quiz is a single set of 5 to 15 questions. Be the first to publish one.',
        'create_one' => 'Create a quiz',
        'pagination' => 'Pagination',
    ],

    'card' => [
        'questions' => ':count question|:count questions',
        'seconds_each' => ':count sec each',
        'upvotes' => ':count upvote|:count upvotes',
        'plays' => ':count play|:count plays',
    ],

    'quiz' => [
        'start' => 'Start',
        'press_enter' => 'Press Enter to start.',
        'how_it_scores' => 'Answer faster to score more. A wrong answer, a timeout or leaving the tab scores nothing for that question.',
        'no_questions' => 'This quiz has no questions yet.',
        'only_you' => 'Only you can see this — it is a :status.',
        'how_players_do' => 'How players do',
        'average_score' => 'average score',
        'not_enough' => 'Not enough plays yet.',
        'your_stats' => 'Your stats',
        'best' => 'best',
        'attempts' => ':count attempt|:count attempts',
        'try_next' => 'Try next',
        'unavailable_title' => 'No longer available',
        'unavailable_body' => 'The creator has withdrawn this quiz. Your results are still on My plays.',
        'upvote' => 'Upvote this quiz',
        'remove_upvote' => 'Remove your upvote',
        'own_quiz' => 'you cannot upvote your own quiz',
        'sound_on' => 'Sound on',
        'sound_off' => 'Sound off',
    ],

    'play' => [
        'get_ready' => 'Get ready',
        'checking' => 'checking…',
        'seconds_short' => ':count s',
        'points_short' => ':count pts',
        'correct' => 'Correct',
        'wrong' => 'Wrong',
        'times_up' => "Time's up",
        'tab_left' => 'Tab left',
        'wrong_answer_note' => '— your answer, incorrect',
        'start_failed' => 'Could not start the run. Please try again.',
        'submit_failed' => 'Could not submit the run. Please try again.',
        'playing' => 'Playing :title',
    ],

    'result' => [
        'perfect' => 'Every one right',
        'strong' => 'Strong run',
        'not_bad' => 'Not bad',
        'room' => 'Room to grow',
        'tough' => 'Tough one',
        'of_right' => ':correct of :total right',
        'faster_hint' => 'Answer faster to score more on each question.',
        'attempt' => 'Attempt #:number',
        'new_best' => 'New best',
        'best_is' => 'Best :score',
        'play_again' => 'Play again',
        'back_to_quiz' => 'Back to quiz',
        'reshuffles' => 'Every retry reshuffles the questions and options.',
    ],

    'plays' => [
        'title' => 'My plays',
        'lead' => 'Everything you have attempted, most recent first.',
        'attempted' => 'Attempted',
        'unavailable' => 'Unavailable',
        'best_of' => 'Best: :score/:max',
        'last_played' => 'Last played :date',
        'play_again' => 'Play again',
        'empty_title' => 'Nothing played yet',
        'empty_body' => 'Pick a quiz and see how far you get.',
        'browse' => 'Browse quizzes',
    ],

    'studio' => [
        'title' => 'Creator Studio',
        'lead' => 'Start a quiz, or pick up one you already made.',
        'your_quizzes' => 'Your quizzes',
        'blank_title' => 'Start from blank',
        'blank_body' => 'Write the questions yourself. Five to fifteen, four options each, one right answer.',
        'new_quiz' => 'New quiz',
        'empty_title' => 'Nothing here yet',
        'empty_body' => 'Whatever you make — generated or written by hand — shows up in this list, published or not.',
        'edit' => 'Edit',
        'publish' => 'Publish',
        'publish_again' => 'Publish again',
        'unpublish' => 'Unpublish',
        'duplicate' => 'Duplicate',
        'stats' => 'Stats',
        'stats_title' => 'Stats — :title',
        'editing' => 'Editing :title',
        'delete' => 'Delete',
        'copy_link' => 'Copy link',
        'link_copied' => 'Link copied',
        'copy_failed' => 'Press Ctrl+C',
        'status_draft' => 'Draft',
        'status_published' => 'Published',
        'status_unpublished' => 'Unpublished',
        'listed' => 'Listed',
        'unlisted' => 'Unlisted',
        'back_to_studio' => 'Back to Studio',
        'cancel' => 'Cancel',
        'publish_title' => 'Publish “:title”',
        'publish_fixed' => 'Once published, the questions, options and timer are fixed permanently. To change anything later, duplicate it as a draft.',
        'who_can_find' => 'Who can find it?',
        'listed_hint' => 'Shown on Explore to everyone.',
        'unlisted_hint' => 'Only reachable by its link. Anyone with the link can play it.',
        'confirm_unpublish' => 'Unpublish “:title”? Players will no longer be able to open it. Your analytics stay.',
        'confirm_delete' => 'Delete the draft “:title”? This cannot be undone.',
    ],

    'composer' => [
        'badge' => 'AI',
        'heading' => "Describe a quiz and I'll write it",
        'lead' => 'A topic, a word list, or a file to build from. You get a draft to review — nothing is published until you publish it.',
        'placeholder' => 'e.g. B2 English phrasal verbs about travel and transport',
        'drop_file' => 'Drop a file or',
        'browse' => 'browse',
        'up_to' => ':types, up to :size MB',
        'remove' => 'Remove',
        'no_pdf' => 'PDF reading is not installed on this server. Paste the text above instead.',
        'questions' => 'Questions',
        'seconds_each' => 'Seconds each',
        'generate' => 'Generate draft',
        'generating' => 'Writing questions…',
        'takes_a_while' => 'This usually takes 10–40 seconds. Keep this tab open.',
    ],

    'create' => [
        'lead' => 'You will add the questions yourself in the next step.',
        'lead_ai' => 'Or describe it to the AI instead, from a topic or a file.',
        'field_title' => 'Title',
        'field_description' => 'Description',
        'optional' => '(optional)',
        'field_seconds' => 'Seconds per question',
        'seconds_hint' => 'Between 2 and 10.',
        'submit' => 'Create draft',
    ],

    'editor' => [
        'title' => 'Edit draft',
        'questions' => 'Questions',
        'complete_count' => ':count of :total complete',
        'question_number' => 'Question :number',
        'incomplete' => '— incomplete',
        'remove' => 'Remove',
        'prompt_placeholder' => 'Prompt',
        'option_placeholder' => 'Option :number',
        'option_correct' => 'Option :number is correct',
        'add_question' => 'Add question',
        'not_ready' => 'Not ready to publish yet',
        'blocker_min' => 'Needs at least :min questions (has :total).',
        'blocker_incomplete' => ':count question still needs a prompt, four distinct options and a correct answer.|:count questions still need a prompt, four distinct options and a correct answer.',
        'save' => 'Save draft',
        'saved' => 'Saved.',
    ],

    'stats' => [
        'self_reported_label' => 'Self-reported.',
        'self_reported_body' => 'The browser ran the timer and reported the results. Correctness was re-checked on the server, but the times below are whatever each player’s browser said they were.',
        'population' => 'Counts finished runs only — abandoned runs are excluded, and so are your own test plays.',
        'totals' => 'Totals',
        'runs' => 'Runs',
        'unique_players' => 'Unique players',
        'breakdown' => ':users signed in, :count guest|:users signed in, :count guests',
        'average_score' => 'Average score',
        'best_short' => 'best :score',
        'per_question' => 'Per question',
        'no_runs' => 'No finished runs yet.',
        'correct' => 'correct',
        'reached_by' => 'Reached by',
        'seconds_value' => ':value s',
        'average_time' => 'Average time',
        'wrong' => 'Wrong',
        'timed_out' => 'Timed out',
        'left_tab' => 'Left the tab',
        'most_picked' => 'Most-picked wrong answer:',
        'picks' => '(:count pick)|(:count picks)',
        'per_player' => 'Per player',
        'nobody' => 'Nobody has finished a run yet.',
        'col_player' => 'Player',
        'col_attempts' => 'Attempts',
        'col_best' => 'Best score',
        'col_last' => 'Last played',
        'guests' => 'Guests',
        'guest_players' => ':count player|:count players',
        'guests_note' => 'Guests are grouped together — they have no account to attribute a run to.',
    ],

    'publish' => [
        'too_few' => 'A quiz needs at least :min questions (it has :total).',
        'too_many' => 'A quiz can have at most :max questions (it has :total).',
        'incomplete' => 'Question :positions needs a prompt, four distinct non-empty options and a correct answer.|Questions :positions need a prompt, four distinct non-empty options and a correct answer.',
        'timer' => 'The timer must be between :min and :max seconds.',
    ],

    'ai' => [
        'not_configured' => 'AI generation is not set up on this server.',
        'no_input' => 'Describe the quiz you want, or attach a file to build it from.',
        'unreadable_file' => 'That :extension file could not be read as text. Try a .txt or .md file, or paste the text into the description instead.',
        'unreadable_file_plain' => 'That file could not be read as text. Try a .txt or .md file, or paste the text into the description instead.',
        'pdf_missing' => 'PDF reading is not installed on this server. Paste the text into the description, or attach a .txt or .md file.',
        'source_too_short' => 'There is not enough text there to build questions from.',
        'bad_credentials' => 'The AI service rejected this server’s credentials. Ask an administrator to check the API key.',
        'rate_limited' => 'The AI service is rate-limiting us right now. Wait a minute and try again.',
        'service_trouble' => 'The AI service is having trouble. Try again in a moment.',
        'refused_request' => 'The AI service refused the request. Try again, or simplify what you asked for.',
        'unreachable' => 'Could not reach the AI service. Check the connection and try again.',
        'stopped_early' => 'The AI stopped partway through. Try asking for fewer questions, or a shorter source.',
        'declined' => 'The AI declined to write questions from that. Try a different source or a clearer description.',
        'unreadable_response' => 'The AI returned something this app could not read. Try again.',
        'no_questions' => 'The AI returned no questions. Try again with a clearer description.',
        'all_dropped' => 'The one question the AI wrote broke the rules for a quiz question. Try again, or add more detail about the topic.|All :count questions the AI wrote broke the rules for a quiz question. Try again, or add more detail about the topic.',
    ],

    'errors' => [
        403 => ['title' => 'Not yours to open', 'body' => 'This belongs to someone else, or it is a draft that has not been published.'],
        404 => ['title' => 'Nothing here', 'body' => 'That link may be mistyped, or the quiz may have been deleted while it was still a draft.'],
        419 => ['title' => 'Your session expired', 'body' => 'Sign in again and pick up where you left off. Nothing has been lost.'],
        429 => ['title' => 'Slow down a moment', 'body' => 'You have started a lot of runs very quickly. Wait a minute and try again.'],
        500 => ['title' => 'Something broke on our side', 'body' => 'Not your fault. Try again in a moment.'],
        503 => ['title' => 'Back shortly', 'body' => 'The site is being updated. Try again in a minute.'],
        'generic_title' => 'Something went wrong',
        'generic_body' => 'Try again, or head back to Explore.',
        'back' => 'Back to Explore',
    ],

];
