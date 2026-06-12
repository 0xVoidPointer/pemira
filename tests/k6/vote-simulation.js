import http from 'k6/http';
import { check, sleep } from 'k6';
import exec from 'k6/execution';

// Load the generated students credentials
const students = JSON.parse(open('./students.json'));

export const options = {
    scenarios: {
        vote_scenario: {
            executor: 'shared-iterations',
            vus: 10, // Adjust concurrency as needed
            iterations: students.length, // Run once for each student
            maxDuration: '10m',
        },
    },
};

export default function () {
    // Get the unique iteration index in the test
    const index = exec.scenario.iterationInTest;
    if (index >= students.length) {
        return;
    }

    const student = students[index];
    const baseUrl = 'https://pemira.akmalmp.my.id'; // Target port for local app

    // 1. Log in student to get the JWT cookie
    const loginRes = http.post(
        `${baseUrl}/api/student/auth`,
        JSON.stringify({
            identifier: student.nim,
            password: 'student123',
        }),
        {
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
        }
    );

    const loginOk = check(loginRes, {
        'login status is 200': (r) => r.status === 200,
        'login response has cookie': (r) => r.cookies.jwt_token !== undefined && r.cookies.jwt_token.length > 0,
    });

    if (!loginOk) {
        console.error(`Login failed for student NIM ${student.nim}. Status: ${loginRes.status}, Body: ${loginRes.body}`);
        return;
    }

    // 2. Fetch categories for active period to find candidate options
    const categoriesRes = http.get(`${baseUrl}/api/election/active-period/categories`, {
        headers: {
            'Accept': 'application/json',
        },
    });

    const categoriesOk = check(categoriesRes, {
        'categories status is 200': (r) => r.status === 200,
        'has categories': (r) => Array.isArray(r.json()),
    });

    if (!categoriesOk) {
        console.error(`Fetch categories failed for ${student.nim}. Status: ${categoriesRes.status}`);
        return;
    }

    const categories = categoriesRes.json();
    const votes = [];

    // 3. For each category, get candidates and pick a random candidate
    for (const category of categories) {
        let typePath = '';
        if (category.type === 'PRESIDENT') {
            typePath = 'president';
        } else if (category.type === 'DPM') {
            typePath = 'dpm';
        } else if (category.type === 'FACULTY_GOVERNOR') {
            typePath = 'faculty';
        } else {
            continue;
        }

        const candidatesRes = http.get(`${baseUrl}/api/election/active-period/categories/${typePath}/candidates`, {
            headers: {
                'Accept': 'application/json',
            },
        });

        const candidatesOk = check(candidatesRes, {
            'candidates status is 200': (r) => r.status === 200,
            'has candidates': (r) => Array.isArray(r.json()) && r.json().length > 0,
        });

        if (candidatesOk) {
            const candidates = candidatesRes.json();
            const randomCandidate = candidates[Math.floor(Math.random() * candidates.length)];
            votes.push({
                category_id: category.id,
                candidate_id: randomCandidate.id,
            });
        }
    }

    // 4. Cast votes
    if (votes.length > 0) {
        const voteRes = http.post(
            `${baseUrl}/api/election/active-period/votes`,
            JSON.stringify({ votes: votes }),
            {
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
            }
        );

        const voteOk = check(voteRes, {
            'vote cast status is 200': (r) => r.status === 200,
            'vote message is success': (r) => r.json('message') === 'success',
        });

        if (!voteOk) {
            console.error(`Voting failed for student NIM ${student.nim}. Status: ${voteRes.status}, Body: ${voteRes.body}`);
        }
    }

    // Short think time (0.5s to 1.5s) to simulate human interactions
    sleep(Math.random() * 1.0 + 0.5);
}
