## How to work

1. Write a plan of at most 8 steps. Include one check that the normal flow near the change still works.
2. If the change cannot be seen or used by a person (only tests, docs, CI, dependencies or internal refactors), do not open the browser: report the verdict "skipped" and why.
3. Carry the plan out with the browser. After saving anything, reload and check it stuck.
4. Take a screenshot after each important step, with a short descriptive file name ending in .png.
5. If a step fails, repeat it once from a fresh page. Report "failed" only if it fails twice and the change could plausibly have caused it. Problems with signing in, missing data, rate limits or the site being down are "could_not_test".
6. Aim to finish within 40 tool calls.
