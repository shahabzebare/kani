// A whole exam: students sign in, open the quiz, answer, and hand in during its last seconds. Start it with exam.sh.
//
// Each virtual user is one student and behaves like the attempt page: it sends only what changed, sends again with a
// pause when something fails, and sends everything when the server asks for that. Every confirmed answer is written to
// the console log, so that exam-check.php can compare it with the database.

import http from 'k6/http';
import { sleep } from 'k6';
import { Counter, Trend } from 'k6/metrics';
import { SharedArray } from 'k6/data';

const base = __ENV.BASE_URL || 'http://127.0.0.1:8100';
const number = (name, otherwise) => Number(__ENV[name] || otherwise);
const every = number('EVERY', 20); // seconds between two saves of one student
const ramp = number('RAMP', 60); // seconds in which everybody signs in
const storm = number('STORM', 60); // seconds before the end in which everybody hands in
const lost = number('LOST', 0.05); // share of students whose phone dies and who never hand in

const setupData = new SharedArray('exam', () => [JSON.parse(open(__ENV.EXAM_FILE))]);

const time = { signIn: new Trend('sign_in', true), start: new Trend('start', true), open: new Trend('open', true), save: new Trend('save', true), saveInRush: new Trend('save_while_all_sign_in', true), submit: new Trend('submit', true) };
const saves = new Counter('saves_confirmed');
const submits = new Counter('submits_confirmed');
const again = new Counter('sent_again');
const resyncs = new Counter('resyncs');
const lateAnswers = new Counter('late_answers');
const failures = new Counter('students_failed');

export const options = {
    scenarios: {
        exam: { executor: 'per-vu-iterations', vus: number('STUDENTS', 3000), iterations: 1, maxDuration: '30m' },
    },
    // Phones don't share connections, and don't keep bodies that nobody reads.
    noVUConnectionReuse: false,
    summaryTrendStats: ['med', 'p(95)', 'p(99)', 'max', 'count'],
    thresholds: { students_failed: ['count==0'], late_answers: ['count==0'], save: ['p(95)<200'], submit: ['p(95)<500'] },
};

const pick = (list) => list[Math.floor(Math.random() * list.length)];

// Gives up after about two minutes: a student who lost the session in a crash would have to sign in again.
const tries = 20;

function page(url, tag) {
    for (let wait = 1, left = tries; left > 0; left--, wait = Math.min(wait * 2, 8)) {
        const response = http.get(base + url, { redirects: 5, timeout: '30s' });

        if (response.status === 200) {
            time[tag].add(response.timings.duration);

            return JSON.parse(response.body.match(/<script data-page[^>]*>(.*?)<\/script>/s)[1]).props;
        }

        again.add(1);
        sleep(wait * (0.5 + Math.random()));
    }

    throw new Error(`${url} did not work`);
}

function form(url, data, tag) {
    for (let wait = 1, left = tries; left > 0; left--, wait = Math.min(wait * 2, 8)) {
        const jar = http.cookieJar().cookiesForURL(base);
        const response = http.post(base + url, JSON.stringify(data), {
            redirects: 0,
            timeout: '30s',
            headers: { 'Content-Type': 'application/json', Accept: 'text/html', 'X-XSRF-TOKEN': decodeURIComponent((jar['XSRF-TOKEN'] || [''])[0]) },
        });

        if (response.status === 302 || response.status === 303) {
            time[tag].add(response.timings.duration);

            return response.headers.Location.replace(/^https?:\/\/[^/]+/, '');
        }

        again.add(1);
        sleep(wait * (0.5 + Math.random()));
    }

    throw new Error(`${url} did not work`);
}

// Another answer to a question. "mark" is what exam-check.php finds back in the database.
function answer({ kind, options }, count) {
    const ids = (options || []).map((option) => option.id);

    switch (kind) {
        case 'multi_choice': {
            const chosen = ids.filter(() => Math.random() < 0.5);

            return chosen.length === 0 ? { value: { choices: [ids[0]] }, mark: ids[0] } : { value: { choices: chosen }, mark: chosen.join() };
        }
        case 'single_choice':
        case 'true_false': {
            const choice = kind === 'true_false' ? pick(['true', 'false']) : pick(ids);

            return { value: { choice }, mark: choice };
        }
        default:
            // Essays grow while they are written, to about 6 KB.
            return { value: { text: `${count}: ${kind === 'essay' ? 'گەرمی و جووڵە '.repeat(Math.min(count * 20, 250)) : ''}` }, mark: `${count}` };
    }
}

