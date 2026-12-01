import type { CasualQuestion, ShuffledQuestion } from '@/types/play';

const encoder = new TextEncoder();

async function sha256Hex(value: string): Promise<string> {
    const digest = await crypto.subtle.digest('SHA-256', encoder.encode(value));

    return Array.from(new Uint8Array(digest))
        .map((byte) => byte.toString(16).padStart(2, '0'))
        .join('');
}

/** Fisher-Yates over an index list, so two arrays can be permuted together. */
function shuffledIndexes(length: number): number[] {
    const indexes = Array.from({ length }, (_, index) => index);

    for (let i = indexes.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [indexes[i], indexes[j]] = [indexes[j], indexes[i]];
    }

    return indexes;
}

/** Shuffles a run and resolves answers against their hashes, with no round trip. */
export function useCasualChecker() {
    const prepare = async (questions: CasualQuestion[], salt: string): Promise<ShuffledQuestion[]> => {
        const questionOrder = shuffledIndexes(questions.length);

        return Promise.all(
            questionOrder.map(async (questionIndex) => {
                const question = questions[questionIndex];
                const optionOrder = shuffledIndexes(question.options.length);

                const options = optionOrder.map((original) => question.options[original]);

                const hashes = await Promise.all(options.map((text) => sha256Hex(`${salt}:${question.id}:${text}`)));

                return {
                    id: question.id,
                    prompt: question.prompt,
                    options,
                    originalIndexes: optionOrder,
                    correctness: hashes.map((hash) => hash === question.answer_hash),
                } satisfies ShuffledQuestion;
            }),
        );
    };

    return { prepare };
}
