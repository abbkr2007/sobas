# Confirmation letter numbers

After deploying, run `php artisan migrate --force` before opening confirmation letters.

Student ID cards have a separate admin menu permission. The migration keeps ID-card access for staff who already had Confirmation List access; full admins can change either permission in Admin accounts.

The first confirmation-letter download assigns and stores a number for confirmed applicants:

- All Matric programmes share one sequence: `2610001`, `2610002`, etc.
- All Remedial programmes share one sequence: `2620001`, `2620002`, etc.
- JAMB Training Science: `2630001`, `2630002`, etc.

The two-digit year (26 for 2026) is the year of first issuance, using the application's timezone. Matric programmes use code `10`, remedial programmes use code `20`, and JAMB Training Science uses code `30`; each group has a sequence starting at one each year. Padding is a minimum width; numbers continue beyond 999 without truncation.

Saved numbers remain unchanged on repeat downloads, including in later years. Existing confirmed applicants receive numbers in first-download order. Other programmes retain their existing letter numbering until codes are specified for them.

The new number replaces the matric number in both number positions on the confirmation letter only. User matric numbers, login, application links, admission letters, and exports are unchanged. Database transactions, row locks, and a unique number constraint protect allocation during concurrent requests. Automated tests use SQLite and do not simulate concurrent production MySQL connections.
