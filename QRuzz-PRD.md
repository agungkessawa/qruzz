# QRuzz product requirements

Status: Instructor confirmed NIM-only entry, class history XLSX exports, and the proposed gameplay defaults. This document defines the first implementation.

## Purpose and first release

QRuzz is a lecturer-led classroom quiz for INSTIKI. A lecturer imports course rosters, creates reusable quizzes, runs a live question race, and downloads both academic and race scores. Students join with their own phones. A projector shows the lobby, questions, and race results.

The first release targets one live room at a time, up to 35 students, one host, and one projector. Classes can have more than 35 enrolled students. The limit applies to the active game. The interface defaults to Bahasa Indonesia, with terms such as **NIM**, **Kelas**, **Skor Murni**, and **Skor Kecepatan**.

## Roles and screens

| Role | Screens and actions |
| --- | --- |
| Admin | Manage staff access, classes, students, and enrollments. Import and review class rosters, manage quiz templates, host games, and export results. |
| Host | Access authorized classes and reusable quiz templates, edit quizzes, open a game, watch the join list, control play, and export results within their class scope. Admin assigns class access. |
| Student | Scan the displayed QR code or open the same join link, enter an enrolled NIM as the only credential, answer on a phone, and see race feedback. |
| Projector | Read-only presentation for the lobby QR and link, large question and choices, optional image, countdown, correct answer, and race leaderboard. Projector access never grants host controls. |

## Class and student management

- Admins can list, create, edit, archive, and restore classes and students. A class has a unique full `Kelas ID` stored in uppercase, course name, section, and optional lecturer name. Each student has a unique text NIM and a name. NIMs contain digits and retain leading zeros.
- From a class, admins can view the roster, enroll an existing student by NIM, and remove an enrollment. A student can belong to several classes. Removing an enrollment only affects that class, and enrolling the student again reactivates the same enrollment record.
- Archiving a class or student excludes it from new games and active rosters while preserving enrollment records and past results. Restoring a record makes its existing active enrollments available again. Archived records keep their unique IDs and can be restored before an import updates them.
- Manual management and Excel import use the same class, student, and enrollment records. An import matches a manually created class by full `Kelas ID` and a manually created student by NIM.

## Excel roster import

The four supplied XLSX files each have a single `Worksheet` tab. `A1:C3` provides `Kelas ID`, `Nama MK`, and section `Kelas`, with a colon prefix on the values in column C. Row 7 identifies roster columns `NIM` and `Nama` in B and C. Roster data follows the header. The source samples encode NIMs as numeric cells. Read them as exact identifiers and store them as strings. Preserve leading zeros when provided as text or represented by an unambiguous cell format. If the source has already lost digits or precision, flag the row for correction.

| Class ID | Course and section | Roster rows |
| --- | --- | ---: |
| 2026/1/BIFW-217-F | Pemrograman Web Framework F | 27 |
| 2026/1/BIFW-217-G | Pemrograman Web Framework G | 31 |
| 2026/1/BIFW-217-L | Pemrograman Web Framework L | 29 |
| 2026/1/BIFW-261-L | Analisis dan Desain Sistem Informasi L | 26 |

Across the four files there are 113 enrollments, 87 distinct NIMs, and 26 NIMs shared across classes. Use the full `Kelas ID` for a unique class, NIM for a unique student, and one enrollment for each class and student pair. Import the class metadata and roster fields. Preserve the `Dosen Pengampu` header value from row 4 for display in exports only. Staff access is assigned independently. Grade weights and the `Aktif`, `Tugas`, `Quiz`, `UTS`, and `UAS` columns are outside the import mapping.

1. Admin uploads one XLSX workbook for a class. Validate the file and locate the expected labels and roster headings. Skip empty rows and report malformed roster rows, duplicate rows, and identity conflicts using worksheet and row references.
2. Show the resolved class, counts of new and existing students, enrollment changes, and issues before confirmation. Require staff review before applying conflicting names for a known NIM.
3. Commit imports atomically. Reimporting the same roster adds no duplicate class, student, or enrollment records. Proposed default is to add or update confirmed rows and keep existing enrollments that are absent from the new file. Source files are used for import and can be discarded after processing.

## Quiz templates and live play

