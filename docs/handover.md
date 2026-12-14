# Handover

State of BinBench on 2026-12-15. Read this first, then `docs/architecture.md` and
`docs/audit-and-roadmap.md`.

## Stack and hosting

- Laravel 13, PHP 8.4, SQLite, session login. ECU logic is plain PHP in `app/Ecu`.
- Vue 3, Pinia, Vue Router, Vite, Tailwind 4, Plotly in `resources/js`.
- Production runs from `main` at `/var/www/BinBench` on the owner's VPS. `deploy.sh` there is not
  in git.

## Repository state

- `main` is at `6a4bf5c`, level with `origin/main`.
- Tests: 179 run, 174 pass, 5 skipped, 0 fail.
- `gh` is not installed on the owner's Mac: open pull requests from the GitHub compare page.
- Golden fixtures: real dumps in `test-fixtures/` with a local `manifest.json`, both ignored by git.
  Without the manifest those 5 tests skip.

## Done

- Identification and map finding for ME7, ME9.0, EDC15, EDC16 (incl. BMW DDE5 full reads), EDC17.
- Map editor (table, 3D, hex), smoothing and interpolation, axis editing, XDF import/export.
- Simulated dyno from the limiter maps; Stage 1 planner (turbo and naturally aspirated) with an
  optional OpenAI-compatible explainer and copyable prompts.
- File diff with a tune review verdict (risky / check / clean).
- Login, files private per user.
- Checksum modules: ME7, ME9.0, EDC15 (BMW DDE4), EDC16U (verify), EDC16C BMW DDE5 (verify and
  correct), EDC17 (verify).
- DDE4 and DDE5 multimap code patches (Patches tab).
- DTC editor: every fault path is editable — emissions blockouts removed, no locked paths.
- One-click EGR / DPF / rear O₂ switch-off in the faults panel: bulk-hides the P-codes and sets
  class/enable fields to their off values in one undo step, with a per-system restore. Data-driven
  from each locator's `monitorSystems`/`offValue`, so it covers every supported family and any
  future one automatically.
- Roadmap item 1: export gate, server-side change record, golden-fixture harness.
- Roadmap item 2: map definitions validated before storage, append-only audit log
  (Versions → History), debug off in `.env.example`.

## Next

1. Roadmap item 3, identification v2: declarative signatures, file kind (full / calibration /
   EEPROM), calibration ID, explicit "unknown" path.
2. Item 4: a `role` field on maps and a confidence gate before Stage 1 edits guessed maps.
3. Item 6: sanity rules as an export step.

## Known gaps

- EDC16C35 2 MB reads (PSA/Opel) have no checksum module: needs a stock read plus the same tune
  corrected by a trusted tool. BMW DDE5 (1.5 MB) is covered by `Edc16cBmwChecksum`.
- ME7 RSA re-signing uses a random key, so corrections are not byte-reproducible.
- Detection runs at upload only: after a deploy, re-run detection on older files.

## Deploying

```bash
cd /var/www/BinBench && git pull --ff-only && composer install --no-dev && php artisan migrate --force && npm run build && php artisan optimize:clear && systemctl reload php8.4-fpm
```

## Working with the owner

- Commit as `sebpz`, with no `Co-Authored-By` lines and no mention of Claude in commits or PRs.
- Keep answers short; the owner tests on real files and reports back.
