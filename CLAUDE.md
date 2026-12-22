# Kani

Read `docs/architecture.md` before writing code. It defines the modules, how they may use each other, and the code rules. Read `docs/front-end.md` before writing a page. Feature specs are in `docs/specs/`.

- Write the Pest test first. Every line of PHP must be covered.
- Before you finish, run `composer lint`, then `composer test`, and `npm run test:lint`, `npm run test:types`, `npm run test:unit` and `npm run build` if you changed the front end.
- Don't silence PHPStan with ignores, casts or a baseline. Fix the type.
- Don't weaken an architecture test to make code pass. Change the code, or raise the rule for discussion.
- Every text needs all five languages. Mark Kurdish texts you wrote yourself in the pull request, so that a native speaker can check them.
- Use logical CSS properties only (`margin-inline-start`, never `margin-left`).