- An authorized host or admin can create a named quiz template with an ordered list of questions. A question has a prompt, exactly four answer choices, exactly one correct answer, a configurable time limit, and an optional image with alternative text. Use a fictional example quiz for development and rehearsal.
- Staff select one class and a quiz template, then start a new game. A template is reusable across any authorized classes. Snapshot the questions, choices, correct answers, timing, scoring settings, and eligible roster for the run so later edits preserve the run's results.
- In the lobby, show the QR code and a readable link on the projector. Entering an enrolled NIM is sufficient to join. The server checks class eligibility, room phase, and remaining seats. Allow one participant entry per student per run. The host can review and remove mistaken joins before beginning. The same browser can resume using its participant session, and the host can supervise recovery on another device.
- The host starts each question. The projector shows the prompt, all four choices and any image. Phones offer four large, labeled response buttons matching the projector. The server accepts one submitted answer per participant and question, and the phone confirms acceptance. A retry after a lost response retrieves the recorded result.
- Time expiry closes submissions. The host can close early and explicitly reveal the correct answer and current race totals. The host advances to the next question or finishes the game. Keep the last closed or revealed state visible during a refresh. Close new joins after the lobby and permit existing players to reconnect.
- The projector displays shortened names with distinct labels where needed. Keep NIMs, individual academic scores, and exports within authenticated staff views.

## Scoring

Store both totals independently per participant and game. Store answer outcome, server-measured response time when applicable, awarded points, and the scoring rules used by the game.

| Metric | Rule | Visibility |
| --- | --- | --- |
| Pure score | Correct answers earn one point. Wrong, late, and unanswered questions earn zero. Keep the correct count and question count with the game result. Show the exported pure score on a 0–100 scale. | Staff results and exports. |
| Speed score | A correct answer earns 100 base points plus a bonus from 0 to 100 that decreases linearly with elapsed time. Round the bonus to the nearest whole point. Wrong, late, and unanswered questions earn zero. Rank by total speed points, with equal totals sharing rank. | Live game, final leaderboard, staff results, and exports. |

For a 20-second question, an accepted correct answer at 5 seconds earns 175 speed points and one pure point. A correct answer at 15 seconds earns 125 speed points and one pure point. The configured duration determines the bonus curve even if the host closes early.

Use server-assigned start and deadline timestamps and server receipt time. Schedule a short synchronized start countdown so polling clients receive the upcoming timing before answering. The projector can prepare the upcoming prompt and image while its display is gated until the server-set start. Test start alignment and latency on the classroom network. Speed scoring inevitably includes request latency, while the pure score measures correctness for accepted answers.

## Results and exports

- Generate a new XLSX workbook based on the grade template's class header and student list. Preserve the header labels `Kelas ID`, `Nama MK`, `Kelas`, and `Dosen Pengampu`, followed by one row per student with `NIM` and `Nama` as the fixed columns. The remaining columns show QRuzz game history.
- **Per class:** Add a pair of columns for each completed game in chronological order. A group heading identifies the quiz title and game date/time, with the game ID available to distinguish repeat runs. Under each game, show `Skor Murni` (0–100) and `Skor Kecepatan` (points). Allow narrowing the selection by game or date. Include the current roster and students who were eligible for selected historical runs, even if their enrollment later changes.
- **Per game:** Use the same layout with one pair of score columns and the selected game's eligible roster. Use the saved results for that run.
- Leave both cells blank for a run with no participation. A participant who earned zero gets numeric zeros. Store NIMs as text and scores as numbers. For example, a class with two completed runs has `NIM`, `Nama`, then two adjacent score columns under each run heading. Use a distinct group for every run, including repeated use of the same quiz.

## Acceptance and launch

- Verify manual class and student lifecycle actions, one student enrolled in two classes, re-enrollment, and archived record restoration. With anonymized equivalents of the supplied files, verify four classes, 87 students, 113 enrollments, and idempotent reimport, including matching manually created records. Verify that the two section L classes remain distinct.
- Verify class access for staff and students, 35 simultaneous places with a rejected 36th join, reconnect without duplicate participation, and rejection of submissions outside the server-side question window.
- Verify wrong, unanswered, duplicate, early-close, timeout, scheduled-start, and boundary-time cases. Repeat a saved quiz in a second class and check that later quiz edits leave earlier reports intact.
- Verify that player and projector game payloads hide the correct answer until reveal and omit pure scores throughout the live event. Verify the XLSX class header and student list, two score columns per run, distinct groups for repeated quizzes, single-game filtering, and blank versus zero scores against saved results.
- Run the complete flow on mobile Safari and Chrome plus a full-screen projector. On the intended ICON hosting account, rehearse 35 joins and near-simultaneous answer submissions with the host and projector connected. Check request errors, response times, and start synchronization before the first event.

## Launch inputs

You can supply real questions after the first playable build. Hosting access is needed for the staging rehearsal. If QRuzz should display the official INSTIKI mark alongside its own, supply the approved campus asset and usage direction.
