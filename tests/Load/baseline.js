// The cost of an empty page: routing, session, locale and shared props, without any feature code.
// It also proves that parallel requests never see each other's language.
//
// k6 run -e BASE_URL=http://localhost:8000 tests/Load/baseline.js

import http from 'k6/http';
import { check } from 'k6';

const languages = { ckb: 'ckb', ar: 'ar', en: 'en', 'ku-IQ': 'ku-Arab', 'ku-TR': 'ku-Latn' };
const tags = Object.keys(languages);

export const options = {
    scenarios: {
        steady: {
            executor: 'constant-arrival-rate',
            rate: Number(__ENV.RATE || 600),
            timeUnit: '1s',
            duration: __ENV.DURATION || '20s',
            preAllocatedVUs: 100,
            maxVUs: 500,
        },
    },
    thresholds: {
        http_req_failed: ['rate==0'],
        http_req_duration: ['p(95)<200'],
        checks: ['rate==1'],
        dropped_iterations: ['count==0'],
    },
};

export default function () {
    const tag = tags[Math.floor(Math.random() * tags.length)];
    const response = http.get(__ENV.BASE_URL || 'http://localhost:8000', {
        headers: { 'Accept-Language': tag },
    });

    check(response, {
        'status is 200': (r) => r.status === 200,
        'page is in the requested language': (r) => r.body.includes(`<html lang="${languages[tag]}"`),
    });
}
