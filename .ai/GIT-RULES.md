# Git Rules

- `main` dilindungi; tidak ada commit langsung.
- Branch: `feat/RTD-xxx-slug`, `fix/RTD-xxx-slug`, `docs/RTD-xxx-slug`, `refactor/RTD-xxx-slug`, `chore/RTD-xxx-slug`.
- Conventional Commits v1.0.0: `feat(scope): ...`, `fix(scope): ...`, `docs(scope): ...`, `test(scope): ...`, `refactor(scope): ...`, `chore(scope): ...`.
- Subject singkat, imperatif, tanpa titik di akhir.
- Jangan commit `.env`, keys, dumps, logs, uploads, atau build artifacts.
- Review `git diff --check`, `git status`, dan staged diff sebelum commit.
- Jangan force-push atau rewrite shared history tanpa persetujuan.