export function setup() {
    return { startedAt: Date.now() };
}

export default function ({ startedAt }) {
    const student = setupData[0].usernames[__VU - 1];
    sleep(Math.random() * ramp);

    let attempt;

    try {
        page('/login', 'open');
        form('/login', { identifier: student, password: 'password' }, 'signIn');
        attempt = page(form(`/quizzes/${setupData[0].quizId}/attempts`, {}, 'start'), 'open').attempt;
    } catch (error) {
        failures.add(1);
        console.error(`${student}: ${error}`);

        return;
    }

    const skew = attempt.now - Date.now();
    const left = () => (attempt.deadline - Date.now() - skew) / 1000;
    const endsAt = Math.random() * storm;
    const diesAt = Math.random() < lost ? storm + Math.random() * 60 : -1;
    const url = `${base}/exam/attempts/${attempt.id}`;
    const all = {};
    let changed = {};
    let seq = attempt.seq;
    let confirmed = attempt.seq;
    let isFull = false;
    let count = 0;

    const send = (action) => {
        const isSubmit = action === 'submit';

        for (let wait = 1; ; wait = Math.min(wait * 2, 8)) {
            const sent = isFull || isSubmit ? { ...all } : { ...changed };
            const marks = Object.fromEntries(Object.entries(sent).map(([position, one]) => [position, one.mark]));
            const response = http.post(`${url}/${action}`, JSON.stringify({
                seq: ++seq, base: confirmed, full: isFull || isSubmit, page: 1,
                answers: Object.fromEntries(Object.entries(sent).map(([position, one]) => [position, one.value])),
            }), { timeout: '10s', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Attempt-Token': attempt.token } });
            let reply = {};

            if (response.status !== 200) {
                // The server may have stored it all the same, and only the reply was lost.
                console.log(JSON.stringify({ attempt: attempt.id, unconfirmed: true, marks }));
            }

            try {
                reply = response.json() || {};
            } catch {
                // An error page, or nothing at all.
            }

            if (response.status === 200 && isSubmit) {
                time.submit.add(response.timings.duration);
                submits.add(1);
                lateAnswers.add(reply.lateAnswers);
                console.log(JSON.stringify({ attempt: attempt.id, submitted: true, late: reply.lateAnswers, marks }));

                return true;
            }

            if (response.status === 200 && reply.status === 'ok') {
                // Signing in is the most expensive thing a server does, so it gets a number of its own.
                time[Date.now() - startedAt < (ramp + 5) * 1000 ? 'saveInRush' : 'save'].add(response.timings.duration);
                saves.add(1);
                confirmed = reply.seq;
                changed = {};
                isFull = false;
                console.log(JSON.stringify({ attempt: attempt.id, marks }));

                return true;
            }

            if (reply.status === 'resync') {
                resyncs.add(1);
                isFull = true;
                continue;
            }

            if (reply.status === 'duplicate') {
                seq = reply.seq;
                continue;
            }

            if (!isSubmit && ['closed', 'late'].includes(reply.status)) {
                // As the page does: hand in what there is. The server keeps it for the teacher.
                return false;
            }

            if (response.status === 409 || (response.status >= 400 && response.status < 500 && response.status !== 429)) {
                failures.add(1);
                console.error(`${attempt.id} ${action} ${response.status} ${response.body}`);

                return false;
            }

            again.add(1);
            sleep(wait * (0.5 + Math.random()));
        }
    };

    while (left() > Math.max(endsAt, 0.5)) {
        const pause = every * (0.5 + Math.random());

        if (left() - pause <= endsAt) {
            sleep(Math.max(0, left() - endsAt));
            break;
        }

        sleep(pause);

        if (left() < diesAt) {
            return;
        }

        count++;
        const question = Math.random() < 0.25 ? attempt.questions.find((one) => one.question.kind === 'essay') : pick(attempt.questions);
        changed[question.position] = all[question.position] = answer(question.question, count);

        if (!send('save')) {
            break;
        }
    }

    // A last answer that no save has carried yet.
    const last = pick(attempt.questions);
    all[last.position] = answer(last.question, ++count);
    send('submit');
}
