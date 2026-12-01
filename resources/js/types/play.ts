export type FailureReason = 'wrong_answer' | 'timeout' | 'focus_lost';

/** Scoring constants, sent with every run from config/quiz.php. */
export type ScoringRules = {
    points_per_question: number;
    base_fraction: number;
    max_score: number;
};

/** Stats echoed back at the end of a run; null for guests. */
export type RunStats = {
    attempt: number | null;
    best_score: number | null;
    /** Whether this run beat the player's previous best. Always false for a guest. */
    is_best: boolean;
};

/** What one answer earned, shown between questions. */
export type AnswerOutcome = {
    correct: boolean;
    points: number;
    failure_reason: FailureReason | null;
    chosen_displayed_index: number | null;
};

export type CasualQuestion = {
    id: number;
    prompt: string;
    options: string[];
    answer_hash: string;
};

export type StartedCasualRun = {
    run: ScoringRules & {
        id: string;
        question_count: number;
        seconds_per_question: number;
        salt: string;
    };
    questions: CasualQuestion[];
};

/** One entry of the log posted to /runs/{run}/submit. */
export type CasualAnswerEntry = {
    question_id: number;
    /** The ORIGINAL index, not the displayed one. Null with a reason. */
    chosen_option_index?: number | null;
    reason?: 'timeout' | 'focus_lost';
    time_ms: number;
};

export type CasualVerdict = RunStats & {
    verdict: 'finished';
    score: number;
    max_score: number;
    correct_count: number;
    question_count: number;
};

/** A question after the client has shuffled it for display. */
export type ShuffledQuestion = {
    id: number;
    prompt: string;
    /** Display order. */
    options: string[];
    /** Display position -> original index, so the log can report originals. */
    originalIndexes: number[];
    /** Display position -> whether that option is the correct one. */
    correctness: boolean[];
};

/** The play screen's state machine. */
export type PlayPhase = 'idle' | 'countdown' | 'question' | 'checking' | 'feedback' | 'finished';
